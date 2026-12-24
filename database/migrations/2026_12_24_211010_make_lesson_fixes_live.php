<?php

use App\Models\GuideLessonPreview;
use App\Models\GuideLessonStructure;
use App\Models\GuideTextOverride;
use App\Support\GuideLessonSteps;
use App\Support\GuideLessonTexts;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Makes lesson changes live on a database that already has the lessons (the database is the single source of
 * truth; the seeders fill fresh installs only and refuse to run again).
 *
 * The changes are in database/migrations/data/lesson-updates/*.json, applied in FILES order. Each names a
 * workspace column (stage_builds), a guide column (stage_guides) or one value inside a guide lesson, the
 * fingerprints of its earlier seeder values and its new value. A value is updated only while it still holds
 * an earlier value; one the admin changed (in the row, a text override, the lesson's own steps or its
 * preview HTML) is kept and listed. Running it again changes nothing. A text override that already says the
 * new text (written by an earlier migration) is removed once the lesson itself says it.
 */
return new class extends Migration
{
    /** In the order they were made: a later file starts from the values an earlier one writes. */
    private const FILES = ['fix-lesson-blockers', 'improve-lesson-checks'];

    /** @var list<string> */
    private array $skipped = [];

    public function up(): void
    {
        $guides = [];
        $original = [];

        foreach ($this->targets() as $target) {
            $stageId = $this->stageId($target['stage']);

            if ($stageId === null) {
                continue; // a fresh install: the seeders write the new values
            }

            if (isset($target['lesson'])) {
                $guides[$stageId] ??= json_decode((string) DB::table('stage_guides')->where('stage_id', $stageId)->value('lessons'), true);
                $original[$stageId] ??= $guides[$stageId];

                if (is_array($guides[$stageId])) {
                    $guides[$stageId] = $this->updateLesson($stageId, $guides[$stageId], $target);
                }

                continue;
            }

            $this->updateColumn($stageId, $target);
        }

        foreach ($guides as $stageId => $lessons) {
            if (is_array($lessons) && $lessons !== $original[$stageId]) {
                DB::table('stage_guides')->where('stage_id', $stageId)->update(['lessons' => json_encode($lessons), 'updated_at' => now()]);
            }
        }

        foreach ($this->skipped as $line) {
            Log::warning('Lesson update skipped: '.$line);
            echo "  Kept (changed by the admin): {$line}".PHP_EOL;
        }
    }

    /**
     * The new values are data: the earlier values are only kept as fingerprints, so this cannot be undone here.
     */
    public function down(): void {}

    /**
     * Every changed value once: the new value of the last file, and the fingerprints of every value it may still hold.
     *
     * @return list<array{table: string, stage: string, column?: string, lesson?: string, path?: string, accepted: list<string>, new: mixed}>
     */
    private function targets(): array
    {
        $targets = [];

        foreach (self::FILES as $file) {
            $entries = json_decode((string) file_get_contents(database_path("migrations/data/lesson-updates/{$file}.json")), true);

            foreach ($entries as $entry) {
                $id = implode('|', [$entry['table'], $entry['stage'], $entry['column'] ?? '', $entry['lesson'] ?? '', $entry['path'] ?? '']);
                $earlier = $targets[$id] ?? null;

                $targets[$id] = [
                    ...$entry,
                    // An earlier file's new value is now an earlier value too
                    'accepted' => [...($earlier['accepted'] ?? []), ...($earlier ? [$this->fingerprint($earlier['new'])] : []), ...$entry['old']],
                ];
            }
        }

        return array_values($targets);
    }

    /**
     * @param  array{table: string, stage: string, column: string, accepted: list<string>, new: mixed}  $target
     */
    private function updateColumn(int $stageId, array $target): void
    {
        $row = DB::table($target['table'])->where('stage_id', $stageId)->first();

        if ($row === null) {
            return;
        }

        $stored = $row->{$target['column']};
        $current = is_array($target['new']) ? json_decode((string) $stored, true) : $stored;

        if ($this->fingerprint($current) === $this->fingerprint($target['new'])) {
            return;
        }

        if (! in_array($this->fingerprint($current), $target['accepted'], true)) {
            $this->skipped[] = "{$target['stage']} {$target['column']}";

            return;
        }

        DB::table($target['table'])->where('stage_id', $stageId)->update([
            $target['column'] => is_array($target['new']) ? json_encode($target['new']) : $target['new'],
            'updated_at' => now(),
        ]);
    }

    /**
     * @param  list<array<string, mixed>>  $lessons
     * @param  array{stage: string, lesson: string, path: string, accepted: list<string>, new: mixed}  $target
     * @return list<array<string, mixed>>
     */
    private function updateLesson(int $stageId, array $lessons, array $target): array
    {
        $index = collect($lessons)->search(fn (mixed $lesson): bool => is_array($lesson) && GuideLessonTexts::key($lesson) === $target['lesson']);

        if ($index === false) {
            $this->skipped[] = "{$target['stage']} lesson {$target['lesson']} (not found)";

            return $lessons;
        }

        $lesson = $lessons[$index];
        $current = data_get($lesson, $target['path']);
        $isDone = $this->fingerprint($current) === $this->fingerprint($target['new']);
        $text = $this->textOf($lesson, $target['path']);
        $override = $text === null ? null : GuideTextOverride::query()
            ->where(['stage_id' => $stageId, 'lesson_key' => $target['lesson'], 'block_key' => $text[0], 'field' => $text[1], 'locale' => $text[2]])
            ->first();
        $isOverrideTheNewText = $override !== null && is_string($target['new'])
            && GuideLessonTexts::normalize($override->text) === GuideLessonTexts::normalize($target['new']);

        if (! $isDone) {
            if (! in_array($this->fingerprint($current), $target['accepted'], true) || ($override !== null && ! $isOverrideTheNewText) || $this->isAdminCode($stageId, $target)) {
                $this->skipped[] = "{$target['stage']} lesson {$target['lesson']} {$target['path']}";

                return $lessons;
            }

            data_set($lesson, $target['path'], $target['new']);
            $lessons[$index] = $lesson;
        }

        // The lesson says the text itself now: the override an earlier migration wrote is no longer needed
        if ($isOverrideTheNewText) {
            $override->delete();
        }

        return $lessons;
    }

    /**
     * The block, field and locale of a lesson value the admin edits as a text override, or null for code and the rest.
     *
     * @param  array<string, mixed>  $lesson
     * @return array{0: string, 1: string, 2: string}|null
     */
    private function textOf(array $lesson, string $path): ?array
    {
        return match (true) {
            (bool) preg_match('/^(title|intro|try|logic)_(en|ar)$/', $path, $match) => ['lesson', $match[1], $match[2]],
            (bool) preg_match('/^steps\.(\d+)\.text_(en|ar)$/', $path, $match) => [GuideLessonSteps::key($lesson['steps'][(int) $match[1]], (int) $match[1]), 'text', $match[2]],
            (bool) preg_match('/^explain_(en|ar)\.(\d+)\.text$/', $path, $match) => ['note-'.((int) $match[2] + 1), 'text', $match[1]],
            default => null,
        };
    }

    /**
     * True when the admin gave this lesson their own preview HTML (for preview_html) or their own code and steps (for the rest).
     *
     * @param  array{lesson: string, path: string}  $target
     */
    private function isAdminCode(int $stageId, array $target): bool
    {
        if (preg_match('/^(title|intro|try|logic)_|\.text_(en|ar)$|\.text$/', $target['path'])) {
            return false;
        }

        $table = $target['path'] === 'preview_html' ? GuideLessonPreview::class : GuideLessonStructure::class;

        return $table::query()->where(['stage_id' => $stageId, 'lesson_key' => $target['lesson']])->exists();
    }

    /**
     * "portfolio/footer-build" or "shared/intro-web-dev-build" to the stage's id; null when there is no such stage yet.
     */
    private function stageId(string $stage): ?int
    {
        [$template, $slug] = explode('/', $stage, 2);

        $id = DB::table('stages')
            ->where('stages.slug', $slug)
            ->when(
                $template === 'shared',
                fn ($query) => $query->whereNull('stages.template_id'),
                fn ($query) => $query->join('templates', 'templates.id', '=', 'stages.template_id')->where('templates.slug', $template),
            )
            ->value('stages.id');

        return $id === null ? null : (int) $id;
    }

    /**
     * The same fingerprint as the data files: JSON with keys sorted and Windows line endings made plain.
     */
    private function fingerprint(mixed $value): string
    {
        return sha1(json_encode($this->canonical($value), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }

    private function canonical(mixed $value): mixed
    {
        if (is_string($value)) {
            return str_replace("\r\n", "\n", $value);
        }

        if (! is_array($value)) {
            return $value;
        }

        if (! array_is_list($value)) {
            ksort($value);
        }

        return array_map($this->canonical(...), $value);
    }
};
