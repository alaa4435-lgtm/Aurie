<?php

namespace App\Services;

use App\ActivityAction;
use App\Exceptions\StageChangedMeanwhile;
use App\Models\GuideLessonPreview;
use App\Models\GuideLessonStructure;
use App\Models\GuideTextOverride;
use App\Models\Stage;
use App\Models\StageGuide;
use App\Models\StageResource;
use App\Models\User;
use App\Support\GuideGateTexts;
use App\Support\GuideLessonPlan;
use App\Support\GuideLessonSteps;
use App\Support\GuideLessonTexts;
use App\Support\LessonUpdater;
use App\Support\StageEditorVersion;
use App\Support\StageNames;
use Database\Seeders\StageGuideSeeder;
use Illuminate\Support\Facades\DB;

/**
 * Saves the whole stage editor (admin content page) at once: the guide's text, its lessons' steps and texts, and its resources.
 * Only what really changed is written to the activity log.
 */
class StageContentService
{
    public function __construct(private ActivityLogService $activity, private WorkspaceContentService $workspace) {}

    /**
     * @param  array<string, mixed>  $guide
     * @param  list<array{id?: int|string|null, title_en: string, title_ar: string, url: string, type: string}>|null  $resources  in their new order; null leaves them as they are
     * @param  list<int>  $deletedIds
     * @param  array<string, array<string, array<string, array<string, string>>>>|null  $lessonTexts  lesson key => block key => field => locale => text
     * @param  array<string, array{steps: list<string>, lines: list<array{0: string, 1: string}>}|null>  $lessonSteps  lesson key => its structure, or null for the seeder's own
     * @param  array<string, string|null>  $lessonCodes  lesson key => its full code written by hand, or null to build it from the steps
     * @param  array<string, string>  $lessonPreviews  lesson key => the preview HTML its CSS or JavaScript runs in
     * @param  array<string, mixed>|null  $workspace  the texts and starter code of the paired build step (WorkspaceContentService)
     * @param  bool  $restoreResources  put the original resources back; the sent rows are then ignored
     * @param  array{state: array<string, mixed>, added: array<string, array<string, mixed>>}|null  $lessonPlan  which lessons, in which order, and the admin's own ones (GuideLessonPlan)
     * @param  array{title: array<string, string>, checklist: list<array<string, string>>}|null  $gateTexts  the last screen of the guide (GuideGateTexts)
     * @param  array<string, string|null>|null  $stageNames  locale => name; empty = the original (StageNames)
     * @param  string|null  $loadedVersion  StageEditorVersion of the page the admin edited; null = not compared
     *
     * @throws StageChangedMeanwhile when someone else saved in between and this save would change something
     */
    public function save(Stage $stage, array $guide, ?array $resources, array $deletedIds, User $admin, ?array $lessonTexts = null, array $lessonSteps = [], array $lessonCodes = [], array $lessonPreviews = [], ?array $workspace = null, bool $restoreResources = false, ?string $loadedVersion = null, ?array $lessonPlan = null, ?array $gateTexts = null, ?array $stageNames = null): void
    {
        DB::transaction(function () use ($stageNames, $gateTexts, $lessonPlan, $stage, $guide, $resources, $deletedIds, $admin, $lessonTexts, $lessonSteps, $lessonCodes, $lessonPreviews, $workspace, $restoreResources, $loadedVersion): void {
            // One save of a stage at a time: the second one waits here, then compares with what the first one wrote
            Stage::query()->whereKey($stage->id)->lockForUpdate()->first();
            $current = StageEditorVersion::of($stage);

            $isGuideChanged = $this->saveGuide($stage, $guide);
            $savedGuide = $stage->guide()->firstOrFail();
            $areStepsChanged = $this->saveLessonSteps($savedGuide, $lessonSteps, $lessonCodes, $lessonTexts ?? [], $admin);
            $areTextsChanged = $lessonTexts !== null && $this->saveLessonTexts($savedGuide, $lessonTexts, $admin);
            $arePreviewsChanged = $this->saveLessonPreviews($savedGuide, $lessonPreviews, $admin);

            $isPlanChanged = $lessonPlan !== null && $this->saveLessonPlan($savedGuide, $lessonPlan);
            $isGateChanged = $gateTexts !== null && $this->saveGateTexts($savedGuide, $gateTexts);
            $isNameChanged = $stageNames !== null && StageNames::save($stage, $stageNames);

            if ($isGuideChanged || $areStepsChanged || $areTextsChanged || $arePreviewsChanged || $isPlanChanged || $isGateChanged || $isNameChanged) {
                $this->activity->log(ActivityAction::GuideUpdated, $admin, $stage->title);
            }

            if ($workspace !== null && $stage->build?->buildSpec !== null) {
                $this->workspace->save($stage->build->buildSpec, $workspace, $admin);
            }

            if ($restoreResources && ($original = StageGuideSeeder::original($stage)) !== null) {
                $this->restoreResources($stage, $original['resources'], $admin);
            } else {
                $this->deleteResources($stage, $deletedIds, $admin);

                if ($resources !== null) {
                    $this->saveResources($stage, $resources, $admin);
                }
            }

            // The same save sent twice (a double click) changes nothing the second time: no conflict
            if ($loadedVersion !== null && $loadedVersion !== $current && StageEditorVersion::of($stage) !== $current) {
                throw new StageChangedMeanwhile;
            }
        });
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function saveGuide(Stage $stage, array $attributes): bool
    {
        $guide = $stage->guide()->firstOrNew()->fill($attributes);

        if (! $guide->isDirty()) {
            return false;
        }

        return $guide->save();
    }

    /**
     * Which lessons the guide shows, their order, and the admin's own lessons. The seeder's lessons stay as they are.
     *
     * @param  array{state: array<string, mixed>, added: array<string, array<string, mixed>>}  $sent
     */
    private function saveLessonPlan(StageGuide $guide, array $sent): bool
    {
        $plan = GuideLessonPlan::store($guide->lessons ?? [], $sent['state'], $sent['added'], $guide->lesson_plan);

        // The database may give the keys of the saved JSON back in another order
        if (LessonUpdater::fingerprint($plan) === LessonUpdater::fingerprint($guide->lesson_plan)) {
            return false;
        }

        return $guide->update(['lesson_plan' => $plan]);
    }

    /**
     * The title and checklist of the guide's last screen, where they differ from the originals in the language files.
     *
     * @param  array{title: array<string, string>, checklist: list<array<string, string>>}  $sent
     */
    private function saveGateTexts(StageGuide $guide, array $sent): bool
    {
        $texts = GuideGateTexts::store($guide, $sent);

        if (LessonUpdater::fingerprint($texts) === LessonUpdater::fingerprint($guide->gate_texts)) {
            return false;
        }

        return $guide->update(['gate_texts' => $texts]);
    }

    /**
     * Writes only the lessons whose code, steps or full code changed. Steps equal to the seeder's without a full code
     * written by hand remove the row, and so does "Restore original steps" (null);
     * the texts of added steps are kept with the steps, those of the seeder's steps stay text overrides.
     *
     * @param  array<string, array{steps: list<string>, lines: list<array{0: string, 1: string}>}|null>  $sent
     * @param  array<string, string|null>  $codes
     * @param  array<string, array<string, array<string, array<string, string>>>>  $texts
     */
    private function saveLessonSteps(StageGuide $guide, array $sent, array $codes, array $texts, User $admin): bool
    {
        $rows = GuideLessonStructure::query()->where('stage_id', $guide->stage_id)->get()->keyBy('lesson_key');
        $isChanged = false;

        foreach ($guide->lessons ?? [] as $lesson) {
            $lessonKey = GuideLessonTexts::key($lesson);
            $row = $rows->get($lessonKey);

            $isSent = array_key_exists($lessonKey, $sent);

            if ((! $isSent && ! array_key_exists($lessonKey, $codes)) || ($lesson['steps'] ?? []) === []) {
                continue;
            }

            $structure = $isSent ? $sent[$lessonKey] : ($row?->structure() ?? GuideLessonSteps::structure($lesson));
            $manualCode = array_key_exists($lessonKey, $codes) ? $codes[$lessonKey] : $row?->manual_code;

            if ($structure === null || ($structure === GuideLessonSteps::structure($lesson) && $manualCode === null)) {
                $isChanged = $row?->delete() || $isChanged;

                continue;
            }

            $original = GuideLessonSteps::byKey($lesson);
            $steps = array_map(function (string $key) use ($original, $row, $structure, $texts, $lesson, $lessonKey): array {
                $known = $original[$key] ?? $row?->details()[$key] ?? [];
                $text = fn (string $locale): string => GuideLessonSteps::isAdded($key)
                    ? GuideLessonTexts::normalize($texts[$lessonKey][$key]['text'][$locale] ?? $known['text_'.$locale] ?? '')
                    : $known['text_'.$locale] ?? '';

                $step = [
                    'key' => $key,
                    'text_en' => $text('en'),
                    'text_ar' => $text('ar'),
                    'mark' => GuideLessonSteps::isAdded($key) ? GuideLessonSteps::markFor($key, $structure, $lesson['language'] ?? 'html') : $known['mark'] ?? null,
                ];
                $title = fn (string $locale): string => GuideLessonTexts::normalize($texts[$lessonKey][$key]['title'][$locale] ?? $known['title_'.$locale] ?? '');

                return GuideLessonSteps::isNote($key) ? [...$step, 'title_en' => $title('en'), 'title_ar' => $title('ar')] : $step;
            }, $structure['steps']);
            $new = (new GuideLessonStructure)->fill(['lines' => $structure['lines'], 'steps' => $steps]);

            if ($row && $row->structure() === $new->structure() && $row->addedTexts() === $new->addedTexts() && $row->manual_code === $manualCode) {
                continue;
            }

            GuideLessonStructure::query()->updateOrCreate(
                ['stage_id' => $guide->stage_id, 'lesson_key' => $lessonKey],
                ['lines' => $structure['lines'], 'steps' => $steps, 'manual_code' => $manualCode, 'updated_by' => $admin->id],
            );
            $isChanged = true;
        }

        return $isChanged;
    }

    /**
     * Writes only the preview HTML that changed. HTML equal to the lesson's own (or empty) removes the row.
     *
     * @param  array<string, string>  $sent
     */
    private function saveLessonPreviews(StageGuide $guide, array $sent, User $admin): bool
    {
        $rows = GuideLessonPreview::query()->where('stage_id', $guide->stage_id)->get()->keyBy('lesson_key');
        $isChanged = false;

        foreach ($guide->lessons ?? [] as $lesson) {
            $lessonKey = GuideLessonTexts::key($lesson);

            if (! array_key_exists($lessonKey, $sent) || ! array_key_exists('preview_html', $lesson)) {
                continue;
            }

            $html = str_replace("\r\n", "\n", $sent[$lessonKey]);
            $row = $rows->get($lessonKey);

            if (trim($html) === '' || $html === str_replace("\r\n", "\n", (string) $lesson['preview_html'])) {
                $isChanged = (bool) $row?->delete() || $isChanged;

                continue;
            }

            if ($row?->preview_html === $html) {
                continue;
            }

            GuideLessonPreview::query()->updateOrCreate(
                ['stage_id' => $guide->stage_id, 'lesson_key' => $lessonKey],
                ['preview_html' => $html, 'updated_by' => $admin->id],
            );
            $isChanged = true;
        }

        return $isChanged;
    }

    /**
     * Writes only the texts that changed. A text equal to the seeder's own removes its override
     * ("Reset to default"); keys the guide does not have are ignored.
     *
     * @param  array<string, array<string, array<string, array<string, string>>>>  $sent
     */
    private function saveLessonTexts(StageGuide $guide, array $sent, User $admin): bool
    {
        $defaults = GuideLessonTexts::defaults($guide);
        $overrides = GuideTextOverride::query()->where('stage_id', $guide->stage_id)->get()
            ->keyBy(fn (GuideTextOverride $override): string => GuideLessonTexts::id($override->lesson_key, $override->block_key, $override->field, $override->locale));
        $isChanged = false;

        foreach ($defaults as $id => $default) {
            [$lessonKey, $block, $field, $locale] = explode('|', $id);
            $text = $sent[$lessonKey][$block][$field][$locale] ?? null;

            if (! is_string($text)) {
                continue;
            }

            $text = GuideLessonTexts::normalize($text);
            $override = $overrides->get($id);

            if ($text === ($override ? $override->text : $default)) {
                continue;
            }

            if ($text === GuideLessonTexts::normalize($default)) {
                $override?->delete();
            } else {
                GuideTextOverride::query()->updateOrCreate(
                    ['stage_id' => $guide->stage_id, 'lesson_key' => $lessonKey, 'block_key' => $block, 'field' => $field, 'locale' => $locale],
                    ['text' => $text, 'updated_by' => $admin->id],
                );
            }

            $isChanged = true;
        }

        return $isChanged;
    }

    /**
     * The seeder's list again: a saved resource with the same link keeps its row, the others are deleted.
     *
     * @param  list<array{title_en: string, title_ar: string, url: string, type: string}>  $original
     */
    private function restoreResources(Stage $stage, array $original, User $admin): void
    {
        $saved = $stage->resources()->orderBy('id')->get();
        $rows = array_map(fn (array $row): array => [...$row, 'id' => $saved->firstWhere('url', $row['url'])?->id], $original);

        $this->deleteResources($stage, array_values(array_diff($saved->modelKeys(), array_column($rows, 'id'))), $admin);
        $this->saveResources($stage, $rows, $admin);
    }

    /**
     * @param  list<int>  $ids
     */
    private function deleteResources(Stage $stage, array $ids, User $admin): void
    {
        foreach ($stage->resources()->whereKey($ids)->get() as $resource) {
            $resource->delete();
            $this->logResource(ActivityAction::ResourceDeleted, $stage, $resource, $admin);
        }
    }

    /**
     * Rows without an id are added. The place in the list becomes the order.
     * A new order alone is logged once, with the stage's title.
     *
     * @param  list<array{id?: int|string|null, title_en: string, title_ar: string, url: string, type: string}>  $rows
     */
    private function saveResources(Stage $stage, array $rows, User $admin): void
    {
        $existing = $stage->resources()->orderBy('id')->get()->keyBy('id');
        $sentIds = array_values(array_filter(array_map(fn (array $row): int => (int) ($row['id'] ?? 0), $rows)));
        $isReordered = $existing->only($sentIds)->modelKeys() !== $sentIds;

        foreach ($rows as $index => $row) {
            $resource = $existing->get((int) ($row['id'] ?? 0)) ?? $stage->resources()->make();
            $resource->fill([
                'title_en' => $row['title_en'],
                'title_ar' => $row['title_ar'],
                'url' => $row['url'],
                'type' => $row['type'],
            ]);

            $action = match (true) {
                ! $resource->exists => ActivityAction::ResourceAdded,
                $resource->isDirty() => ActivityAction::ResourceUpdated,
                default => null,
            };

            $resource->fill(['sort_order' => $index + 1])->save();

            if ($action !== null) {
                $this->logResource($action, $stage, $resource, $admin);
            }
        }

        if ($isReordered) {
            $this->activity->log(ActivityAction::ResourceUpdated, $admin, $stage->title);
        }
    }

    private function logResource(ActivityAction $action, Stage $stage, StageResource $resource, User $admin): void
    {
        $this->activity->log($action, $admin, $stage->title.' · '.$resource->title_en);
    }
}
