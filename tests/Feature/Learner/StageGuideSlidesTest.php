<?php

use App\Models\Stage;
use Database\Seeders\StageBuildSeeder;
use Database\Seeders\StageGuideSeeder;
use Database\Seeders\StageSeeder;
use Database\Seeders\TemplateSeeder;

beforeEach(function () {
    $this->withoutVite();
    $this->seed([TemplateSeeder::class, StageSeeder::class, StageGuideSeeder::class, StageBuildSeeder::class]);

    $this->learner = workspaceLearner();
    $this->project = workspaceProject($this->learner);
    $this->guideStep = workspaceStep($this->project, 'intro-web-dev-guide');
    $this->guideUrl = route('stage-guide.show', [$this->project, $this->guideStep->stage]);
});

function guidePage(string $locale = 'en'): string
{
    return test()->actingAs(test()->learner)->withSession(['locale' => $locale])
        ->get(test()->guideUrl)->assertOk()->getContent();
}

/**
 * @return list<array{index: int, title: string, finish: bool}> the server-rendered slides, in page order
 */
function guideSlides(string $html): array
{
    preg_match_all('/<section class="guide-slide" data-slide="(\d+)"( data-slide-finish)? data-title="([^"]*)"/', $html, $matches, PREG_SET_ORDER);

    return array_map(fn (array $match) => ['index' => (int) $match[1], 'title' => html_entity_decode($match[3], ENT_QUOTES), 'finish' => $match[2] !== ''], $matches);
}

it('renders one slide per stage 0 lesson, then the ready to build slide', function () {
    $html = guidePage();
    $slides = guideSlides($html);
    $titles = collect(Stage::where('slug', 'intro-web-dev-guide')->first()->guide->lessons)->pluck('title_en')->all();

    expect($slides)->toHaveCount(8)
        ->and(array_column($slides, 'index'))->toBe(range(0, 7))
        ->and(array_column(array_slice($slides, 0, 7), 'title'))->toBe($titles)
        ->and($slides[7])->toBe(['index' => 7, 'title' => __('stages.guide_page.gate_title'), 'finish' => true])
        ->and(substr_count($html, 'aria-roledescription="slide"'))->toBe(8)
        ->and($html)->toContain('aria-label="'.__('stages.slide_of', ['current' => 8, 'total' => 8]).'"');

    // each lesson keeps its own section, in order, inside its slide
    foreach (range(1, 7) as $number) {
        expect(strpos($html, 'id="lesson-'.$number.'"'))->toBeGreaterThan(strpos($html, 'data-slide="'.($number - 1).'"'));
    }
});

it('keeps the previous design: hero, blueprint, rail and full lessons', function () {
    $html = guidePage();

    expect($html)
        ->toContain('class="guide-band text-[#F8F4E9]"')
        ->toContain('data-blueprint')
        ->toContain('href="#lesson-1" data-rail-item="0" data-goto="0"')
        ->toContain('href="#workspace" data-goto="7"')
        ->toContain(__('stages.line_by_line'))
        ->toContain(__('stages.how_it_works'))
        ->toContain(__('stages.try_it_yourself'));
});

it('puts resources and the workspace gate form on the final slide', function () {
    $html = guidePage();
    $finish = strpos($html, '<section class="guide-slide" data-slide="7" data-slide-finish');

    expect($finish)->not->toBeFalse()
        ->and(strpos($html, 'id="resources-heading"'))->toBeGreaterThan($finish)
        ->and(strpos($html, 'id="workspace"'))->toBeGreaterThan($finish)
        ->and(strpos($html, 'action="'.route('stage-progress.complete', $this->guideStep).'"'))->toBeGreaterThan($finish)
        ->and(strrpos($html, 'id="lesson-7"'))->toBeLessThan($finish);
});

it('has the player controls, hidden until the script runs', function () {
    $html = guidePage();

    // header bars, footer, lessons count, and the part tabs of each of the 7 lessons
    expect(substr_count($html, 'data-player-chrome hidden'))->toBe(3 + 7)
        ->and(substr_count($html, 'data-tick="'))->toBe(8)
        ->and($html)->toContain('data-lesson-select')
        ->toContain('aria-live="polite" aria-atomic="true" data-slide-status')
        ->toContain('<script type="module" src="'.asset('js/guide/slides.js').'"></script>');
});

it('ends with an up next sentence and Previous | Next like the language switcher', function () {
    $html = guidePage();
    $footer = substr($html, strpos($html, 'data-up-next></p>'));

    expect($html)->toContain('data-up-next="'.e(__('stages.up_next', ['title' => '__TITLE__'])).'"')
        ->and(strpos($footer, 'data-prev'))->toBeLessThan(strpos($footer, '<span class="text-slate-300" aria-hidden="true">|</span>'))
        ->and(strpos($footer, '<span class="text-slate-300" aria-hidden="true">|</span>'))->toBeLessThan(strpos($footer, 'data-next'))
        ->and($footer)->toContain('font-bold text-[#502D55]');
});

it('splits every lesson into parts with tabs under the title', function () {
    $html = guidePage();

    expect(substr_count($html, 'data-part="intro"'))->toBe(7)
        ->and(substr_count($html, 'data-part="code"'))->toBe(7)
        // lesson 6 has 6 rows: two "step by step" pages of at most 5 rows
        ->and(substr_count($html, 'data-part="lines"'))->toBe(8)
        ->and(substr_count($html, 'data-part="practice"'))->toBe(7)
        ->and(substr_count($html, 'data-part-tab="lines"'))->toBe(7)
        ->and($html)->toContain('<ol start="6"')
        ->toContain(__('stages.parts.intro'))
        ->toContain(__('stages.parts.practice'));

    // inside a lesson: title, then the tabs, then the parts in order
    $lesson = substr($html, strpos($html, 'id="lesson-2"'));
    $positions = array_map(fn (string $needle) => strpos($lesson, $needle), [
        'id="lesson-2-title"', 'data-part-tab="intro"', 'data-part="intro"', 'data-part="code"', 'data-part="lines"', 'data-part="practice"',
    ]);

    expect($positions)->toBe(collect($positions)->sort()->values()->all());
});

it('shows the lesson number and title in the new lesson header', function (string $locale) {
    $html = guidePage($locale);

    expect($html)->toContain(e(__('stages.lesson_of', ['current' => 3, 'total' => 7], $locale)))
        ->toContain('class="lesson-title mt-2 font-serif')
        ->toContain('class="lesson-lead');
})->with(['en', 'ar']);

it('shows the page name from <title> on the preview tab', function () {
    $lesson = Stage::where('slug', 'intro-web-dev-guide')->first()->guide->lessons[0];
    preg_match('/<title>(.*?)<\/title>/s', $lesson['code'], $title);

    $html = guidePage();

    expect($title)->not->toBeEmpty()
        ->and($html)->toContain('data-browser-tab data-untitled="'.__('stages.untitled_page').'"')
        ->toContain('data-browser-tab-text>'.e(trim($title[1])).'</span>');
});

it('marks the lessons list for progress: count, bar and seen lessons', function () {
    $html = guidePage();

    expect($html)->toContain('data-rail-count>0</span>/7')
        ->toContain('data-rail-progress')
        ->toContain('rail-dot')
        ->and(substr_count($html, 'data-visited-label hidden'))->toBe(7);
});

it('renders the player in both languages with no raw keys', function (string $locale) {
    $html = guidePage($locale);

    expect($html)
        ->not->toContain('stages.')
        ->not->toContain('catalog.')
        ->toContain(__('stages.next', [], $locale))
        ->toContain(__('stages.previous', [], $locale))
        ->toContain(__('stages.lesson_menu', [], $locale))
        ->toContain(__('stages.visited', [], $locale))
        ->toContain(__('stages.parts.code', [], $locale))
        ->toContain('<pre dir="ltr"');
})->with(['en', 'ar']);

it('has the player keys in both languages, in logical arabic order', function () {
    foreach (['next', 'previous', 'slide_of', 'lesson_menu', 'lesson_of', 'visited', 'lesson_parts', 'up_next', 'untitled_page',
        'parts.intro', 'parts.code', 'parts.lines', 'parts.practice'] as $key) {
        expect(trans("stages.{$key}", [], 'en'))->not->toBe("stages.{$key}")
            ->and(trans("stages.{$key}", [], 'ar'))->not->toBe("stages.{$key}");
    }

    // "الدرس" starts with alef (U+0627) then lam (U+0644)
    expect(mb_substr(trans('stages.lesson_of', [], 'ar'), 0, 2))->toBe("\u{0627}\u{0644}");
});

it('keeps the challenge counter', function () {
    $this->actingAs($this->learner)->get($this->guideUrl)
        ->assertSee(__('stages.guide_page.gate_progress', ['done' => 0, 'total' => 6]));
});

it('loads lesson iframes lazily, sandboxed and never with allow-same-origin', function () {
    preg_match_all('/<iframe\b[^>]*>/s', guidePage(), $iframes);

    expect($iframes[0])->not->toBeEmpty();

    foreach ($iframes[0] as $iframe) {
        expect($iframe)->toContain('sandbox=')
            ->toContain('data-srcdoc=')
            ->not->toMatch('/\ssrcdoc=/')
            ->not->toContain('allow-same-origin');
    }

    expect(file_get_contents(public_path('js/guide/slides.js')))->not->toContain('allow-same-origin');
});

it('keeps the long layout for a guide without lessons', function () {
    finishStep(workspaceStep($this->project, 'intro-web-dev-guide'));
    finishStep(workspaceStep($this->project, 'intro-web-dev-build'));
    $navbarGuide = workspaceStep($this->project, 'navbar-guide');

    $html = $this->actingAs($this->learner)
        ->get(route('stage-guide.show', [$this->project, $navbarGuide->stage]))
        ->assertOk()
        ->assertSee(__('stages.concepts'))
        ->assertSee(__('stages.examples'))
        ->getContent();

    expect($html)->not->toContain('data-guide-player')
        ->not->toContain('data-slide=')
        ->not->toContain('js/guide/slides.js')
        ->toContain('id="workspace"');
});
