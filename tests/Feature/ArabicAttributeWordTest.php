<?php

use App\Models\StageBuild;
use App\Models\StageGuide;
use Database\Seeders\StageBuildSeeder;
use Database\Seeders\StageGuideSeeder;
use Database\Seeders\StageSeeder;
use Database\Seeders\TemplateSeeder;
use Illuminate\Support\Arr;

/**
 * In Arabic an HTML attribute is "سمة"; "خاصية" is a CSS property.
 */
const HTML_ATTRIBUTE_NAMES = 'attribute|href|class|id|target|alt|src|for|type|required|lang|dir|rel|name|placeholder';

/**
 * True when the text says "خاصية" and it, or the code it explains, names an HTML attribute. "الخاصية color" names its
 * CSS property itself, so it is fine whatever else the text mentions.
 */
function callsAnAttributeAProperty(string $text, string $code = ''): bool
{
    $rest = preg_replace('/خاصية\s+(?!(?:'.HTML_ATTRIBUTE_NAMES.')\b)[a-z][a-z-]*/iu', '', $text);

    return preg_match('/خاصي[ةت]/u', $rest) === 1
        && preg_match('/(?<![a-z-])(?:'.HTML_ATTRIBUTE_NAMES.')(?![a-z-])/i', $rest.' '.$code) === 1;
}

it('calls an html attribute "سمة" in every arabic lesson and workspace text', function () {
    $this->seed([TemplateSeeder::class, StageSeeder::class, StageGuideSeeder::class, StageBuildSeeder::class]);
    $checked = 0;

    foreach ([...StageGuide::all(), ...StageBuild::all()] as $row) {
        $values = Arr::dot($row->toArray());

        foreach ($values as $path => $text) {
            if (! is_string($text) || preg_match('/_ar(\.|$)/', $path) !== 1) {
                continue;
            }

            $code = str_ends_with($path, '.text') ? (string) ($values[substr($path, 0, -4).'code'] ?? '') : '';
            $checked++;

            expect(callsAnAttributeAProperty($text, $code))->toBeFalse("stage {$row->stage_id} {$path}: {$text}");
        }
    }

    expect($checked)->toBeGreaterThan(300);
});

it('tells an attribute from a css property', function (string $text, string $code, bool $isWrong) {
    expect(callsAnAttributeAProperty($text, $code))->toBe($isWrong);
})->with([
    'the old lesson text' => ['سمة (Attribute): معلومة إضافية. هذه الخاصية تحدد إلى أين ينقلك الرابط.', 'href="..."', true],
    'next to the name' => ['أضف الخاصية href إلى الرابط.', '', true],
    'only the code names it' => ['هذه الخاصية تفتح صفحة جديدة.', 'target="_blank"', true],
    'a css property' => ['الخاصية (Property): الشيء الذي نغيّره، مثل اللون أو الحجم.', 'color', false],
    'a css property on a class' => ['أضف الخاصية margin إلى class="card".', '', false],
    'the right word' => ['أضف السمة href إلى الرابط.', '', false],
]);
