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
        ->and($result['tabs']['css'])->toBe(['passed' => true, 'checks' => []])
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
