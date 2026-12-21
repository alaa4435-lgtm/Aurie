<?php

namespace App\Services;

use App\ActivityAction;
use App\Models\Stage;
use App\Models\StageResource;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Saves the whole stage editor (admin content page) at once: the guide's text and its resources.
 * Only what really changed is written to the activity log.
 */
class StageContentService
{
    public function __construct(private ActivityLogService $activity) {}

    /**
     * @param  array<string, mixed>  $guide
     * @param  list<array{id?: int|string|null, title_en: string, title_ar: string, url: string, type: string}>|null  $resources  in their new order; null leaves them as they are
     * @param  list<int>  $deletedIds
     */
    public function save(Stage $stage, array $guide, ?array $resources, array $deletedIds, User $admin): void
    {
        DB::transaction(function () use ($stage, $guide, $resources, $deletedIds, $admin): void {
            $this->saveGuide($stage, $guide, $admin);
            $this->deleteResources($stage, $deletedIds, $admin);

            if ($resources !== null) {
                $this->saveResources($stage, $resources, $admin);
            }
        });
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function saveGuide(Stage $stage, array $attributes, User $admin): void
    {
        $guide = $stage->guide()->firstOrNew()->fill($attributes);

        if (! $guide->isDirty()) {
            return;
        }

        $guide->save();
        $this->activity->log(ActivityAction::GuideUpdated, $admin, $stage->title);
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
