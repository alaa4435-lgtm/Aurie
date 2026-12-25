<?php

use App\Console\Commands\PrepareGuideScreenshots;
use App\Models\User;
use App\Support\HelpSheet;
use App\Support\UserGuide;
use Illuminate\Support\Str;

test('the user guide is public and lists its ten sections with numbered steps', function () {
    $response = $this->get(route('guide'))
        ->assertOk()
        ->assertSee('<title>User Guide · Aurie</title>', false)
        ->assertSee(__('guide.lead'))
        ->assertSee(__('terms.on_this_page'))
        ->assertSee('<footer', false);

    $sections = __('guide.sections');
    expect($sections)->toHaveCount(10);

    foreach ($sections as $index => $section) {
        $response->assertSee('href="#section-'.($index + 1).'"', false)
            ->assertSee($section['heading'])
            ->assertSee($section['toc']);

        if (isset($section['note'])) {
            $response->assertSee($section['note']);
        }

        foreach ($section['steps'] ?? [] as $step) {
            $response->assertSee(UserGuide::text($step['text']), false);

            foreach ($step['legend'] ?? [] as $line) {
                $response->assertSee(UserGuide::text($line), false);
            }
        }
    }

    expect(substr_count($response->getContent(), 'data-guide-steps'))->toBe(9);
});

test('the faq has five or six questions with answers', function () {
    $faq = collect(__('guide.sections'))->last()['faq'];
    expect(count($faq))->toBeGreaterThanOrEqual(5)->toBeLessThanOrEqual(6);

    $response = $this->get(route('guide'))->assertSee('data-guide-faq', false);

    foreach ($faq as $item) {
        $response->assertSee($item['q'])->assertSee($item['a']);
    }
});

test('the guide hides the terms, privacy and contact tabs', function () {
    $this->get(route('guide'))
        ->assertDontSee('class="legal-nav__tab"', false)
        ->assertDontSee('data-legal-bar-link=', false)
        ->assertDontSee('aria-label="'.__('terms.legal_nav').'"', false);

    // The legal pages keep them
    $this->get(route('terms'))->assertSee('data-legal-bar-link=', false);
});

test('every step has its screenshot, alt text and highlighted place in each language', function (string $locale) {
    app()->setLocale($locale);
    $response = $this->withSession(['locale' => $locale])->get(route('guide'))->assertOk();
    $places = UserGuide::places($locale);
    $steps = UserGuide::sections()->flatMap(fn (array $section): array => $section['steps'] ?? []);

    // Every step has a place and every place a step: nothing renamed on one side only
    expect($steps->keys()->sort()->values()->all())->toBe(collect($places)->keys()->sort()->values()->all());

    foreach ($steps as $key => $step) {
        $file = public_path("images/guide/{$key}-{$locale}.webp");
        expect($file)->toBeFile()
            ->and(filesize($file))->toBeLessThanOrEqual(150_000)
            ->and($step['alt'])->not->toBeEmpty()
            ->and($step['picture']['width'])->toBeLessThanOrEqual(1400)
            ->and($places[$key])->not->toBeEmpty();

        $response->assertSee('<img src="'.$step['picture']['src'].'" width="'.$step['picture']['width'].'" height="'.$step['picture']['height'].'" alt="'.e($step['alt']).'" loading="lazy"', false);

        foreach ($places[$key] as [$x, $y, $width, $height]) {
            expect(min($x, $y))->toBeGreaterThanOrEqual(0)
                ->and(min($width, $height) > 0)->toBe(! $step['picture']['marked'], $key) // a marker is a point
                ->and(max($x + $width, $y + $height))->toBeLessThanOrEqual(100);
        }
    }
})->with(['en', 'ar']);

test('the two languages highlight the same number of things in every step', function () {
    expect(array_map(count(...), UserGuide::places('en')))->toEqual(array_map(count(...), UserGuide::places('ar')));
});

test('no old screenshot is left behind', function () {
    $wanted = collect(['en', 'ar'])->crossJoin(array_keys(UserGuide::places('en')))
        ->map(fn (array $pair): string => "{$pair[1]}-{$pair[0]}.webp")->push('video-poster.webp')->sort()->values()->all();

    expect(collect(glob(public_path('images/guide/*.webp')))->map(basename(...))->sort()->values()->all())->toBe($wanted);
});

test('the workspace has ten steps, and a legend line for every numbered marker', function (string $locale) {
    $steps = __('guide.sections', [], $locale)[3]['steps'];

    expect($steps)->toHaveCount(10)
        ->and($steps['workspace-overview']['legend'])->toHaveCount(count(UserGuide::places($locale)['workspace-overview']));
})->with(['en', 'ar']);

test('a step is two sentences at most', function (string $locale) {
    foreach (__('guide.sections', [], $locale) as $section) {
        foreach ($section['steps'] ?? [] as $step) {
            // "HTML.": a dot inside a file name (index.html) has no space after it
            expect(preg_match_all('/[.؟?](?=[»"]?(?:\s|$))/u', Str::of($step['text'])->replace(['?"', '؟»'], '')->toString()))->toBeLessThanOrEqual(2, $step['text']);
        }
    }
})->with(['en', 'ar']);

test('the guide still says that code goes to google gemini', function () {
    $this->get(route('guide'))->assertSee('sends your code to Google Gemini. Your name and your email are never sent.');
});

test('the help sheet and the guide read the same steps', function (string $locale) {
    app()->setLocale($locale);
    $steps = UserGuide::sections()->flatMap(fn (array $section): array => array_values($section['steps'] ?? []));
    $sheet = HelpSheet::items()->flatMap(fn (array $item): array => $item['steps']);

    expect($sheet->pluck('text')->sort()->values()->all())->toBe($steps->pluck('text')->sort()->values()->all())
        ->and($sheet->pluck('picture')->filter()->every(fn (array $picture): bool => $steps->pluck('picture')->contains($picture)))->toBeTrue();
})->with(['en', 'ar']);

test('the screenshot command refuses every database that is not its own', function () {
    User::factory()->create(['email' => 'demo@aurie.test']);

    $this->artisan('guide:screenshots-demo')->assertFailed();
    $this->artisan('guide:screenshots-demo', ['--drop' => true])->assertFailed();

    expect(User::where('email', 'demo@aurie.test')->value('name'))->not->toBe(PrepareGuideScreenshots::NAME)
        ->and(User::count())->toBe(1);
});

test('the guide renders in arabic right to left', function () {
    $this->withSession(['locale' => 'ar'])
        ->get(route('guide'))
        ->assertSee('<html lang="ar" dir="rtl">', false)
        ->assertSee('دليل الاستخدام')
        ->assertSee('في هذه الصفحة');
});

test('the video section shows only once the video file exists', function () {
    $video = public_path('videos/aurie-demo.mp4');
    $existed = file_exists($video);

    if ($existed) {
        $this->get(route('guide'))->assertSee('data-guide-video', false);

        return;
    }

    $this->get(route('guide'))->assertDontSee('data-guide-video', false)->assertDontSee('<video', false);

    @mkdir(dirname($video), 0755, true);
    file_put_contents($video, '');

    try {
        $this->get(route('guide'))
            ->assertSee('data-guide-video', false)
            ->assertSee('<video controls preload="metadata" playsinline poster="'.asset('images/guide/video-poster.webp').'"', false)
            ->assertSee('<source src="'.asset('videos/aurie-demo.mp4').'" type="video/mp4">', false)
            ->assertSee('aspect-video', false);
    } finally {
        unlink($video);
        @rmdir(dirname($video));
    }
});

test('both footers link to the guide next to terms and privacy', function () {
    $this->get(route('welcome'))->assertSeeInOrder([route('terms'), route('privacy'), route('guide')], false)
        ->assertSee(__('guide.footer_link'));

    $learner = User::factory()->create();
    $this->actingAs($learner)->get(route('projects.index'))
        ->assertSeeInOrder([route('terms', ['from' => 'dashboard']), route('privacy', ['from' => 'dashboard']), route('guide', ['from' => 'dashboard'])], false);
});

test('the learner top bar has a help link to the guide', function () {
    $learner = User::factory()->create();

    $this->actingAs($learner)->get(route('projects.index'))
        ->assertSee('href="'.route('guide', ['from' => 'dashboard']).'" aria-label="'.__('guide.help_link').'"', false)
        ->assertSee('data-help-link', false);
});

test('every guide string exists in english and arabic', function () {
    $flatten = function (array $values, string $prefix = '') use (&$flatten): array {
        $keys = [];
        foreach ($values as $key => $value) {
            $keys = is_array($value) ? [...$keys, ...$flatten($value, $prefix.$key.'.')] : [...$keys, $prefix.$key];
        }

        return $keys;
    };

    expect($flatten(require lang_path('ar/guide.php')))->toEqual($flatten(require lang_path('en/guide.php')));
});

it('opens each screenshot larger in one labelled dialog, keeping the thumbnails lazy', function (string $locale) {
    $html = $this->withSession(['locale' => $locale])->get(route('guide'))->assertOk()->getContent();
    app()->setLocale($locale);

    // Every screenshot is a button around its lazy image, with a hidden hint after the alt text
    expect(substr_count($html, 'data-guide-zoom='))->toBe(substr_count($html, 'data-guide-image>'))
        ->and(substr_count($html, 'data-guide-image>'))->toBe(UserGuide::sections()->sum(fn (array $section): int => count($section['steps'] ?? [])))
        ->and($html)->toContain('<button type="button" dir="ltr" aria-haspopup="dialog" title="'.e(__('guide.zoom_label')).'"')
        ->toContain('loading="lazy" decoding="async" data-guide-image>')
        // The larger view gets a copy of the picture with its rings
        ->toContain("querySelector('[data-guide-shot]').cloneNode(true)")
        // One dialog for all, with a dark backdrop, an X at the end side and the alt text as its name
        ->and(substr_count($html, 'data-guide-lightbox>'))->toBe(1)
        ->and($html)->toContain('backdrop:bg-[#2A1630]/90')
        ->toContain('aria-label="'.e(__('guide.zoom_close')).'" data-guide-lightbox-close')
        ->toContain('absolute end-4 top-4')
        ->toContain("dialog.setAttribute('aria-label', thumb.alt)")
        ->toContain('dialog.showModal()')
        ->toContain('opener?.focus()');
})->with(['en', 'ar']);

it('has no lightbox on the legal pages, which have no screenshots', function () {
    expect($this->get(route('terms'))->getContent())->not->toContain('data-guide-lightbox');
});
