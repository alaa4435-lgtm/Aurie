<?php

use Database\Seeders\StageSeeder;
use Database\Seeders\TemplateSeeder;

beforeEach(function () {
    $this->withoutVite();
});

/** The markup of the first element that carries $marker, up to the next $end. */
function markupFrom(string $html, string $marker, string $end): string
{
    $start = strpos($html, $marker);
    expect($start)->not->toBeFalse();

    return substr($html, $start, strpos($html, $end, $start) - $start);
}

it('shows a slim brand strip on phone auth pages: logo and language switch, no welcome line', function (string $locale) {
    app()->setLocale($locale);
    $html = $this->withSession(['locale' => $locale])->get(route('login'))->assertOk()->getContent();
    $band = markupFrom($html, 'panel-dark flex h-[60px] items-center', '<main');

    expect($band)->toContain('lg:hidden" data-mobile-brand>')
        ->not->toContain(e(__('messages.welcome')))
        ->not->toContain(e(__('messages.learn_build')))
        // The desktop brand panel keeps its welcome text
        ->and($html)->toContain(e(__('messages.welcome')));
})->with(['en', 'ar']);

it('keeps project cards inside the phone screen: one shrinkable column and a whole start date', function () {
    $this->seed([TemplateSeeder::class, StageSeeder::class]);
    $learner = workspaceLearner();
    workspaceProject($learner);

    $html = $this->actingAs($learner)->get(route('projects.index'))->assertOk()->getContent();

    expect($html)->toContain('mx-auto max-w-5xl px-4 py-12 md:px-6')
        ->toContain('grid grid-cols-1 gap-6 md:grid-cols-2')
        ->toContain('group relative flex min-w-0 cursor-pointer')
        ->toContain('<span class="whitespace-nowrap" data-project-date>');
});

it('gives phones a full-width continue and a small trash button that keeps the delete confirm', function () {
    $this->seed([TemplateSeeder::class, StageSeeder::class]);
    $learner = workspaceLearner();
    workspaceProject($learner);

    $html = $this->actingAs($learner)->get(route('projects.index'))->assertOk()->getContent();
    // The delete form (the rename form posts to the same URL, so start at the confirm)
    $form = markupFrom($html, 'onsubmit="return confirm(', '</form>');
    $continue = markupFrom($html, 'data-project-continue', '</a>');

    expect($form)->toContain('value="DELETE"')
        ->toContain('aria-label="'.__('project.delete').'"')
        ->toContain('data-project-delete')
        ->toContain('class="h-[18px] w-[18px] md:hidden"')
        ->toContain('<span class="hidden md:inline" aria-hidden="true">'.__('project.delete').'</span>')
        ->and($continue)->toContain('flex-1 items-center justify-center')
        ->toContain('md:flex-none md:justify-start');
});

it('runs both dark footers under the phone home indicator, padded on phones only', function () {
    $this->seed([TemplateSeeder::class, StageSeeder::class]);
    $learner = workspaceLearner();

    expect($this->get(route('welcome'))->getContent())
        ->toContain('<footer class="mt-auto bg-[#2A1630] text-[#F8F4E9]/75 max-md:pb-[calc(env(safe-area-inset-bottom)+0.5rem)]" data-site-footer>')
        ->and($this->actingAs($learner)->get(route('projects.index'))->getContent())
        ->toContain('mt-auto bg-[#2A1630] max-md:pb-[calc(env(safe-area-inset-bottom)+0.5rem)] text-[#F8F4E9]/70');
});

it('paints the page canvas in the footer colour on footer pages, not on the workspace or auth pages', function () {
    $this->seed([TemplateSeeder::class, StageSeeder::class]);
    $learner = workspaceLearner();
    $project = workspaceProject($learner);

    // learner.css colours <html> whenever one of the two dark footers is on the page
    expect(file_get_contents(resource_path('css/learner.css')))
        ->toContain('html:has(footer[data-app-footer]),')
        ->toContain('html:has(footer[data-site-footer]) {')
        ->toContain('background-color: #2A1630;')
        ->and($this->get(route('welcome'))->getContent())->toContain('data-site-footer')
        ->and($this->get(route('terms'))->getContent())->toContain('data-site-footer')
        ->and($this->get(route('login'))->getContent())->not->toContain('data-site-footer')->not->toContain('data-app-footer')
        ->and($this->actingAs($learner)->get(route('projects.index'))->getContent())->toContain('data-app-footer')
        ->and($this->actingAs($learner)->get(route('workspace.show', [$project, workspaceStep($project, 'intro-web-dev-build')->stage]))->getContent())
        ->not->toContain('data-app-footer')->not->toContain('data-site-footer');
});

it('keeps the floating Contents button off the last line of text on the legal and guide pages', function (string $route) {
    $html = $this->get(route($route))->assertOk()->getContent();

    // The reading area ends with room for the button, and the footer's last line (©) clears it too
    expect($html)->toContain('data-toc-fab')
        ->toMatch('#<div class="legal-container pt-14 pb-12 lg:pt-16 lg:pb-16 [^"]*max-\[899px\]:pb-24"#')
        ->toContain('<footer class="mt-auto bg-[#2A1630] text-[#F8F4E9]/75 max-[899px]:pb-[calc(env(safe-area-inset-bottom)+2rem)]" data-site-footer>');
})->with(['terms', 'privacy', 'guide']);
