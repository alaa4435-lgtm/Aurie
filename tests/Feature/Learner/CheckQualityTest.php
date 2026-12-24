<?php

use App\Models\Stage;
use App\Models\StageBuild;
use App\Models\Template;
use App\Services\StageBuildVerifier;
use App\Support\CssColor;
use Database\Seeders\StageBuildSeeder;
use Database\Seeders\StageGuideSeeder;
use Database\Seeders\StageSeeder;
use Database\Seeders\TemplateSeeder;

/**
 * Workspace checks reject wrong code (a label without its field, a features grid without the title row,
 * text that is hard to read) but accept every valid design choice: any colour, a picture or a colour
 * behind most sections, any way of writing the CSS.
 */
beforeEach(function () {
    $this->withoutVite();
    $this->seed([TemplateSeeder::class, StageSeeder::class, StageGuideSeeder::class, StageBuildSeeder::class]);
});

function qualityBuild(string $template, string $part): StageBuild
{
    return Stage::query()
        ->where('template_id', Template::where('slug', $template)->value('id'))
        ->where('slug', "{$part}-build")
        ->firstOrFail()
        ->buildSpec;
}

/**
 * The learner's passing code for a part with one piece of text replaced, and what the checks say about it.
 *
 * @return array{passed: bool, failed: string}
 */
function qualityVerify(string $template, string $part, string $tab = 'css', string $from = '', string $to = ''): array
{
    $code = partPassingCode($template, $part);
    $key = "{$tab}_code";

    if ($from !== '') {
        expect(substr_count($code[$key], $from))->toBe(1, "'{$from}' must occur once in the {$template} {$part} code");
        $code[$key] = str_replace($from, $to, $code[$key]);
    }

    $result = app(StageBuildVerifier::class)->verify(qualityBuild($template, $part), ['html' => $code['html_code'], 'css' => $code['css_code'], 'js' => $code['js_code']]);

    return [
        'passed' => $result['all_passed'],
        'failed' => collect($result['tabs'])->flatMap(fn (array $tab) => $tab['checks'])->reject(fn (array $check) => $check['passed'])->pluck('message')->implode("\n"),
    ];
}

// ───────────────────────── 1. Labels belong to their fields ─────────────────────────

it('accepts labels tied to their fields, by for and id or by holding the field', function (string $template, string $part, string $from, string $to) {
    expect(qualityVerify($template, $part, 'html', $from, $to)['passed'])->toBeTrue();
})->with([
    'contact: for and id' => ['portfolio', 'contact', '', ''],
    'contact: the field inside the label' => ['portfolio', 'contact', "<label for=\"mail\">Your email</label>\n    <input id=\"mail\" type=\"email\" required>", '<label>Your email <input type="email" required></label>'],
    'sign-up: for and id' => ['landing-page', 'cta', '', ''],
    'sign-up: another word, the same in both' => ['landing-page', 'cta', "<label for=\"mail\">Email</label>\n    <input id=\"mail\"", "<label for=\"your-email\">Email</label>\n    <input id=\"your-email\""],
]);

it('rejects a label whose for has no field with that id, and names it', function (string $template, string $part, string $from, string $to, string $for) {
    $result = qualityVerify($template, $part, 'html', $from, $to);

    expect($result['passed'])->toBeFalse()
        ->and($result['failed'])->toContain("The `<label for=\"{$for}\">` has no field with `id=\"{$for}\"`.");
})->with([
    'contact' => ['portfolio', 'contact', '<input id="who" required>', '<input id="name" required>', 'who'],
    'sign-up' => ['landing-page', 'cta', '<input id="mail" type="email" required>', '<input id="email" type="email" required>', 'mail'],
]);

it('rejects a label with no for that holds no field', function () {
    $result = qualityVerify('portfolio', 'contact', 'html', '<label for="msg">Your message</label>', '<label>Your message</label>');

    expect($result['passed'])->toBeFalse()
        ->and($result['failed'])->toContain('A `<label>` is not tied to a field');
});

// ───────────────────────── 1. Features: the title on a row of its own ─────────────────────────

it('accepts the features title on a full row, written in any of the usual ways', function (string $value) {
    expect(qualityVerify('landing-page', 'features', 'css', 'grid-column: 1/-1;', "grid-column: {$value};")['passed'])->toBeTrue();
})->with(['1 / -1', '1/-1', 'span 3', '1 / span 3', '1 / 4']);

it('rejects a features grid without the title-row rule', function (string $from, string $to) {
    $result = qualityVerify('landing-page', 'features', 'css', $from, $to);

    expect($result['passed'])->toBeFalse()
        ->and($result['failed'])->toContain('.features h2 { grid-column: 1 / -1; }');
})->with([
    'no rule' => ['.features h2 { grid-column: 1/-1; }', ''],
    'one cell only' => ['grid-column: 1/-1;', 'grid-column: 2;'],
]);

// ───────────────────────── 1. Text that is easy to read ─────────────────────────

it('accepts any readable colour the learner picks', function (string $template, string $part, string $from, string $to) {
    expect(qualityVerify($template, $part, 'css', $from, $to)['passed'])->toBeTrue();
})->with([
    'navbar: a gold logo on navy' => ['portfolio', 'navbar', '.logo { color: white; }', '.logo { color: gold; }'],
    'navbar: the colour inherited from the bar' => ['portfolio', 'navbar', '.logo { color: white; }', 'nav { color: rgb(255, 255, 255); }'],
    'navbar: a light bar with dark text' => ['portfolio', 'navbar', 'nav a { color: white; }', 'nav { background: lavender; } nav a { color: hsl(270, 50%, 20%); } .logo { color: black !important; }'],
    'landing footer: an ivory copyright line' => ['landing-page', 'footer', 'color: peachpuff;', 'color: ivory;'],
]);

it('rejects text that is hard to read on its background, and says which colours', function (string $template, string $part, string $from, string $to, string $message) {
    $result = qualityVerify($template, $part, 'css', $from, $to);

    expect($result['passed'])->toBeFalse()
        ->and($result['failed'])->toContain($message);
})->with([
    'navbar: the logo left black on the dark bar' => ['portfolio', 'navbar', '.logo { color: white; }', '', 'Hard to read: `nav .logo` is black on #1e3a5f.'],
    'navbar: navy links on the navy bar' => ['portfolio', 'navbar', 'nav a { color: white; }', 'nav a { color: navy; } .logo { color: white; }', 'Hard to read: `nav a` is navy on #1e3a5f.'],
    'hero: white text on peachpuff' => ['portfolio', 'hero', '.hero h1 { font-size: 3rem; }', '.hero h1 { font-size: 3rem; color: white; }', 'Hard to read: `.hero h1` is white on peachpuff.'],
    'header: white button text on gold' => ['landing-page', 'header', '.button { background-color: teal;', '.button { background-color: gold;', 'Hard to read: `.site-header .button` is white on gold.'],
    'landing footer: the copyright line left black' => ['landing-page', 'footer', ' color: peachpuff;', '', 'Hard to read: `.site-footer p` is black on #2a1630.'],
]);

it('never blocks on contrast over a picture', function () {
    $picture = '.hero { text-align: center; padding-block: 64px; background-image: url("starter-dusk.jpg"); }';

    expect(qualityVerify('portfolio', 'hero', 'css', '.hero { text-align: center; padding-block: 64px; background: peachpuff; }', $picture)['passed'])->toBeTrue();
});

it('reads colours the way CSS writes them and measures contrast like WCAG', function () {
    expect(CssColor::parse('teal'))->toBe([0.0, 128.0, 128.0, 1.0])
        ->and(CssColor::parse('#fff'))->toBe([255.0, 255.0, 255.0, 1.0])
        ->and(CssColor::parse('rgba(0, 0, 0, 0.5)'))->toBe([0.0, 0.0, 0.0, 0.5])
        ->and(CssColor::parse('hsl(0 100% 50%)'))->toBe([255.0, 0.0, 0.0, 1.0])
        ->and(CssColor::parse('var(--x)'))->toBeNull()
        ->and(CssColor::inShorthand('url("a.png") navy no-repeat'))->toBe([0.0, 0.0, 128.0, 1.0])
        ->and(CssColor::isPicture('linear-gradient(red, blue)'))->toBeTrue()
        ->and(round(CssColor::contrast(CssColor::parse('black'), CssColor::parse('white')), 1))->toBe(21.0)
        ->and(CssColor::contrast(CssColor::parse('white'), CssColor::parse('teal')))->toBeGreaterThan(4.5)
        ->and(CssColor::contrast(CssColor::parse('black'), CssColor::parse('teal')))->toBeLessThan(4.5);
});

// ───────────────────────── 2. A colour or a picture behind a section ─────────────────────────

/**
 * Each stage whose background may be a picture: the background line in the learner's code and the words
 * of its to-do item. {bg} in a variant is the stage's own colour.
 */
dataset('picture stages', [
    'Hero' => ['portfolio', 'hero', 'background: peachpuff;', 'peachpuff', 'Give the hero a background color or picture'],
    'About' => ['portfolio', 'about', 'background-color: lavender;', 'lavender', 'Give each skill a background color or picture'],
    'Projects (hover)' => ['portfolio', 'projects', 'box-shadow: 0 4px 12px gray;', 'lavender', 'Change the card when the mouse is on it'],
    'Contact' => ['portfolio', 'contact', 'background-color: teal; color: white;', 'teal', 'Give the button a background color or picture'],
    'Landing hero' => ['landing-page', 'hero', 'background-color: lavender;', 'lavender', 'Give the hero a calm background color or picture'],
    'Features' => ['landing-page', 'features', 'background-color: peachpuff;', 'peachpuff', 'Give each card a background color or picture'],
    'Sign-up' => ['landing-page', 'cta', 'background-color: #2a1630;', '#2a1630', 'Give the section a dark background color or picture'],
]);

it('accepts a colour, a picture, a gradient and the background shorthand', function (string $template, string $part, string $line, string $color, string $message, string $variant) {
    // The contact button keeps its white text
    $to = str_replace('{bg}', $color, $variant).(str_contains($line, 'color: white') ? ' color: white;' : '');

    expect(qualityVerify($template, $part, 'css', $line, $to)['passed'])->toBeTrue();
})->with('picture stages')->with([
    'background-color' => 'background-color: {bg};',
    'shorthand with a colour' => 'background: {bg} no-repeat;',
    'picture' => 'background-image: url("starter-dusk.jpg");',
    'picture with a dark layer' => 'background-image: linear-gradient(rgba(0, 0, 0, 0.5), rgba(0, 0, 0, 0.5)), url("starter-dusk.jpg");',
    'shorthand with a picture' => 'background: url("starter-dusk.jpg") center / cover;',
]);

it('rejects a section with no colour or picture, with a clear to-do', function (string $template, string $part, string $line, string $color, string $message) {
    $result = qualityVerify($template, $part, 'css', $line, str_contains($line, 'color: white') ? 'color: white;' : '');

    expect($result['passed'])->toBeFalse()
        ->and($result['failed'])->toContain($message);
})->with('picture stages');

it('suggests a dark layer when text sits on a picture', function () {
    $hero = collect(qualityBuild('portfolio', 'hero')->checks['css'])->first(fn (array $check) => str_contains($check['message_en'], 'color or picture'));

    expect($hero['message_en'])->toContain('dark layer')
        ->and($hero['message_en'])->toContain('linear-gradient(rgba(0, 0, 0, 0.5), rgba(0, 0, 0, 0.5)), url("starter-dusk.jpg")')
        ->and(qualityBuild('portfolio', 'hero')->starter_css)->toContain('a picture: add a dark layer on top');
});

// ───────────────────────── 2. Navbar, Header and Footer: colour only ─────────────────────────

dataset('colour-only stages', [
    'Navbar' => ['portfolio', 'navbar', 'background-color: #1e3a5f;', '#1e3a5f', 'Give the bar a background color'],
    'Header' => ['landing-page', 'header', 'background-color: ivory;', 'ivory', 'with a background so the page does not show through'],
    'Footer' => ['portfolio', 'footer', 'background-color: #2a1630;', '#2a1630', 'Give the footer a dark background'],
    'Landing footer' => ['landing-page', 'footer', 'background-color: #2a1630;', '#2a1630', 'Give the footer a background color'],
]);

it('accepts a background colour in either way of writing it', function (string $template, string $part, string $line, string $color, string $message, string $variant) {
    expect(qualityVerify($template, $part, 'css', $line, str_replace('{bg}', $color, $variant))['passed'])->toBeTrue();
})->with('colour-only stages')->with([
    'background-color' => 'background-color: {bg};',
    'shorthand' => 'background: {bg};',
]);

it('keeps the navbar, header and footer to a colour: a picture does not count', function (string $template, string $part, string $line, string $color, string $message, string $variant) {
    $result = qualityVerify($template, $part, 'css', $line, str_replace('{bg}', $color, $variant));

    expect($result['passed'])->toBeFalse()
        ->and($result['failed'])->toContain($message);
})->with('colour-only stages')->with([
    'picture' => 'background-image: url("starter-dusk.jpg");',
    'shorthand with a picture' => 'background: {bg} url("starter-dusk.jpg");',
    'gradient' => 'background: linear-gradient({bg}, black);',
]);
