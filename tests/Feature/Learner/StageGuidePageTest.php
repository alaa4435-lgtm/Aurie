<?php

use App\Models\Project;
use App\Models\Stage;
use App\Models\StageGuide;
use App\Models\Template;
use App\Models\User;
use App\Services\ProjectGeneratorService;
use App\Services\ProjectProgressService;
use App\Support\GuideText;
use Database\Seeders\StageBuildSeeder;
use Database\Seeders\StageGuideSeeder;
use Database\Seeders\StageSeeder;
use Database\Seeders\TemplateSeeder;
use Illuminate\Support\Arr;

beforeEach(function () {
    $this->withoutVite();
    $this->seed([TemplateSeeder::class, StageSeeder::class, StageGuideSeeder::class, StageBuildSeeder::class]);
});

function guideLearner(): User
{
    $user = User::factory()->create(['email_verified_at' => now()]);
    $user->forceFill(['role' => 'learner', 'status' => 'active'])->save();

    return $user;
}

function guideProject(User $user, string $templateSlug = 'portfolio'): Project
{
    return app(ProjectGeneratorService::class)
        ->generate($user, Template::where('slug', $templateSlug)->firstOrFail(), 'My Site');
}

function guideStage(Project $project, string $slug): Stage
{
    return Stage::query()
        ->where('slug', $slug)
        ->where(fn ($query) => $query->whereNull('template_id')->orWhere('template_id', $project->template_id))
        ->firstOrFail();
}

function guideUrl(Project $project, string $slug): string
{
    return route('stage-guide.show', [$project, guideStage($project, $slug)]);
}

// ───────────────────────── Seeder ─────────────────────────

it('seeds a bilingual guide with resources for every guide step', function () {
    $guideSteps = Stage::guides()->with(['guide', 'resources'])->get();

    expect($guideSteps)->toHaveCount(12);

    $guideSteps->each(function (Stage $stage) {
        expect($stage->guide)->not->toBeNull("{$stage->slug} has no guide")
            ->and($stage->guide->objective_ar)->not->toBeEmpty()
            ->and($stage->guide->concepts_ar)->toHaveCount(count($stage->guide->concepts_en))
            ->and($stage->guide->requirements_ar)->toHaveCount(count($stage->guide->requirements_en))
            ->and(filled($stage->guide->examples) || filled($stage->guide->lessons))->toBeTrue("{$stage->slug} has no examples or lessons")
            ->and($stage->resources)->not->toBeEmpty();
    });

    expect(StageGuide::whereIn('stage_id', Stage::builds()->select('id'))->exists())->toBeFalse();
});

it('keeps the stage guide seeder idempotent', function () {
    $this->seed(StageGuideSeeder::class);

    expect(StageGuide::count())->toBe(12);
});

// ───────────────────────── Page ─────────────────────────

it('shows the stage 0 guide to its learner', function () {
    $user = guideLearner();
    $project = guideProject($user);
    $progress = $project->stageProgress()->where('stage_id', guideStage($project, 'intro-web-dev-guide')->id)->first();

    $this->actingAs($user)
        ->get(guideUrl($project, 'intro-web-dev-guide'))
        ->assertSuccessful()
        ->assertSee(__('catalog.stages.intro-web-dev'))
        ->assertSee(__('stages.guide_page.before_you_start'))
        ->assertSee('Understand what HTML, CSS and JavaScript do, and build your first web page.')
        ->assertSee(__('stages.guide_page.build_next'))
        ->assertSee((string) GuideText::format(__('stages.checklist.intro-web-dev')[1]), false)
        ->assertSee('href="https://developer.mozilla.org/en-US/docs/Learn/HTML/Introduction_to_HTML/Getting_started" target="_blank" rel="noopener noreferrer"', false)
        ->assertSee('action="'.route('stage-progress.complete', $progress).'"', false)
        ->assertSee(__('stages.continue_to_workspace'));
});

it('numbers template parts on the guide page', function () {
    $user = guideLearner();
    $project = guideProject($user);
    $service = app(ProjectProgressService::class);

    foreach ($service->orderedSteps($project)->take(2) as $step) {
        finishStep($step);
    }

    $this->actingAs($user)
        ->get(guideUrl($project, 'navbar-guide'))
        ->assertSuccessful()
        ->assertSee(__('stages.guide_page.part_of', ['number' => 1, 'total' => 6]))
        ->assertSee(__('catalog.stages.navbar'))
        ->assertSee('The menu in HTML');
});

it('renders the guide in arabic with left-to-right code', function () {
    $user = guideLearner();
    $project = guideProject($user);

    $this->actingAs($user)
        ->withSession(['locale' => 'ar'])
        ->get(guideUrl($project, 'intro-web-dev-guide'))
        ->assertSuccessful()
        ->assertSee('<html lang="ar" dir="rtl">', false)
        ->assertSeeText(['مقدمة في تطوير الويب', 'ما ستبنيه في الخطوة التالية', 'أول عنوان لك'])
        ->assertSee('<pre dir="ltr"', false)
        ->assertDontSee('Your first heading');
});

it('refuses a guide that is still locked', function () {
    $user = guideLearner();
    $project = guideProject($user);

    $this->actingAs($user)
        ->get(guideUrl($project, 'navbar-guide'))
        ->assertForbidden();
});

it('returns 404 for a build step or a stage from another template', function (string $slug, string $otherTemplate) {
    $user = guideLearner();
    $project = guideProject($user);
    $stage = Stage::where('slug', $slug)
        ->where('template_id', Template::where('slug', $otherTemplate)->value('id'))
        ->firstOrFail();

    $this->actingAs($user)
        ->get(route('stage-guide.show', [$project, $stage]))
        ->assertNotFound();
})->with([
    'build step' => ['navbar-build', 'portfolio'],
    'another template' => ['header-guide', 'landing-page'],
]);

it('returns 404 for the stage 0 build step', function () {
    $user = guideLearner();
    $project = guideProject($user);

    $this->actingAs($user)
        ->get(guideUrl($project, 'intro-web-dev-build'))
        ->assertNotFound();
});

it('does not show a guide from another learner\'s project', function () {
    $project = guideProject(guideLearner());

    $this->actingAs(guideLearner())
        ->get(guideUrl($project, 'intro-web-dev-guide'))
        ->assertForbidden();
});

it('requires sign-in to read a guide', function () {
    $project = guideProject(guideLearner());

    $this->get(guideUrl($project, 'intro-web-dev-guide'))
        ->assertRedirect(route('login'));
});

it('finishes the guide, unlocks the build step and shows the guide as done', function () {
    $user = guideLearner();
    $project = guideProject($user);
    $stage = guideStage($project, 'intro-web-dev-guide');
    $progress = $project->stageProgress()->where('stage_id', $stage->id)->first();

    $this->actingAs($user)
        ->post(route('stage-progress.complete', $progress))
        ->assertRedirect(route('stage-guide.show', [$project, $stage]).'#lesson-1');

    expect($progress->fresh()->status)->toBe('in_progress');

    tryEveryChallenge($progress);

    $buildStage = guideStage($project, 'intro-web-dev-build');

    $this->actingAs($user)
        ->post(route('stage-progress.complete', $progress))
        ->assertRedirect(route('workspace.show', [$project, $buildStage]));

    expect($project->stageProgress()->where('stage_id', $buildStage->id)->value('status'))
        ->toBe('in_progress');

    $this->actingAs($user)
        ->get(guideUrl($project, 'intro-web-dev-guide'))
        ->assertSuccessful()
        ->assertSee(__('stages.guide_page.unlocked'))
        ->assertSee('href="'.route('workspace.show', [$project, $buildStage]).'"', false)
        ->assertDontSee('data-workspace-soon', false)
        ->assertSee(__('stages.guide_page.back_to_roadmap'))
        ->assertDontSee(route('stage-progress.complete', $progress), false);
});

it('lets the learner finish a guide that has no written content yet', function () {
    $user = guideLearner();
    $project = guideProject($user);
    $stage = guideStage($project, 'intro-web-dev-guide');
    $stage->guide()->delete();
    $stage->resources()->delete();

    $this->actingAs($user)
        ->get(guideUrl($project, 'intro-web-dev-guide'))
        ->assertSuccessful()
        ->assertSee(__('stages.guide_page.pending'))
        ->assertSee(__('stages.continue_to_workspace'))
        ->assertDontSee(__('stages.learning_resources'));
});

it('hides the examples section when a guide has none', function () {
    $user = guideLearner();
    $project = guideProject($user);
    $stage = guideStage($project, 'intro-web-dev-guide');
    $stage->guide()->delete();
    StageGuide::factory()->withoutExamples()->for($stage)->create();

    $this->actingAs($user)
        ->get(guideUrl($project, 'intro-web-dev-guide'))
        ->assertSuccessful()
        ->assertDontSee('id="examples-heading"', false)
        ->assertSee(__('stages.concepts'));
});

// ───────────────────────── Roadmap ─────────────────────────

it('links the roadmap to the open guide with its reading time', function () {
    $user = guideLearner();
    $project = guideProject($user);

    $this->actingAs($user)
        ->get(route('projects.show', $project))
        ->assertSuccessful()
        ->assertSee('href="'.guideUrl($project, 'intro-web-dev-guide').'"', false)
        ->assertDontSee('href="'.guideUrl($project, 'navbar-guide').'"', false)
        ->assertSee(__('project.time_estimate', ['minutes' => 30]));
});

it('has every guide page translation key in both locales', function () {
    expect(array_keys(Arr::dot(trans('stages.guide_page', [], 'ar'))))
        ->toEqualCanonicalizing(array_keys(Arr::dot(trans('stages.guide_page', [], 'en'))));
});
