<?php

use Database\Seeders\StageSeeder;
use Database\Seeders\TemplateSeeder;

beforeEach(function () {
    $this->withoutVite();
    $this->seed([TemplateSeeder::class, StageSeeder::class]);

    $this->learner = workspaceLearner();
});

it('puts new project in the page header next to the title, not in the top bar', function () {
    workspaceProject($this->learner);

    $html = $this->actingAs($this->learner)->get(route('projects.index'))->assertOk()->getContent();
    $header = substr($html, 0, strpos($html, '<main'));
    $main = substr($html, strpos($html, '<main'));

    expect($header)->not->toContain(__('project.new_project'))
        ->and($main)->toContain('data-new-project')
        ->and(substr_count($html, 'href="'.route('projects.create').'"'))->toBe(1);

    // Title, then the button, then the project cards
    $positions = array_map(fn (string $needle) => strpos($main, $needle), [__('project.index_title'), 'data-new-project', 'data-title-editor']);
    expect($positions)->toBe(collect($positions)->sort()->values()->all());
});

it('is full width, 46px high with 12px corners on phones, end-aligned beside the title from md, with a plus icon', function () {
    workspaceProject($this->learner);

    $this->actingAs($this->learner)->get(route('projects.index'))
        ->assertSee('md:flex-row md:items-end md:justify-between', false)
        ->assertSee('h-[46px] w-full', false)
        ->assertSee('md:h-10 md:w-auto md:rounded-lg', false)
        ->assertSee('<line x1="12" y1="5" x2="12" y2="19"/>', false);
});

it('is a plain solid plum button: 12px corners on phones and 8px from md, no pill, circle, ring or animation', function () {
    workspaceProject($this->learner);

    $html = $this->actingAs($this->learner)->get(route('projects.index'))->getContent();
    $button = substr($html, strpos($html, 'data-new-project'));
    $button = substr($button, 0, strpos($button, '</a>'));

    expect($button)->toContain('rounded-xl bg-[#502D55]')
        ->toContain('md:rounded-lg')
        ->toContain('text-white')
        ->toContain('hover:bg-[#3D2143]')
        ->toContain('focus-visible:outline-[#935073]')
        ->not->toContain('rounded-full')
        ->not->toContain('rotate')
        ->not->toContain('ring-')
        ->not->toContain('shadow');
});

it('has no arrows on the template cards: the choose button is just its label, centred', function () {
    $html = $this->actingAs($this->learner)->get(route('projects.create'))->assertOk()->getContent();
    $cards = substr($html, strpos($html, 'data-template-card'), strpos($html, 'id="name-dialog"') - strpos($html, 'data-template-card'));

    expect($cards)->toContain(__('project.select_project'))
        ->toContain('select-btn mt-7 inline-flex min-h-[44px] items-center justify-center')
        ->not->toContain('<polyline points="12 5 19 12 12 19"/>')
        ->not->toContain('rtl:rotate-180');
});

it('has no arrows on the project cards: continue is just its label', function () {
    workspaceProject($this->learner);

    $html = $this->actingAs($this->learner)->get(route('projects.index'))->assertOk()->getContent();
    $main = substr($html, strpos($html, '<main'), strpos($html, '</main>') - strpos($html, '<main'));

    expect($main)->toContain('data-project-continue')
        ->toContain(__('project.continue'))
        ->not->toContain('<polyline points="12 5 19 12 12 19" />')
        ->not->toContain('<polyline points="12 5 19 12 12 19"/>');
});

it('makes the whole project card open the project, with rename and delete still on top', function () {
    $project = workspaceProject($this->learner);

    $html = $this->actingAs($this->learner)->get(route('projects.index'))->getContent();
    // From the card's opening tag to the end of its Delete form (rename and delete share the URL, so find DELETE)
    $start = strrpos(substr($html, 0, strpos($html, 'data-project-card')), '<div');
    $card = substr($html, $start);
    $card = substr($card, 0, strpos($card, '</form>', strpos($card, 'value="DELETE"')) + 7);

    expect($card)->toContain('group relative flex min-w-0 cursor-pointer')
        ->toContain('hover:-translate-y-0.5')
        ->toContain('motion-reduce:hover:translate-y-0')
        // the Continue link is stretched over the whole card
        ->toContain("after:absolute after:inset-0 after:rounded-3xl after:content-['']")
        // rename and delete stay clickable above it
        ->toContain('class="relative z-10 hidden h-8 w-8')
        ->toContain('relative z-10 min-w-0 flex-wrap')
        ->toMatch('#action="'.preg_quote(route('projects.destroy', $project), '#').'" class="relative z-10"#');
});

it('styles continue as a soft pill without an underline that fills plum on card hover', function () {
    workspaceProject($this->learner);

    $html = $this->actingAs($this->learner)->get(route('projects.index'))->getContent();
    $link = substr($html, strpos($html, 'data-project-continue'), 700);

    expect($link)->toContain('rounded-full bg-[#F8F4E9]')
        ->toContain('no-underline')
        ->toContain('group-hover:bg-deep group-hover:text-[#F8F4E9]')
        ->toContain('focus-visible:ring-2')
        ->not->toContain('hover:underline');
});

it('shows only the empty state button when there are no projects', function () {
    $html = $this->actingAs($this->learner)->get(route('projects.index'))->assertOk()->getContent();

    expect($html)->not->toContain('data-new-project')
        ->toContain(__('project.empty_cta'))
        ->and(substr_count($html, 'href="'.route('projects.create').'"'))->toBe(1);
});
