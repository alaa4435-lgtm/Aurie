<?php

use App\Models\Project;
use App\Models\Stage;
use App\Models\StageBuild;
use App\Models\StageProgress;
use App\Models\Template;
use App\Models\User;
use App\Services\StageBuildVerifier;
use Database\Seeders\StageBuildSeeder;
use Database\Seeders\StageGuideSeeder;
use Database\Seeders\StageSeeder;
use Database\Seeders\TemplateSeeder;

beforeEach(function () {
    $this->withoutVite();
    $this->seed([TemplateSeeder::class, StageSeeder::class, StageGuideSeeder::class, StageBuildSeeder::class]);

    $this->about = Stage::query()
        ->where('template_id', Template::where('slug', 'portfolio')->value('id'))
        ->where('slug', 'about-build')
        ->firstOrFail()
        ->buildSpec;
});

/**
 * @return array{tabs: array<string, array{passed: bool, checks: list<array{passed: bool, message: string, html: string}>}>, all_passed: bool}
 */
function verifyAbout(StageBuild $build, string $html, string $css): array
{
    return app(StageBuildVerifier::class)->verify($build, ['html' => $html, 'css' => $css]);
}

/**
 * Open the about build step for a new learner (everything before it done).
 *
 * @return array{0: User, 1: Project, 2: StageProgress}
 */
function openAboutBuild(): array
{
    $learner = workspaceLearner();
    $project = workspaceProject($learner);

    foreach (['intro-web-dev-guide', 'intro-web-dev-build', 'navbar-guide', 'navbar-build', 'hero-guide', 'hero-build', 'about-guide'] as $slug) {
        finishStep(workspaceStep($project, $slug));
    }

    return [$learner, $project, workspaceStep($project, 'about-build')];
}

it('gives the portfolio about section a workspace of its own: a fragment with html and css tabs', function () {
    expect($this->about)->not->toBeNull()
        ->and($this->about->mode)->toBe(StageBuild::MODE_FRAGMENT)
        ->and($this->about->include_in_site)->toBeTrue()
        ->and($this->about->visibleTabs())->toBe(['html', 'css'])
        ->and($this->about->instructions('ar'))->toHaveCount(count($this->about->instructions('en')));

    foreach ($this->about->checks as $checks) {
        expect(count($checks))->toBeLessThanOrEqual(5);

        foreach ($checks as $check) {
            expect($check['message_en'])->not->toBeEmpty()
                ->and($check['message_ar'])->not->toBeEmpty();
        }
    }
});

it('starts from hints only: the learner writes the section, the starter passes nothing', function () {
    $result = verifyAbout($this->about, $this->about->starterFor('html'), $this->about->starterFor('css'));

    expect($this->about->starterFor('html'))->not->toContain('</section>')
        ->and($this->about->starterFor('css'))->not->toContain('{')
        ->and(collect($result['tabs'])->flatMap(fn (array $tab) => $tab['checks'])->where('passed', true))->toBeEmpty()
        ->and($result['all_passed'])->toBeFalse();
});

it('accepts the learner\'s own about section: their words, skills, colours and way of writing css', function () {
    $code = aboutPassingCode();

    expect(verifyAbout($this->about, $code['html_code'], $code['css_code'])['all_passed'])->toBeTrue();
});

it('accepts the about section written like in the guide lessons', function () {
    $html = '<section id="about"><h2>About me</h2><p>I am a student who loves design and code.</p><ul class="skills"><li>HTML</li><li>CSS</li><li>JavaScript</li></ul></section>';
    $css = <<<'CSS'
        .skills { display: flex; flex-wrap: wrap; gap: 8px; list-style: none; padding: 0; }
        .skills li { background: peachpuff; padding: 4px 12px; border-radius: 999px; }
        CSS;

    expect(verifyAbout($this->about, $html, $css)['all_passed'])->toBeTrue();
});

it('points at what is still missing', function (string $html, string $css, string $failing) {
    $result = verifyAbout($this->about, $html, $css);
    $failed = collect($result['tabs'])->flatMap(fn (array $tab) => $tab['checks'])->reject(fn (array $check) => $check['passed'])->pluck('message');

    expect($result['all_passed'])->toBeFalse()
        ->and($failed->implode("\n"))->toContain($failing);
})->with([
    'no about id' => [
        str_replace('id="about"', 'id="me"', aboutPassingCode()['html_code']), aboutPassingCode()['css_code'], '<section id="about">',
    ],
    'an empty title' => [
        str_replace('>Who I am<', '><', aboutPassingCode()['html_code']), aboutPassingCode()['css_code'], '<h2>',
    ],
    'no paragraph' => [
        str_replace('<p>I study computer science and I like drawing.</p>', '', aboutPassingCode()['html_code']), aboutPassingCode()['css_code'], '<p>',
    ],
    'only two skills' => [
        str_replace(['<li>CSS</li>', '<li>Teamwork</li>'], '', aboutPassingCode()['html_code']), aboutPassingCode()['css_code'], 'at least three skills',
    ],
    'an empty skill' => [
        str_replace('<li>CSS</li>', '<li></li>', aboutPassingCode()['html_code']), aboutPassingCode()['css_code'], 'at least three skills',
    ],
    'a list without the skills class' => [
        str_replace(' class="skills"', '', aboutPassingCode()['html_code']), aboutPassingCode()['css_code'], '<ul class="skills">',
    ],
    'a row that does not wrap' => [
        aboutPassingCode()['html_code'], str_replace(' flex-wrap: wrap;', '', aboutPassingCode()['css_code']), 'flex-wrap: wrap;',
    ],
    'bullets kept' => [
        aboutPassingCode()['html_code'], str_replace('list-style-type: none; ', '', aboutPassingCode()['css_code']), 'list-style: none;',
    ],
    'no tag background' => [
        aboutPassingCode()['html_code'], str_replace('background-color: lavender; ', '', aboutPassingCode()['css_code']), 'background: peachpuff;',
    ],
    'square tags' => [
        aboutPassingCode()['html_code'], str_replace(' border-radius: 6px;', '', aboutPassingCode()['css_code']), 'border-radius: 999px;',
    ],
    'css only in a comment' => [
        aboutPassingCode()['html_code'], '/* .skills { display: flex; flex-wrap: wrap; } */', 'flex-wrap: wrap;',
    ],
]);

it('does not count tag styles on the list itself for each skill', function () {
    $css = '.skills { display: flex; flex-wrap: wrap; list-style: none; background: lavender; padding: 8px; border-radius: 8px; }';
    $checks = collect(verifyAbout($this->about, aboutPassingCode()['html_code'], $css)['tabs']['css']['checks']);

    expect($checks->where('passed', true))->toHaveCount(2);
});

it('opens the about workspace with the html and css tabs and the hints', function () {
    [$learner, $project, $build] = openAboutBuild();

    $this->actingAs($learner)
        ->get(route('workspace.show', [$project, $build->stage]))
        ->assertSuccessful()
        ->assertSee('Your about section: write it your way')
        ->assertSee('The skills in a row that wraps to a new line')
        ->assertDontSee('data-page-title', false)
        ->assertDontSee('data-tab="js"', false);
});

it('completes the about section with the learner\'s own code and unlocks the projects guide', function () {
    [$learner, , $build] = openAboutBuild();
    $build->update(aboutPassingCode());

    $this->actingAs($learner)
        ->post(route('stage-progress.complete', $build))
        ->assertSessionHasNoErrors();

    expect($build->fresh()->status)->toBe('completed')
        ->and(workspaceStep($build->project, 'projects-guide')->status)->toBe('in_progress');
});

it('refuses to complete the about section while a check fails', function () {
    [$learner, , $build] = openAboutBuild();
    $build->update(['html_code' => '<section id="about"><h2>Me</h2></section>', 'css_code' => '']);

    $this->actingAs($learner)
        ->post(route('stage-progress.complete', $build))
        ->assertSessionHasErrors('workspace');

    expect($build->fresh()->status)->toBe('in_progress')
        ->and(workspaceStep($build->project, 'projects-guide')->status)->toBe('locked');
});
