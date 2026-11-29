<?php

namespace App\Policies;

use App\Models\StageProgress;
use App\Models\User;
use App\Services\ProjectProgressService;

class StageProgressPolicy
{
    public function __construct(private ProjectProgressService $progress) {}

    /**
     * Open a step: it must be the learner's own, unlocked, and (for a build step) its guide must be completed.
     */
    public function open(User $user, StageProgress $stageProgress): bool
    {
        return $this->owns($user, $stageProgress) && $this->progress->canOpen($stageProgress);
    }

    /**
     * Complete a step: it must be open and not completed yet.
     */
    public function complete(User $user, StageProgress $stageProgress): bool
    {
        return $stageProgress->isInProgress() && $this->open($user, $stageProgress);
    }

    private function owns(User $user, StageProgress $stageProgress): bool
    {
        return $stageProgress->project()->where('user_id', $user->id)->exists();
    }
}
