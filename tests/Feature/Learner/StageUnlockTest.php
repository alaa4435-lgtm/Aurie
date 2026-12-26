<?php

use App\Models\Project;
use App\Models\Stage;
use App\Models\StageProgress;
use App\Models\Template;
use App\Models\User;
use App\Services\ProjectGeneratorService;
use App\Services\ProjectProgressService;
use Database\Seeders\StageSeeder;
use Database\Seeders\TemplateSeeder;

beforeEach(function () {
    $this->withoutVite();
    $this->seed([TemplateSeeder::class, StageSeeder::class]);
    giveBuildStepsAWorkspace();
});

function unlockLearner(): User
{
    $user = User::factory()->create(['email_verified_at' => now()]);
    $user->forceFill(['role' => 'learner', 'status' => 'active'])->save();

    return $user;
}

function unlockProject(User $user, string $templateSlug = 'portfolio'): Project
{
    return app(ProjectGeneratorService::class)
        ->generate($user, Template::where('slug', $templateSlug)->firstOrFail(), 'My Site');
}

function stepFor(Project $project, string $slug): StageProgress
{
    return $project->stageProgress()
        ->whereHas('stage', fn ($query) => $query->where('slug', $slug))
        ->with('stage')
        ->firstOrFail();
}

/**
 * Complete every step up to (not including) the given slug, in roadmap order.
 */
function completeStepsBefore(Project $project, string $slug): void
{
    $service = app(ProjectProgressService::class);

    foreach ($service->orderedSteps($project) as $step) {
        if ($step->stage->slug === $slug) {
            return;
        }

        $service->completeStage($step->fresh());
    }
}

// ───────────────────────── Seeding ─────────────────────────

it('seeds every stage as a guide step paired with a build step', function () {
    expect(Stage::whereNull('template_id')->pluck('slug')->sort()->values()->all())
        ->toBe(['intro-web-dev-build', 'intro-web-dev-guide']);

    $portfolio = Template::where('slug', 'portfolio')->firstOrFail();

    expect($portfolio->stages()->orderBy('order')->pluck('slug', 'order')->all())->toBe([
        1 => 'navbar-guide', 2 => 'navbar-build',
        3 => 'hero-guide', 4 => 'hero-build',
        5 => 'about-guide', 6 => 'about-build',
        7 => 'projects-guide', 8 => 'projects-build',
        9 => 'contact-guide', 10 => 'contact-build',
        11 => 'footer-guide', 12 => 'footer-build',
    ]);

    Stage::builds()->with('pair')->get()->each(function (Stage $build) {
        expect($build->pair)->not->toBeNull()
            ->and($build->pair->kind)->toBe('guide')
            ->and($build->pair->partSlug())->toBe($build->partSlug())
            ->and($build->pair->template_id)->toBe($build->template_id);
    });

    expect(Stage::guides()->whereNotNull('pair_id')->exists())->toBeFalse();
});

it('keeps the stage seeder idempotent', function () {
    $count = Stage::count();

    config(['app.allow_lesson_reseed' => true]); // a throwaway test database
    $this->seed(StageSeeder::class);

    expect(Stage::count())->toBe($count)->toBe(2 + 12 + 10);
});

it('creates 14 rows for a portfolio and 12 for a landing page, only the first open', function (string $template, int $rows) {
    $project = unlockProject(unlockLearner(), $template);
    $steps = app(ProjectProgressService::class)->orderedSteps($project);

    expect($steps)->toHaveCount($rows)
        ->and($steps->first()->stage->slug)->toBe('intro-web-dev-guide')
        ->and($steps->first()->status)->toBe('in_progress')
        ->and($steps->skip(1)->pluck('status')->unique()->all())->toBe(['locked'])
        ->and($project->current_stage_id)->toBe($steps->first()->stage_id);
})->with([
    'portfolio' => ['portfolio', 14],
    'landing page' => ['landing-page', 12],
]);

// ───────────────────────── Unlock rules ─────────────────────────

it('keeps a build step locked while its guide is not completed', function () {
    $user = unlockLearner();
    $project = unlockProject($user);
    $build = stepFor($project, 'intro-web-dev-build');

    expect($build->status)->toBe('locked')
        ->and(app(ProjectProgressService::class)->canOpen($build))->toBeFalse()
        ->and($user->can('open', $build))->toBeFalse();

    $this->actingAs($user)
        ->post(route('stage-progress.complete', $build))
        ->assertForbidden();

    expect($build->fresh()->status)->toBe('locked');
});

it('refuses to open a build step even if it was unlocked out of order', function () {
    $user = unlockLearner();
    $project = unlockProject($user);
    $build = stepFor($project, 'intro-web-dev-build');
    $build->update(['status' => 'in_progress']);

    expect($user->can('open', $build->fresh()))->toBeFalse();

    $this->actingAs($user)
        ->post(route('stage-progress.complete', $build))
        ->assertForbidden();
});

it('unlocks the build step when its guide is completed', function () {
    $user = unlockLearner();
    $project = unlockProject($user);
    $guide = stepFor($project, 'intro-web-dev-guide');

    $this->actingAs($user)
        ->post(route('stage-progress.complete', $guide))
        ->assertRedirect(route('workspace.show', [$project, stepFor($project, 'intro-web-dev-build')->stage]));

    $build = stepFor($project, 'intro-web-dev-build');

    expect($guide->fresh()->status)->toBe('completed')
        ->and($guide->fresh()->completed_at)->not->toBeNull()
        ->and($build->status)->toBe('in_progress')
        ->and($user->can('open', $build))->toBeTrue()
        ->and($project->fresh()->current_stage_id)->toBe($build->stage_id)
        ->and(stepFor($project, 'navbar-guide')->status)->toBe('locked');
});

it('unlocks the next guide step when a build step is completed', function () {
    $user = unlockLearner();
    $project = unlockProject($user);
    completeStepsBefore($project, 'navbar-build');

    $this->actingAs($user)
        ->post(route('stage-progress.complete', stepFor($project, 'navbar-build')))
        ->assertRedirect();

    expect(stepFor($project, 'navbar-build')->status)->toBe('completed')
        ->and(stepFor($project, 'hero-guide')->status)->toBe('in_progress')
        ->and(stepFor($project, 'hero-build')->status)->toBe('locked');
});

it('moves from stage 0 to the first template guide step', function () {
    $project = unlockProject(unlockLearner());
    completeStepsBefore($project, 'navbar-guide');

    expect(stepFor($project, 'intro-web-dev-build')->status)->toBe('completed')
        ->and(stepFor($project, 'navbar-guide')->status)->toBe('in_progress');
});

it('marks the project completed after the last build step', function () {
    $project = unlockProject(unlockLearner(), 'landing-page');
    completeStepsBefore($project, '__none__');

    expect($project->fresh()->status)->toBe('completed')
        ->and($project->stageProgress()->where('status', '!=', 'completed')->count())->toBe(0);
});

it('does not complete a step twice', function () {
    $user = unlockLearner();
    $project = unlockProject($user);
    $guide = stepFor($project, 'intro-web-dev-guide');
    app(ProjectProgressService::class)->completeStage($guide);

    $this->actingAs($user)
        ->post(route('stage-progress.complete', $guide))
        ->assertForbidden();

    expect(fn () => app(ProjectProgressService::class)->completeStage($guide->fresh()))
        ->toThrow(LogicException::class);
});

it('does not let a learner complete another learner\'s stage', function () {
    $owner = unlockLearner();
    $project = unlockProject($owner);
    $guide = stepFor($project, 'intro-web-dev-guide');

    $this->actingAs(unlockLearner())
        ->post(route('stage-progress.complete', $guide))
        ->assertForbidden();

    expect($guide->fresh()->status)->toBe('in_progress');
});

it('requires sign-in to complete a stage', function () {
    $guide = stepFor(unlockProject(unlockLearner()), 'intro-web-dev-guide');

    $this->post(route('stage-progress.complete', $guide))
        ->assertRedirect(route('login'));
});

// ───────────────────────── Roadmap ─────────────────────────

it('shows each guide + build pair as one stage on the roadmap', function () {
    $user = unlockLearner();
    $project = unlockProject($user);

    $response = $this->actingAs($user)->get(route('projects.show', $project))->assertOk();

    $response->assertSee('<span data-parts-counter>0/6</span>', false)
        ->assertSeeInOrder(['data-part="intro-web-dev"', 'data-part="navbar"', 'data-part="hero"', 'data-part="footer"'], false)
        ->assertSee('1. '.__('catalog.stages.navbar'))
        ->assertDontSee('data-step=', false)
        ->assertDontSee('navbar-build', false);

    expect(substr_count($response->getContent(), 'data-part="'))->toBe(7);

    $parts = app(ProjectProgressService::class)->roadmapParts($project);

    expect($parts)->toHaveCount(7)
        ->and($parts->where('is_intro', false))->toHaveCount(6);
});

it('opens the stage guide first from the current stage', function () {
    $user = unlockLearner();
    $project = unlockProject($user);
    $guideUrl = route('stage-guide.show', [$project, stepFor($project, 'intro-web-dev-guide')->stage]);

    $this->actingAs($user)->get(route('projects.show', $project))
        ->assertSee('href="'.$guideUrl.'"', false)
        ->assertSee(__('project.enter_guide'))
        ->assertDontSee(__('stages.continue_to_workspace'));
});

it('switches the stage button to the workspace once the guide is finished', function () {
    $user = unlockLearner();
    $project = unlockProject($user);
    completeStepsBefore($project, 'intro-web-dev-build');
    $guideUrl = route('stage-guide.show', [$project, stepFor($project, 'intro-web-dev-guide')->stage]);

    $this->actingAs($user)->get(route('projects.show', $project))
        ->assertSee('data-roadmap-action="workspace"', false)
        ->assertSee(__('stages.continue_to_workspace'))
        ->assertDontSee(__('project.enter_guide'))
        // from now on the guide is reached only from the workspace
        ->assertDontSee('href="'.$guideUrl.'"', false);
});

it('shows the workspace button as coming soon while the build step has no workspace', function () {
    $user = unlockLearner();
    $project = unlockProject($user);
    completeStepsBefore($project, 'intro-web-dev-build');
    stepFor($project, 'intro-web-dev-build')->stage->buildSpec()->delete();

    $this->actingAs($user)->get(route('projects.show', $project))
        ->assertSee('data-workspace-soon', false)
        ->assertSee(__('stages.guide_page.workspace_soon'))
        ->assertDontSee(route('workspace.show', [$project, stepFor($project, 'intro-web-dev-build')->stage]), false);
});

it('links a completed part to its workspace and its guide, and never links a locked part', function () {
    $user = unlockLearner();
    $project = unlockProject($user);
    completeStepsBefore($project, 'navbar-guide');

    $response = $this->actingAs($user)->get(route('projects.show', $project));

    $response->assertSee('href="'.route('workspace.show', [$project, stepFor($project, 'intro-web-dev-build')->stage]).'"', false)
        ->assertSee('href="'.route('stage-guide.show', [$project, stepFor($project, 'intro-web-dev-guide')->stage]).'"', false)
        ->assertSee(__('workspace.open_workspace'))
        ->assertSee(__('workspace.review_guide'))
        // the current stage (navbar) has not read its guide yet, so it links to it
        ->assertSee('href="'.route('stage-guide.show', [$project, stepFor($project, 'navbar-guide')->stage]).'"', false)
        // locked stages have no links
        ->assertDontSee('href="'.route('stage-guide.show', [$project, stepFor($project, 'hero-guide')->stage]).'"', false)
        ->assertDontSee(route('workspace.show', [$project, stepFor($project, 'hero-build')->stage]), false)
        ->assertDontSee(route('workspace.show', [$project, stepFor($project, 'navbar-build')->stage]), false);

    expect(substr_count($response->getContent(), 'data-roadmap-action='))->toBe(1)
        ->and(substr_count($response->getContent(), 'data-roadmap-review='))->toBe(2);
});

it('counts a part as completed only when its build step is done', function () {
    $user = unlockLearner();
    $project = unlockProject($user);
    completeStepsBefore($project, 'navbar-build');

    $this->actingAs($user)->get(route('projects.show', $project))
        ->assertSee('<span data-parts-counter>0/6</span>', false);

    app(ProjectProgressService::class)->completeStage(stepFor($project, 'navbar-build'));

    $this->actingAs($user)->get(route('projects.show', $project))
        ->assertSee('<span data-parts-counter>1/6</span>', false);

    $this->actingAs($user)->get(route('projects.index'))
        ->assertSee(__('project.progress', ['done' => 1, 'total' => 6]), false);
});

it('shows the roadmap in arabic', function () {
    $user = unlockLearner();
    $project = unlockProject($user, 'landing-page');

    $this->actingAs($user)
        ->withSession(['locale' => 'ar'])
        ->get(route('projects.show', $project))
        ->assertSee('<span data-parts-counter>0/5</span>', false)
        ->assertSeeText(['رأس الصفحة', 'المراحل المكتملة', __('project.enter_guide', [], 'ar')]);
});

it('has every step translation key in both locales', function () {
    expect(array_keys(trans('catalog.steps', [], 'ar')))
        ->toEqualCanonicalizing(array_keys(trans('catalog.steps', [], 'en')));
});

it('shows a green dot and the title next to the logo in the roadmap header', function () {
    $user = unlockLearner();
    $user->update(['name' => 'Alex Smith', 'username' => 'alex_smith', 'email' => 'alex.smith@example.test']); // fixed: random ones could contain "emerald"
    $project = unlockProject($user);

    $this->actingAs($user)->get(route('projects.show', $project))
        ->assertSee('data-active-project', false)
        ->assertSeeInOrder([
            '>Aurie</span>',
            'data-active-dot',
            'My Site',
            'data-parts-counter',
        ], false)
        // the dot replaces the visible "Active project |" label; the words stay for screen readers + tooltip
        // plain dot, no halo, in the brand mauve (the house rules allow no Tailwind greens)
        ->assertSee('<span class="h-2 w-2 shrink-0 rounded-full bg-[#935073]" title="'.__('project.active_project').'" aria-hidden="true" data-active-dot></span>', false)
        ->assertDontSee('emerald', false)
        ->assertSee('<span class="sr-only">'.__('project.active_project').':</span>', false)
        ->assertSee('title="'.__('project.active_project').'"', false)
        ->assertDontSee('<span class="text-slate-300" aria-hidden="true">|</span>', false);
});

it('shows the active project label in arabic', function () {
    $user = unlockLearner();
    $project = unlockProject($user);

    $this->actingAs($user)->withSession(['locale' => 'ar'])->get(route('projects.show', $project))
        ->assertSeeInOrder(['data-active-dot', 'المشروع الحالي', 'My Site'], false);
});

it('puts no decorative arrows on the roadmap buttons', function () {
    $user = unlockLearner();
    $project = unlockProject($user);

    $this->actingAs($user)->get(route('projects.show', $project))
        ->assertSee('data-roadmap-action', false)
        ->assertDontSee('<polyline points="12 5 19 12 12 19"/>', false);
});
