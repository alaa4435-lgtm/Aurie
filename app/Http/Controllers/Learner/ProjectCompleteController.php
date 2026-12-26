<?php

namespace App\Http\Controllers\Learner;

use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Services\SiteAssembler;
use App\Services\SitePublisher;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ProjectCompleteController extends Controller
{
    /**
     * "Your website is ready": shown after the last stage, with a drawing of a website (never the learner's code).
     * A project that still has stages to do goes back to its roadmap.
     */
    public function __invoke(Project $project, SiteAssembler $assembler, SitePublisher $publisher): View|RedirectResponse
    {
        $this->authorize('view', $project);

        if (! $project->hasEveryStageCompleted()) {
            return redirect()->route('projects.show', $project);
        }

        $project->load(['template', 'deployment']);

        return view('learner.projects.complete', [
            'project' => $project,
            // draft (not published), live, or stale (published, then changed: visitors see the older version)
            'siteState' => match (true) {
                ! $project->deployment?->isPublished() => 'draft',
                $publisher->hasUnpublishedChanges($project) => 'stale',
                default => 'live',
            },
            // Where the website is, or will be once it is published
            'siteUrl' => route('site.show', $publisher->slugFor($project)),
            'stagesCount' => $project->stageProgress()->countsAsPart()->count(),
            'linesCount' => $assembler->parts($project)
                // u: without it \R also takes byte 0x85, which is inside Arabic letters (م = D9 85)
                ->flatMap(fn (array $code): array => preg_split('/\R/u', implode("\n", $code)) ?: explode("\n", implode("\n", $code)))
                ->filter(fn (string $line): bool => trim($line) !== '')
                ->count(),
        ]);
    }
}
