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

    $this->hero = Stage::query()
        ->where('template_id', Template::where('slug', 'portfolio')->value('id'))
        ->where('slug', 'hero-build')
        ->firstOrFail()
        ->buildSpec;
});

/**
 * @return array{tabs: array<string, array{passed: bool, checks: list<array{passed: bool, message: string, html: string}>}>, all_passed: bool}
 */
function verifyHero(StageBuild $build, string $html, string $css): array
{
    return app(StageBuildVerifier::class)->verify($build, ['html' => $html, 'css' => $css]);
}

/**
 * Open the hero build step for a new learner (Stage 0, the navbar and the hero guide done).
 *
 * @return array{0: User, 1: Project, 2: StageProgress}
 */
function openHeroBuild(): array
{
    $learner = workspaceLearner();
    $project = workspaceProject($learner);

    foreach (['intro-web-dev-guide', 'intro-web-dev-build', 'navbar-guide', 'navbar-build', 'hero-guide'] as $slug) {
        finishStep(workspaceStep($project, $slug));
    }

    return [$learner, $project, workspaceStep($project, 'hero-build')];
}

it('gives the portfolio hero a workspace of its own: a fragment with html and css tabs', function () {
    expect($this->hero)->not->toBeNull()
        ->and($this->hero->mode)->toBe(StageBuild::MODE_FRAGMENT)
        ->and($this->hero->include_in_site)->toBeTrue()
        ->and($this->hero->visibleTabs())->toBe(['html', 'css'])
        ->and($this->hero->instructions('ar'))->toHaveCount(count($this->hero->instructions('en')));

    foreach ($this->hero->checks as $checks) {
        expect(count($checks))->toBeLessThanOrEqual(5);

        foreach ($checks as $check) {
            expect($check['message_en'])->not->toBeEmpty()
                ->and($check['message_ar'])->not->toBeEmpty();
        }
    }
});

it('starts from hints only: the learner writes the hero, the starter passes nothing', function () {
    $result = verifyHero($this->hero, $this->hero->starterFor('html'), $this->hero->starterFor('css'));

    expect($this->hero->starterFor('html'))->not->toContain('</section>')
        ->and($this->hero->starterFor('css'))->not->toContain('{')
        ->and(collect($result['tabs'])->flatMap(fn (array $tab) => $tab['checks'])->where('passed', true))->toBeEmpty()
        ->and($result['all_passed'])->toBeFalse();
});

it('accepts the learner\'s own hero: their name, words, colours and way of writing css', function () {
    $code = heroPassingCode();

    expect(verifyHero($this->hero, $code['html_code'], $code['css_code'])['all_passed'])->toBeTrue();
});

it('accepts the hero written like in the guide lessons', function () {
    $html = '<section class="hero"><h1>Hi, I am Sara</h1><p>I design simple websites.</p><a class="btn" href="#projects">See my work</a></section>';
    $css = <<<'CSS'
        .hero { text-align: center; padding: 40px 20px; }
        .hero h1 { font-size: 48px; margin: 0 0 12px; }
        .hero p { font-size: 20px; color: darkslategray; }
        .hero { background-color: lavender; background-image: url("/images/guide/hero.svg"); background-size: cover; background-position: center; }
        .btn { display: inline-block; background: purple; color: white; padding: 12px 28px; border-radius: 8px; text-decoration: none; }
        .btn:hover { background: indigo; }
        CSS;

    expect(verifyHero($this->hero, $html, $css)['all_passed'])->toBeTrue();
});

it('points at what is still missing', function (string $html, string $css, string $failing) {
    $result = verifyHero($this->hero, $html, $css);
    $failed = collect($result['tabs'])->flatMap(fn (array $tab) => $tab['checks'])->reject(fn (array $check) => $check['passed'])->pluck('message');

    expect($result['all_passed'])->toBeFalse()
        ->and($failed->implode("\n"))->toContain($failing);
})->with([
    'no hero class' => [
        str_replace('class="hero"', 'class="intro"', heroPassingCode()['html_code']), heroPassingCode()['css_code'], '<section class="hero">',
    ],
    'an empty h1' => [
        str_replace('>Lina Ahmed<', '><', heroPassingCode()['html_code']), heroPassingCode()['css_code'], '<h1>',
    ],
    'no sentence' => [
        str_replace('<p>I make small games for the web.</p>', '', heroPassingCode()['html_code']), heroPassingCode()['css_code'], '<p>',
    ],
    'button to the wrong place' => [
        str_replace('#projects', '#contact', heroPassingCode()['html_code']), heroPassingCode()['css_code'], 'href="#projects"',
    ],
    'a link without class btn' => [
        str_replace(' class="btn"', '', heroPassingCode()['html_code']), heroPassingCode()['css_code'], 'class="btn"',
    ],
    'text not centered' => [
        heroPassingCode()['html_code'], str_replace('text-align: center;', 'text-align: left;', heroPassingCode()['css_code']), 'text-align: center;',
    ],
    'no title size' => [
        heroPassingCode()['html_code'], str_replace('.hero h1 { font-size: 3rem; }', '', heroPassingCode()['css_code']), 'font-size: 48px;',
    ],
    'no background' => [
        heroPassingCode()['html_code'], str_replace(' background: peachpuff;', '', heroPassingCode()['css_code']), 'background-color: lavender;',
    ],
    'a plain link' => [
        heroPassingCode()['html_code'], str_replace('padding: 10px 24px;', '', heroPassingCode()['css_code']), 'padding: 12px 28px;',
    ],
    'no hover' => [
        heroPassingCode()['html_code'], str_replace('.btn:hover { background-color: darkslategray; }', '', heroPassingCode()['css_code']), '.btn:hover',
    ],
    'css only in a comment' => [
        heroPassingCode()['html_code'], '/* .hero { text-align: center; padding: 40px; } */', 'text-align: center;',
    ],
]);

it('does not count the background of the page for the hero', function () {
    $css = str_replace(' background: peachpuff;', '', heroPassingCode()['css_code'])."\nbody { background: peachpuff; }";

    expect(verifyHero($this->hero, heroPassingCode()['html_code'], $css)['all_passed'])->toBeFalse();
});

it('opens the hero workspace with the html and css tabs and the hints', function () {
    [$learner, $project, $build] = openHeroBuild();

    $this->actingAs($learner)
        ->get(route('workspace.show', [$project, $build->stage]))
        ->assertSuccessful()
        ->assertSee('Your hero: write it your way')
        ->assertSee('The hero text in the middle, with space inside')
        ->assertDontSee('data-page-title', false)
        ->assertDontSee('data-tab="js"', false);
});

it('completes the hero with the learner\'s own code and unlocks the about guide', function () {
    [$learner, , $build] = openHeroBuild();
    $build->update(heroPassingCode());

    $this->actingAs($learner)
        ->post(route('stage-progress.complete', $build))
        ->assertSessionHasNoErrors();

    expect($build->fresh()->status)->toBe('completed')
        ->and(workspaceStep($build->project, 'about-guide')->status)->toBe('in_progress');
});

it('refuses to complete the hero while a check fails', function () {
    [$learner, , $build] = openHeroBuild();
    $build->update(['html_code' => '<section class="hero"><h1>Lina</h1></section>', 'css_code' => '']);

    $this->actingAs($learner)
        ->post(route('stage-progress.complete', $build))
        ->assertSessionHasErrors('workspace');

    expect($build->fresh()->status)->toBe('in_progress')
        ->and(workspaceStep($build->project, 'about-guide')->status)->toBe('locked');
});
