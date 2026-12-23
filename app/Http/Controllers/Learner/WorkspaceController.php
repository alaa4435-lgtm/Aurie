<?php

namespace App\Http\Controllers\Learner;

use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Models\Stage;
use App\Services\AiAssistantService;
use App\Services\PictureService;
use App\Services\SiteAssembler;
use App\Support\PictureSettings;
use Illuminate\Support\Str;
use Illuminate\View\View;

class WorkspaceController extends Controller
{
    /**
     * The workspace of a build step. The page is the same for every stage; only the stage_builds data differs.
     * Locked steps and other learners' projects are refused; a completed build opens for review and editing.
     */
    public function show(Project $project, Stage $stage, SiteAssembler $assembler, AiAssistantService $assistant, PictureService $pictures): View
    {
        abort_unless($stage->isBuild(), 404);

        $progress = $project->stageProgress()
            ->where('stage_id', $stage->id)
            ->firstOrFail();

        $progress->setRelation('stage', $stage);

        $this->authorize('open', $progress);

        $build = $stage->buildSpec;

        abort_if($build === null, 404);

        $stage->load('pair');
        $project->load('template');

        return view('learner.workspace.show', [
            'project' => $project,
            'stage' => $stage,
            'build' => $build,
            'progress' => $progress,
            'tabs' => $build->visibleTabs(),
            'code' => $build->codeFor($progress),
            'previewPage' => $assembler->previewPage($project, $stage),
            // The AI mentor's start: on or off, requests left, this stage's hints and last answer
            'mentor' => $assistant->state(request()->user(), $progress),
            // "My pictures": the learner's own pictures, the starter pictures and the limits
            'pictures' => [
                // Off for the Navbar, Header and Footer: those parts take no pictures
                'enabled' => PictureSettings::enabled() && ! in_array(Str::beforeLast($stage->slug, '-build'), SiteAssembler::PARTS_WITHOUT_PICTURES, true),
                'own' => $pictures->picturesOf(request()->user())->map->toPanel()->values()->all(),
                'starters' => $pictures->starters(),
                'maxMb' => PictureSettings::maxMb(),
                'maxBytes' => PictureSettings::maxBytes(),
                'maxCount' => PictureSettings::maxCount(),
            ],
        ]);
    }
}
