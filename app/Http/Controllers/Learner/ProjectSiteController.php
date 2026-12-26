<?php

namespace App\Http\Controllers\Learner;

use App\Http\Controllers\Controller;
use App\Http\Controllers\SiteController;
use App\Models\Project;
use App\Services\SiteAssembler;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;

class ProjectSiteController extends Controller
{
    /**
     * "View full screen": the finished website as it is saved now, for its owner only.
     */
    public function __invoke(Project $project, SiteAssembler $assembler): Response|RedirectResponse
    {
        $this->authorize('view', $project);

        if (! $project->hasEveryStageCompleted()) {
            return redirect()->route('projects.show', $project);
        }

        return response($assembler->withPracticeForms($assembler->withLogoFont($assembler->site($project))), 200, SiteController::HEADERS);
    }
}
