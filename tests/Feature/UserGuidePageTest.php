<?php

use App\Models\User;

test('the user guide is public and lists its nine sections with numbered steps', function () {
    $response = $this->get(route('guide'))
        ->assertOk()
        ->assertSee('<title>User Guide · Aurie</title>', false)
        ->assertSee(__('guide.lead'))
        ->assertSee(__('terms.on_this_page'))
        ->assertSee('<footer', false);

    $sections = __('guide.sections');
    expect($sections)->toHaveCount(9);

    foreach ($sections as $index => $section) {
        $response->assertSee('href="#section-'.($index + 1).'"', false)
            ->assertSee($section['heading'])
            ->assertSee($section['toc']);

        foreach ($section['steps'] ?? [] as $step) {
            $response->assertSee($step);
        }
    }

    expect(substr_count($response->getContent(), 'data-guide-steps'))->toBe(8);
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

test('every section screenshot is lazy loaded with alt text in each language', function (string $locale) {
    $response = $this->withSession(['locale' => $locale])->get(route('guide'));

    foreach (__('guide.sections', [], $locale) as $section) {
        if (! isset($section['image'])) {
            continue;
        }

        $file = "images/guide/{$section['image']}-{$locale}.webp";
        expect(public_path($file))->toBeFile();
        expect(getimagesize(public_path($file))[0])->toBeLessThanOrEqual(1400);

        $response->assertSee('src="'.asset($file).'"', false)
            ->assertSee('alt="'.e($section['alt']).'" loading="lazy"', false);
    }
})->with(['en', 'ar']);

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
    expect(substr_count($html, 'data-guide-zoom'))->toBe(substr_count($html, 'data-guide-image'))
        ->and(substr_count($html, 'data-guide-image'))->toBeGreaterThan(0)
        ->and($html)->toContain('<button type="button" aria-haspopup="dialog" title="'.e(__('guide.zoom_label')).'" data-guide-zoom')
        ->toContain('loading="lazy" decoding="async" class="block h-auto w-full" data-guide-image>')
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
