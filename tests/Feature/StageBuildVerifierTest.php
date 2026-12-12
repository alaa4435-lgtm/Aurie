<?php

use App\Models\StageBuild;
use App\Services\StageBuildVerifier;
use Illuminate\Support\Facades\Log;

/**
 * A workspace with only one tab and one check on it.
 *
 * @param  array<string, mixed>  $check
 */
function buildWithCheck(string $tab, array $check): StageBuild
{
    return StageBuild::factory()->make([
        'tabs' => [$tab],
        'mode' => StageBuild::MODE_DOCUMENT,
        'checks' => [$tab => [$check + ['message_en' => 'Fix it.', 'message_ar' => 'أصلحه.']]],
    ]);
}

/**
 * @param  array<string, mixed>  $check
 */
function checkPasses(string $tab, array $check, string $code): bool
{
    $result = app(StageBuildVerifier::class)->verify(buildWithCheck($tab, $check), [$tab => $code]);

    return $result['tabs'][$tab]['checks'][0]['passed'];
}

function page(string $body, string $title = 'My page'): string
{
    return "<!DOCTYPE html><html><head><title>{$title}</title></head><body>{$body}</body></html>";
}

// ───────────────────────── HTML ─────────────────────────

it('checks html elements by real parsing', function (array $check, string $html, bool $expected) {
    expect(checkPasses('html', $check, $html))->toBe($expected);
})->with([
    'a real h1 counts' => [['type' => 'element_count', 'selector' => 'h1', 'min' => 1], page('<h1>Hi</h1>'), true],
    'h1 inside an html comment does not count' => [['type' => 'element_count', 'selector' => 'h1', 'min' => 1], page('<!-- <h1>Hi</h1> -->'), false],
    'h1 inside a script string does not count' => [['type' => 'element_count', 'selector' => 'h1', 'min' => 1], page('<script>const x = "<h1>Hi</h1>";</script>'), false],
    'h1 inside a template does not count' => [['type' => 'element_count', 'selector' => 'h1', 'min' => 1], page('<template><h1>Hi</h1></template>'), false],
    'h1 inside noscript does not count' => [['type' => 'element_count', 'selector' => 'h1', 'min' => 1], page('<noscript><h1>Hi</h1></noscript>'), false],
    'h1 inside a textarea does not count' => [['type' => 'element_count', 'selector' => 'h1', 'min' => 1], page('<textarea><h1>Hi</h1></textarea>'), false],
    'two h1 fail max 1' => [['type' => 'element_count', 'selector' => 'h1', 'min' => 1, 'max' => 1], page('<h1>A</h1><h1>B</h1>'), false],
    'one h1 passes max 1' => [['type' => 'element_count', 'selector' => 'h1', 'min' => 1, 'max' => 1], page('<h1>A</h1>'), true],
    'zero p fails min 1' => [['type' => 'element_count', 'selector' => 'p', 'min' => 1], page('<h1>A</h1>'), false],
    'an empty h1 fails text check' => [['type' => 'element_text_not_empty', 'selector' => 'h1'], page('<h1></h1>'), false],
    'an h1 with only spaces fails text check' => [['type' => 'element_text_not_empty', 'selector' => 'h1'], page("<h1>   \n </h1>"), false],
    'an h1 with only a comment fails text check' => [['type' => 'element_text_not_empty', 'selector' => 'h1'], page('<h1><!-- hello --></h1>'), false],
    'an h1 with text passes text check' => [['type' => 'element_text_not_empty', 'selector' => 'h1'], page('<h1> Hello </h1>'), true],
    'no h1 fails text check' => [['type' => 'element_text_not_empty', 'selector' => 'h1'], page(''), false],
    'an empty title fails' => [['type' => 'title_not_empty'], page('', ''), false],
    'a title with only spaces fails' => [['type' => 'title_not_empty'], page('', '    '), false],
    'a title with text passes' => [['type' => 'title_not_empty'], page('', 'My site'), true],
    'a title inside a comment fails' => [['type' => 'title_not_empty'], '<!DOCTYPE html><html><head><!-- <title>Hi</title> --></head><body></body></html>', false],
    'empty code fails' => [['type' => 'element_count', 'selector' => 'h1', 'min' => 1], '', false],
]);

// ───────────────────────── CSS ─────────────────────────

it('checks css rules with a real parser', function (array $check, string $css, bool $expected) {
    expect(checkPasses('css', $check + ['type' => 'css_rule_sets'], $css))->toBe($expected);
})->with([
    'a real rule passes' => [['selector' => 'h1', 'property' => 'color'], 'h1 { color: red }', true],
    'a rule inside a comment does not count' => [['selector' => 'h1', 'property' => 'color'], '/* h1 { color: red } */', false],
    'an empty rule fails' => [['selector' => 'h1', 'property' => 'color'], 'h1 { }', false],
    'another selector fails' => [['selector' => 'h1', 'property' => 'color'], 'h2 { color: red }', false],
    'another property fails' => [['selector' => 'h1', 'property' => 'color'], 'h1 { background: red }', false],
    'upper case selector and property pass' => [['selector' => 'h1', 'property' => 'color'], 'H1 { COLOR: red }', true],
    'a selector list containing h1 passes' => [['selector' => 'h1', 'property' => 'color'], 'h2, h1 { color: red }', true],
    'extra whitespace in the selector passes' => [['selector' => '.hero  h1', 'property' => 'color'], ".hero\n   h1 { color: red }", true],
    'a rule inside @media does not count by default' => [['selector' => 'h1', 'property' => 'color'], '@media (min-width: 600px) { h1 { color: red } }', false],
    'a rule inside @media counts with allow_media' => [['selector' => 'h1', 'property' => 'color', 'allow_media' => true], '@media (min-width: 600px) { h1 { color: red } }', true],
]);

// ───────────────────────── JavaScript ─────────────────────────

it('checks javascript with comments removed', function (string $js, bool $expected) {
    expect(checkPasses('js', ['type' => 'js_pattern', 'pattern' => '(textContent|innerText|innerHTML)\s*='], $js))->toBe($expected);
})->with([
    'a line comment does not pass' => ["// el.textContent = 'x'", false],
    'a block comment does not pass' => ["/* el.textContent = 'x' */", false],
    'a real assignment passes' => ["const h = document.querySelector('h1');\nh.textContent = 'Hi!';", true],
    'an assignment after a url in a string passes' => ["const url = 'http://x';\nh.textContent = url;", true],
    'an assignment after a url in a template string passes' => ['const url = `http://x`; h.innerText = url;', true],
]);

it('does not treat // inside a string literal as a comment', function () {
    $stripped = app(StageBuildVerifier::class)->stripJsComments("const a = \"http://x\"; // note\nconst b = '/* no */';");

    expect($stripped)
        ->toContain('"http://x"')
        ->toContain("'/* no */'")
        ->not->toContain('note');
});

it('fails closed on an unknown check type and logs a warning', function () {
    Log::spy();

    expect(checkPasses('html', ['type' => 'does_not_exist'], page('<h1>Hi</h1>')))->toBeFalse();

    Log::shouldHaveReceived('warning')->withArgs(fn (string $message) => str_contains($message, 'Unknown workspace check type'));
});

it('fails a check whose type belongs to another tab', function () {
    expect(checkPasses('css', ['type' => 'element_count', 'selector' => 'h1', 'min' => 1], 'h1 { color: red }'))->toBeFalse();
});

// ───────────────────────── Result shape ─────────────────────────

it('treats a visible tab without checks as passed and ignores tabs that are not visible', function () {
    $build = StageBuild::factory()->make([
        'tabs' => ['html', 'css'],
        'checks' => [
            'html' => [['type' => 'element_count', 'selector' => 'h1', 'min' => 1, 'message_en' => 'Add an h1.', 'message_ar' => 'أضف h1.']],
            'js' => [['type' => 'js_pattern', 'pattern' => 'never', 'message_en' => 'x', 'message_ar' => 'x']],
        ],
    ]);

    $result = app(StageBuildVerifier::class)->verify($build, ['html' => page('<h1>Hi</h1>'), 'css' => '', 'js' => '']);

    expect(array_keys($result['tabs']))->toBe(['html', 'css'])
        ->and($result['tabs']['css'])->toBe(['passed' => true, 'checks' => [], 'notice' => null])
        ->and($result['all_passed'])->toBeTrue();
});

it('returns localized messages', function (string $locale, string $message) {
    app()->setLocale($locale);
    $build = buildWithCheck('html', ['type' => 'element_count', 'selector' => 'h1', 'min' => 1]);

    expect(app(StageBuildVerifier::class)->verify($build, ['html' => ''])['tabs']['html']['checks'][0]['message'])->toBe($message);
})->with([
    'en' => ['en', 'Fix it.'],
    'ar' => ['ar', 'أصلحه.'],
]);

it('returns every check message also as safe html with the code kept left to right', function () {
    $build = StageBuild::factory()->make([
        'tabs' => ['css'],
        'mode' => StageBuild::MODE_DOCUMENT,
        'checks' => ['css' => [[
            'type' => 'css_rule_sets', 'selector' => 'h1', 'property' => 'color',
            'message_en' => 'Write `h1 { color: red; }` <script>',
            'message_ar' => 'اكتب `h1 { color: red; }`',
        ]]],
    ]);

    $check = app(StageBuildVerifier::class)->verify($build, ['css' => ''])['tabs']['css']['checks'][0];

    expect($check['message'])->toBe('Write `h1 { color: red; }` <script>')
        ->and($check['html'])->toContain('<code dir="ltr"')
        ->toContain('>h1 { color: red; }</code>')
        ->toContain('&lt;script&gt;')
        ->not->toContain('<script>');
});

it('accepts any of several selectors and properties, and can require an exact value', function (array $check, string $css, bool $expected) {
    expect(checkPasses('css', $check, $css))->toBe($expected);
})->with([
    'second selector of the list' => [['type' => 'css_rule_sets', 'selector' => ['ul', 'nav ul'], 'property' => 'display'], 'nav ul { display: flex; }', true],
    'selector not in the list' => [['type' => 'css_rule_sets', 'selector' => ['ul', 'nav ul'], 'property' => 'display'], '.menu { display: flex; }', false],
    'second property of the list' => [['type' => 'css_rule_sets', 'selector' => 'nav', 'property' => ['background', 'background-color']], 'nav { background-color: red; }', true],
    'exact value' => [['type' => 'css_rule_sets', 'selector' => 'nav', 'property' => 'display', 'value' => 'flex'], 'nav { display: FLEX; }', true],
    'wrong value' => [['type' => 'css_rule_sets', 'selector' => 'nav', 'property' => 'display', 'value' => 'flex'], 'nav { display: block; }', false],
    'selector inside a group' => [['type' => 'css_rule_sets', 'selector' => ['ul'], 'property' => 'display', 'value' => 'flex'], 'nav, ul { display: flex; }', true],
]);

it('checks a fragment of a page in fragment mode', function () {
    $build = StageBuild::factory()->make([
        'tabs' => ['html'],
        'mode' => StageBuild::MODE_FRAGMENT,
        'checks' => ['html' => [
            ['type' => 'element_count', 'selector' => 'body > nav', 'min' => 1, 'max' => 1, 'message_en' => 'Add a nav.', 'message_ar' => 'أضف nav.'],
            ['type' => 'element_text_not_empty', 'selector' => 'nav .logo', 'message_en' => 'Add a logo.', 'message_ar' => 'أضف شعاراً.'],
        ]],
    ]);

    $verifier = app(StageBuildVerifier::class);

    expect($verifier->verify($build, ['html' => '<nav><span class="logo">Lina</span></nav>'])['all_passed'])->toBeTrue()
        ->and($verifier->verify($build, ['html' => '<!-- <nav><span class="logo">Lina</span></nav> -->'])['all_passed'])->toBeFalse();
});

// ───────────────────────── Semantic CSS: css_selector_matches ─────────────────────────

/**
 * A fragment workspace (html + css) with one css_selector_matches check.
 *
 * @param  array<string, mixed>  $check
 */
function selectorMatches(array $check, string $html, string $css, string $mode = StageBuild::MODE_FRAGMENT): bool
{
    $build = StageBuild::factory()->make([
        'tabs' => ['html', 'css'],
        'mode' => $mode,
        'checks' => ['html' => [], 'css' => [['type' => 'css_selector_matches', 'message_en' => 'Fix it.', 'message_ar' => 'أصلحه.'] + $check]],
    ]);

    return app(StageBuildVerifier::class)->verify($build, ['html' => $html, 'css' => $css])['tabs']['css']['checks'][0]['passed'];
}

it('passes a css rule whose selector matches the target element in the learner html', function (string $html, string $css, bool $expected) {
    expect(selectorMatches(['target' => 'nav', 'property' => 'display', 'value' => 'flex'], $html, $css))->toBe($expected);
})->with([
    'nav selector' => ['<nav><a href="#about">About</a></nav>', 'nav { display: flex; }', true],
    'class of the nav (.menu)' => ['<nav class="menu"><a href="#about">About</a></nav>', '.menu { display: flex; }', true],
    'id of the nav (#main-nav)' => ['<nav id="main-nav"><a href="#about">About</a></nav>', '#main-nav { display: flex; }', true],
    'tag and class together' => ['<nav class="menu"></nav>', 'nav.menu { display: flex; }', true],
    'one selector of a group' => ['<nav class="menu"></nav>', 'header, .menu { display: flex; }', true],
    'class that the nav does not have' => ['<nav class="menu"></nav>', '.links { display: flex; }', false],
    'id that the nav does not have' => ['<nav id="top"></nav>', '#main-nav { display: flex; }', false],
    'rule for another element' => ['<nav><ul class="menu"></ul></nav>', '.menu { display: flex; }', false],
    'right selector, wrong value' => ['<nav class="menu"></nav>', '.menu { display: block; }', false],
    'selector in a comment' => ['<nav class="menu"></nav>', '/* .menu { display: flex; } */', false],
    'no nav in the html' => ['<div class="menu"></div>', '.menu { display: flex; }', false],
    'nav only inside an html comment' => ['<!-- <nav class="menu"></nav> -->', '.menu { display: flex; }', false],
    'a selector the parser does not know' => ['<nav class="menu"></nav>', '.menu:unknown-thing { display: flex; }', false],
    'a ::before rule' => ['<nav class="menu"></nav>', '.menu::before { display: flex; }', false],
    'a :hover rule is not the normal look' => ['<nav class="menu"></nav>', '.menu:hover { display: flex; }', false],
]);

it('counts state rules only for a check that asks for that state', function (string $css, bool $expected) {
    $html = '<nav class="menu"><ul><li><a href="#about">About</a></li></ul></nav>';

    expect(selectorMatches(['target' => 'nav a', 'state' => 'hover', 'property' => ['color', 'background', 'background-color']], $html, $css))->toBe($expected);
})->with([
    'a:hover' => ['a:hover { color: red; }', true],
    '.menu a:hover' => ['.menu a:hover { color: red; }', true],
    'nav li a:hover with background' => ['nav li a:hover { background: red; }', true],
    'without :hover' => ['.menu a { color: red; }', false],
    'another state (:focus)' => ['a:focus { color: red; }', false],
    ':hover on its own' => [':hover { color: red; }', false],
    'hover on an element that is not a link' => ['.menu:hover { color: red; }', false],
]);

it('accepts any of several targets, and media rules only with allow_media', function () {
    $html = '<nav><ul class="links"><li><a href="#about">About</a></li></ul></nav>';
    $bullets = ['target' => ['nav ul', 'nav li'], 'property' => ['list-style', 'list-style-type'], 'value' => 'none'];

    expect(selectorMatches($bullets, $html, '.links { list-style: none; }'))->toBeTrue()
        ->and(selectorMatches($bullets, $html, '.links li { list-style-type: none; }'))->toBeTrue()
        ->and(selectorMatches($bullets, $html, '@media (min-width: 600px) { .links { list-style: none; } }'))->toBeFalse()
        ->and(selectorMatches($bullets + ['allow_media' => true], $html, '@media (min-width: 600px) { .links { list-style: none; } }'))->toBeTrue();
});

it('counts only rules inside @media with media_only', function () {
    $html = '<section class="features"><div class="feature">A</div></section>';
    $wide = ['target' => '.features', 'property' => 'grid-template-columns', 'media_only' => true];

    expect(selectorMatches($wide, $html, '.features { grid-template-columns: repeat(3, 1fr); }'))->toBeFalse()
        ->and(selectorMatches($wide, $html, '@media (min-width: 600px) { .features { grid-template-columns: repeat(3, 1fr); } }'))->toBeTrue()
        ->and(selectorMatches($wide, $html, '@media (min-width: 600px) { .feature { grid-template-columns: 1fr; } }'))->toBeFalse();
});

it('matches the target in a whole page in document mode', function () {
    $check = ['target' => 'h1', 'property' => 'color'];

    expect(selectorMatches($check, page('<h1 class="title">Hi</h1>'), '.title { color: plum; }', StageBuild::MODE_DOCUMENT))->toBeTrue()
        ->and(selectorMatches($check, page('<h1 id="big">Hi</h1>'), 'body #big { color: plum; }', StageBuild::MODE_DOCUMENT))->toBeTrue()
        ->and(selectorMatches($check, page('<h1>Hi</h1><p class="title">x</p>'), '.title { color: plum; }', StageBuild::MODE_DOCUMENT))->toBeFalse();
});

// ───────────────────────── Semantic JavaScript: js_selector_matches ─────────────────────────

/**
 * A page workspace (html + js) with one js_selector_matches check for the h1.
 */
function jsFindsH1(string $html, string $js): bool
{
    $build = StageBuild::factory()->make([
        'tabs' => ['html', 'js'],
        'mode' => StageBuild::MODE_DOCUMENT,
        'checks' => ['html' => [], 'js' => [['type' => 'js_selector_matches', 'target' => 'h1', 'message_en' => 'Find your h1.', 'message_ar' => 'اعثر على h1.']]],
    ]);

    return app(StageBuildVerifier::class)->verify($build, ['html' => $html, 'js' => $js])['tabs']['js']['checks'][0]['passed'];
}

it('passes a lookup whose selector matches the target element in the learner html', function (string $body, string $js, bool $expected) {
    expect(jsFindsH1(page($body), $js))->toBe($expected);
})->with([
    'querySelector by tag' => ['<h1>Hi</h1>', "const h = document.querySelector('h1');", true],
    'querySelector by class (.title)' => ['<h1 class="title">Hi</h1>', "const h = document.querySelector('.title');", true],
    'querySelector by id, double quotes' => ['<h1 id="main">Hi</h1>', 'const h = document.querySelector("#main");', true],
    'querySelector with a plain template string' => ['<h1 class="title">Hi</h1>', 'const h = document.querySelector(`.title`);', true],
    'querySelectorAll' => ['<h1 class="title">Hi</h1>', "const all = document.querySelectorAll('.title');", true],
    'getElementById' => ['<h1 id="main">Hi</h1>', "const h = document.getElementById('main');", true],
    'getElementsByTagName' => ['<h1>Hi</h1>', "const h = document.getElementsByTagName('h1')[0];", true],
    'getElementsByClassName' => ['<h1 class="big title">Hi</h1>', "const h = document.getElementsByClassName('title')[0];", true],
    'getElementsByClassName with two classes' => ['<h1 class="big title">Hi</h1>', "const h = document.getElementsByClassName('title big')[0];", true],
    // the wrong element: the selector is real but finds something else
    'class that is on the paragraph' => ['<h1>Hi</h1><p class="title">Text</p>', "const h = document.querySelector('.title');", false],
    'id that is on the paragraph' => ['<h1>Hi</h1><p id="main">Text</p>', "const h = document.getElementById('main');", false],
    'tag of another element' => ['<h1>Hi</h1><p>Text</p>', "const h = document.getElementsByTagName('p')[0];", false],
    'class the page does not have' => ['<h1 class="title">Hi</h1>', "const h = document.getElementsByClassName('heading')[0];", false],
    'id the page does not have' => ['<h1 id="main">Hi</h1>', "const h = document.getElementById('top');", false],
    // fail closed
    'lookup only in a line comment' => ['<h1>Hi</h1>', "// const h = document.querySelector('h1');", false],
    'lookup only in a block comment' => ['<h1>Hi</h1>', "/* document.querySelector('h1') */", false],
    'selector built at run time' => ['<h1 class="title">Hi</h1>', 'const name = "title"; document.querySelector(`.${name}`);', false],
    'selector in a variable' => ['<h1>Hi</h1>', "const s = 'h1'; document.querySelector(s);", false],
    'invalid selector' => ['<h1>Hi</h1>', "document.querySelector('h1[');", false],
    'empty selector' => ['<h1>Hi</h1>', "document.querySelector('');", false],
    'no lookup at all' => ['<h1>Hi</h1>', "const h = 'h1';", false],
    'h1 only inside an html comment' => ['<!-- <h1 class="title">Hi</h1> -->', "document.querySelector('.title');", false],
]);

it('accepts the matching lookup even when another lookup finds something else', function () {
    expect(jsFindsH1(page('<h1 class="title">Hi</h1><p id="intro">x</p>'), "const p = document.getElementById('intro');\nconst h = document.querySelector('.title');"))->toBeTrue();
});

it('passes an all_of item only when every part passes, and fails closed when it has no parts', function () {
    $build = fn (array $parts): StageBuild => StageBuild::factory()->make([
        'tabs' => ['html', 'css'],
        'mode' => StageBuild::MODE_FRAGMENT,
        'checks' => ['html' => [], 'css' => [['type' => 'all_of', 'checks' => $parts, 'message_en' => 'Row.', 'message_ar' => 'صف.']]],
    ]);
    $parts = [
        ['type' => 'css_selector_matches', 'target' => 'nav', 'property' => 'display', 'value' => 'flex'],
        ['type' => 'css_selector_matches', 'target' => 'nav ul', 'property' => 'display', 'value' => 'flex'],
    ];
    $html = '<nav class="menu"><ul></ul></nav>';
    $passes = fn (array $parts, string $css): bool => app(StageBuildVerifier::class)->verify($build($parts), ['html' => $html, 'css' => $css])['tabs']['css']['checks'][0]['passed'];

    expect($passes($parts, '.menu, .menu ul { display: flex; }'))->toBeTrue()
        ->and($passes($parts, '.menu { display: flex; }'))->toBeFalse()
        ->and($passes([], '.menu, .menu ul { display: flex; }'))->toBeFalse();
});
