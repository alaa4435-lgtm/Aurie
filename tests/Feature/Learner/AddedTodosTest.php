<?php

use App\Models\Certificate;
use App\Models\Project;
use App\Models\Stage;
use App\Models\StageBuild;
use App\Models\StageProgress;
use App\Services\AiAssistantService;
use App\Services\ProjectSolver;
use App\Services\StageBuildVerifier;
use App\Support\AddedTodos;
use App\Support\GuideSolutions;
use Database\Seeders\StageBuildSeeder;
use Database\Seeders\StageGuideSeeder;
use Database\Seeders\StageSeeder;
use Database\Seeders\TemplateSeeder;

/**
 * What learners get from the to-dos the admin added to a workspace (stage_builds.added_todos): guidance never blocks,
 * a required one blocks only the stage it is on, and a finished stage stays finished.
 */
beforeEach(function () {
    $this->withoutVite();
    $this->seed([TemplateSeeder::class, StageSeeder::class, StageGuideSeeder::class, StageBuildSeeder::class]);
    $this->learner = workspaceLearner();
});

/**
 * @param  array<string, mixed>  $fields
 * @return array<string, mixed>
 */
function requiredTodo(array $fields = []): array
{
    return ['id' => 'added-a', 'en' => 'Add a `<small>` note.', 'ar' => 'أضف ملاحظة `<small>`.', 'required' => true, 'type' => 'count', 'selector' => 'small', 'min' => 1, 'example' => '<small>Note</small>', ...$fields];
}

function buildOf(string $slug, string $template = 'portfolio'): StageBuild
{
    return Stage::query()->where('slug', $slug)
        ->when($slug !== 'intro-web-dev-build', fn ($query) => $query->whereHas('template', fn ($query) => $query->where('slug', $template)))
        ->firstOrFail()->buildSpec;
}

/**
 * A project whose steps are finished up to this one, which is open and holds passing code.
 */
function projectAt(string $slug): Project
{
    $project = workspaceProject(test()->learner);
    app(ProjectSolver::class)->solve($project, $slug);
    workspaceStep($project, $slug)->update(partPassingCode('portfolio', str_replace('-build', '', $slug)));

    return $project;
}

function completeAsLearner(StageProgress $step)
{
    return test()->actingAs(test()->learner)->from(route('workspace.show', [$step->project_id, $step->stage_id]))->post(route('stage-progress.complete', $step));
}

function verifyStep(StageProgress $step)
{
    return test()->actingAs(test()->learner)->postJson(route('stage-progress.verify', $step), [
        'html' => $step->html_code, 'css' => $step->css_code, 'js' => $step->js_code,
    ])->assertOk();
}

// ───────────────────────── Guidance ─────────────────────────

it('shows a guidance to-do under the list and never checks it', function () {
    $project = projectAt('hero-build');
    $step = workspaceStep($project, 'hero-build');
    $checks = count($step->stage->buildSpec->checks['html']);
    $step->stage->buildSpec->update(['added_todos' => ['html' => [['id' => 'added-a', 'en' => 'Read your text aloud.', 'ar' => 'اقرأ نصك بصوت مسموع.', 'required' => false]]]]);

    $this->actingAs($this->learner)->get(route('workspace.show', [$project, $step->stage]))->assertOk()->assertSee('Read your text aloud.');
    expect(verifyStep($step)->json('tabs.html.checks'))->toHaveCount($checks);

    completeAsLearner($step)->assertSessionHasNoErrors();
    expect($step->fresh()->isCompleted())->toBeTrue();
});

// ───────────────────────── Required, stage still open ─────────────────────────

it('asks for a required to-do while the stage is open, and lets the learner finish with its example', function () {
    $project = projectAt('hero-build');
    $step = workspaceStep($project, 'hero-build');
    $code = $step->only(['html_code', 'css_code', 'js_code']);

    // The page was already open when the admin saved it: the next check and Complete ask for it, the code stays
    $step->stage->buildSpec->update(['added_todos' => ['html' => [requiredTodo()]]]);
    $step = $step->fresh();

    $check = collect(verifyStep($step)->assertJsonPath('all_passed', false)->json('tabs.html.checks'))->last();
    expect($check['passed'])->toBeFalse()->and($check['message'])->toBe('Add a `<small>` note.');

    completeAsLearner($step)->assertSessionHasErrors(['workspace' => 'Add a `<small>` note.']);
    expect($step->fresh()->isInProgress())->toBeTrue()
        ->and($step->fresh()->only(['html_code', 'css_code', 'js_code']))->toBe($code)
        ->and(Certificate::query()->where('stage_id', $step->stage_id)->exists())->toBeFalse();

    $step->update(['html_code' => $code['html_code'].'<small>Hi</small>']);
    completeAsLearner($step)->assertSessionHasNoErrors();
    expect($step->fresh()->isCompleted())->toBeTrue()
        ->and(Certificate::query()->where('stage_id', $step->stage_id)->count())->toBe(1);
});

it('lets the learner finish at once when the to-do is removed or becomes guidance', function (?array $todos) {
    $step = workspaceStep(projectAt('hero-build'), 'hero-build');
    $build = $step->stage->buildSpec;
    $build->update(['added_todos' => ['html' => [requiredTodo()]]]);
    completeAsLearner($step)->assertSessionHasErrors('workspace');

    $build->update(['added_todos' => $todos]);
    completeAsLearner($step->fresh())->assertSessionHasNoErrors();

    expect($step->fresh()->isCompleted())->toBeTrue();
})->with([
    'removed' => [null],
    'guidance' => [['html' => [['id' => 'added-a', 'en' => 'Optional now.', 'ar' => 'اختيارية الآن.', 'required' => false]]]],
]);

it('skips a required to-do that can never be checked, so it stops nobody', function (string $file, array $fields) {
    $step = workspaceStep(projectAt('hero-build'), 'hero-build');
    $step->stage->buildSpec->update(['added_todos' => [$file => [requiredTodo($fields)]]]);

    completeAsLearner($step->fresh())->assertSessionHasNoErrors();
    expect($step->fresh()->isCompleted())->toBeTrue();
})->with([
    'broken selector' => ['html', ['selector' => 'h1[']],
    'unknown check' => ['html', ['type' => 'magic']],
    'a file the stage does not show' => ['js', []],
    'a title in a part of a page' => ['html', ['type' => 'title']],
    'no address' => ['html', ['type' => 'link', 'href' => '']],
]);

it('checks every kind of required to-do', function (string $file, array $fields, string $passes, string $fails) {
    $build = buildOf($fields['type'] === 'title' ? 'intro-web-dev-build' : 'hero-build');
    $build->added_todos = [$file => [requiredTodo([...$fields, 'example' => $passes])]];
    $build->checks = [];
    $solution = AddedTodos::solution($build);
    $verify = fn (array $code): bool => app(StageBuildVerifier::class)->verify($build->forLearner(new StageProgress(['status' => StageProgress::STATUS_IN_PROGRESS])), $code)['all_passed'];
    $html = $file === 'css' ? '<p class="box">Hi</p>' : null;

    expect($verify(['html' => $html ?? $passes, 'css' => $file === 'css' ? $passes : '']))->toBeTrue()
        ->and($verify(['html' => $html ?? $fails, 'css' => $file === 'css' ? $fails : '']))->toBeFalse()
        ->and($solution[$file.'_code'])->toContain($passes);
})->with([
    'title' => ['html', ['type' => 'title'], '<title>Mine</title>', '<title> </title>'],
    'count' => ['html', ['type' => 'count', 'selector' => 'li', 'min' => 2], '<li>a</li><li>b</li>', '<li>a</li>'],
    'text' => ['html', ['type' => 'text', 'selector' => '.note'], '<p class="note">Hi</p>', '<p class="note"></p>'],
    'link' => ['html', ['type' => 'link', 'href' => '#top'], '<a href="#top">Up</a>', '<a href="#down">Down</a>'],
    'css, any value' => ['css', ['type' => 'css', 'selector' => '.box', 'property' => 'color'], 'p { color: red; }', 'p { margin: 0; }'],
    'css, one value' => ['css', ['type' => 'css', 'selector' => '.box', 'property' => 'text-align', 'value' => 'center'], '.box { text-align: center; }', '.box { text-align: left; }'],
    'css, written as a shorthand' => ['css', ['type' => 'css', 'selector' => '.box', 'property' => 'background-color'], '.box { background: gold; }', '.box { color: gold; }'],
]);

// ───────────────────────── Finished learners ─────────────────────────

it('keeps a finished stage finished: optional in the workspace, not checked, one certificate', function () {
    $project = projectAt('hero-build');
    $step = workspaceStep($project, 'hero-build');
    completeAsLearner($step)->assertSessionHasNoErrors();
    $certificate = Certificate::query()->where('stage_id', $step->stage_id)->sole();
    $before = $step->fresh()->toArray();

    $step->stage->buildSpec->update(['added_todos' => ['html' => [requiredTodo()]]]);

    $this->actingAs($this->learner)->get(route('workspace.show', [$project, $step->stage]))->assertOk()->assertSee('note.</li>', false);
    verifyStep($step->fresh())->assertJsonPath('all_passed', true);

    expect($step->fresh()->toArray())->toBe($before)
        ->and(Certificate::query()->where('stage_id', $step->stage_id)->sole()->is($certificate))->toBeTrue()
        ->and(workspaceStep($project, 'about-guide')->isInProgress())->toBeTrue();
});

it('lets a finished website be edited, published and published again', function () {
    $project = workspaceProject($this->learner);
    app(ProjectSolver::class)->solve($project);

    foreach (['navbar-build', 'hero-build', 'footer-build'] as $slug) {
        buildOf($slug)->update(['added_todos' => ['html' => [requiredTodo()], 'css' => [requiredTodo(['type' => 'css', 'selector' => 'body', 'property' => 'opacity', 'value' => '1', 'example' => 'body { opacity: 1; }'])]]]);
    }

    $this->actingAs($this->learner)->post(route('projects.publish', $project->fresh()))->assertSessionHas('published');

    $step = workspaceStep($project, 'hero-build');
    $step->update(['html_code' => str_replace('</section>', '<p>More</p></section>', $step->html_code)]);
    $this->post(route('projects.publish', $project->fresh()))->assertSessionHas('published');

    expect($project->deployment()->firstOrFail()->html)->toContain('<p>More</p>');
});

it('asks for the to-do in a second project that is still open, not in the finished one', function () {
    $first = projectAt('hero-build');
    completeAsLearner(workspaceStep($first, 'hero-build'))->assertSessionHasNoErrors();
    $second = projectAt('hero-build');
    buildOf('hero-build')->update(['added_todos' => ['html' => [requiredTodo()]]]);

    verifyStep(workspaceStep($first, 'hero-build'))->assertJsonPath('all_passed', true);
    verifyStep(workspaceStep($second, 'hero-build'))->assertJsonPath('all_passed', false);
});

// ───────────────────────── The solution, the demo, the AI mentor ─────────────────────────

it('finishes every stage with the sample solution and the examples, like demo:learner', function (string $template) {
    StageBuild::query()->get()->each(fn (StageBuild $build) => $build->update(['added_todos' => ['html' => [requiredTodo()]]]));
    $project = workspaceProject($this->learner, $template);
    app(ProjectSolver::class)->solve($project);

    expect($project->fresh()->hasEveryStageCompleted())->toBeTrue();
})->with(['portfolio', 'landing-page']);

it('has a sample solution for every build stage', function () {
    foreach (Stage::builds()->with(['template', 'buildSpec'])->get() as $stage) {
        expect(GuideSolutions::ofStage($stage))->not->toBeNull();
        $solution = AddedTodos::solution($stage->buildSpec);
        expect(app(StageBuildVerifier::class)->verify($stage->buildSpec, ['html' => $solution['html_code'], 'css' => $solution['css_code'], 'js' => $solution['js_code']])['all_passed'])->toBeTrue();
    }
});

it('tells the AI mentor about required to-dos of an open stage, never about guidance or a finished stage', function () {
    config(['ai.enabled' => false]); // the open requirements are the server's own answer; the model is never asked
    $step = workspaceStep(projectAt('hero-build'), 'hero-build');
    $step->stage->buildSpec->update(['added_todos' => ['html' => [requiredTodo(), ['id' => 'added-b', 'en' => 'Only an idea.', 'ar' => 'فكرة فقط.', 'required' => false]]]]);
    $ask = fn (): array => app(AiAssistantService::class)->check($this->learner, $step->fresh(), ['html' => $step->html_code, 'css' => $step->css_code, 'js' => $step->js_code]);

    expect($ask()['passed'])->toBeFalse()
        ->and(array_column($ask()['unmet'], 'message'))->toBe(['Add a `<small>` note.']);

    $step->update(['status' => StageProgress::STATUS_COMPLETED]);
    expect($ask()['passed'])->toBeTrue();
});

it('never writes the added checks into the original ones', function () {
    $build = buildOf('hero-build');
    $build->added_todos = ['html' => [requiredTodo()]];
    $checks = $build->checks;

    $learnerBuild = $build->forLearner(new StageProgress(['status' => StageProgress::STATUS_IN_PROGRESS]));

    expect($learnerBuild->checks['html'])->toHaveCount(count($checks['html']) + 1)
        ->and($build->checks)->toBe($checks)
        ->and(array_keys(collect($learnerBuild->checks['html'])->last()))->toEqualCanonicalizing(['type', 'selector', 'min', 'message_en', 'message_ar']);
});
