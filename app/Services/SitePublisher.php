<?php

namespace App\Services;

use App\ActivityAction;
use App\Models\Deployment;
use App\Models\Project;
use App\Models\StageProgress;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Str;
use LogicException;
use Throwable;

/**
 * Publishes a finished website at /site/{slug}. The page is a copy made at that moment:
 * later edits stay private until the learner publishes again. The address never changes.
 */
class SitePublisher
{
    private const MAX_SLUG_LENGTH = 80;

    public function __construct(
        private SiteAssembler $assembler,
        private StageBuildVerifier $verifier,
        private ActivityLogService $activityLog,
    ) {}

    /**
     * The first part whose saved code no longer passes its checks (a finished part can still be edited), or null.
     * Only the original checks: a to-do the admin added later never blocks a finished website.
     */
    public function partToFix(Project $project): ?StageProgress
    {
        return $this->assembler->siteSteps($project)->first(
            fn (StageProgress $step): bool => ! $this->verifier->verify($step->stage->buildSpec, SiteAssembler::codeOf($step))['all_passed']
        );
    }

    /**
     * @throws LogicException When a stage is not completed, or a part has something to fix.
     */
    public function publish(Project $project): Deployment
    {
        if (! $project->hasEveryStageCompleted() || $this->partToFix($project) !== null) {
            throw new LogicException("Project [{$project->id}] is not ready to be published.");
        }

        // Two learners may take the same free address at the same moment: the second one gets the next address
        $deployment = retry(
            3,
            fn (): Deployment => Deployment::updateOrCreate(['project_id' => $project->id], [
                'slug' => $this->slugFor($project),
                'html' => $this->assembler->site($project),
                'published_at' => now(),
            ]),
            when: fn (Throwable $exception): bool => $exception instanceof UniqueConstraintViolationException,
        );

        $this->activityLog->log(ActivityAction::ProjectPublished, $project->user, $project->title);

        return $deployment;
    }

    /**
     * True when the learner changed the website after publishing it: visitors still see the older version.
     */
    public function hasUnpublishedChanges(Project $project): bool
    {
        $deployment = $project->deployment;

        if ($deployment === null || ! $deployment->isPublished()) {
            return false;
        }

        $content = fn (string $page): string => $this->assembler->withoutLogoFont($this->assembler->withPictures($page, $project));

        return $content($deployment->html) !== $content($this->assembler->site($project));
    }

    /**
     * "Stop sharing": the public address answers 404, and stays reserved for this project.
     */
    public function unpublish(Project $project): void
    {
        $deployment = $project->deployment()->whereNotNull('published_at')->first();

        if ($deployment === null) {
            return;
        }

        $deployment->update(['published_at' => null]);
        $this->activityLog->log(ActivityAction::ProjectUnpublished, $project->user, $project->title);
    }

    /**
     * The address of the published website, or the one it will get: the project name, with a number when it is taken.
     */
    public function slugFor(Project $project): string
    {
        $reserved = Deployment::where('project_id', $project->id)->value('slug');

        if ($reserved !== null) {
            return $reserved;
        }

        $base = rtrim(Str::limit(Str::slug($project->title), self::MAX_SLUG_LENGTH, ''), '-') ?: $project->template->slug;
        $slug = $base;

        for ($number = 2; Deployment::where('slug', $slug)->exists(); $number++) {
            $slug = "{$base}-{$number}";
        }

        return $slug;
    }
}
