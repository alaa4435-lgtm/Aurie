<?php

beforeEach(function () {
    $this->withoutVite();
});

it('starts the breadcrumb at home by default', function (string $page) {
    $this->get(route($page))
        ->assertOk()
        ->assertSee('data-breadcrumb-origin="home"', false)
        ->assertSee('href="'.route('welcome').'"', false);
})->with(['terms', 'privacy', 'contact']);

it('starts the breadcrumb where the learner came from', function (string $from, string $route, string $labelKey) {
    $this->get(route('privacy', ['from' => $from]))
        ->assertSee('data-breadcrumb-origin="'.$from.'"', false)
        ->assertSeeInOrder([__('terms.breadcrumb'), __($labelKey), __('privacy.privacy_title')])
        ->assertSee('<a href="'.route($route).'"', false);
})->with([
    'from home' => ['home', 'welcome', 'footer.home'],
    'from login' => ['login', 'login', 'auth.login'],
    'from register' => ['register', 'register', 'auth.register'],
]);

it('falls back to home for an unknown origin', function () {
    $this->get(route('terms', ['from' => 'https://evil.example']))
        ->assertSee('data-breadcrumb-origin="home"', false)
        ->assertDontSee('evil.example');
});

it('keeps the origin on the terms / privacy / contact tabs', function () {
    $this->get(route('terms', ['from' => 'login']))
        ->assertSee('href="'.route('privacy', ['from' => 'login']).'"', false)
        ->assertSee('href="'.route('contact', ['from' => 'login']).'"', false);
});

it('links the auth screens to the legal pages with their origin', function () {
    $this->get(route('login'))
        ->assertSee('data-auth-legal', false)
        ->assertSee('href="'.route('terms', ['from' => 'login']).'"', false)
        ->assertSee('href="'.route('privacy', ['from' => 'login']).'"', false);

    // Register has no extra legal row: its terms checkbox already links Terms + Privacy
    $this->get(route('register'))
        ->assertDontSee('data-auth-legal', false)
        ->assertDontSee('href="'.route('contact', ['from' => 'register']).'"', false)
        ->assertSee('href="'.route('terms', ['from' => 'register']).'"', false)
        ->assertSee('href="'.route('privacy', ['from' => 'register']).'"', false);
});

it('shows the origin in arabic too', function () {
    $this->withSession(['locale' => 'ar'])->get(route('terms', ['from' => 'login']))
        ->assertSee(__('auth.login', [], 'ar'));

    expect(trans('auth.legal_links', [], 'ar'))->not->toBe('auth.legal_links');
});
