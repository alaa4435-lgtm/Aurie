<?php

namespace App\Services;

use App\ActivityAction;
use App\Models\Certificate;
use App\Models\Project;
use App\Models\StageProgress;
use App\Support\GuideLessonPlan;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use LogicException;

class ProjectProgressService
{
    public function __construct(
        private StageBuildVerifier $verifier,
        private ActivityLogService $activity,
    ) {}

    /**
     * The project's steps in roadmap order (Stage 0 first, then the template steps).
     *
     * @return Collection<int, StageProgress>
     */
    public function orderedSteps(Project $project): Collection
    {
        return StageProgress::query()
            ->select('stage_progress.*')
            ->join('stages', 'stages.id', '=', 'stage_progress.stage_id')
            ->where('stage_progress.project_id', $project->id)
            ->orderByDesc('stages.is_global')
            ->orderBy('stages.order')
            ->orderBy('stages.id')
            ->with('stage')
            ->get();
    }

    /**
     * A step can be opened when it is unlocked and, for a build step,
     * its guide step is already completed.
     */
    public function canOpen(StageProgress $progress): bool
    {
        if ($progress->isLocked()) {
            return false;
        }

        $stage = $progress->stage;

        if ($stage->isGuide() || $stage->pair_id === null) {
            return true;
        }

        return StageProgress::query()
            ->where('project_id', $progress->project_id)
            ->where('stage_id', $stage->pair_id)
            ->where('status', StageProgress::STATUS_COMPLETED)
            ->exists();
    }

    /**
     * Lessons of a guide step whose "Try it yourself" challenge must be run before the workspace opens:
     * every lesson that has a live result (a lesson with preview = false has no editor).
     *
     * @return list<int> lesson numbers (GuideLessonPlan::number(): the place in the original list, 1000 and up for added lessons)
     */
    public function requiredTries(StageProgress $progress): array
    {
        $guide = $progress->stage->isGuide() ? $progress->stage->guide : null;
        $lessons = GuideLessonPlan::apply($guide?->lessons ?? [], $guide?->lesson_plan);

        // An optional lesson (a picture) never counts: skipping it changes nothing
        return array_keys(array_filter(
            array_combine(array_map(GuideLessonPlan::number(...), $lessons, array_keys($lessons)), $lessons),
            GuideLessonPlan::countsTry(...),
        ));
    }

    /**
     * @return list<int> lesson numbers still to try, in lesson order
     */
    public function missingTries(StageProgress $progress): array
    {
        return array_values(array_diff($this->requiredTries($progress), $progress->triedLessons()));
    }

    /**
     * Remember that the learner ran the challenge of one lesson.
     *
     * @throws LogicException When that lesson has no challenge to try.
     */
    public function recordTry(StageProgress $progress, int $lesson): StageProgress
    {
        if (! in_array($lesson, $this->requiredTries($progress), true)) {
            throw new LogicException("Lesson [{$lesson}] of stage progress [{$progress->id}] has no challenge.");
        }

        return DB::transaction(function () use ($progress, $lesson) {
            $locked = StageProgress::query()->whereKey($progress->getKey())->lockForUpdate()->firstOrFail();

            $tried = array_values(array_unique([...$locked->triedLessons(), $lesson]));
            sort($tried);

            $locked->update(['tried_lessons' => $tried]);

            return $progress->setRawAttributes($locked->getAttributes(), true);
        });
    }

    /**
     * Mark a step completed and unlock the next step in roadmap order.
     * When it was the last step, the project is marked completed.
     *
     * @return StageProgress|null The step that is now in progress, or null when the project is finished.
     *
     * @throws LogicException When the step is not open or is already completed.
     * @throws ValidationException When a build step has no workspace or its saved code fails the checks.
     */
    public function completeStage(StageProgress $progress): ?StageProgress
    {
        return DB::transaction(function () use ($progress) {
            $progress = StageProgress::query()->whereKey($progress->getKey())->lockForUpdate()->firstOrFail();

            if (! $progress->isInProgress() || ! $this->canOpen($progress)) {
                throw new LogicException("Stage progress [{$progress->id}] cannot be completed in its current state.");
            }

            if ($progress->stage->isBuild()) {
                $this->ensureBuildPasses($progress);
            }

            $progress->update([
                'status' => StageProgress::STATUS_COMPLETED,
                'completed_at' => now(),
            ]);

            $project = $progress->project;
            // A stage is a guide step and a build step: each has its own entry, only the build step completes the stage
            $this->activity->log($progress->stage->isGuide() ? ActivityAction::GuideCompleted : ActivityAction::StageCompleted, $project->user, $project->title.' · '.$progress->stage->title);

            if ($progress->stage->isBuild()) {
                $this->issueCertificate($progress);
            }

            $steps = $this->orderedSteps($project);
            $position = $steps->search(fn (StageProgress $step) => $step->is($progress));
            $next = $steps->get($position + 1);

            if ($next === null) {
                $project->update(['status' => 'completed']);

                return null;
            }

            if ($next->isLocked()) {
                $next->update(['status' => StageProgress::STATUS_IN_PROGRESS]);
            }

            $project->update(['current_stage_id' => $next->stage_id]);

            return $next;
        });
    }

    /**
     * Fail closed: a build step completes only when it has a workspace and the SAVED code
     * (starter code where nothing was saved) passes every check. Nothing from the request is used.
     *
     * @throws ValidationException
     */
    private function ensureBuildPasses(StageProgress $progress): void
    {
        $build = $progress->stage->buildSpec;

        if ($build === null) {
            throw ValidationException::withMessages(['workspace' => __('workspace.no_workspace')]);
        }

        $result = $this->verifier->verify($build->forLearner($progress), $build->codeFor($progress));

        if (! $result['all_passed']) {
            throw ValidationException::withMessages(['workspace' => $this->verifier->failingMessages($result)]);
        }
    }

    /**
     * The certificate for a completed stage (its build step): issued once per learner per stage.
     * Completing the stage again (another project on the same template, Stage 0 in a second project)
     * returns the first certificate, with its date unchanged.
     */
    public function issueCertificate(StageProgress $buildProgress): Certificate
    {
        $userId = $buildProgress->project->user_id;
        $issuedAt = now();

        return Certificate::query()->firstOrCreate(
            ['user_id' => $userId, 'stage_id' => $buildProgress->stage_id],
            [
                'project_id' => $buildProgress->project_id,
                'code' => Certificate::newCode((int) $issuedAt->format('Y')),
                'issued_at' => $issuedAt,
            ],
        );
    }

    /**
     * The roadmap grouped into parts: each guide step together with its build step.
     *
     * @return Collection<int, array{slug: string, number: int, is_intro: bool, status: string, guide: StageProgress|null, build: StageProgress|null}>
     */
    public function roadmapParts(Project $project): Collection
    {
        return $this->groupIntoParts($this->orderedSteps($project));
    }

    /**
     * @param  Collection<int, StageProgress>  $steps  in roadmap order, with their stage
     * @return Collection<int, array{slug: string, number: int, is_intro: bool, status: string, guide: StageProgress|null, build: StageProgress|null}>
     */
    public function groupIntoParts(Collection $steps): Collection
    {
        $number = 0;

        return $steps
            ->groupBy(fn (StageProgress $step) => $step->stage->isBuild() && $step->stage->pair_id
                ? $step->stage->pair_id
                : $step->stage_id)
            ->values()
            ->map(function (Collection $steps) use (&$number) {
                $guide = $steps->first(fn (StageProgress $step) => $step->stage->isGuide());
                $build = $steps->first(fn (StageProgress $step) => $step->stage->isBuild());
                $isIntro = ($guide ?? $build)->stage->is_global;

                return [
                    'slug' => ($guide ?? $build)->stage->partSlug(),
                    'number' => $isIntro ? 0 : ++$number,
                    'is_intro' => $isIntro,
                    'status' => $this->partStatus($steps),
                    'guide' => $guide,
                    'build' => $build,
                ];
            });
    }

    /**
     * @param  Collection<int, StageProgress>  $steps
     */
    private function partStatus(Collection $steps): string
    {
        if ($steps->every(fn (StageProgress $step) => $step->isCompleted())) {
            return StageProgress::STATUS_COMPLETED;
        }

        if ($steps->contains(fn (StageProgress $step) => ! $step->isLocked())) {
            return StageProgress::STATUS_IN_PROGRESS;
        }

        return StageProgress::STATUS_LOCKED;
    }
}
