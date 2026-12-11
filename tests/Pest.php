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
 * A learner's own navbar (their name, their words, their colours) that passes the portfolio Navbar checks.
 *
 * @return array{html_code: string, css_code: string, js_code: null}
 */
function navbarPassingCode(): array
{
    return [
        'html_code' => <<<'HTML'
            <nav>
              <span class="logo">Lina</span>
              <ul>
                <li><a href="#about">Me</a></li>
                <li><a href="#projects">Work</a></li>
                <li><a href="#contact">Say hi</a></li>
              </ul>
            </nav>
            HTML,
        'css_code' => <<<'CSS'
            nav { display: flex; justify-content: space-between; background-color: #1e3a5f; padding-inline: 24px; }
            nav ul { display: flex; gap: 12px; list-style-type: none; }
            nav a { color: white; }
            nav a:hover { color: gold; }
            CSS,
        'js_code' => null,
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

    if ($step->stage->slug === 'navbar-build') {
        $step->update(navbarPassingCode());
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

/**
 * Every seeded guide now has lessons: turn one back into a classic guide (concepts + examples, no lessons)
 * to test the page for guides without lessons.
 */
function makeClassicGuide(Stage $stage): void
{
    $stage->guide->update([
        'lessons' => null,
        'examples' => [['title_en' => 'An example', 'title_ar' => 'مثال', 'language' => 'html', 'code' => '<p>Hi</p>']],
    ]);
}
