<?php

namespace App\Http\Controllers\Learner;

use App\Http\Controllers\Controller;
use App\Http\Requests\AiMentorRequest;
use App\Models\StageProgress;
use App\Services\AiAssistantService;
use Illuminate\Http\JsonResponse;

/**
 * The workspace's AI mentor (Phase 6). The learner's own open build step only; the server calls the model.
 * Explain and Hint answer 429 when limited or throttled and 503 when off or failing; Check always answers 200
 * with the verifier's result, so Check My Work keeps working whatever the mentor does.
 */
class AiMentorController extends Controller
{
    public function __construct(private AiAssistantService $assistant) {}

    public function explain(AiMentorRequest $request, StageProgress $stageProgress): JsonResponse
    {
        $answer = $this->assistant->explain($request->user(), $stageProgress, (string) $request->input('tab'), (string) $request->input('selection'));

        return response()->json($answer, $this->statusCode($answer['status']));
    }

    public function hint(AiMentorRequest $request, StageProgress $stageProgress): JsonResponse
    {
        $answer = $this->assistant->hint($request->user(), $stageProgress, $request->code());

        return response()->json($answer, $this->statusCode($answer['status']));
    }

    public function check(AiMentorRequest $request, StageProgress $stageProgress): JsonResponse
    {
        return response()->json($this->assistant->check($request->user(), $stageProgress, $request->code()));
    }

    private function statusCode(string $status): int
    {
        return match ($status) {
            'limited', 'throttled' => 429,
            'off', 'error' => 503,
            default => 200,
        };
    }
}
