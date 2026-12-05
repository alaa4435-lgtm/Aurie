<?php

use App\Models\Stage;
use App\Models\StageBuild;
use App\Services\ProjectProgressService;
use App\Support\GuideText;
use Database\Seeders\StageBuildSeeder;
use Database\Seeders\StageGuideSeeder;
use Database\Seeders\StageSeeder;
use Database\Seeders\TemplateSeeder;
use Illuminate\Validation\ValidationException;

beforeEach(function () {
    $this->withoutVite();
    $this->seed([TemplateSeeder::class, StageSeeder::class, StageGuideSeeder::class, StageBuildSeeder::class]);

    $this->learner = workspaceLearner();
    $this->project = workspaceProjectAtStageZeroBuild($this->learner);
    $this->build = workspaceStep($this->project, 'intro-web-dev-build');
});

// ───────────────────────── Completing a build step ─────────────────────────

it('refuses saved code that fails the checks and keeps the step in progress', function () {
    $this->build->update(['html_code' => '<!DOCTYPE html><html><head><title></title></head><body></body></html>']);

    $this->actingAs($this->learner)
        ->from(route('workspace.show', [$this->project, $this->build->stage]))
        ->post(route('stage-progress.complete', $this->build))
        ->assertRedirect(route('workspace.show', [$this->project, $this->build->stage]))
        ->assertSessionHasErrors(['workspace']);

    expect($this->build->fresh()->status)->toBe('in_progress')
        ->and(workspaceStep($this->project, 'navbar-guide')->status)->toBe('locked');

    $this->actingAs($this->learner)
        ->followingRedirects()
        ->post(route('stage-progress.complete', $this->build))
        ->assertSee(__('workspace.complete_failed'))
        ->assertSee((string) GuideText::format('Write a name for your page inside <title>.'), false);
});

it('refuses the starter code when nothing was saved', function () {
    expect(fn () => app(ProjectProgressService::class)->completeStage($this->build))
        ->toThrow(ValidationException::class);

    expect($this->build->fresh()->status)->toBe('in_progress');
});

it('completes with passing saved code and unlocks the next step', function () {
    $this->build->update(stageZeroPassingCode());

    $this->actingAs($this->learner)
        ->post(route('stage-progress.complete', $this->build))
        ->assertRedirect(route('projects.show', $this->project))
        ->assertSessionHas('roadmap-status', __('workspace.completed_flash'));

    expect($this->build->fresh()->status)->toBe('completed')
        ->and(workspaceStep($this->project, 'navbar-guide')->status)->toBe('in_progress');

    $this->actingAs($this->learner)->get(route('projects.show', $this->project))
        ->assertSee(__('workspace.completed_flash'));
});

it('shows the stage completed card on the roadmap once, linking to the next stage guide', function () {
    $this->build->update(stageZeroPassingCode());
    $this->learner->update(['name' => 'Alex Smith']);
    $navbarGuide = workspaceStep($this->project, 'navbar-guide');

    $this->actingAs($this->learner)
        ->followingRedirects()
        ->post(route('stage-progress.complete', $this->build))
        ->assertSee('data-stage-completed', false)
        ->assertSee(__('project.stage_done.title', ['number' => 0]))
        ->assertSee(__('project.stage_done.text', ['name' => 'Alex', 'stage' => __('catalog.stages.intro-web-dev'), 'next' => __('catalog.stages.navbar')]))
        ->assertSee(__('project.stage_done.percent', ['percent' => 0]))
        ->assertSee(route('stage-guide.show', [$this->project, $navbarGuide->stage]))
        ->assertSee(__('project.stage_done.continue'))
        ->assertSee(__('project.stage_done.dashboard'));

    // A normal visit has no card
    $this->actingAs($this->learner)->get(route('projects.show', $this->project))
        ->assertDontSee('data-stage-completed', false);
});

it('closes the stage completed card without alpine (the learner layout has none)', function () {
    $this->build->update(stageZeroPassingCode());

    $html = $this->actingAs($this->learner)
        ->followingRedirects()
        ->post(route('stage-progress.complete', $this->build))
        ->getContent();

    $card = substr($html, strpos($html, 'data-stage-completed>'));

    expect($card)->toContain('data-stage-completed-close')
        ->toContain("event.key === 'Escape'")
        ->toContain('overlay.remove()')
        ->and($html)->not->toContain('x-on:click="open = false"')
        ->not->toContain('x-data="{ open: true }"');
});

it('has the stage completed card keys in both languages', function () {
    foreach (['title', 'text', 'text_last', 'progress', 'percent', 'continue', 'view_roadmap', 'dashboard', 'close'] as $key) {
        expect(trans("project.stage_done.{$key}", [], 'en'))->not->toBe("project.stage_done.{$key}")
            ->and(trans("project.stage_done.{$key}", [], 'ar'))->not->toBe("project.stage_done.{$key}");
    }
});

it('ignores code sent in the complete request', function () {
    $code = stageZeroPassingCode();

    $this->actingAs($this->learner)
        ->post(route('stage-progress.complete', $this->build), [
            'html' => $code['html_code'], 'css' => $code['css_code'], 'js' => $code['js_code'],
            'html_code' => $code['html_code'], 'css_code' => $code['css_code'], 'js_code' => $code['js_code'],
        ])
        ->assertSessionHasErrors(['workspace']);

    expect($this->build->fresh()->status)->toBe('in_progress')
        ->and($this->build->fresh()->html_code)->toBeNull();
});

it('fails closed for a build step without a workspace', function () {
    StageBuild::where('stage_id', $this->build->stage_id)->delete();
    $this->build->update(stageZeroPassingCode());

    $this->actingAs($this->learner)
        ->post(route('stage-progress.complete', $this->build))
        ->assertSessionHasErrors(['workspace' => __('workspace.no_workspace')]);

    expect($this->build->fresh()->status)->toBe('in_progress')
        ->and(workspaceStep($this->project, 'navbar-guide')->status)->toBe('locked');
});

it('cannot skip a template stage that has no workspace', function () {
    $this->build->update(stageZeroPassingCode());
    finishStep($this->build->fresh());
    // Even with the Navbar guide finished, its build step has no stage_builds row yet
    finishStep(workspaceStep($this->project, 'navbar-guide'));
    $navbarBuild = workspaceStep($this->project, 'navbar-build');

    $this->actingAs($this->learner)
        ->post(route('stage-progress.complete', $navbarBuild))
        ->assertSessionHasErrors(['workspace' => __('workspace.no_workspace')]);

    expect($navbarBuild->fresh()->status)->toBe('in_progress')
        ->and(workspaceStep($this->project, 'hero-guide')->status)->toBe('locked');
});

// ───────────────────────── Tabs ─────────────────────────

it('completes a stage with tabs html and css with an empty js, and shows no js tab', function () {
    StageBuild::where('stage_id', $this->build->stage_id)->update([
        'tabs' => json_encode(['html', 'css']),
    ]);
    $code = stageZeroPassingCode();
    $this->build->update(['html_code' => $code['html_code'], 'css_code' => $code['css_code'], 'js_code' => '']);

    $this->actingAs($this->learner)->get(route('workspace.show', [$this->project, $this->build->stage]))
        ->assertDontSee('data-tab="js"', false);

    app(ProjectProgressService::class)->completeStage($this->build);

    expect($this->build->fresh()->status)->toBe('completed');
});

it('treats a visible tab with zero checks as optional', function () {
    $spec = StageBuild::where('stage_id', $this->build->stage_id)->first();
    $spec->update(['checks' => ['html' => $spec->checks['html'], 'css' => [], 'js' => []]]);
    $this->build->update(['html_code' => stageZeroPassingCode()['html_code'], 'css_code' => '', 'js_code' => '']);

    app(ProjectProgressService::class)->completeStage($this->build);

    expect($this->build->fresh()->status)->toBe('completed');
});

// ───────────────────────── The guide gate ─────────────────────────

it('continues from the guide to the workspace: completes the guide and unlocks the build', function () {
    $project = workspaceProject($this->learner);
    $guide = workspaceStep($project, 'intro-web-dev-guide');
    tryEveryChallenge($guide);
    $buildStage = workspaceStep($project, 'intro-web-dev-build')->stage;

    $this->actingAs($this->learner)->get(route('stage-guide.show', [$project, $guide->stage]))
        ->assertSee('action="'.route('stage-progress.complete', $guide).'"', false)
        ->assertDontSee('data-workspace-soon', false);

    $this->actingAs($this->learner)
        ->post(route('stage-progress.complete', $guide))
        ->assertRedirect(route('workspace.show', [$project, $buildStage]));

    expect($guide->fresh()->status)->toBe('completed')
        ->and(workspaceStep($project, 'intro-web-dev-build')->status)->toBe('in_progress');
});

it('disables the guide button and completes nothing when the stage has no workspace', function () {
    StageBuild::query()->delete();
    $project = workspaceProject($this->learner);
    $guide = workspaceStep($project, 'intro-web-dev-guide');
    tryEveryChallenge($guide);

    $this->actingAs($this->learner)->get(route('stage-guide.show', [$project, $guide->stage]))
        ->assertSee('data-workspace-soon', false)
        ->assertSee(__('stages.guide_page.workspace_soon'))
        ->assertDontSee('action="'.route('stage-progress.complete', $guide).'"', false);

    $this->actingAs($this->learner)
        ->post(route('stage-progress.complete', $guide))
        ->assertRedirect(route('stage-guide.show', [$project, $guide->stage]).'#workspace');

    expect($guide->fresh()->status)->toBe('in_progress')
        ->and(workspaceStep($project, 'intro-web-dev-build')->status)->toBe('locked');
});

// ───────────────────────── Seeder ─────────────────────────

it('seeds only the stage 0 workspace and stays idempotent', function () {
    $this->seed(StageBuildSeeder::class);

    $stageZero = Stage::where('slug', 'intro-web-dev-build')->firstOrFail();

    expect(StageBuild::count())->toBe(1)
        ->and(StageBuild::first()->stage_id)->toBe($stageZero->id)
        ->and(StageBuild::first()->tabs)->toBe(['html', 'css', 'js'])
        ->and(StageBuild::first()->mode)->toBe('document')
        ->and(StageBuild::first()->include_in_site)->toBeFalse();
});

it('drops the stage description from the roadmap once the stage is finished', function () {
    $description = __('catalog.stage_descriptions.intro-web-dev');
    $roadmap = route('projects.show', $this->project);

    // still in progress: the description says what the stage is about
    $this->actingAs($this->learner)->get($roadmap)->assertSee($description);

    finishStep($this->build);

    $this->actingAs($this->learner)->get($roadmap)
        ->assertOk()
        ->assertDontSee($description);
});
