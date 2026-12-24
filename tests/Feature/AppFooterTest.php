<?php

use Database\Seeders\StageBuildSeeder;
use Database\Seeders\StageGuideSeeder;
use Database\Seeders\StageSeeder;
use Database\Seeders\TemplateSeeder;

beforeEach(function () {
    $this->withoutVite();
    $this->seed([TemplateSeeder::class, StageSeeder::class, StageGuideSeeder::class, StageBuildSeeder::class]);

    $this->learner = workspaceLearner();
    $this->project = workspaceProjectAtStageZeroBuild($this->learner);
});

it('shows the slim footer on the dashboard, projects, roadmap and profile pages', function (string $page) {
    $url = match ($page) {
        'dashboard' => $this->learner->dashboardUrl(),
        'projects' => route('projects.index'),
        'new project' => route('projects.create'),
        'roadmap' => route('projects.show', $this->project),
        'profile' => route('profile.edit'),
    };

    $this->actingAs($this->learner)->get($url)
        ->assertOk()
        ->assertSee('data-app-footer', false)
        ->assertSee(__('terms.terms_title'))
        ->assertSee(__('privacy.privacy_title'))
        ->assertSee(__('footer.contact'))
        ->assertSee(__('footer.rights'));
})->with(['dashboard', 'projects', 'new project', 'roadmap', 'profile']);

it('names Aurie in the copyright line of both footers', function (string $locale, string $rights) {
    $line = '&copy; '.now()->year.' Aurie. '.$rights;

    $this->withSession(['locale' => $locale])->get('/')->assertOk()->assertSee($line, false);
    $this->actingAs($this->learner)->withSession(['locale' => $locale])->get(route('projects.index'))
        ->assertOk()->assertSee($line, false)->assertDontSee('Laravel.');
})->with([
    'English' => ['en', 'All rights reserved.'],
    'Arabic' => ['ar', 'جميع الحقوق محفوظة.'],
]);

it('leaves the footer off the full-screen guide and workspace', function () {
    $guide = workspaceStep($this->project, 'intro-web-dev-guide');
    $build = workspaceStep($this->project, 'intro-web-dev-build');

    $this->actingAs($this->learner)->get(route('stage-guide.show', [$this->project, $guide->stage]))
        ->assertOk()->assertDontSee('data-app-footer', false);

    $this->actingAs($this->learner)->get(route('workspace.show', [$this->project, $build->stage]))
        ->assertOk()->assertDontSee('data-app-footer', false);
});

it('tags the footer links with the page they were opened from', function () {
    $this->actingAs($this->learner)->get(route('projects.index'))
        ->assertSee('href="'.route('privacy', ['from' => 'dashboard']).'"', false);

    $this->actingAs($this->learner)->get(route('profile.edit'))
        ->assertSee('href="'.route('terms', ['from' => 'profile']).'"', false)
        ->assertSee('href="'.route('contact', ['from' => 'profile']).'"', false);
});

it('starts the legal breadcrumb at the dashboard or profile settings', function () {
    $this->actingAs($this->learner)->get(route('privacy', ['from' => 'dashboard']))
        ->assertSee('data-breadcrumb-origin="dashboard"', false)
        ->assertSee('<a href="'.route('dashboard').'"', false)
        ->assertSeeInOrder([__('footer.dashboard'), __('privacy.privacy_title')]);

    $this->actingAs($this->learner)->get(route('terms', ['from' => 'profile']))
        ->assertSee('data-breadcrumb-origin="profile"', false)
        ->assertSee('<a href="'.route('profile.edit').'"', false)
        ->assertSeeInOrder([__('nav.profile'), __('terms.terms_title')]);
});

it('uses the same plum, peach and ivory colours as the site footer', function () {
    $html = $this->actingAs($this->learner)->get(route('profile.edit'))->getContent();
    $footer = substr($html, strpos($html, '<footer'));

    expect($footer)->toContain('bg-[#2A1630] max-md:pb-[calc(env(safe-area-inset-bottom)+0.5rem)] text-[#F8F4E9]/70')
        ->toContain('text-[#F8F4E9]/85')
        ->toContain('hover:text-[#F6DBC0]')
        ->toContain('focus-visible:outline-[#F6DBC0]')
        ->toContain("font-family: 'Pacifico'")
        ->not->toMatch('/(?:text|bg|border)-(?:gray|slate)-\d/');
});

it('uses an arabic dashboard label that is not the same word as home', function () {
    expect(trans('footer.dashboard', [], 'ar'))->not->toBe(trans('footer.home', [], 'ar'))
        ->and(trans('footer.rights', [], 'ar'))->not->toBe('footer.rights');
});
