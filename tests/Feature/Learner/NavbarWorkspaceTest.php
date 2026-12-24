<?php

use App\Models\Stage;
use App\Models\StageBuild;
use App\Models\Template;
use App\Services\StageBuildVerifier;
use Database\Seeders\StageBuildSeeder;
use Database\Seeders\StageGuideSeeder;
use Database\Seeders\StageSeeder;
use Database\Seeders\TemplateSeeder;

beforeEach(function () {
    $this->withoutVite();
    $this->seed([TemplateSeeder::class, StageSeeder::class, StageGuideSeeder::class, StageBuildSeeder::class]);

    $this->navbar = Stage::query()
        ->where('template_id', Template::where('slug', 'portfolio')->value('id'))
        ->where('slug', 'navbar-build')
        ->firstOrFail()
        ->buildSpec;
});

/**
 * @return array{tabs: array<string, array{passed: bool, checks: list<array{passed: bool, message: string, html: string}>}>, all_passed: bool}
 */
function verifyNavbar(StageBuild $build, string $html, string $css): array
{
    return app(StageBuildVerifier::class)->verify($build, ['html' => $html, 'css' => $css]);
}

it('gives the portfolio navbar a workspace of its own: a fragment with html and css tabs', function () {
    expect($this->navbar)->not->toBeNull()
        ->and($this->navbar->mode)->toBe(StageBuild::MODE_FRAGMENT)
        ->and($this->navbar->include_in_site)->toBeTrue()
        ->and($this->navbar->visibleTabs())->toBe(['html', 'css'])
        ->and($this->navbar->instructions('ar'))->toHaveCount(count($this->navbar->instructions('en')));

    foreach ($this->navbar->checks as $checks) {
        foreach ($checks as $check) {
            expect($check['message_en'])->not->toBeEmpty()
                ->and($check['message_ar'])->not->toBeEmpty();
        }
    }
});

it('starts from hints only: the learner writes the navbar, the starter passes nothing', function () {
    $result = verifyNavbar($this->navbar, $this->navbar->starterFor('html'), $this->navbar->starterFor('css'));

    expect($this->navbar->starterFor('html'))->not->toContain('</nav>')
        ->and(learnerHints($this->navbar->starterFor('css')))->not->toContain('{')
        ->and(collect($result['tabs'])->flatMap(fn (array $tab) => $tab['checks'])->where('passed', true))->toBeEmpty()
        ->and($result['all_passed'])->toBeFalse();
});

it('accepts the learner\'s own navbar: their name, words, colours and way of writing css', function () {
    $code = navbarPassingCode();

    expect(verifyNavbar($this->navbar, $code['html_code'], $code['css_code'])['all_passed'])->toBeTrue();
});

it('accepts the navbar written like in the guide', function () {
    $html = '<nav><span class="logo">Sara</span><ul><li><a href="#about">About</a></li><li><a href="#projects">Projects</a></li><li><a href="#contact">Contact</a></li></ul></nav>';
    $css = "nav { display: flex; justify-content: space-between; align-items: center; background: #2d2a26; padding: 16px 32px; }\nul { display: flex; gap: 20px; list-style: none; margin: 0; padding: 0; }\na, .logo { color: white; text-decoration: none; }\na:hover { color: #f6dbc0; }";

    expect(verifyNavbar($this->navbar, $html, $css)['all_passed'])->toBeTrue();
});

it('accepts css written for the learner\'s own class or id, not only for the tag name', function (string $navAttribute, string $nav, string $list) {
    $html = "<nav {$navAttribute}><span class=\"logo\">Lina</span><ul class=\"links\"><li><a href=\"#about\">Me</a></li><li><a href=\"#projects\">Work</a></li><li><a href=\"#contact\">Hi</a></li></ul></nav>";
    $css = "{$nav} { display: flex; background: #1e3a5f; padding: 16px; }\n{$list} { display: flex; list-style: none; }\n{$nav} a, .logo { color: white; }\n{$nav} a:hover { color: gold; }";

    expect(verifyNavbar($this->navbar, $html, $css)['all_passed'])->toBeTrue();
})->with([
    'nav' => ['', 'nav', 'ul'],
    '.menu' => ['class="menu"', '.menu', '.menu ul'],
    '#main-nav' => ['id="main-nav"', '#main-nav', '.links'],
]);

it('does not accept a class rule when the class is on another element', function () {
    $html = '<nav><span class="logo">Lina</span><ul class="menu"><li><a href="#about">Me</a></li><li><a href="#projects">Work</a></li><li><a href="#contact">Hi</a></li></ul></nav>';
    $css = ".menu { display: flex; list-style: none; background: red; padding: 8px; }\nnav a:hover { color: gold; }";
    $nav = collect(verifyNavbar($this->navbar, $html, $css)['tabs']['css']['checks']);

    // .menu is the list: bullets and hover pass; the row (needs the nav too), background + space and link colour do not
    expect($nav->where('passed', false)->pluck('message')->implode("\n"))
        ->toContain('nav { display: flex; }')
        ->toContain('nav { background: black; padding: 16px 32px; }')
        ->toContain('nav a, .logo { color: white; }')
        ->and($nav->where('passed', true))->toHaveCount(2);
});

it('points at what is still missing', function (string $html, string $css, string $failing) {
    $result = verifyNavbar($this->navbar, $html, $css);
    $failed = collect($result['tabs'])->flatMap(fn (array $tab) => $tab['checks'])->reject(fn (array $check) => $check['passed'])->pluck('message');

    expect($result['all_passed'])->toBeFalse()
        ->and($failed->implode("\n"))->toContain($failing);
})->with([
    'no contact link' => [
        str_replace('#contact', '#hello', navbarPassingCode()['html_code']), navbarPassingCode()['css_code'], 'Still missing: `#contact`.',
    ],
    'two navs' => [
        navbarPassingCode()['html_code'].'<nav></nav>', navbarPassingCode()['css_code'], 'one `<nav>`',
    ],
    'an empty logo' => [
        str_replace('>Lina<', '><', navbarPassingCode()['html_code']), navbarPassingCode()['css_code'], 'class="logo"',
    ],
    'links not in a list' => [
        '<nav><span class="logo">Lina</span><a href="#about">Me</a><a href="#projects">Work</a><a href="#contact">Hi</a></nav>', navbarPassingCode()['css_code'], '<ul>',
    ],
    'nav as a block' => [
        navbarPassingCode()['html_code'], str_replace('nav { display: flex;', 'nav { display: block;', navbarPassingCode()['css_code']), 'nav { display: flex; }',
    ],
    'bullets kept' => [
        navbarPassingCode()['html_code'], str_replace('list-style-type: none;', '', navbarPassingCode()['css_code']), 'list-style: none;',
    ],
    'no hover' => [
        navbarPassingCode()['html_code'], str_replace('nav a:hover { color: gold; }', '', navbarPassingCode()['css_code']), 'a:hover',
    ],
    'css only in a comment' => [
        navbarPassingCode()['html_code'], '/* nav { display: flex; background: red; padding: 8px; } */', 'nav { display: flex; }',
    ],
]);

it('opens the navbar workspace with the html and css tabs and the hints', function () {
    $learner = workspaceLearner();
    $project = workspaceProject($learner);

    foreach (['intro-web-dev-guide', 'intro-web-dev-build', 'navbar-guide'] as $slug) {
        finishStep(workspaceStep($project, $slug));
    }

    $build = workspaceStep($project, 'navbar-build');

    $this->actingAs($learner)
        ->get(route('workspace.show', [$project, $build->stage]))
        ->assertSuccessful()
        ->assertSee('Your navigation bar: write it your way')
        ->assertSee('The logo and the links on one row')
        // a fragment has no <title>, so there is no page-title badge above the preview
        ->assertDontSee('data-page-title', false)
        ->assertDontSee('data-tab="js"', false);
});

it('completes the navbar with the learner\'s own code and unlocks the hero guide', function () {
    $learner = workspaceLearner();
    $project = workspaceProject($learner);

    foreach (['intro-web-dev-guide', 'intro-web-dev-build', 'navbar-guide'] as $slug) {
        finishStep(workspaceStep($project, $slug));
    }

    $build = workspaceStep($project, 'navbar-build');
    $build->update(navbarPassingCode());

    $this->actingAs($learner)
        ->post(route('stage-progress.complete', $build))
        ->assertSessionHasNoErrors();

    expect($build->fresh()->status)->toBe('completed')
        ->and(workspaceStep($project, 'hero-guide')->status)->toBe('in_progress');
});

it('refuses to complete the navbar while a check fails', function () {
    $learner = workspaceLearner();
    $project = workspaceProject($learner);

    foreach (['intro-web-dev-guide', 'intro-web-dev-build', 'navbar-guide'] as $slug) {
        finishStep(workspaceStep($project, $slug));
    }

    $build = workspaceStep($project, 'navbar-build');
    $build->update(['html_code' => '<nav><span class="logo">Lina</span></nav>', 'css_code' => '']);

    $this->actingAs($learner)
        ->post(route('stage-progress.complete', $build))
        ->assertSessionHasErrors('workspace');

    expect($build->fresh()->status)->toBe('in_progress')
        ->and(workspaceStep($project, 'hero-guide')->status)->toBe('locked');
});

// ───────────────────────── Five to-do items per file (2026-12-08) ─────────────────────────

it('keeps every file of every seeded workspace at five to-do items or fewer', function () {
    StageBuild::all()->each(function (StageBuild $build) {
        foreach ($build->checks as $tab => $checks) {
            expect(count($checks))->toBeLessThanOrEqual(5, "{$build->stage->slug} {$tab}");
        }
    });
});

it('asks for the three section links in one to-do item that names the missing ones', function (string $locale, string $missingText) {
    app()->setLocale($locale);
    $html = '<nav><span class="logo">Lina</span><ul><li><a href="#about">Me</a></li><li><a href="#work">Work</a></li><li><a href="#hi">Hi</a></li></ul></nav>';
    $links = verifyNavbar($this->navbar, $html, navbarPassingCode()['css_code'])['tabs']['html']['checks'][4];

    expect($links['passed'])->toBeFalse()
        ->and($links['message'])->toEndWith($missingText)
        ->and($links['html'])->toContain('<code dir="ltr"');
})->with([
    'en' => ['en', 'Still missing: `#projects`, `#contact`.'],
    'ar' => ['ar', 'ما زال ناقصاً: `#projects`, `#contact`.'],
]);

it('passes the section links item without a missing list once all three are in the nav', function () {
    $links = verifyNavbar($this->navbar, navbarPassingCode()['html_code'], navbarPassingCode()['css_code'])['tabs']['html']['checks'][4];

    expect($links['passed'])->toBeTrue()
        ->and($links['message'])->not->toContain('Still missing');
});

it('does not count section links that sit outside the nav', function () {
    $html = '<nav><span class="logo">Lina</span><ul><li><a href="#x">A</a></li><li><a href="#y">B</a></li><li><a href="#z">C</a></li></ul></nav><a href="#about">a</a><a href="#projects">p</a><a href="#contact">c</a>';

    expect(verifyNavbar($this->navbar, $html, '')['tabs']['html']['checks'][4]['passed'])->toBeFalse();
});

it('asks for a readable link colour: a rule that sets color on the links, by tag or by class', function (string $html, string $rule, bool $expected) {
    $css = str_replace('nav a { color: white; }', $rule, navbarPassingCode()['css_code']);

    expect(verifyNavbar($this->navbar, $html, $css)['all_passed'])->toBe($expected);
})->with([
    'nav a' => [navbarPassingCode()['html_code'], 'nav a { color: white; }', true],
    'a class on the links' => [str_replace('<a ', '<a class="link" ', navbarPassingCode()['html_code']), '.link { color: #f8f4e9; }', true],
    'only the hover colour' => [navbarPassingCode()['html_code'], '', false],
    'colour on the logo only' => [navbarPassingCode()['html_code'], '.logo { color: white; }', false],
]);

it('tells the learner a class selector is fine in the css', function () {
    expect($this->navbar->checks['css'][0]['message_en'])->toContain('Your own class, like `.menu`, works too.');
});
