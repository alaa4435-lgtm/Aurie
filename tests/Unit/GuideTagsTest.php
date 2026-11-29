<?php

use App\Support\GuideTags;
use Tests\TestCase;

uses(TestCase::class);

test('every tag card has a label, kind and both languages', function () {
    foreach (GuideTags::all() as $key => $tag) {
        expect($tag)->toHaveKeys(['label', 'kind', 'name_en', 'name_ar', 'what_en', 'what_ar', 'use_en', 'use_ar', 'sample'])
            ->and($tag['kind'])->toBeIn(['tag', 'css'], "{$key} has an unknown kind")
            ->and($tag['label'])->not->toBeEmpty();

        foreach (['name', 'what', 'use'] as $field) {
            expect($tag["{$field}_en"])->not->toBeEmpty("{$key}.{$field}_en is empty")
                ->and($tag["{$field}_ar"])->not->toBeEmpty("{$key}.{$field}_ar is empty");
        }
    }
});

test('it returns a tag card in the requested language', function () {
    expect(GuideTags::forLocale('h1', 'ar'))
        ->toMatchArray([
            'key' => 'h1',
            'label' => '<h1>',
            'kind' => 'tag',
            'name' => 'العنوان الرئيسي',
            'sample' => '<h1>My Website</h1>',
        ])
        ->and(GuideTags::forLocale('h1', 'en')['name'])->toBe('Main heading');
});

test('it uses the app locale when none is given', function () {
    app()->setLocale('ar');

    expect(GuideTags::forLocale('p')['name'])->toBe('فقرة');
});

test('it falls back to english for a locale it does not have', function () {
    expect(GuideTags::forLocale('p', 'fr')['name'])->toBe('Paragraph');
});

test('it returns null for an unknown tag', function () {
    expect(GuideTags::forLocale('marquee'))->toBeNull();
});
