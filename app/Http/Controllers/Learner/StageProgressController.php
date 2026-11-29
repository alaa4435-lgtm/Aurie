<?php

namespace App\Http\Controllers\Learner;

use App\Http\Controllers\Controller;
use App\Http\Requests\RecordLessonTryRequest;
use App\Models\StageProgress;
use App\Services\ProjectProgressService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;

class StageProgressController extends Controller
{
    public function __construct(private ProjectProgressService $progress) {}

    /**
     * Mark a guide or build step completed; the service unlocks the next step.
     * A guide step with untried challenges is sent back to the first one.
     */
    public function complete(StageProgress $stageProgress): RedirectResponse
    {
        $this->authorize('complete', $stageProgress);

        $stage = $stageProgress->stage;
        $missing = $this->progress->missingTries($stageProgress);

        if ($missing !== []) {
            return redirect()
                ->to(route('stage-guide.show', [$stageProgress->project_id, $stage]).'#lesson-'.($missing[0] + 1))
                ->with('guide-error', __('stages.guide_page.gate_missing', ['number' => $missing[0] + 1]));
        }

        $this->progress->completeStage($stageProgress);

        // The guide page is where the workspace button lives
        if ($stage->isGuide()) {
            return redirect()->route('stage-guide.show', [$stageProgress->project_id, $stage]);
        }

        return redirect()->route('projects.show', $stageProgress->project_id);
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
}
