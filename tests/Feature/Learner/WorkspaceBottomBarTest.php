<?php

use App\Models\AiMessage;
use App\Support\AiSettings;
use Database\Seeders\StageBuildSeeder;
use Database\Seeders\StageGuideSeeder;
use Database\Seeders\StageSeeder;
use Database\Seeders\TemplateSeeder;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;

/**
 * The workspace bottom bar (2026-12-23): to-do chip + popover, robot button (requests left, last answer),
 * Explain, Hint, Check my work; status, loading and errors in a toast above the bar.
 */
beforeEach(function () {
    $this->withoutVite();
    $this->seed([TemplateSeeder::class, StageSeeder::class, StageGuideSeeder::class, StageBuildSeeder::class]);
    config(['ai.api_key' => 'test-key-1234567890', 'ai.enabled' => true, 'ai.daily_limit' => 30]);

    $this->learner = workspaceLearner();
    $this->project = workspaceProjectAtStageZeroBuild($this->learner);
    $this->step = workspaceStep($this->project, 'intro-web-dev-build');
    $this->url = route('workspace.show', [$this->project, $this->step->stage]);
});

function barHtml(string $html): string
{
    return Str::betweenFirst($html, 'data-ws-bar-row>', '</form>');
}

function robotButton(string $html): string
{
    return Str::betweenFirst($html, '<button type="button" aria-controls="ws-ai-card"', '</button>');
}

// ───────────────────────── Every element the scripts need is in the page ─────────────────────────

it('has every element main.js and mentor.js look up, so the workspace script never stops', function () {
    $html = $this->actingAs($this->learner)->get($this->url)->getContent();

    $selectors = collect(['public/js/workspace/main.js', 'public/js/workspace/mentor.js'])
        ->flatMap(function (string $file): array {
            preg_match_all("/\\$\\('\\[(data-[a-z-]+)(?:=\"([a-z]+)\")?\\]'\\)/", file_get_contents(base_path($file)), $matches, PREG_SET_ORDER);

            return array_map(fn (array $match): string => isset($match[2]) && $match[2] !== '' ? $match[1].'="'.$match[2].'"' : $match[1], $matches);
        })
        ->unique()
        ->values();

    expect($selectors)->toContain('data-todo-ring', 'data-todo-fraction', 'data-mentor-last-dot', 'data-mentor-toast', 'data-mentor-live');

    foreach ($selectors as $selector) {
        expect(preg_match('/\s'.preg_quote($selector, '/').'[\s>=]/', $html))->toBe(1, "Missing in the page: [{$selector}]");
    }
});

// ───────────────────────── To-do chip ─────────────────────────

it('shows a compact to-do chip: progress ring, done/total, the next task on one line, a chevron', function () {
    $html = $this->actingAs($this->learner)->get($this->url)->getContent();
    $chip = Str::betweenFirst($html, 'aria-controls="ws-todo" data-todo-toggle', '</button>');

    expect($chip)->toContain('data-todo-ring')
        ->toContain('stroke="#502D55"')
        ->toContain('data-todo-fraction>0/0</span>')
        ->toContain('truncate')
        ->toContain('data-todo-count>'.e(__('workspace.checking')).'</span>')
        ->toContain('data-todo-chevron')
        ->not->toContain('data-todo-dots')
        ->not->toContain(__('workspace.focus.todo'))
        ->and($html)->toContain('[data-todo-toggle][aria-expanded="true"] [data-todo-chevron] { transform: rotate(180deg); }')
        ->toContain('.ws-drawer { position: absolute; z-index: 44; bottom: calc(100% + .5rem); inset-inline-start: .5rem;');
});

it('works out the chip line: next task, all done, or still checking', function () {
    $script = <<<'JS'
        import { chipState, ringOffset } from './public/js/workspace/todo-chip.js';
        const open = (message) => ({ passed: false, message });
        const done = (message) => ({ passed: true, message });
        const result = {
            checking: chipState({}),
            first: chipState({ checks: [done('a'), open('b'), open('c')] }),
            notice: chipState({ checks: [open('b')], notice: { message: 'wrong file' } }),
            problem: chipState({ checks: [done('a'), done('b')], problem: { message: 'missing >' } }),
            all: chipState({ checks: [done('a'), done('b')] }),
            rings: [ringOffset(0, 56.55), ringOffset(0.5, 56.55), ringOffset(1, 56.55), ringOffset(3, 56.55)],
        };
        process.stdout.write(JSON.stringify(result));
        JS;

    $run = Process::path(base_path())->run(['node', '--input-type=module', '-e', $script]);
    expect($run->successful())->toBeTrue($run->errorOutput());
    $result = json_decode($run->output(), true);

    expect($result['checking'])->toMatchArray(['done' => 0, 'total' => 0, 'checking' => true, 'allDone' => false, 'next' => null])
        ->and($result['first'])->toMatchArray(['done' => 1, 'total' => 3, 'checking' => false, 'allDone' => false])
        ->and($result['first']['next']['message'])->toBe('b')
        ->and($result['notice']['next']['message'])->toBe('wrong file')
        ->and($result['problem']['next']['message'])->toBe('missing >')
        ->and($result['problem']['allDone'])->toBeFalse()
        ->and($result['all'])->toMatchArray(['done' => 2, 'total' => 2, 'ratio' => 1, 'allDone' => true, 'next' => null])
        ->and($result['rings'])->toBe([56.55, 28.27, 0, 0]);
});

it('says "All done" when every task passes and gives the chip its labels in both languages', function (string $locale) {
    $html = $this->actingAs($this->learner)->withSession(['locale' => $locale])->get($this->url)->getContent();
    $config = json_decode(Str::betweenFirst($html, '<script type="application/json" id="workspace-config">', '</script>'), true);
    $main = file_get_contents(public_path('js/workspace/main.js'));

    expect($config['labels']['allDone'])->toBe(__('workspace.focus.all_done', [], $locale))
        ->and($config['labels']['todoTitle'])->toBe(__('workspace.focus.todo', [], $locale))
        ->and(__('workspace.focus.all_done', [], 'ar'))->not->toBe(__('workspace.focus.all_done', [], 'en'))
        ->and($main)->toContain("import { chipState, ringOffset } from './todo-chip.js';")
        ->toContain('todoCount.textContent = labels.allDone;')
        ->toContain("todoRing.setAttribute('stroke-dashoffset'")
        ->and($html)->toContain(trim(json_encode(asset('js/workspace/todo-chip.js')), '"'));
})->with(['en', 'ar']);

it('closes the to-do popover on a click outside it or on Esc, but not on the big button', function () {
    $main = str_replace("\r\n", "\n", file_get_contents(public_path('js/workspace/main.js')));

    expect($main)->toContain("    if (isTodoOpen() && !todoPanel.contains(event.target) && !todoToggle.contains(event.target) && !event.target.closest('[data-primary]')) {")
        ->toContain("if (event.key === 'Escape' && isTodoOpen()) {");
});

// ───────────────────────── Robot button (Last answer · N left today) ─────────────────────────

it('shows the robot with the requests left and no last answer when the learner has not asked yet', function () {
    $html = $this->actingAs($this->learner)->get($this->url)->getContent();
    $robot = robotButton($html);
    $label = __('ai.left_today', ['count' => 30]);

    expect($robot)->toContain('aria-label="'.e($label).'"')
        ->toContain('title="'.e($label).'"')
        // never shown as switched off: the click simply does nothing without a last answer
        ->not->toContain('aria-disabled')
        ->toContain('data-mentor-last')
        ->toContain('class="ws-badge" dir="ltr" aria-hidden="true" data-mentor-left>30</span>')
        ->toContain('class="ws-last-dot hidden" aria-hidden="true" data-mentor-last-dot>')
        ->not->toContain(__('ai.last_answer'));
});

it('marks the robot with a peach dot and "Last answer · N left today" when there is a previous answer', function () {
    AiMessage::factory()->create([
        'user_id' => $this->learner->id,
        'project_id' => $this->project->id,
        'stage_id' => $this->step->stage_id,
        'response' => 'The h1 tag is the main heading.',
    ]);

    $html = $this->actingAs($this->learner)->get($this->url)->getContent();
    $robot = robotButton($html);
    $label = __('ai.last_answer').' · '.__('ai.left_today', ['count' => 29]);

    expect($robot)->toContain('aria-label="'.e($label).'"')
        ->not->toContain('aria-disabled')
        ->toContain('data-mentor-left>29</span>')
        ->toContain('class="ws-last-dot" aria-hidden="true" data-mentor-last-dot>')
        ->and($html)->toContain('.ws-last-dot { position: absolute; bottom: -.15rem; inset-inline-end: -.15rem; width: .625rem; height: .625rem; border-radius: 999px; background: #F6DBC0; box-shadow: 0 0 0 2px #FCF7F6; }');

    $mentor = file_get_contents(public_path('js/workspace/mentor.js'));
    expect($mentor)->toContain("lastButton.addEventListener('click', () => (PHONE.matches ? menu.toggle() : openLast()));")
        ->toContain("const label = PHONE.matches ? phoneLabel : [hasLast ? labels.lastAnswer : null, state.available ? leftText : labels.off].filter(Boolean).join(' · ') || labels.mentor;");
});

it('names the robot after the assistant state when it is off or has no daily limit', function () {
    AiSettings::update(false, 30);
    $off = robotButton($this->actingAs($this->learner)->get($this->url)->getContent());
    expect($off)->toContain('aria-label="'.e(__('ai.off')).'"');

    AiSettings::update(true, null);
    $unlimited = robotButton($this->actingAs($this->learner)->get($this->url)->getContent());
    expect($unlimited)->toContain('aria-label="'.e(__('ai.label')).'"')
        ->toContain('class="ws-badge hidden"');
});

// ───────────────────────── The bar ─────────────────────────

it('keeps the bar to the chip, robot, Explain, Hint and one plum Check my work', function (string $locale) {
    $html = $this->actingAs($this->learner)->withSession(['locale' => $locale])->get($this->url)->getContent();
    $bar = barHtml($html);

    expect($bar)->toContain('data-ai="explain" aria-disabled="true" title="'.e(__('ai.explain_tooltip', [], $locale)).'"')
        ->toContain('data-ai="hint" title="'.e(__('ai.hint', [], $locale)).'"')
        ->toContain('<span class="ws-ai-text">'.e(__('ai.explain', [], $locale)).'</span>')
        ->toContain('<span data-primary-text>'.e(__('workspace.check_my_work', [], $locale)).'</span>')
        ->and(substr_count($bar, 'ws-btn-primary inline-flex'))->toBe(2) // Check my work, and the Complete button that replaces it at the end
        ->and($bar)->not->toContain('data-ai="explain" class="ws-btn ws-btn-primary')
        ->not->toContain(__('ai.label', [], $locale))
        ->not->toContain('data-mentor-status')
        ->not->toContain('→')
        ->and($html)->not->toContain('Ready to help with your');
})->with(['en', 'ar']);

it('shows status, loading and errors in a toast above the bar that hides after 8 seconds', function () {
    $html = $this->actingAs($this->learner)->get($this->url)->getContent();
    $toast = Str::betweenFirst($html, '<div class="ws-toast hidden" data-mentor-toast>', '</div>');
    $mentor = file_get_contents(public_path('js/workspace/mentor.js'));

    expect($toast)->toContain('data-mentor-toast-spinner')
        ->toContain('data-mentor-status')
        ->toContain('data-mentor-retry>'.e(__('ai.try_again')).'</button>')
        ->toContain('data-mentor-toast-close')
        ->and($html)->toContain('<span class="sr-only" role="status" aria-live="polite" data-mentor-live></span>')
        ->toContain('.ws-toast { position: absolute; z-index: 44; bottom: calc(100% + .5rem); inset-inline-end: .5rem;')
        ->and($mentor)->toContain('const TOAST_MS = 8000;')
        ->toContain('setStatus(labels.thinking, { spinner: true });')
        ->toContain('if (!spinner) {')
        ->toContain('hideToast(); // the card and the toast share the corner above the bar')
        ->toContain('setStatus(labels.error, { alert: true, retry, retryAfter: answer?.retry_after ?? 0 });')
        ->toContain('setStatus(labels.limited, { alert: true });')
        ->toContain('setStatus(labels.throttled, { alert: true, retry, retryAfter: answer.retry_after ?? 3 });')
        ->toContain('setStatus(labels.explainTooltip);')
        // no toast on page load
        ->not->toContain('idleStatus();');
});

it('turns Explain and Hint into icons with tooltips below 700px, keeping their names for screen readers', function () {
    $html = $this->actingAs($this->learner)->get($this->url)->getContent();
    $narrow = Str::betweenFirst($html, '@media (max-width: 699px) {', "\n    }\n");

    expect($narrow)->toContain('.ws-ai-btn { width: 2.75rem; padding: 0; }')
        ->toContain('.ws-ai-text { position: absolute; width: 1px; height: 1px;')
        ->toContain('clip: rect(0, 0, 0, 0)')
        ->not->toContain('display: none')
        ->and($html)->not->toContain('.ws-ai-btn { flex-direction: column;');
});

it('says why when a blocked Explain or Hint is pressed (limit reached or assistant off), also on touch screens', function () {
    $mentor = str_replace("\r\n", "\n", file_get_contents(public_path('js/workspace/mentor.js')));

    expect($mentor)->toContain("function blockedStatus() {\n        setStatus(state.available ? labels.limited : labels.off, { alert: true });")
        ->toContain("if (hintButton.getAttribute('aria-disabled') === 'true') {\n            blockedStatus();")
        ->toContain("if (blocked()) {\n            blockedStatus();\n\n            return;\n        }\n        if (code.trim() === '') {\n            setStatus(labels.explainTooltip);");
});

it('keeps the live regions outside the mentor block, which hides on phones turned sideways', function () {
    $html = $this->actingAs($this->learner)->get($this->url)->getContent();
    $mentorBlock = Str::betweenFirst($html, 'data-mentor>', '</div>');

    expect($mentorBlock)->not->toContain('data-mentor-live')
        ->not->toContain('data-mentor-announce')
        ->and($html)->toContain('<span class="sr-only" aria-live="polite" data-mentor-announce></span>')
        ->and(strpos($html, 'data-mentor-toast>'))->toBeLessThan(strpos($html, 'id="ws-todo"'));
});

it('opens the popover above a visible toast and keeps the chip small on small phones', function () {
    $html = $this->actingAs($this->learner)->get($this->url)->getContent();
    $small = Str::betweenFirst($html, '@media (max-width: 479px) {', "\n    }\n");

    expect($html)->toContain('.ws-toast:not(.hidden) ~ .ws-drawer { bottom: calc(100% + 3.75rem); }')
        ->and($small)->toContain('.ws-chip { flex: 0 0 auto; }')
        ->toContain('.ws-chip .ws-next-line, .ws-chip [data-todo-chevron] { display: none; }');
});

it('shows the to-do list as a stepper: done, the current item in bold, then the rest, joined by a line', function () {
    $html = $this->actingAs($this->learner)->get($this->url)->getContent();
    $main = str_replace("\r\n", "\n", file_get_contents(public_path('js/workspace/main.js')));

    expect($html)->toContain('<ul class="ws-steps mt-2 text-[15px]" data-checks></ul>')
        ->toContain('.ws-step[data-step="done"] .ws-step-dot { background: #502D55; color: #fff; }')
        ->toContain('.ws-step[data-step="current"] .ws-step-dot { border: 2px solid #2B1730;')
        ->toContain('.ws-step:not(:last-child)::before')
        ->toContain('text-xs font-medium uppercase tracking-[0.08em] rtl:tracking-normal text-[#6E5B70]')
        // done/total sits inside the ring
        ->toContain('<span class="relative text-[10px] font-semibold tabular-nums text-[#2B1730]" dir="ltr" data-todo-fraction>0/0</span>')
        ->and($main)->toContain("const step = check.passed ? 'done' : (index === current ? 'current' : 'later');")
        ->toContain('const RING_LENGTH = 65.97;');
});

it('makes the save button plum while changes are not saved', function () {
    $html = $this->actingAs($this->learner)->get($this->url)->getContent();

    expect($html)->toContain('.ws-save[data-save-state="unsaved"], .ws-save[data-save-state="saving"] { background: #502D55; border-color: #502D55; color: #fff; }');
});

it('marks the open file goal line in the lilac and plum of the to-do list, not peach', function () {
    $html = $this->actingAs($this->learner)->get($this->url)->getContent();

    expect($html)->toContain('[data-goal-file][data-current] { background: #F6F0F1; border-inline-start: 2px solid #502D55;')
        ->not->toContain('[data-goal-file][data-current] { background: rgb(246 219 192');
});
