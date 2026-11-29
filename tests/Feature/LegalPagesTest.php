<?php

use App\Models\User;

test('document pages use the shared site header and footer, not the login layout', function (string $routeName) {
    $this->get(route($routeName))
        ->assertOk()
        ->assertSee('class="mx-auto flex h-16 max-w-7xl items-center justify-between gap-4 px-6 lg:px-10"', false)
        ->assertSee('<footer', false)
        ->assertDontSee('code-window', false)
        ->assertDontSee('cdn.tailwindcss.com', false);
})->with(['terms', 'privacy', 'contact']);

test('document tabs mark the current page', function (string $routeName) {
    $html = $this->get(route($routeName))->getContent();

    expect($html)
        ->toMatch('#href="'.preg_quote(route($routeName), '#').'"\s+aria-current="page"#')
        // One in the breadcrumb, one on the active tab.
        ->and(substr_count($html, 'aria-current="page"'))->toBe(2);
})->with(['terms', 'privacy', 'contact']);

test('terms and privacy list every section under on this page', function (string $routeName, string $sectionsKey) {
    $sections = __($sectionsKey);

    $response = $this->get(route($routeName))
        ->assertSee(__('terms.on_this_page'))
        ->assertSee(__('terms.last_updated'));

    foreach ($sections as $index => $section) {
        $anchor = 'section-'.($index + 1);

        $response->assertSee('href="#'.$anchor.'"', false)
            ->assertSee('id="'.$anchor.'"', false);
    }
})->with([
    'terms' => ['terms', 'terms.terms_sections'],
    'privacy' => ['privacy', 'privacy.privacy_sections'],
]);

test('the contact page has no on this page list', function () {
    $this->get(route('contact'))->assertDontSee(__('terms.on_this_page'));
});

test('guests get a log in link and signed-in users get their menu', function () {
    $this->get(route('terms'))->assertSee('href="'.route('login').'"', false);

    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('terms'))
        ->assertSee('href="'.route('profile.edit').'"', false);
});

test('document pages render in arabic', function () {
    $this->withSession(['locale' => 'ar'])
        ->get(route('privacy'))
        ->assertSee('<html lang="ar" dir="rtl">', false)
        ->assertSee('في هذه الصفحة')
        ->assertSee('سياسة الخصوصية');
});

test('long documents have a collapsible section list on mobile', function () {
    $html = $this->get(route('terms'))->getContent();

    expect($html)
        ->toContain('<details class="lg:hidden')
        ->and(substr_count($html, 'href="#section-1"'))->toBe(2);
});

test('document pages keep anchors and focus clear of the sticky header', function () {
    $this->get(route('privacy'))
        ->assertSee('scroll-padding-top: 5.5rem;', false)
        ->assertSee('a:focus-visible', false)
        ->assertSee('@media (prefers-reduced-motion: no-preference)', false);
});

test('document tabs scroll inside their row instead of the page on small screens', function () {
    $this->get(route('contact'))
        ->assertSee('class="doc-tabs mt-10 -mx-6 px-6 flex gap-6 sm:gap-8 overflow-x-auto whitespace-nowrap', false);
});

test('document pages open with the deep purple title band', function (string $routeName) {
    $this->get(route($routeName))
        ->assertSee('<div class="doc-band">', false)
        ->assertSee('<h1 class="mt-4 text-4xl sm:text-5xl font-extrabold tracking-tight text-white">', false);
})->with(['terms', 'privacy', 'contact']);
