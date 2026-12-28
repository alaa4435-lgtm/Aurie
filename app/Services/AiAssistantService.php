<?php

namespace App\Services;

use App\Models\AiMessage;
use App\Models\StageBuild;
use App\Models\StageProgress;
use App\Models\User;
use App\Services\Ai\AiProvider;
use App\Services\Ai\AiProviderException;
use App\Support\AiSettings;
use App\Support\CheckRules;
use App\Support\GuideText;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

/**
 * The AI mentor of the workspace: Explain, Hint and the words after a failed Check My Work.
 *
 * It only explains. Pass or fail is always StageBuildVerifier's: Check runs the verifier itself and returns its
 * result untouched. What goes to the provider: the fixed system prompt, the stage goal and requirements, the exact
 * rules of the open requirements (so it never suggests a value the check rejects), the learner's code (names and emails swapped for a placeholder, 12 000 characters at most), the language, the hint
 * level and the stage's earlier hints. Nothing else about the learner.
 *
 * An answer is one of these statuses: ok, off (turned off or no key), limited (daily limit), throttled
 * (one request per 3 seconds), error (timeout or provider error: not counted), done (nothing left to explain).
 */
class AiAssistantService
{
    public const MAX_HINT_LEVEL = 3;

    /**
     * The longest answer kept (characters); the prompt asks for about 120 words.
     */
    private const MAX_ANSWER_CHARACTERS = 1200;

    private const RULES_LABEL = 'Exact rule the check uses for each open requirement (for you: suggest only what it accepts, never recite it)';

    private const CODE_START = '<<<CODE';

    private const CODE_END = 'CODE>>>';

    public function __construct(private AiProvider $provider, private StageBuildVerifier $verifier) {}

    /**
     * What the workspace page starts with: on or off, requests left, the stage's hints and last answer.
     *
     * @return array{available: bool, limit: int|null, remaining: int|null, level: int, hints: list<array{level: int, html: string}>, last: array{mode: string, html: string, level: int|null}|null}
     */
    public function state(User $user, StageProgress $progress): array
    {
        $last = $this->stageMessages($user, $progress)->latest('id')->first();
        $hints = $this->hints($user, $progress);

        return [
            'available' => AiSettings::available(),
            'limit' => AiSettings::dailyLimit(),
            'remaining' => $this->remaining($user),
            'level' => min(self::MAX_HINT_LEVEL, count($hints)),
            'hints' => $hints,
            'last' => $last ? ['mode' => $last->mode, 'html' => $this->html((string) $last->response), 'level' => $last->hint_level] : null,
        ];
    }

    /**
     * Explains the code the learner selected in one file.
     *
     * @return array<string, mixed>
     */
    public function explain(User $user, StageProgress $progress, string $tab, string $selection): array
    {
        $lines = count(preg_split('/\r\n|\r|\n/', rtrim($selection, "\r\n")));
        $build = $this->build($progress);
        $fileName = __('workspace.focus.files')[$tab] ?? $tab;

        $prompt = $this->prompt('explain', $build, [
            'File' => $fileName,
            'Selected code ('.$lines.' '.Str::plural('line', $lines).')' => $this->codeBlock($user, $fileName, $selection),
        ]);

        return [
            ...$this->ask($user, $progress, AiMessage::MODE_EXPLAIN, null, "explain {$fileName}: {$lines} ".Str::plural('line', $lines), $prompt),
            'lines' => $lines,
        ];
    }

    /**
     * The next hint (1 general idea, 2 the place and the property, 3 almost direct). Earlier hints stay stored.
     *
     * @param  array{html?: string|null, css?: string|null, js?: string|null}  $code
     * @return array<string, mixed>
     */
    public function hint(User $user, StageProgress $progress, array $code): array
    {
        $build = $this->build($progress);
        $hints = $this->hints($user, $progress);
        $level = count($hints) + 1;

        if ($level > self::MAX_HINT_LEVEL) {
            return ['status' => 'done', 'level' => self::MAX_HINT_LEVEL, 'hints' => $hints, 'remaining' => $this->remaining($user)];
        }

        $result = $this->verifier->verify($build, $code);
        $file = $this->firstOpenFile($result);

        if ($file === null) {
            return ['status' => 'done', 'level' => count($hints), 'hints' => $hints, 'remaining' => $this->remaining($user)];
        }

        $fileName = __('workspace.focus.files')[$file] ?? $file;
        $prompt = $this->prompt('hint', $build, [
            'Hint level' => $level.' of '.self::MAX_HINT_LEVEL,
            'Open file' => $fileName,
            'Requirements still open in '.$fileName => $this->bulleted(array_column($this->unmet($result, $file), 'message')),
            self::RULES_LABEL => $this->rules($build, $file, $code),
            'Earlier hints in this stage' => $hints === [] ? 'none' : $this->bulleted(collect($this->hintRows($user, $progress))->pluck('response')->all()),
            'Learner files' => $this->files($user, $build, $code),
        ]);

        $answer = $this->ask($user, $progress, AiMessage::MODE_HINT, $level, "hint {$level} {$fileName}", $prompt);

        return [...$answer, 'level' => $answer['status'] === 'ok' ? $level : count($hints), 'hints' => $this->hints($user, $progress)];
    }

    /**
     * Check My Work: the verifier decides; when the first open file fails, the mentor says in words what is missing.
     * The verifier's result is returned unchanged, whatever the mentor answers (or if it cannot answer).
     *
     * @param  array{html?: string|null, css?: string|null, js?: string|null}  $code
     * @return array{passed: bool, result: array<string, mixed>, file: string|null, unmet: list<array{message: string, html: string}>, ai: array<string, mixed>|null}
     */
    public function check(User $user, StageProgress $progress, array $code): array
    {
        $build = $this->build($progress);
        $result = $this->verifier->verify($build, $code);
        $file = $this->firstOpenFile($result);

        if ($file === null) {
            return ['passed' => true, 'result' => $result, 'file' => null, 'unmet' => [], 'ai' => null];
        }

        $unmet = $this->unmet($result, $file);
        $fileName = __('workspace.focus.files')[$file] ?? $file;
        $prompt = $this->prompt('check', $build, [
            'Open file' => $fileName,
            'Requirements still open in '.$fileName => $this->bulleted(array_column($unmet, 'message')),
            self::RULES_LABEL => $this->rules($build, $file, $code),
            'Learner files' => $this->files($user, $build, $code),
        ]);
        $count = count($unmet);

        return [
            'passed' => false,
            'result' => $result,
            'file' => $file,
            'unmet' => $unmet,
            'ai' => $this->ask($user, $progress, AiMessage::MODE_CHECK, null, "check {$fileName}: {$count} missing", $prompt),
        ];
    }

    /**
     * Successful requests left today; null = no limit.
     */
    public function remaining(User $user): ?int
    {
        $limit = AiSettings::dailyLimit();

        if ($limit === null) {
            return null;
        }

        return max(0, $limit - AiMessage::query()
            ->where('user_id', $user->id)
            ->where('status', AiMessage::STATUS_OK)
            ->where('created_at', '>=', today())
            ->count());
    }

    /**
     * The stage's hints so far (since it was last completed): a completed stage starts again at hint 1.
     *
     * @return list<array{level: int, html: string}>
     */
    public function hints(User $user, StageProgress $progress): array
    {
        return array_map(fn (AiMessage $hint): array => [
            'level' => (int) $hint->hint_level,
            'html' => $this->html((string) $hint->response),
        ], $this->hintRows($user, $progress));
    }

    // ───────────────────────── Asking ─────────────────────────

    /**
     * Sends one question, unless the mentor is off, the learner is at the daily limit or asked under 3 seconds ago.
     * A timeout or provider error is stored as "error" and does not count.
     *
     * @return array<string, mixed>
     */
    private function ask(User $user, StageProgress $progress, string $mode, ?int $level, string $summary, string $prompt): array
    {
        if (! AiSettings::available()) {
            return ['status' => 'off', 'remaining' => $this->remaining($user)];
        }

        if ($this->remaining($user) === 0) {
            return ['status' => 'limited', 'remaining' => 0];
        }

        $throttleKey = 'ai-mentor:'.$user->id;

        if (RateLimiter::tooManyAttempts($throttleKey, 1)) {
            return ['status' => 'throttled', 'retry_after' => max(1, RateLimiter::availableIn($throttleKey)), 'remaining' => $this->remaining($user)];
        }

        RateLimiter::hit($throttleKey, (int) config('ai.throttle_seconds'));

        $started = hrtime(true);
        $row = [
            'user_id' => $user->id,
            'project_id' => $progress->project_id,
            'stage_id' => $progress->stage_id,
            'mode' => $mode,
            'hint_level' => $level,
            'request_summary' => Str::limit($summary, 250, ''),
        ];

        try {
            $text = $this->clean($this->provider->generate($this->systemPrompt(), $prompt), $mode);
        } catch (AiProviderException) {
            AiMessage::create([...$row, 'status' => AiMessage::STATUS_ERROR, 'latency_ms' => $this->elapsed($started)]);

            return ['status' => 'error', 'retry_after' => (int) config('ai.throttle_seconds'), 'remaining' => $this->remaining($user)];
        }

        AiMessage::create([...$row, 'response' => $text, 'status' => AiMessage::STATUS_OK, 'latency_ms' => $this->elapsed($started)]);

        return ['status' => 'ok', 'html' => $this->html($text), 'remaining' => $this->remaining($user)];
    }

    /**
     * The fixed rules plus the answer language; never anything from the learner.
     */
    public function systemPrompt(?string $locale = null): string
    {
        $locale = ($locale ?? app()->getLocale()) === 'ar' ? 'ar' : 'en';

        return str_replace('{language}', config('ai.prompts.language.'.$locale), config('ai.prompts.system'));
    }

    /**
     * The user message: the task, the stage and its goal, then the given sections.
     *
     * @param  array<string, string>  $sections
     */
    private function prompt(string $mode, StageBuild $build, array $sections): string
    {
        $task = config('ai.prompts.tasks.'.$mode);

        if ($mode === 'hint') {
            $task = $task[(int) explode(' ', $sections['Hint level'])[0]];
        }

        $parts = [
            'Task: '.$task,
            'Stage: '.$build->stage->localizedTitle(),
            "Stage goal:\n".$this->bulleted($build->instructions()),
        ];

        foreach ($sections as $label => $value) {
            $parts[] = $label.":\n".$value;
        }

        return implode("\n\n", $parts);
    }

    /**
     * Every visible file between code markers, 12 000 characters at most in all.
     *
     * @param  array{html?: string|null, css?: string|null, js?: string|null}  $code
     */
    private function files(User $user, StageBuild $build, array $code): string
    {
        $budget = (int) config('ai.max_code_characters');
        $blocks = [];

        foreach ($build->visibleTabs() as $tab) {
            $source = (string) ($code[$tab] ?? '');

            if (mb_strlen($source) > $budget) {
                $source = mb_substr($source, 0, max(0, $budget))."\n[cut]";
            }

            $budget = max(0, $budget - mb_strlen($source));
            $blocks[] = $this->codeBlock($user, __('workspace.focus.files')[$tab] ?? $tab, $source);
        }

        return implode("\n", $blocks);
    }

    /**
     * Learner code as data: the end marker inside it is broken up, and the learner's own name and email are
     * replaced, so they never leave the server.
     */
    private function codeBlock(User $user, string $fileName, string $code): string
    {
        $code = str_replace([self::CODE_END, self::CODE_START], ['CODE> >>', '<< <CODE'], $this->withoutPersonalData($user, $code));

        return self::CODE_START.' '.$fileName."\n".$code."\n".self::CODE_END;
    }

    public function withoutPersonalData(User $user, string $text): string
    {
        $text = str_ireplace((string) $user->email, '[email]', $text);
        $words = collect([trim((string) $user->name)])
            ->merge(preg_split('/\s+/u', trim((string) $user->name)) ?: [])
            ->filter(fn (string $word): bool => mb_strlen($word) >= 3)
            ->unique()
            ->sortByDesc(fn (string $word): int => mb_strlen($word));

        foreach ($words as $word) {
            $text = preg_replace('/(?<![\p{L}\p{N}])'.preg_quote($word, '/').'(?![\p{L}\p{N}])/iu', '[name]', $text) ?? $text;
        }

        return $text;
    }

    // ───────────────────────── Answers ─────────────────────────

    /**
     * Plain text only: no code blocks, headings, bold or HTML. In hints, a long code sample (a whole rule) is
     * cut out, so a hint never hands over a finished block.
     */
    private function clean(string $text, string $mode): string
    {
        $text = str_replace(["\r\n", "\r"], "\n", $text);
        $text = preg_replace('/```.*?(```|$)/s', '', $text) ?? $text;
        $text = preg_replace('/^\s{0,3}#{1,6}\s*/m', '', $text) ?? $text;
        $text = preg_replace('/^\s*[-*•]\s+/m', '', $text) ?? $text;
        $text = str_replace(['**', '__'], '', $text);

        if ($mode !== AiMessage::MODE_EXPLAIN) {
            $text = preg_replace_callback('/`([^`]+)`/', fn (array $match): string => mb_strlen($match[1]) > 60 || (str_contains($match[1], '{') && str_contains($match[1], '}')) ? '…' : $match[0], $text) ?? $text;
        }

        $text = trim(preg_replace("/\n{3,}/", "\n\n", $text) ?? $text);

        return Str::limit($text, self::MAX_ANSWER_CHARACTERS, '…', preserveWords: true);
    }

    /**
     * The answer as escaped paragraphs; only inline code is formatted.
     */
    public function html(string $text): string
    {
        return collect(preg_split("/\n{2,}/", trim($text)) ?: [])
            ->filter(fn (string $paragraph): bool => trim($paragraph) !== '')
            ->map(fn (string $paragraph): string => '<p>'.nl2br((string) GuideText::format(trim($paragraph)), false).'</p>')
            ->implode('');
    }

    // ───────────────────────── The stage ─────────────────────────

    private function build(StageProgress $progress): StageBuild
    {
        $build = $progress->stage->isBuild() ? $progress->stage->buildSpec : null;

        abort_if($build === null, 404);

        return $build->forLearner($progress);
    }

    /**
     * The first file that has not passed (later files are still locked); null = everything passed.
     *
     * @param  array{tabs: array<string, array{passed: bool}>}  $result
     */
    private function firstOpenFile(array $result): ?string
    {
        foreach ($result['tabs'] as $tab => $tabResult) {
            if (! $tabResult['passed']) {
                return $tab;
            }
        }

        return null;
    }

    /**
     * The requirements of one file that are not met yet (code in the wrong file first).
     *
     * @param  array{tabs: array<string, array{checks: list<array{passed: bool, message: string, html: string}>, notice: array{message: string, html: string}|null}>}  $result
     * @return list<array{message: string, html: string}>
     */
    private function unmet(array $result, string $file): array
    {
        $tab = $result['tabs'][$file];

        return collect($tab['checks'])
            ->reject(fn (array $check): bool => $check['passed'])
            ->map(fn (array $check): array => ['message' => $check['message'], 'html' => $check['html']])
            ->when($tab['notice'] ?? null, fn ($unmet, array $notice) => $unmet->prepend($notice))
            ->values()
            ->all();
    }

    /**
     * What the checks that failed in this file accept, word for word.
     *
     * @param  array{html?: string|null, css?: string|null, js?: string|null}  $code
     */
    private function rules(StageBuild $build, string $file, array $code): string
    {
        return $this->bulleted(array_map(CheckRules::text(...), $this->verifier->unmetChecks($build, $file, $code)));
    }

    /**
     * @return list<AiMessage>
     */
    private function hintRows(User $user, StageProgress $progress): array
    {
        return $this->stageMessages($user, $progress)
            ->where('mode', AiMessage::MODE_HINT)
            ->orderBy('hint_level')
            ->orderBy('id')
            ->get()
            ->all();
    }

    /**
     * The learner's answered questions for this stage since it was last completed.
     *
     * @return Builder<AiMessage>
     */
    private function stageMessages(User $user, StageProgress $progress)
    {
        return AiMessage::query()
            ->where('user_id', $user->id)
            ->where('project_id', $progress->project_id)
            ->where('stage_id', $progress->stage_id)
            ->where('status', AiMessage::STATUS_OK)
            ->when($progress->completed_at, fn ($query, $completedAt) => $query->where('created_at', '>', $completedAt));
    }

    /**
     * @param  list<string>  $lines
     */
    private function bulleted(array $lines): string
    {
        return $lines === [] ? '- (none)' : implode("\n", array_map(fn (string $line): string => '- '.$line, $lines));
    }

    private function elapsed(int $started): int
    {
        return (int) round((hrtime(true) - $started) / 1_000_000);
    }
}
