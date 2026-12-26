<?php

use App\Models\Stage;
use App\Models\StageBuild;
use App\Models\Template;
use App\Services\StageBuildVerifier;
use App\Support\LessonUpdater;
use Database\Seeders\StageBuildSeeder;
use Database\Seeders\StageGuideSeeder;
use Database\Seeders\StageSeeder;
use Database\Seeders\TemplateSeeder;

/**
 * Valid CSS a learner may write another way than the lesson: web fonts, variables, a left-aligned hero, cards
 * without a border and an auto-fit grid all pass, and each stage still asks for what it teaches.
 */
beforeEach(function () {
    $this->withoutVite();
    $this->seed([TemplateSeeder::class, StageSeeder::class, StageGuideSeeder::class, StageBuildSeeder::class]);
});

const FONT_IMPORT = "@import url('https://fonts.googleapis.com/css2?family=Fraunces:wght@500;600&family=Inter:wght@400;500&display=swap');\n";
const FONT_LINK = '<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin><link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500&display=swap" rel="stylesheet">';

function stylesBuild(string $template, string $part): StageBuild
{
    return Stage::query()
        ->where('template_id', $template === 'shared' ? null : Template::where('slug', $template)->value('id'))
        ->where('slug', "{$part}-build")
        ->firstOrFail()
        ->buildSpec;
}

/**
 * The to-do messages that are still open for a solution of the whole stage; '' = the stage is passed.
 *
 * @param  array{html?: string, css?: string}  $changes  replaces the file of the usual passing code
 */
function openTodos(string $template, string $part, array $changes): string
{
    $code = $template === 'shared' ? stageZeroPassingCode() : partPassingCode($template, $part);
    $verifier = app(StageBuildVerifier::class);

    return implode("\n", $verifier->failingMessages($verifier->verify(stylesBuild($template, $part), [
        'html' => $changes['html'] ?? $code['html_code'],
        'css' => $changes['css'] ?? $code['css_code'],
        'js' => $code['js_code'],
    ])));
}

// ───────────────────────── Two valid styles for each stage ─────────────────────────

dataset('valid styles', [
    'stage 0: a font with @import' => ['shared', 'intro-web-dev', ['css' => FONT_IMPORT."h1 { color: teal; font-family: 'Fraunces', serif; }"]],
    'stage 0: a font with <link>' => ['shared', 'intro-web-dev', [
        'html' => '<!DOCTYPE html><html><head><title>Lina</title>'.FONT_LINK.'</head><body><h1>Hello</h1><p>I like drawing.</p></body></html>',
        'css' => 'h1 { color: var(--main, teal); font-family: Inter, sans-serif; }',
    ]],

    'navbar: a light bar from a variable, and a font' => ['portfolio', 'navbar', [
        'css' => FONT_IMPORT.':root { --sand: #F6F1E8; --forest: #24413A; } nav { display: flex; background: var(--sand); padding: 16px 32px; } nav ul { display: flex; list-style: none; } nav a, .logo { color: var(--forest); } nav a:hover { color: var(--clay); }',
    ]],
    'navbar: a dark bar, one variable inside another' => ['portfolio', 'navbar', [
        'css' => ':root { --forest: #24413A; --bar: var(--forest); } nav { display: flex; background-color: var(--bar); padding-block: 12px; } nav ul { display: flex; list-style-type: none; } nav a, .logo { color: white; } nav a:hover { background: var(--bar-hover, teal); }',
    ]],

    'hero: left-aligned text' => ['portfolio', 'hero', [
        'css' => '.hero { text-align: left; padding: 80px 10%; background: var(--sand); } .hero h1 { font-size: 64px; } .btn { background: var(--clay); color: white; padding: 14px 24px; } .btn:hover { background: black; }',
    ]],
    'hero: words beside a picture' => ['portfolio', 'hero', [
        'html' => '<section class="hero"><div class="words"><h1>Lina Ahmed</h1><p>I make small games.</p><a class="btn" href="#projects">My games</a></div><img src="starter-sunset.jpg" alt="Sunset"></section>',
        'css' => '.hero { display: grid; grid-template-columns: 1fr 1fr; align-items: center; padding: 48px; background: ivory; } .hero h1 { font-size: 3rem; } .btn { background: teal; color: white; padding: 10px 24px; } .btn:hover { background: navy; }',
    ]],

    'projects: a shadow, a photo up to the edges' => ['portfolio', 'projects', [
        'html' => '<section id="projects"><h2>Work</h2><div class="grid">'.str_repeat('<article class="card"><img src="starter-code.jpg" alt="Code"><div class="card-text"><h3>Quiz</h3><p>Ten questions.</p><a href="https://example.com">Play</a></div></article>', 3).'</div></section>',
        'css' => '.grid { display: grid; grid-template-columns: repeat(3, 1fr); } .card { border-radius: 12px; box-shadow: 0 8px 24px rgba(0, 0, 0, 0.12); overflow: hidden; } .card-text { padding: 20px; } .card:hover { box-shadow: 0 12px 32px rgba(0, 0, 0, 0.2); }',
    ]],
    'projects: a background and no border' => ['portfolio', 'projects', [
        'css' => '.grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); } .card { background: var(--sand); border-radius: 12px; padding: 24px; } .card:hover { background: lavender; }',
    ]],

    'portfolio footer: a dark variable' => ['portfolio', 'footer', [
        'css' => ':root { --ink: #1D312C; } footer { background: var(--ink); padding: 40px; text-align: center; color: white; } footer a { color: gold; }',
    ]],
    'portfolio footer: a variable from another section' => ['portfolio', 'footer', [
        'css' => 'footer { background: var(--ink); padding: 40px; text-align: center; color: white; } footer a { color: var(--sand); }',
    ]],

    'header: variables' => ['landing-page', 'header', [
        'css' => ':root { --paper: ivory; --brand: #A8321B; } .site-header { display: flex; position: sticky; top: 0; background: var(--paper); } .site-header nav { display: flex; } .button { background: var(--brand); color: white; padding: 8px 16px; } .button:hover { background: var(--brand-dark); }',
    ]],
    'header: a modern colour function' => ['landing-page', 'header', [
        'css' => '.site-header { display: flex; position: sticky; top: 0; background: oklch(98% 0.01 90); } .site-header nav { display: flex; } .button { background: color-mix(in srgb, teal, black 20%); color: white; padding: 8px 16px; } .button:hover { background: teal; }',
    ]],

    'landing hero: left-aligned text' => ['landing-page', 'hero', [
        'css' => '.hero { background: lavender; text-align: left; padding: 64px 16px; } .hero h1 { font-size: 3rem; } .hero p { max-width: 480px; margin: 0 0 28px; }',
    ]],
    'landing hero: words and picture side by side on wide screens' => ['landing-page', 'hero', [
        'css' => '.hero { background: lavender; padding: 64px 16px; } .hero h1 { font-size: 3rem; } .hero p { max-width: 480px; margin: 0 0 28px; } @media (min-width: 800px) { .hero { display: flex; gap: 40px; } }',
    ]],

    'features: an auto-fit grid' => ['landing-page', 'features', [
        'css' => '.features { display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 24px; } .features h2 { grid-column: 1 / -1; } .feature { background: ivory; padding: 24px; border-radius: 12px; }',
    ]],
    'features: a media query' => ['landing-page', 'features', [
        'css' => '.features { display: grid; grid-template-columns: 1fr; } .features h2 { grid-column: 1 / -1; } .feature { background: var(--sage); padding: 24px; border-radius: 12px; } @media (min-width: 760px) { .features { grid-template-columns: repeat(3, 1fr); } }',
    ]],

    'landing footer: a dark variable' => ['landing-page', 'footer', [
        'css' => ':root { --ink: #2A1C17; } .site-footer { display: flex; flex-wrap: wrap; background: var(--ink); padding: 24px; } .site-footer a, .site-footer p { color: white; } .site-footer p { width: 100%; }',
    ]],
    'landing footer: a light variable' => ['landing-page', 'footer', [
        'css' => ':root { --paper: ivory; } .site-footer { display: flex; flex-wrap: wrap; background: var(--paper); padding: 24px; } .site-footer a { color: navy; } .site-footer p { flex-basis: 100%; }',
    ]],
]);

it('passes the whole stage with another valid style', function (string $template, string $part, array $changes) {
    expect(openTodos($template, $part, $changes))->toBe('');
})->with('valid styles');

// ───────────────────────── What the stages teach is still asked for ─────────────────────────

it('still asks for what the stage teaches', function (string $template, string $part, string $from, string $to, string $message) {
    $css = partPassingCode($template, $part)['css_code'];
    expect($css)->toContain($from);

    expect(openTodos($template, $part, ['css' => str_replace($from, $to, $css)]))->toContain($message);
})->with([
    'hero: no place for the text' => ['portfolio', 'hero', 'text-align: center;', '', 'Choose where the hero text sits'],
    'hero: only the button is centred' => ['portfolio', 'hero', 'text-align: center;', '} .btn { text-align: center; } .hero {', 'Choose where the hero text sits'],
    'landing hero: no place for the text' => ['landing-page', 'hero', 'text-align: center;', '', 'Choose where the text sits'],
    'projects: a card with nothing around it' => ['portfolio', 'projects', 'border: 2px solid lavender;', '', 'Make each card stand out'],
    'projects: no round corners' => ['portfolio', 'projects', 'border-radius: 10px;', '', 'Make each card stand out'],
    'projects: space only inside the link' => ['portfolio', 'projects', 'padding-block: 12px;', '} .card a { padding: 8px;', 'Add space inside each card'],
    'features: the same columns on every screen' => ['landing-page', 'features', '@media (min-width: 700px)', '@supports (display: grid)', 'One column on phones'],
    'header: a variable that holds a picture' => ['landing-page', 'header', 'background-color: ivory;', '--sky: linear-gradient(red, blue); background: var(--sky);', 'Keep the header at the top'],
    'header: no background' => ['landing-page', 'header', 'background-color: ivory;', 'background: none;', 'Keep the header at the top'],
]);

it('measures the contrast of a colour that comes from a variable', function () {
    $css = fn (string $links): string => ":root { --sand: #F6F1E8; --pale: ivory; } nav { display: flex; background: var(--sand); padding: 16px; } nav ul { display: flex; list-style: none; } nav a, .logo { color: {$links}; } nav a:hover { color: teal; }";

    expect(openTodos('portfolio', 'navbar', ['css' => $css('var(--pale)')]))->toContain('Hard to read')->toContain('ivory on #f6f1e8')
        ->and(openTodos('portfolio', 'navbar', ['css' => $css('black')]))->toBe('');
});

it('does not guess a variable that has more than one value or names itself', function () {
    $css = ':root { --bar: white; --loop: var(--loop); } .dark { --bar: black; } nav { display: flex; background: var(--bar); padding: 16px; } nav ul { display: flex; list-style: none; } nav a, .logo { color: white; } nav a:hover { color: var(--loop); }';

    expect(openTodos('portfolio', 'navbar', ['css' => $css]))->toBe('');
});

it('says the accepted ways in English and Arabic', function (string $locale, string $hero, string $card) {
    app()->setLocale($locale);

    expect(openTodos('portfolio', 'hero', ['css' => 'h1 { color: red; }']))->toContain($hero)
        ->and(openTodos('portfolio', 'projects', ['css' => 'h1 { color: red; }']))->toContain($card);
})->with([
    'en' => ['en', '(`center` or `left`)', 'a border, a shadow or a background'],
    'ar' => ['ar', '(`center` أو `right`)', 'بإطار أو ظل أو خلفية'],
]);

it('fails closed on an any_of check without checks', function () {
    $build = StageBuild::factory()->make(['tabs' => ['css'], 'checks' => ['css' => [['type' => 'any_of', 'checks' => [], 'message_en' => 'x', 'message_ar' => 'x']]]]);

    expect(app(StageBuildVerifier::class)->verify($build, ['css' => 'h1 { color: red; }'])['all_passed'])->toBeFalse();
});

// ───────────────────────── The migration ─────────────────────────

/**
 * The checks of a stage before this change: the last value an earlier lesson update gave them.
 *
 * @return array<string, mixed>
 */
function checksBefore(string $stage, string $fingerprint): array
{
    foreach (glob(database_path('migrations/data/lesson-updates/*.json')) as $file) {
        foreach (json_decode(file_get_contents($file), true) as $entry) {
            if ($entry['stage'] === $stage && ($entry['column'] ?? '') === 'checks' && LessonUpdater::fingerprint($entry['new']) === $fingerprint) {
                return $entry['new'];
            }
        }
    }

    throw new RuntimeException("The earlier checks of {$stage} are in no lesson update.");
}

function runValidCssMigration(): string
{
    ob_start();
    (require database_path('migrations/2026_12_26_120000_accept_valid_css_in_checks.php'))->up();

    return (string) ob_get_clean();
}

it('makes the looser checks live once, and keeps the checks an admin changed', function () {
    $entries = collect(json_decode(file_get_contents(database_path('migrations/data/lesson-updates/accept-valid-css.json')), true));
    $build = fn (string $stage): StageBuild => stylesBuild(explode('/', $stage)[0], str_replace('-build', '', explode('/', $stage)[1]));

    foreach ($entries as $entry) {
        $build($entry['stage'])->update(['checks' => checksBefore($entry['stage'], $entry['old'][0])]);
    }

    $admin = $build('portfolio/projects-build');
    $checks = $admin->checks;
    $checks['css'][0]['message_en'] = 'My own words.';
    $admin->update(['checks' => $checks]);

    expect(runValidCssMigration())->toContain('portfolio/projects-build checks')->not->toContain('hero-build')
        ->and($admin->fresh()->checks)->toEqual($checks);

    foreach ($entries->reject(fn (array $entry) => $entry['stage'] === 'portfolio/projects-build') as $entry) {
        expect($build($entry['stage'])->checks)->toEqual($entry['new']);
    }

    $before = StageBuild::all()->toArray();
    runValidCssMigration();
    expect(StageBuild::all()->toArray())->toBe($before);
});

it('changes nothing on a fresh install, where the seeder already has the looser checks', function () {
    $before = StageBuild::all()->toArray();
    $kept = collect(explode("\n", trim(runValidCssMigration())))->map(fn (string $line): string => trim(preg_replace('/^.*?: /', '', $line)))->filter();

    // The owner's approved texts moved some of these checks on later: this update leaves them alone
    $later = collect(json_decode(file_get_contents(database_path('migrations/data/lesson-updates/approved-lesson-texts.json')), true))
        ->where('column', 'checks')->pluck('stage')->map(fn (string $stage): string => "{$stage} checks");

    expect($kept->diff($later)->all())->toBe([])
        ->and(StageBuild::all()->toArray())->toBe($before);
});
