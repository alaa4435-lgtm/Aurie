<?php

use App\Models\User;

beforeEach(function () {
    $this->withoutVite();
});

/** The text of the page's <title>. */
function pageTitle(string $html): string
{
    expect(preg_match('#<title>(.*?)</title>#s', $html, $match))->toBe(1);

    return html_entity_decode(trim($match[1]));
}

it('ends every public and auth page title with "· Aurie", never the default app name', function (string $locale, string $url) {
    $title = pageTitle($this->withSession(['locale' => $locale])->get($url)->assertOk()->getContent());

    expect($title)->toEndWith(' · Aurie')
        ->not->toContain('Laravel');
})->with(['en', 'ar'])->with([
    'home' => fn () => route('welcome'),
    'terms' => fn () => route('terms'),
    'privacy' => fn () => route('privacy'),
    'contact' => fn () => route('contact'),
    'guide' => fn () => route('guide'),
    'login' => fn () => route('login'),
    'register' => fn () => route('register'),
    'forgot password' => fn () => route('password.request'),
    'reset password' => fn () => route('password.reset', ['token' => 'token', 'email' => 'learner@example.com']),
]);

it('ends the verify email and confirm password titles with "· Aurie"', function () {
    $unverified = User::factory()->unverified()->create();
    $verified = User::factory()->create();

    expect(pageTitle($this->actingAs($unverified)->get(route('verification.notice'))->assertOk()->getContent()))->toEndWith(' · Aurie')
        ->and(pageTitle($this->actingAs($verified)->get(route('password.confirm'))->assertOk()->getContent()))->toEndWith(' · Aurie');
});

it('does not depend on APP_NAME for the brand in titles and auth headings', function () {
    config(['app.name' => 'Laravel']);

    expect($this->get(route('login'))->getContent())->not->toContain('Laravel')
        ->and($this->get(route('register'))->getContent())->not->toContain('Laravel');
});
