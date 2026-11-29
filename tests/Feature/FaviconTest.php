<?php

use App\Models\User;

test('favicon files exist in public', function (string $file) {
    expect(public_path($file))->toBeFile();
})->with(['favicon.ico', 'favicon.svg', 'apple-touch-icon.png']);

test('the svg favicon is the aurie purple tile', function () {
    expect(file_get_contents(public_path('favicon.svg')))
        ->toContain('fill="#502D55"')
        ->toContain('<path');
});

test('every layout links the favicons', function (string $routeName, bool $signedIn) {
    if ($signedIn) {
        $learner = User::factory()->create();
        $learner->forceFill(['role' => 'learner', 'status' => 'active'])->save();
        $this->actingAs($learner);
    }

    $this->get(route($routeName))
        ->assertOk()
        ->assertSee('href="'.asset('favicon.svg').'"', false)
        ->assertSee('href="'.asset('favicon.ico').'"', false)
        ->assertSee('rel="apple-touch-icon"', false);
})->with([
    'welcome' => ['welcome', false],
    'guest layout' => ['login', false],
    'legal pages' => ['terms', false],
    'project layout' => ['learner.dashboard', true],
]);
