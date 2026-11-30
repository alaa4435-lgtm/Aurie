<?php

use App\Models\Project;
use App\Models\Stage;
use App\Models\StageBuild;
use App\Models\StageProgress;
use App\Models\Template;
use App\Models\User;
use App\Services\ProjectGeneratorService;
use App\Services\ProjectProgressService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "pest()" function to bind a different classes or traits.
|
*/

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
|
| When you're writing tests, you often need to check that values meet certain conditions. The
| "expect()" function gives you access to a set of "expectations" methods that you can use
| to assert different things. Of course, you may extend the Expectation API at any time.
|
*/

expect()->extend('toBeOne', function () {
    return $this->toBe(1);
});

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
|
| While Pest is very powerful out-of-the-box, you may have some testing code specific to your
| project that you don't want to repeat in every file. Here you can also expose helpers as
| global functions to help you to reduce the number of lines of code in your test files.
|
*/

/**
 * Run every "Try it yourself" challenge of a guide step, so the guide can be completed.
 */
function tryEveryChallenge(StageProgress $progress): void
{
    $service = app(ProjectProgressService::class);

    foreach ($service->requiredTries($progress->fresh()) as $lesson) {
        $service->recordTry($progress->fresh(), $lesson);
    }
}

/**
 * Code that passes every Stage 0 workspace check (StageBuildSeeder).
 *
 * @return array{html_code: string, css_code: string, js_code: string}
 */
function stageZeroPassingCode(): array
{
    return [
        'html_code' => '<!DOCTYPE html><html><head><title>My page</title></head><body><h1>Hello</h1><p>Welcome.</p></body></html>',
        'css_code' => 'h1 { color: #502D55; }',
        'js_code' => "document.querySelector('h1').textContent = 'Hi!';",
    ];
}

/**
 * Give every build step that has no workspace a simple one (one HTML tab, no checks),
 * so it can be completed. Build steps without a workspace can never be completed.
 */
function giveBuildStepsAWorkspace(): void
{
    Stage::builds()->whereDoesntHave('buildSpec')->get()
        ->each(fn (Stage $stage) => StageBuild::factory()->create(['stage_id' => $stage->id]));
}

/**
 * Complete a step the way a learner would: try every challenge of a guide,
 * and for the Stage 0 build save code that passes its checks first.
 */
function finishStep(StageProgress $step): ?StageProgress
{
    tryEveryChallenge($step);

    if ($step->stage->slug === 'intro-web-dev-build') {
        $step->update(stageZeroPassingCode());
    }

    return app(ProjectProgressService::class)->completeStage($step->fresh());
}

/**
 * Workspace tests: an active, verified learner.
 */
function workspaceLearner(): User
{
    $user = User::factory()->create(['email_verified_at' => now()]);
    $user->forceFill(['role' => 'learner', 'status' => 'active'])->save();

    return $user;
}

function workspaceProject(User $user, string $templateSlug = 'portfolio'): Project
{
    return app(ProjectGeneratorService::class)
        ->generate($user, Template::where('slug', $templateSlug)->firstOrFail(), 'My Site');
}

function workspaceStep(Project $project, string $slug): StageProgress
{
    return $project->stageProgress()
        ->whereHas('stage', fn ($query) => $query->where('slug', $slug))
        ->with('stage')
        ->firstOrFail();
}

/**
 * A project whose Stage 0 guide is finished, so the Stage 0 build is open.
 */
function workspaceProjectAtStageZeroBuild(User $user): Project
{
    $project = workspaceProject($user);
    finishStep(workspaceStep($project, 'intro-web-dev-guide'));

    return $project;
}
