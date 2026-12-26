<?php

namespace App\Http\Controllers\Learner;

use App\ActivityAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreProjectRequest;
use App\Http\Requests\UpdateProjectRequest;
use App\Http\Resources\ProjectResource;
use App\Models\Project;
use App\Models\Template;
use App\Services\ActivityLogService;
use App\Services\DeletedStatsService;
use App\Services\ProjectGeneratorService;
use App\Services\ProjectProgressService;
use App\Support\SiteLanguage;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ProjectController extends Controller
{
    public function __construct(
        private ProjectGeneratorService $generator,
        private ActivityLogService $activityLog,
        private ProjectProgressService $progress,
    ) {}

    /**
     * قائمة مشاريع المتعلم.
     */
    public function index(Request $request)
    {
        $projects = $request->user()
            ->projects()
            ->with('template')
            ->withCount([
                // Counted in parts (guide + build), so only the template's build steps count.
                'stageProgress' => fn ($query) => $query->countsAsPart(),
                'stageProgress as completed_stages_count' => fn ($query) => $query->countsAsPart()->where('status', 'completed'),
            ])
            ->latest()
            ->get();

        return view('learner.projects.index', compact('projects'));
    }

    /**
     * صفحة اختيار القالب.
     */
    public function create()
    {
        // One stage = a guide + build pair, so only build steps are counted.
        $templates = Template::active()
            ->withCount(['stages' => fn ($query) => $query->builds()])
            ->get();

        return view('learner.projects.create', compact('templates'));
    }

    /**
     * إنشاء مشروع جديد.
     * البيانات تم التحقق منها في StoreProjectRequest.
     */
    public function store(StoreProjectRequest $request)
    {
        $template = Template::findOrFail($request->validated('template_id'));

        $project = $this->generator->generate(
            $request->user(),
            $template,
            $request->validated('title'),
            $request->validated('site_language') ?? SiteLanguage::ENGLISH,
        );

        // إذا الطلب JSON (مثلاً من AJAX) نرجع Resource
        if ($request->expectsJson()) {
            return (new ProjectResource($project->load(['template', 'stageProgress.stage'])))
                ->response()
                ->setStatusCode(201);
        }

        return redirect()
            ->route('projects.show', $project);
    }

    /**
     * Rename a project (inline pencil editor). Authorization lives in UpdateProjectRequest.
     * Returns to the page the learner was on; JSON callers get the project resource.
     */
    public function update(UpdateProjectRequest $request, Project $project)
    {
        $project->update(['title' => $request->validated('title')]);

        if ($request->expectsJson()) {
            return new ProjectResource($project->load('template'));
        }

        return redirect()->back();
    }

    /**
     * عرض مشروع واحد مع مراحله.
     * Route Model Binding يجلب المشروع، وPolicy تتأكد أنه ملك المتعلم.
     */
    public function show(Request $request, Project $project)
    {
        $this->authorize('view', $project);

        $project->load('template');

        $parts = $this->progress->roadmapParts($project);

        // Guide content (reading time) for the guide steps, in one query
        EloquentCollection::make($parts->pluck('guide')->filter()->values())->loadMissing('stage.guide');
        // Workspace data of the build steps (a build without one shows "coming soon")
        EloquentCollection::make($parts->pluck('build')->filter()->values())->loadMissing('stage.buildSpec');

        // Certificates of the completed stages, by build stage id (the "Certificate" link)
        $certificates = $request->user()->certificates()
            ->whereIn('stage_id', $parts->pluck('build')->filter()->pluck('stage_id'))
            ->get()
            ->keyBy('stage_id');

        return view('learner.projects.show', compact('project', 'parts', 'certificates'));
    }

    /**
     * حذف مشروع.
     */
    public function destroy(Request $request, Project $project)
    {
        $this->authorize('delete', $project);

        $title = $project->title;
        DB::transaction(function () use ($project): void {
            app(DeletedStatsService::class)->rememberProject($project);
            $project->delete();
        });

        $this->activityLog->log(
            ActivityAction::ProjectDeleted,
            $request->user(),
            $title
        );

        return redirect()
            ->route('projects.index');
    }
}
