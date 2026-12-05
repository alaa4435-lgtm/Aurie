<?php

use App\Models\Stage;
use App\Models\StageProgress;
use App\Models\Template;
use App\Models\User;
use App\Services\ProjectGeneratorService;
use App\Services\ProjectProgressService;
use Database\Seeders\StageBuildSeeder;
use Database\Seeders\StageGuideSeeder;
use Database\Seeders\StageSeeder;
use Database\Seeders\TemplateSeeder;

beforeEach(function () {
    $this->withoutVite();
    $this->seed([TemplateSeeder::class, StageSeeder::class, StageGuideSeeder::class, StageBuildSeeder::class]);

    $this->learner = User::factory()->create(['email_verified_at' => now()]);
    $this->learner->forceFill(['role' => 'learner', 'status' => 'active'])->save();

    $this->project = app(ProjectGeneratorService::class)
        ->generate($this->learner, Template::where('slug', 'portfolio')->firstOrFail(), 'My Site');

    $this->guideStage = Stage::where('slug', 'intro-web-dev-guide')->firstOrFail();
    $this->guide = $this->project->stageProgress()->where('stage_id', $this->guideStage->id)->firstOrFail();
    $this->guideUrl = route('stage-guide.show', [$this->project, $this->guideStage]);
});

function gateService(): ProjectProgressService
{
    return app(ProjectProgressService::class);
}

// ───────────────────────── Which challenges count ─────────────────────────

it('requires a try for every stage 0 lesson that has a result', function () {
    $lessons = $this->guideStage->guide->lessons;
    $expected = array_keys(array_filter($lessons, fn (array $lesson) => $lesson['preview']));

    expect(gateService()->requiredTries($this->guide))->toBe($expected)
        ->and($expected)->toHaveCount(6)
        ->and($expected)->not->toContain(6); // lesson 7 has no result, so no challenge editor
});

it('requires no tries for guides without lessons or for build steps', function () {
    $aboutGuide = $this->project->stageProgress()
        ->whereHas('stage', fn ($query) => $query->where('slug', 'about-guide'))->first();
    $build = $this->project->stageProgress()
        ->whereHas('stage', fn ($query) => $query->where('slug', 'intro-web-dev-build'))->first();

    expect(gateService()->requiredTries($aboutGuide))->toBe([])
        ->and(gateService()->requiredTries($build))->toBe([]);
});

// ───────────────────────── Recording a try ─────────────────────────

it('records a try and returns the challenges still missing', function () {
    $this->actingAs($this->learner)
        ->postJson(route('stage-progress.tries', $this->guide), ['lesson' => 2])
        ->assertSuccessful()
        ->assertJsonPath('tried', [2])
        ->assertJsonCount(5, 'missing');

    $this->actingAs($this->learner)
        ->postJson(route('stage-progress.tries', $this->guide), ['lesson' => 2])
        ->assertJsonPath('tried', [2]);

    expect($this->guide->fresh()->triedLessons())->toBe([2]);
});

it('rejects a try for a lesson without a challenge or out of range', function (mixed $lesson) {
    $this->actingAs($this->learner)
        ->postJson(route('stage-progress.tries', $this->guide), ['lesson' => $lesson])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('lesson');

    expect($this->guide->fresh()->triedLessons())->toBe([]);
})->with([
    'no result (lesson 7)' => 6,
    'out of range' => 42,
    'missing' => null,
]);

it('does not let another learner record a try', function () {
    $other = User::factory()->create(['email_verified_at' => now()]);
    $other->forceFill(['role' => 'learner', 'status' => 'active'])->save();

    $this->actingAs($other)
        ->postJson(route('stage-progress.tries', $this->guide), ['lesson' => 0])
        ->assertForbidden();

    expect($this->guide->fresh()->triedLessons())->toBe([]);
});

it('does not record tries on a locked guide', function () {
    $navbarGuide = $this->project->stageProgress()
        ->whereHas('stage', fn ($query) => $query->where('slug', 'navbar-guide'))->first();

    $this->actingAs($this->learner)
        ->postJson(route('stage-progress.tries', $navbarGuide), ['lesson' => 0])
        ->assertForbidden();
});

// ───────────────────────── The workspace gate ─────────────────────────

it('will not continue to the workspace until every challenge is tried', function () {
    gateService()->recordTry($this->guide, 0);
    gateService()->recordTry($this->guide->fresh(), 1);

    $this->actingAs($this->learner)
        ->post(route('stage-progress.complete', $this->guide))
        ->assertRedirect($this->guideUrl.'#lesson-3')
        ->assertSessionHas('guide-error', __('stages.guide_page.gate_missing', ['number' => 3]));

    expect($this->guide->fresh()->status)->toBe('in_progress')
        ->and(StageProgress::where('project_id', $this->project->id)->where('status', 'in_progress')->count())->toBe(1);

    expect(fn () => gateService()->completeStage($this->guide->fresh()))->toThrow(LogicException::class);
});

it('continues to the workspace once every challenge is tried', function () {
    tryEveryChallenge($this->guide);

    $build = $this->project->stageProgress()
        ->whereHas('stage', fn ($query) => $query->where('slug', 'intro-web-dev-build'))->with('stage')->first();

    $this->actingAs($this->learner)
        ->post(route('stage-progress.complete', $this->guide))
        ->assertRedirect(route('workspace.show', [$this->project, $build->stage]));

    $build->refresh();

    expect($this->guide->fresh()->status)->toBe('completed')
        ->and($build->status)->toBe('in_progress');
});

it('shows the gate progress and the untried challenges on the page', function () {
    gateService()->recordTry($this->guide, 0);

    $html = $this->actingAs($this->learner)->get($this->guideUrl)->assertSuccessful()->getContent();

    expect($html)
        ->toContain('id="workspace"')
        ->toContain('data-gate data-missing="5"')
        ->toContain(__('stages.guide_page.gate_progress', ['done' => 1, 'total' => 6]))
        ->toContain('aria-valuenow="1"')
        ->toContain('data-tried="1" data-try-url="'.route('stage-progress.tries', $this->guide).'"')
        ->toContain('data-tried="0"')
        ->toContain(__('stages.challenge_done'))
        ->toContain(__('stages.challenge_todo'))
        ->toContain('data-gate-submit')
        ->toContain(__('stages.continue_to_workspace'));
});

it('shows the error after an early continue', function () {
    $this->actingAs($this->learner)
        ->followingRedirects()
        ->post(route('stage-progress.complete', $this->guide))
        ->assertSee(__('stages.guide_page.gate_missing', ['number' => 1]))
        ->assertSee('role="alert"', false);
});

// ───────────────────────── Page layout ─────────────────────────

it('opens with an intro instead of the concepts list', function () {
    $this->actingAs($this->learner)->get($this->guideUrl)
        ->assertSee('Understand what HTML, CSS and JavaScript do, and build your first web page.')
        ->assertSee(__('stages.focus.start_text', ['lessons' => trans_choice('stages.guide_page.lesson_count', 7), 'minutes' => 30]))
        ->assertDontSee('A web page is a file. The browser (Chrome, Edge, Firefox) reads that file and shows it to you.')
        ->assertDontSee('id="learn-heading"', false);
});

it('shows only this stage on the website blueprint', function () {
    $service = gateService();

    foreach ($service->orderedSteps($this->project)->take(3) as $step) {
        finishStep($step);
    }

    // Now on the navbar guide (portfolio stage 1)
    $navbarStage = Stage::where('slug', 'navbar-guide')->where('template_id', $this->project->template_id)->first();

    $html = $this->actingAs($this->learner)
        ->get(route('stage-guide.show', [$this->project, $navbarStage]))
        ->assertSuccessful()
        ->getContent();

    expect($html)
        ->toContain('data-block="navbar" data-state="current"')
        ->toContain('data-block="hero" data-state="todo"')
        ->toContain('data-block="footer" data-state="todo"')
        ->toContain(__('stages.guide_page.this_stage').':')
        ->and(substr_count($html, 'data-block="'))->toBe(6);
});

it('shows stage 0 as a single first page on the blueprint', function () {
    $this->actingAs($this->learner)->get($this->guideUrl)
        ->assertSee('data-block="intro-web-dev" data-state="current"', false)
        ->assertSee(__('stages.guide_page.stage_zero_site'));
});

it('lists the lessons in a side rail with ticks for tried challenges', function () {
    gateService()->recordTry($this->guide, 0);

    $html = $this->actingAs($this->learner)->get($this->guideUrl)->getContent();

    expect(preg_match_all('/data-rail-item="\d+"/', $html))->toBe(7)
        ->and(substr_count($html, '<svg data-rail-tick'))->toBe(6)
        ->and($html)->toContain('href="#lesson-1" data-rail-item="0"');
});

it('moves the roadmap button from the guide to the workspace after the guide', function () {
    $this->actingAs($this->learner)->get(route('projects.show', $this->project))
        ->assertSee('href="'.$this->guideUrl.'"', false)
        ->assertDontSee(__('stages.continue_to_workspace'));

    tryEveryChallenge($this->guide);
    gateService()->completeStage($this->guide->fresh());

    $this->actingAs($this->learner)->get(route('projects.show', $this->project))
        ->assertSuccessful()
        ->assertSee(__('stages.continue_to_workspace'))
        ->assertDontSee('href="'.$this->guideUrl.'"', false);
});
