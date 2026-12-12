<?php

use App\Models\Stage;
use App\Models\StageBuild;
use App\Models\Template;
use App\Services\ProjectProgressService;
use App\Support\GuideText;
use Database\Seeders\StageBuildSeeder;
use Database\Seeders\StageGuideSeeder;
use Database\Seeders\StageSeeder;
use Database\Seeders\TemplateSeeder;
use Illuminate\Support\Str;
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
        ->assertSee(__('project.stage_done.title', ['stage' => __('catalog.stages.intro-web-dev')]))
        ->assertSee(__('project.stage_done.text', ['name' => 'Alex', 'next' => __('catalog.stages.navbar')]))
        ->assertSee(__('project.stage_done.percent', ['percent' => 0]))
        ->assertSee(route('stage-guide.show', [$this->project, $navbarGuide->stage]))
        ->assertSee(__('project.stage_done.continue', ['next' => __('catalog.stages.navbar')]))
        ->assertSee(__('project.stage_done.dashboard'))
        ->assertDontSee('Stage 0')
        ->assertDontSee('completed!');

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
        ->toContain("card.querySelector('[data-stage-completed-primary]')?.focus()")
        ->toContain('overlay.remove()')
        ->and($html)->not->toContain('x-on:click="open = false"')
        ->not->toContain('x-data="{ open: true }"');
});

it('has the stage completed card keys in both languages', function () {
    foreach (['title', 'text', 'title_last', 'text_last', 'progress', 'percent', 'continue', 'view_site', 'view_roadmap', 'dashboard', 'close'] as $key) {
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
    // Even with the Navbar guide finished, a build step without a stage_builds row cannot be completed
    finishStep(workspaceStep($this->project, 'navbar-guide'));
    $navbarBuild = workspaceStep($this->project, 'navbar-build');
    StageBuild::where('stage_id', $navbarBuild->stage_id)->delete();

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

it('seeds a workspace for every build step and stays idempotent', function () {
    $this->seed(StageBuildSeeder::class);

    $stageZero = Stage::where('slug', 'intro-web-dev-build')->firstOrFail()->buildSpec;
    $navbar = Stage::where('slug', 'navbar-build')
        ->where('template_id', Template::where('slug', 'portfolio')->value('id'))
        ->firstOrFail()->buildSpec;
    $hero = Stage::where('slug', 'hero-build')
        ->where('template_id', Template::where('slug', 'portfolio')->value('id'))
        ->firstOrFail()->buildSpec;

    expect(StageBuild::count())->toBe(Stage::builds()->count())
        ->and(StageBuild::count())->toBe(12)
        ->and($stageZero->tabs)->toBe(['html', 'css', 'js'])
        ->and($stageZero->mode)->toBe('document')
        ->and($stageZero->include_in_site)->toBeFalse()
        ->and($navbar->tabs)->toBe(['html', 'css'])
        ->and($navbar->mode)->toBe('fragment')
        ->and($hero->tabs)->toBe(['html', 'css'])
        ->and($hero->mode)->toBe('fragment');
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

it('keeps the stage completed card to one small column: star, title, one line, progress, one button, a link', function (string $locale) {
    $this->build->update(stageZeroPassingCode());

    $html = $this->actingAs($this->learner)->withSession(['locale' => $locale])
        ->followingRedirects()
        ->post(route('stage-progress.complete', $this->build))
        ->getContent();
    $card = Str::between($html, 'data-stage-completed>', '<style>');

    expect($card)->toContain('max-w-[340px]')
        ->toContain('h-14 w-14')
        ->toContain('p-[22px]')
        ->and(substr_count($card, 'data-stage-completed-primary'))->toBe(1)
        ->and(substr_count($card, 'bg-[#502D55] px-5'))->toBe(1)
        ->and($card)->not->toContain('grid-cols-2')
        ->not->toContain('rounded-full bg-[#502D55] px')
        ->not->toContain('→')
        ->not->toContain('autofocus');
})->with(['en', 'ar']);

it('ends the project with "Project complete" and a link to the finished website', function () {
    $component = file_get_contents(resource_path('views/components/roadmap/stage-completed.blade.php'));

    expect($component)->toContain("__('project.stage_done.title_last')")
        ->toContain("__('project.stage_done.text_last')")
        ->toContain("__('project.stage_done.view_site')")
        ->toContain("route('workspace.show', [\$project, \$completedPart['build']->stage]).'#result'")
        ->and(file_get_contents(public_path('js/workspace/main.js')))->toContain("window.location.hash === '#result'")
        ->and(__('project.stage_done.title_last', [], 'en'))->toBe('Project complete')
        ->and(__('project.stage_done.text_last', [], 'en'))->toBe('Your website is ready.')
        ->and(__('project.stage_done.view_site', [], 'en'))->toBe('View my website');
});
