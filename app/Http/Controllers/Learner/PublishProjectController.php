<?php

namespace App\Http\Controllers\Learner;

use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Models\Stage;
use App\Services\SitePublisher;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Lang;

/**
 * The ready page sends these requests in the background and gets JSON, so it never reloads.
 * Without JavaScript the same forms get a redirect back to the page.
 */
class PublishProjectController extends Controller
{
    /**
     * "Deploy Project" and "Update my website". The saved code is checked here; nothing from the request is used.
     */
    public function store(Request $request, Project $project, SitePublisher $publisher): JsonResponse|RedirectResponse
    {
        $this->authorize('update', $project);

        if (! $project->hasEveryStageCompleted()) {
            $roadmap = route('projects.show', $project);

            return $request->expectsJson() ? response()->json(['redirect' => $roadmap], 409) : redirect($roadmap);
        }

        if ($part = $publisher->partToFix($project)) {
            $fix = $this->fixMessage($project, $part->stage);

            return $request->expectsJson()
                ? response()->json(['fix' => $fix], 422)
                : redirect()->route('projects.complete', $project)->with('publish-fix', $fix);
        }

        $deployment = $publisher->publish($project);

        return $request->expectsJson()
            ? response()->json(['live' => true, 'url' => $deployment->url()])
            : redirect()->route('projects.complete', $project)->with('published', true);
    }

    /**
     * "Stop sharing".
     */
    public function destroy(Request $request, Project $project, SitePublisher $publisher): JsonResponse|RedirectResponse
    {
        $this->authorize('update', $project);

        $publisher->unpublish($project);

        return $request->expectsJson()
            ? response()->json(['live' => false, 'url' => route('site.show', $publisher->slugFor($project))])
            : redirect()->route('projects.complete', $project);
    }

    /**
     * @return array{message: string, url: string}
     */
    private function fixMessage(Project $project, Stage $stage): array
    {
        $titleKey = 'catalog.stages.'.$stage->partSlug();

        return [
            'message' => __('project.complete.fix_stage', ['stage' => Lang::has($titleKey) ? __($titleKey) : $stage->title]),
            'url' => route('workspace.show', [$project, $stage]),
        ];
    }
}
