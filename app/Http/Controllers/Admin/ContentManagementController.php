<?php

namespace App\Http\Controllers\Admin;

use App\ActivityAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StageResourceRequest;
use App\Http\Requests\Admin\UpdateStageGuideRequest;
use App\Models\Stage;
use App\Models\StageResource;
use App\Services\ActivityLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Stage guides and their learning resources (Phase 8). Only guide stages have this content.
 */
class ContentManagementController extends Controller
{
    public function __construct(private ActivityLogService $activity) {}

    public function index(): View
    {
        $groups = Stage::query()
            ->guides()
            ->with(['template:id,name,slug', 'guide:id,stage_id,estimated_minutes'])
            ->withCount('resources')
            ->inRoadmapOrder()
            ->get()
            ->groupBy(fn (Stage $stage): int => $stage->template_id ?? 0)
            ->sortKeys();

        return view('admin.content.index', compact('groups'));
    }

    public function edit(Stage $stage): View
    {
        abort_unless($stage->isGuide(), 404);

        $stage->load(['template:id,name,slug', 'guide', 'resources' => fn ($query) => $query->orderBy('sort_order')->orderBy('id')]);

        return view('admin.content.edit', compact('stage'));
    }

    /**
     * Saves the guide's text; creates the guide when the stage has none yet.
     */
    public function updateGuide(UpdateStageGuideRequest $request, Stage $stage): RedirectResponse
    {
        abort_unless($stage->isGuide(), 404);

        $stage->guide()->updateOrCreate([], $request->validated());
        $this->activity->log(ActivityAction::GuideUpdated, $request->user(), $stage->title);

        return to_route('admin.content.edit', $stage)->with('status', __('admin.content.guide_saved'));
    }

    public function storeResource(StageResourceRequest $request, Stage $stage): RedirectResponse
    {
        abort_unless($stage->isGuide(), 404);

        $resource = $stage->resources()->create($this->resourceData($request));
        $this->activity->log(ActivityAction::ResourceAdded, $request->user(), $stage->title.' · '.$resource->title_en);

        return to_route('admin.content.edit', $stage)->with('status', __('admin.content.resource_added'));
    }

    public function updateResource(StageResourceRequest $request, Stage $stage, StageResource $resource): RedirectResponse
    {
        $resource->update($this->resourceData($request));
        $this->activity->log(ActivityAction::ResourceUpdated, $request->user(), $stage->title.' · '.$resource->title_en);

        return to_route('admin.content.edit', $stage)->with('status', __('admin.content.resource_saved'));
    }

    public function destroyResource(Request $request, Stage $stage, StageResource $resource): RedirectResponse
    {
        $resource->delete();
        $this->activity->log(ActivityAction::ResourceDeleted, $request->user(), $stage->title.' · '.$resource->title_en);

        return to_route('admin.content.edit', $stage)->with('status', __('admin.content.resource_deleted'));
    }

    /**
     * @return array{title_en: string, title_ar: string, url: string, type: string, sort_order: int}
     */
    private function resourceData(StageResourceRequest $request): array
    {
        return [...$request->validated(), 'sort_order' => (int) ($request->validated('sort_order') ?? 0)];
    }
}
