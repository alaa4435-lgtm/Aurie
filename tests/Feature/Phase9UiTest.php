<?php

use App\Models\User;
use Database\Seeders\StageBuildSeeder;
use Database\Seeders\StageGuideSeeder;
use Database\Seeders\StageSeeder;
use Database\Seeders\TemplateSeeder;

/**
 * Phase 9 UI clean-up: one Vite/Tailwind build (learner.css) and no Alpine anywhere, the old Breeze files gone,
 * and the accessibility fixes (skip link, labelled picture inputs, decorative icons hidden).
 */
beforeEach(function () {
    $this->seed([TemplateSeeder::class, StageSeeder::class, StageGuideSeeder::class, StageBuildSeeder::class]);
});

it('builds the welcome, auth and legal pages from learner.css with no Alpine and no Figtree', function (string $route) {
    $html = $this->get(route($route))->assertOk()->getContent();

    expect($html)->toContain('/build/assets/learner-')
        ->not->toContain('resources/css/app.css')->not->toContain('resources/js/app.js')
        ->not->toContain('figtree')->not->toContain('x-data')->not->toContain('x-cloak')
        ->and(preg_match('/\bslate-\d/', $html))->toBe(0);
})->with(['welcome', 'login', 'register', 'password.request', 'terms', 'privacy', 'contact']);

it('builds only learner.css with Vite, and the old Breeze files are gone', function () {
    preg_match_all("/'(resources\/[^']+)'/", file_get_contents(base_path('vite.config.js')), $inputs);

    // learner.css is still the only stylesheet with rules; the others are our own fonts, and nothing else is built
    expect($inputs[1])->toBe(['resources/css/learner.css', 'resources/fonts/app.css', 'resources/fonts/mono.css', 'resources/fonts/welcome.css',
        'resources/fonts/legal-ar.css', 'resources/fonts/legal-en.css', 'resources/fonts/logo.css'])
        ->and(file_get_contents(base_path('tailwind.learner.config.js')))->toContain("ink: '#2B1730'");

    foreach (['resources/views/layouts/app.blade.php', 'resources/views/layouts/navigation.blade.php', 'app/View/Components/AppLayout.php',
        'resources/css/app.css', 'resources/js/app.js', 'tailwind.config.js', 'resources/views/components/dropdown/index.blade.php',
        'resources/views/components/ui/modal.blade.php', 'resources/views/components/nav/link.blade.php'] as $file) {
        expect(file_exists(base_path($file)))->toBeFalse($file.' should be gone');
    }
});

it('starts every layout with a skip link to the main content, in english and arabic', function (string $locale) {
    app()->setLocale($locale);
    $learner = workspaceLearner();
    $admin = User::factory()->admin()->create();
    $skip = '<a href="#main-content" data-skip-link';

    foreach ([[null, route('welcome')], [null, route('login')], [null, route('terms')], [$learner, route('learner.dashboard')], [$learner, route('profile.edit')], [$admin, route('admin.dashboard')]] as [$user, $url]) {
        $html = ($user ? $this->actingAs($user) : $this)->withSession(['locale' => $locale])->get($url)->assertOk()->getContent();

        expect($html)->toContain($skip)->toContain('id="main-content"')->toContain(__('messages.skip_to_content', [], $locale))
            ->and(strpos($html, $skip))->toBeLessThan(strpos($html, '<header') ?: PHP_INT_MAX);
        auth()->logout();
    }
})->with(['en', 'ar']);

it('names the picture file inputs and hides decorative icons from screen readers', function () {
    $learner = workspaceLearner();
    $project = workspaceProjectAtStageZeroBuild($learner);
    $this->actingAs($learner);

    $this->get(route('profile.edit'))
        ->assertSee('aria-label="'.e(__('profile.cover_label')).'" data-picture-input', false)
        ->assertSee('aria-label="'.e(__('profile.avatar_label')).'" data-picture-input', false);

    $this->get(route('workspace.show', [$project, workspaceStep($project, 'intro-web-dev-build')->stage]))
        ->assertSee('aria-label="'.e(__('pictures.upload')).'" data-pictures-input', false);

    $projects = $this->get(route('projects.index'))->getContent();
    expect(preg_match_all('/<svg(?![^>]*aria-hidden)[^>]*>/', $projects))->toBe(0);
});
