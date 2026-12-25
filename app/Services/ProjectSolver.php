<?php

namespace App\Services;

use App\Models\Project;
use App\Support\GuideSolutions;

/**
 * Finishes a project's steps like a learner would (every challenge tried, the guide's code saved and checked).
 * Only for local demo data: demo:learner and guide:screenshots-demo.
 */
class ProjectSolver
{
    public function __construct(private ProjectProgressService $progress) {}

    /**
     * Solve the steps in roadmap order, stopping before the step with slug $stopSlug.
     */
    public function solve(Project $project, ?string $stopSlug = null): void
    {
        foreach ($this->progress->orderedSteps($project) as $step) {
            $step = $step->fresh(['stage.template']);

            if ($step->stage->slug === $stopSlug) {
                return;
            }

            foreach ($this->progress->missingTries($step) as $lesson) {
                $this->progress->recordTry($step, $lesson);
            }

            if ($step->stage->isBuild()) {
                $step->update($step->stage->template_id === null
                    ? GuideSolutions::stageZero()
                    : GuideSolutions::for($step->stage->template->slug, $step->stage->partSlug()));
            }

            $this->progress->completeStage($step->fresh());
        }
    }
}
