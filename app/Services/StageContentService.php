<?php

namespace App\Services;

use App\ActivityAction;
use App\Models\GuideTextOverride;
use App\Models\Stage;
use App\Models\StageGuide;
use App\Models\StageResource;
use App\Models\User;
use App\Support\GuideLessonTexts;
use Illuminate\Support\Facades\DB;

/**
 * Saves the whole stage editor (admin content page) at once: the guide's text, its lesson texts and its resources.
 * Only what really changed is written to the activity log.
 */
class StageContentService
{
    public function __construct(private ActivityLogService $activity) {}

    /**
     * @param  array<string, mixed>  $guide
     * @param  list<array{id?: int|string|null, title_en: string, title_ar: string, url: string, type: string}>|null  $resources  in their new order; null leaves them as they are
     * @param  list<int>  $deletedIds
     * @param  array<string, array<string, array<string, array<string, string>>>>|null  $lessonTexts  lesson key => block key => field => locale => text
     */
    public function save(Stage $stage, array $guide, ?array $resources, array $deletedIds, User $admin, ?array $lessonTexts = null): void
    {
        DB::transaction(function () use ($stage, $guide, $resources, $deletedIds, $admin, $lessonTexts): void {
            $isGuideChanged = $this->saveGuide($stage, $guide);
            $areTextsChanged = $lessonTexts !== null && $stage->guide()->first() !== null
                && $this->saveLessonTexts($stage->guide()->first(), $lessonTexts, $admin);

            if ($isGuideChanged || $areTextsChanged) {
                $this->activity->log(ActivityAction::GuideUpdated, $admin, $stage->title);
            }

            $this->deleteResources($stage, $deletedIds, $admin);

            if ($resources !== null) {
                $this->saveResources($stage, $resources, $admin);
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
