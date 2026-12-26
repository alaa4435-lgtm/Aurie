<?php

namespace App\Http\Controllers\Learner;

use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Models\Stage;
use App\Services\ProjectProgressService;
use App\Support\GuideLessonTexts;
use Illuminate\View\View;

class StageGuideController extends Controller
{
    public function __construct(private ProjectProgressService $progress) {}

    /**
     * Show the guide step of a project part. Locked guides and other learners' projects are refused.
     */
    public function show(Project $project, Stage $stage): View
    {
        abort_unless($stage->isGuide(), 404);

        $progress = $project->stageProgress()
            ->where('stage_id', $stage->id)
            ->firstOrFail();

        $progress->setRelation('stage', $stage);

        $this->authorize('open', $progress);

        $stage->load(['guide', 'resources', 'build.buildSpec']);
        $project->load('template');

        // The guide asks for its stage, and the stage for its template: both are already here
        $stage->guide?->setRelation('stage', $stage);

        if ($stage->template_id === $project->template_id) {
            $stage->setRelation('template', $project->template);
        }

        $parts = $this->progress->roadmapParts($project);
        $part = $parts->first(fn (array $part) => $part['guide']?->is($progress));

        return view('learner.stage-guide.show', [
            'project' => $project,
            'stage' => $stage,
            // The admin's text edits replace the seeder's text, in memory only
            'guide' => $stage->guide ? GuideLessonTexts::applyTo($stage->guide) : null,
            'progress' => $progress,
            'part' => $part,
            'parts' => $parts,
            'partCount' => $parts->where('is_intro', false)->count(),
            'requiredTries' => $this->progress->requiredTries($progress),
            'missingTries' => $this->progress->missingTries($progress),
        ]);
    }
}
