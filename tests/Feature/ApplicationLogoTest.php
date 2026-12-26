<?php

use App\Models\User;
use Illuminate\Foundation\Vite;

test('guest pages render the script wordmark logo', function (string $routeName) {
    $html = $this->get(route($routeName))->assertOk()->getContent();

    expect($html)
        ->toContain("font-family: 'Pacifico', cursive;")
        ->toContain('>Aurie</span>')
        ->not->toContain('♦')
        ->and(substr_count($html, '<link rel="stylesheet" href="'.app(Vite::class)->asset('resources/fonts/logo.css').'"'))->toBe(1)
        ->and(file_get_contents(resource_path('fonts/logo.css')))->toContain("font-family: 'Pacifico'");
})->with(['welcome', 'login', 'register']);

test('learner pages render the logo linking to the welcome page', function () {
    $learner = User::factory()->create();
    $learner->forceFill(['role' => 'learner', 'status' => 'active'])->save();

    $html = $this->actingAs($learner)
        ->get(route('projects.index'))
        ->assertOk()
        ->getContent();

    expect($html)
        ->toContain("font-family: 'Pacifico', cursive;")
        ->toMatch('#<a\s+href="'.preg_quote(route('welcome'), '#').'"\s+dir="ltr"#');
});

test('the footer logo is not nested inside another link', function () {
    $html = $this->get(route('welcome'))->getContent();

    expect($html)->not->toMatch('/<a\b[^>]*>\s*<a\b[^>]*dir="ltr"/');
});
