<?php

use App\Models\User;
use App\Support\HelpSheet;
use App\Support\UserGuide;

beforeEach(function () {
    $this->withoutVite();
});

/** The page's text as a reader sees it: no tags, entities decoded, single spaces. */
function readableText(string $html): string
{
    return trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5)));
}

test('the welcome page has the "?" beside the language switcher, on every width', function (string $locale) {
    $html = $this->withSession(['locale' => $locale])->get(route('welcome'))->assertOk()
        ->assertSeeInOrder(['hreflang="ar"', 'data-help-link', 'data-menu-toggle'], false)
        ->assertSee('href="'.route('guide').'" aria-label="'.__('guide.help_link', [], $locale).'"', false)
        ->assertSee('data-help-sheet-url="/help-sheet"', false)
        ->assertSee('js/help-sheet.js', false)
        ->getContent();

    preg_match('/<a [^>]*data-help-link[^>]*>\?<\/a>/s', $html, $link);
    expect($link[0])->not->toContain('hidden');
})->with(['en', 'ar']);

test('learner pages have the "?" that opens the sheet, and still link to the guide', function (string $routeName) {
    $this->actingAs(User::factory()->create())->get(route($routeName))->assertOk()
        ->assertSee('data-help-sheet-url="/help-sheet"', false)
        ->assertSee('aria-haspopup="dialog"', false)
        ->assertSee('href="'.route('guide', ['from' => 'dashboard']).'" aria-label="'.__('guide.help_link').'"', false);
})->with(['learner.dashboard', 'projects.index']);

test('pages do not carry the sheet until it is opened', function () {
    $this->get(route('welcome'))->assertDontSee('data-help-sheet>', false)
        ->assertDontSee('images/guide/account-form-en.webp', false);

    $this->actingAs(User::factory()->create())->get(route('learner.dashboard'))
        ->assertDontSee('data-help-sheet>', false);
});

test('the sheet shows every guide question, step and answer in each language', function (string $locale) {
    $html = $this->withSession(['locale' => $locale])->get(route('help-sheet'))->assertOk()
        ->assertSee(__('guide.help.title', [], $locale))
        ->assertSee(__('guide.help.subtitle', [], $locale))
        ->assertSee('role="dialog" aria-modal="true" aria-labelledby="help-sheet-title"', false)
        ->assertSee('href="'.route('guide').'"', false)
        ->assertSee(__('guide.help.open_guide', [], $locale))
        ->getContent();
    $text = readableText($html);

    foreach (__('guide.help.topics', [], $locale) as $label) {
        expect($text)->toContain($label);
    }

    foreach (__('guide.sections', [], $locale) as $section) {
        foreach ($section['faq'] ?? [] as $item) {
            expect($text)->toContain($item['q'])->toContain($item['a']);
        }

        foreach ($section['steps'] ?? [] as $step) {
            expect($text)->toContain($step['text']);

            foreach ($step['legend'] ?? [] as $line) {
                expect($text)->toContain($line);
            }
        }

        if (isset($section['question'])) {
            expect($text)->toContain($section['question']);
        }
    }

    // Five chips with "All" on; fifteen questions with only the first one open
    expect(substr_count($html, 'data-help-topic='))->toBe(5)
        ->and(substr_count($html, 'aria-pressed="true"'))->toBe(1)
        ->and(substr_count($html, 'data-help-item='))->toBe(15)
        ->and(substr_count($html, 'aria-expanded="true"'))->toBe(1)
        ->and(substr_count($html, 'class="help-answer hidden"'))->toBe(14);
})->with(['en', 'ar']);

test('every section and every faq item has a topic, the same one in both languages', function () {
    $topics = fn (string $locale): array => collect(__('guide.sections', [], $locale))
        ->flatMap(fn (array $section): array => array_column($section['faq'] ?? [$section], 'topic'))
        ->all();

    expect($topics('en'))->toHaveCount(15)
        ->toEqual($topics('ar'))
        ->each->toBeIn(HelpSheet::TOPICS)
        ->and(array_values(array_unique(HelpSheet::items()->pluck('topic')->all())))->toBe(HelpSheet::TOPICS);
});

test('each section shows its own screenshot once, lazy, with its rings', function (string $locale) {
    app()->setLocale($locale);
    $pictures = HelpSheet::items()->filter(fn (array $item): bool => $item['steps'] !== [])
        ->map(fn (array $item) => collect($item['steps'])->pluck('picture')->filter()->sole());

    expect($pictures)->toHaveCount(9);

    $response = $this->withSession(['locale' => $locale])->get(route('help-sheet'));

    foreach ($pictures as $picture) {
        $response->assertSee('src="'.$picture['src'].'"', false)
            ->assertSee('alt="'.e($picture['alt']).'" loading="lazy"', false);

        foreach ($picture['boxes'] as $box) {
            $response->assertSee('class="guide-shot__'.($picture['marked'] ? 'marker' : 'ring').'" style="'.$box.'"', false);
        }
    }

    expect(substr_count($response->getContent(), 'data-help-zoom='))->toBe(9)
        ->and(substr_count($response->getContent(), 'data-guide-lightbox>'))->toBe(1);
})->with(['en', 'ar']);

test('code in arabic text is isolated left to right, and text is escaped', function () {
    $this->withSession(['locale' => 'ar'])->get(route('help-sheet'))
        ->assertSee('<code dir="ltr" class="help-code">index.html</code>', false)
        ->assertSee('<code dir="ltr" class="help-code">Ctrl+S</code>', false);

    expect((string) UserGuide::text('<b>style.css</b>'))->toBe('&lt;b&gt;<code dir="ltr" class="help-code">style.css</code>&lt;/b&gt;');
});

test('opening the sheet does not become the previous page', function () {
    $this->get(route('welcome'));
    $this->get(route('help-sheet'), ['X-Requested-With' => 'XMLHttpRequest'])->assertOk();

    expect(session()->previousUrl())->toBe(route('welcome'));
});

test('the guide page, its footer links and the page titles stay as they were', function () {
    $this->get(route('guide'))->assertOk()
        ->assertSee('<title>User Guide · Aurie</title>', false)
        ->assertDontSee('data-help-link', false);

    $this->get(route('welcome'))
        ->assertSee('<title>'.e(__('welcome.meta_title')).'</title>', false)
        ->assertSee('href="'.route('guide').'"', false)
        ->assertSee(__('guide.footer_link'));
});
