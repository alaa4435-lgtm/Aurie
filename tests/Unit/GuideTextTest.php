<?php

use App\Support\GuideText;
use Illuminate\Support\HtmlString;

function ltrCode(string $escaped): string
{
    return '<code dir="ltr" class="'.GuideText::CODE_CLASS.'">'.$escaped.'</code>';
}

test('it wraps opening and closing tags in left-to-right code', function () {
    expect((string) GuideText::format('Most tags have an opening tag <p> and a closing tag </p>.'))
        ->toBe('Most tags have an opening tag '.ltrCode('&lt;p&gt;').' and a closing tag '.ltrCode('&lt;/p&gt;').'.');
});

test('it keeps a whole element together, also in arabic', function () {
    expect((string) GuideText::format('Example: <p>Hello</p>.'))
        ->toBe('Example: '.ltrCode('&lt;p&gt;Hello&lt;/p&gt;').'.')
        ->and((string) GuideText::format('مثال: <p>مرحباً</p>.'))
        ->toBe('مثال: '.ltrCode('&lt;p&gt;مرحباً&lt;/p&gt;').'.');
});

test('it wraps tags with attributes, bare attributes and the doctype', function () {
    $html = (string) GuideText::format('Written as name="value". Example: <img src="cat.jpg" alt="A cat"> after <!DOCTYPE html>.');

    expect($html)
        ->toContain(ltrCode('name=&quot;value&quot;'))
        ->toContain(ltrCode('&lt;img src=&quot;cat.jpg&quot; alt=&quot;A cat&quot;&gt;'))
        ->toContain(ltrCode('&lt;!DOCTYPE html&gt;'))
        ->and(substr_count($html, '<code'))->toBe(3);
});

test('it leaves lone angle brackets and plain text alone', function () {
    expect((string) GuideText::format('A tag is a word between < and >.'))->toBe('A tag is a word between &lt; and &gt;.')
        ->and((string) GuideText::format('الوسم كلمة بين < و >'))->toBe('الوسم كلمة بين &lt; و &gt;')
        ->and((string) GuideText::format('Change the h1 color.'))->toBe('Change the h1 color.');
});

test('it never renders real html from the text', function () {
    $html = (string) GuideText::format('<script>alert(1)</script> and <b onclick="x()">bold</b>');

    expect($html)->not->toContain('<script>')->not->toContain('<b ');
});

test('it returns an html string, and empty text for null', function () {
    expect(GuideText::format(null))->toBeInstanceOf(HtmlString::class)
        ->and((string) GuideText::format(null))->toBe('');
});

test('it wraps code between backticks and drops the backticks', function () {
    expect((string) GuideText::format('Like `h1 { color: red; }`'))
        ->toBe('Like '.ltrCode('h1 { color: red; }'))
        ->and((string) GuideText::format("مثلاً `heading.textContent = 'Hi!';`"))
        ->toBe('مثلاً '.ltrCode('heading.textContent = &#039;Hi!&#039;;'))
        ->and((string) GuideText::format('`<b>x</b>`'))->toBe(ltrCode('&lt;b&gt;x&lt;/b&gt;'));
});
