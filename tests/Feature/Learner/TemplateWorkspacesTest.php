<?php

use App\Models\Stage;
use App\Models\StageBuild;
use App\Models\Template;
use App\Services\StageBuildVerifier;
use Database\Seeders\StageBuildSeeder;
use Database\Seeders\StageGuideSeeder;
use Database\Seeders\StageSeeder;
use Database\Seeders\TemplateSeeder;

/**
 * The workspaces of the portfolio Projects, Contact and Footer and of every landing page part.
 * (Navbar, Hero and About have their own test files.)
 */
beforeEach(function () {
    $this->withoutVite();
    $this->seed([TemplateSeeder::class, StageSeeder::class, StageGuideSeeder::class, StageBuildSeeder::class]);
});

function partWorkspace(string $template, string $part): StageBuild
{
    return Stage::query()
        ->where('template_id', Template::where('slug', $template)->value('id'))
        ->where('slug', "{$part}-build")
        ->firstOrFail()
        ->buildSpec;
}

/**
 * @param  array{html_code: string, css_code: string, js_code: string|null}  $code
 * @return array{tabs: array<string, array{passed: bool, checks: list<array{passed: bool, message: string, html: string}>}>, all_passed: bool}
 */
function verifyPart(StageBuild $build, array $code): array
{
    return app(StageBuildVerifier::class)->verify($build, ['html' => $code['html_code'], 'css' => $code['css_code'], 'js' => $code['js_code']]);
}

dataset('template parts', [
    'portfolio projects' => ['portfolio', 'projects', ['html', 'css']],
    'portfolio contact' => ['portfolio', 'contact', ['html', 'css']],
    'portfolio footer' => ['portfolio', 'footer', ['html', 'css', 'js']],
    'landing header' => ['landing-page', 'header', ['html', 'css']],
    'landing hero' => ['landing-page', 'hero', ['html', 'css']],
    'landing features' => ['landing-page', 'features', ['html', 'css']],
    'landing cta' => ['landing-page', 'cta', ['html', 'css']],
    'landing footer' => ['landing-page', 'footer', ['html', 'css', 'js']],
]);

it('gives the part a fragment workspace with its files, bilingual messages and at most five to-do items per file', function (string $template, string $part, array $tabs) {
    $build = partWorkspace($template, $part);

    expect($build->mode)->toBe(StageBuild::MODE_FRAGMENT)
        ->and($build->include_in_site)->toBeTrue()
        ->and($build->visibleTabs())->toBe($tabs)
        ->and(array_keys($build->checks))->toBe($tabs)
        ->and($build->instructions('ar'))->toHaveCount(count($build->instructions('en')));

    foreach ($build->checks as $checks) {
        expect(count($checks))->toBeLessThanOrEqual(5);

        foreach ($checks as $check) {
            expect($check['message_en'])->not->toBeEmpty()
                ->and($check['message_ar'])->not->toBeEmpty();
        }
    }
})->with('template parts');

it('starts from hints only: the starter passes nothing', function (string $template, string $part) {
    $build = partWorkspace($template, $part);
    $result = verifyPart($build, ['html_code' => $build->starterFor('html'), 'css_code' => $build->starterFor('css'), 'js_code' => $build->starterFor('js')]);

    expect($build->starterFor('css'))->not->toContain('{')
        ->and(collect($result['tabs'])->flatMap(fn (array $tab) => $tab['checks'])->where('passed', true))->toBeEmpty();
})->with('template parts');

it('accepts the learner\'s own code: their words, colours and way of writing css', function (string $template, string $part) {
    expect(verifyPart(partWorkspace($template, $part), partPassingCode($template, $part))['all_passed'])->toBeTrue();
})->with('template parts');

it('accepts the code written like in the guide lessons', function (string $template, string $part, string $html, string $css, ?string $js = null) {
    expect(verifyPart(partWorkspace($template, $part), ['html_code' => $html, 'css_code' => $css, 'js_code' => $js])['all_passed'])->toBeTrue();
})->with([
    'portfolio projects' => [
        'portfolio', 'projects',
        '<section id="projects"><h2>Projects</h2><div class="grid"><article class="card"><h3>Recipe site</h3><p>A page for recipes.</p><a href="https://example.com">View project</a></article><article class="card"><h3>Weather app</h3><p>Today\'s weather.</p><a href="https://example.com">View project</a></article><article class="card"><h3>Photo gallery</h3><p>My best photos.</p><a href="https://example.com">View project</a></article></div></section>',
        ".grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(160px, 1fr)); gap: 16px; }\n.card { border: 1px solid lightgray; border-radius: 12px; padding: 16px; }\n.card:hover { border-color: indigo; }",
    ],
    'portfolio contact' => [
        'portfolio', 'contact',
        '<section id="contact"><h2>Contact</h2><form><label for="name">Name</label><input id="name" type="text" required><label for="email">Email</label><input id="email" type="email" required><label for="message">Message</label><textarea id="message" required></textarea><button type="submit">Send</button></form></section>',
        "form { display: grid; gap: 8px; max-width: 320px; }\ninput,\ntextarea { padding: 8px; border: 1px solid lightgray; border-radius: 8px; font: inherit; }\ninput:focus,\ntextarea:focus { outline: 2px solid indigo; border-color: indigo; }\nbutton { background: purple; color: white; padding: 10px; border: none; border-radius: 8px; }\nbutton:hover { background: indigo; }",
    ],
    'portfolio footer' => [
        'portfolio', 'footer',
        '<footer><a href="https://github.com/" target="_blank">GitHub</a><a href="https://linkedin.com/" target="_blank">LinkedIn</a><p>&copy; <span id="year"></span> Sara</p></footer>',
        "footer { background: black; color: white; text-align: center; padding: 24px; }\nfooter a { color: peachpuff; margin: 0 8px; }",
        "const year = document.getElementById('year');\nyear.textContent = new Date().getFullYear();",
    ],
    'landing header' => [
        'landing-page', 'header',
        '<header class="site-header"><a href="#" class="brand">Bloom</a><nav><a href="#features">Features</a><a href="#signup" class="button">Get started</a></nav></header>',
        ".site-header { display: flex; justify-content: space-between; align-items: center; padding: 16px 24px; }\nnav { display: flex; align-items: center; gap: 16px; }\n.button { background: purple; color: white; padding: 10px 20px; border-radius: 8px; text-decoration: none; }\n.button:hover { background: indigo; }\n.site-header { position: sticky; top: 0; background: white; }",
    ],
    'landing hero' => [
        'landing-page', 'hero',
        '<section class="hero"><h1>Water your plants on time, every time</h1><p>Bloom reminds you when each plant needs care.</p><a href="#signup" class="button">Get started</a></section>',
        ".hero { background: ivory; padding: 48px 20px; text-align: center; }\n.hero h1 { font-size: 36px; margin: 0 0 12px; }\n.hero p { max-width: 280px; margin: 0 auto 24px; }",
    ],
    'landing features' => [
        'landing-page', 'features',
        '<section id="features" class="features"><div class="feature"><h3>Reminders</h3><p>Get a message.</p></div><div class="feature"><h3>Plant library</h3><p>Care tips.</p></div><div class="feature"><h3>Shared homes</h3><p>Split the watering.</p></div></section>',
        ".features { display: grid; gap: 16px; }\n.feature { background: ivory; padding: 16px; border-radius: 12px; }\n.features { grid-template-columns: 1fr; }\n@media (min-width: 600px) {\n  .features { grid-template-columns: repeat(3, 1fr); }\n}",
    ],
    'landing cta' => [
        'landing-page', 'cta',
        '<section id="signup" class="cta"><h2>Start caring for your plants today</h2><form><label for="email">Email</label><input id="email" type="email" required><button type="submit">Create my account</button></form></section>',
        ".cta { background: purple; color: white; text-align: center; padding: 40px 20px; border-radius: 12px; }\n.cta form { display: flex; flex-wrap: wrap; justify-content: center; align-items: center; gap: 8px; }\n.cta input,\n.cta button { padding: 10px 14px; border: none; border-radius: 8px; }\n.cta button { background: peachpuff; color: black; font-weight: bold; }\n.cta button:hover,\n.cta button:focus { background: white; }",
    ],
    'landing footer' => [
        'landing-page', 'footer',
        '<footer class="site-footer"><a href="#features">Features</a><a href="#signup">Sign up</a><a href="https://instagram.com/" target="_blank">Instagram</a><p>&copy; <span id="year"></span> Bloom</p></footer>',
        ".site-footer { display: flex; flex-wrap: wrap; justify-content: center; gap: 16px; background: black; padding: 24px; }\n.site-footer a { color: ivory; }\n.site-footer p { width: 100%; text-align: center; color: peachpuff; }",
        "const year = document.getElementById('year');\nyear.textContent = new Date().getFullYear();",
    ],
]);

it('points at what is still missing', function (string $template, string $part, string $file, string $search, string $replace, string $failing) {
    $code = partPassingCode($template, $part);
    $code[$file] = str_replace($search, $replace, $code[$file]);
    $result = verifyPart(partWorkspace($template, $part), $code);
    $failed = collect($result['tabs'])->flatMap(fn (array $tab) => $tab['checks'])->reject(fn (array $check) => $check['passed'])->pluck('message');

    expect($result['all_passed'])->toBeFalse()
        ->and($failed->implode("\n"))->toContain($failing);
})->with([
    'projects: wrong id' => ['portfolio', 'projects', 'html_code', 'id="projects"', 'id="work"', '<section id="projects">'],
    'projects: two cards' => ['portfolio', 'projects', 'html_code', '<article class="card"><h3>Shop page</h3><p>A page for my aunt\'s bakery.</p><a href="https://example.com/shop">See it</a></article>', '', 'at least three cards'],
    'projects: a card without a link' => ['portfolio', 'projects', 'html_code', '<a href="https://example.com/quiz">Play it</a>', '', 'View project'],
    'projects: no grid' => ['portfolio', 'projects', 'css_code', 'display: grid;', 'display: block;', 'display: grid;'],
    'projects: no hover' => ['portfolio', 'projects', 'css_code', '.card:hover { box-shadow: 0 4px 12px gray; }', '', '.card:hover'],
    'contact: no textarea' => ['portfolio', 'contact', 'html_code', '<textarea id="msg" required></textarea>', '', '<textarea>'],
    'contact: a missing label' => ['portfolio', 'contact', 'html_code', '<label for="msg">Your message</label>', '', '<label>'],
    'contact: a field not required' => ['portfolio', 'contact', 'html_code', '<input id="who" required>', '<input id="who">', 'required'],
    'contact: no focus style' => ['portfolio', 'contact', 'css_code', 'textarea:focus, input:focus { border-color: teal; }', '', ':focus'],
    'portfolio footer: links in the same tab' => ['portfolio', 'footer', 'html_code', ' target="_blank"', '', 'target="_blank"'],
    'portfolio footer: no year span' => ['portfolio', 'footer', 'html_code', '<span id="year"></span>', '2026', '<span id="year">'],
    'portfolio footer: year never written' => ['portfolio', 'footer', 'js_code', 'year.textContent = new Date().getFullYear();', 'console.log(year);', 'getFullYear()'],
    'portfolio footer: year not looked up' => ['portfolio', 'footer', 'js_code', "document.querySelector('#year')", "document.querySelector('footer')", "getElementById('year')"],
    'header: button to the wrong place' => ['landing-page', 'header', 'html_code', '<a href="#signup" class="button">', '<a href="#join" class="button">', 'class="button">Get started'],
    'header: not sticky' => ['landing-page', 'header', 'css_code', 'position: sticky;', 'position: relative;', 'position: sticky;'],
    'hero: wide sentence' => ['landing-page', 'hero', 'css_code', '.hero p { max-width: 30ch; margin-inline: auto; }', '', 'max-width: 280px;'],
    'hero: no sign-up link' => ['landing-page', 'hero', 'html_code', 'href="#signup"', 'href="#features"', 'Get started'],
    'features: two cards' => ['landing-page', 'features', 'html_code', '<div class="feature"><h3>Family plan</h3><p>Share the walks at home.</p></div>', '', 'Add three cards'],
    'features: three columns on phones too' => ['landing-page', 'features', 'css_code', "@media (min-width: 700px) {\n  .features { grid-template-columns: 1fr 1fr 1fr; }\n}", '', '@media'],
    'cta: wrong id' => ['landing-page', 'cta', 'html_code', 'id="signup"', 'id="join"', '<section id="signup" class="cta">'],
    'cta: no focus style' => ['landing-page', 'cta', 'css_code', '.cta button:hover, .cta button:focus { background-color: white; }', '.cta button:hover { background-color: white; }', ':focus'],
    'landing footer: no signup link' => ['landing-page', 'footer', 'html_code', '<a href="#signup">Join</a>', '', 'Still missing: `#signup`.'],
    'landing footer: copyright in the row' => ['landing-page', 'footer', 'css_code', '.site-footer p { flex-basis: 100%; }', '', 'width: 100%;'],
]);

it('lets a learner finish every part of both templates with their own code', function (string $templateSlug) {
    $project = workspaceProject(workspaceLearner(), $templateSlug);

    $project->stageProgress()->with('stage')->get()
        ->sortBy(fn ($step) => [$step->stage->template_id === null ? 0 : 1, $step->stage->order])
        ->each(function ($step) {
            finishStep($step->fresh());

            expect($step->fresh()->status)->toBe('completed', $step->stage->slug);
        });

    expect($project->stageProgress()->where('status', '!=', 'completed')->count())->toBe(0);
})->with(['portfolio', 'landing-page']);
