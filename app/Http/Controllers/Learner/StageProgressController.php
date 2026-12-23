<?php

namespace App\Http\Controllers\Learner;

use App\Http\Controllers\Controller;
use App\Http\Requests\RecordLessonTryRequest;
use App\Http\Requests\SaveStageCodeRequest;
use App\Http\Requests\VerifyStageCodeRequest;
use App\Models\StageBuild;
use App\Models\StageProgress;
use App\Services\ProjectProgressService;
use App\Services\StageBuildVerifier;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;

class StageProgressController extends Controller
{
    public function __construct(private ProjectProgressService $progress) {}

    /**
     * Mark a guide or build step completed; the service unlocks the next step.
     * A guide step with untried challenges is sent back to the first one.
     * A finished guide opens its workspace; a finished build returns to the roadmap,
     * which shows the "Stage complete" dialog with its certificate (`stage-completed` flash).
     * The last build opens "Your website is ready" instead, with the same dialog (no "Next stage").
     * A build step is checked on its SAVED code only — nothing from this request is used.
     */
    public function complete(StageProgress $stageProgress): RedirectResponse
    {
        $this->authorize('complete', $stageProgress);

        $stage = $stageProgress->stage;

        if ($stage->isGuide()) {
            return $this->completeGuide($stageProgress);
        }

        $workspaceUrl = route('workspace.show', [$stageProgress->project_id, $stage]);

        try {
            $next = $this->progress->completeStage($stageProgress);
        } catch (ValidationException $exception) {
            return redirect()->to($workspaceUrl)->withErrors($exception->errors());
        }

        if ($next === null) {
            return redirect()
                ->route('projects.complete', $stageProgress->project_id)
                ->with('stage-completed', $stageProgress->id);
        }

        return redirect()
            ->route('projects.show', $stageProgress->project_id)
            ->with('roadmap-status', __('workspace.completed_flash'))
            ->with('stage-completed', $stageProgress->id);
    }

    /**
     * Autosave the workspace code.
     */
    public function saveCode(SaveStageCodeRequest $request, StageProgress $stageProgress): JsonResponse
    {
        $this->ensureWorkspace($stageProgress);

        $stageProgress->update([
            'html_code' => $request->input('html'),
            'css_code' => $request->input('css'),
            'js_code' => $request->input('js'),
        ]);

        return response()->json(['saved_at' => $stageProgress->updated_at->toIso8601String()]);
    }

    /**
     * Check the code sent by the editor, for live feedback. Nothing is saved.
     */
    public function verify(VerifyStageCodeRequest $request, StageProgress $stageProgress, StageBuildVerifier $verifier): JsonResponse
    {
        $build = $this->ensureWorkspace($stageProgress);

        return response()->json($verifier->verify($build, [
            'html' => (string) $request->input('html'),
            'css' => (string) $request->input('css'),
            'js' => (string) $request->input('js'),
        ]));
    }

    /**
     * Record that the learner ran a lesson's "Try it yourself" challenge.
     */
    public function recordTry(RecordLessonTryRequest $request, StageProgress $stageProgress): JsonResponse
    {
        $progress = $this->progress->recordTry($stageProgress, $request->integer('lesson'));

        return response()->json([
            'tried' => $progress->triedLessons(),
            'missing' => $this->progress->missingTries($progress),
        ]);
    }

    private function completeGuide(StageProgress $stageProgress): RedirectResponse
    {
        $stage = $stageProgress->stage;
        $guideUrl = route('stage-guide.show', [$stageProgress->project_id, $stage]);
        $missing = $this->progress->missingTries($stageProgress);

        if ($missing !== []) {
            return redirect()
                ->to($guideUrl.'#lesson-'.($missing[0] + 1))
                ->with('guide-error', __('stages.guide_page.gate_missing', ['number' => $missing[0] + 1]));
        }

        // Fail closed: a guide whose build step has no workspace yet is not completed
        $buildStage = $stage->build;

        if ($buildStage === null || $buildStage->buildSpec === null) {
            return redirect()->to($guideUrl.'#workspace')
                ->with('guide-error', __('stages.guide_page.workspace_soon'));
        }

        $this->progress->completeStage($stageProgress);

        return redirect()->route('workspace.show', [$stageProgress->project_id, $buildStage]);
    }

    /**
     * The step's workspace; a step without one (a guide, or a build not set up yet) has nothing to save.
     */
    private function ensureWorkspace(StageProgress $stageProgress): StageBuild
    {
        $build = $stageProgress->stage->isBuild() ? $stageProgress->stage->buildSpec : null;

        abort_if($build === null, 404);

        return $build;
    }
}
