<?php

use App\Models\Stage;
use App\Models\StageGuide;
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
 * @return list<array<string, mixed>> the Stage 0 lessons, as seeded
 */
function stageZeroLessons(): array
{
    return Stage::where('slug', 'intro-web-dev-guide')->first()->guide->lessons;
}

/**
 * @return list<array{index: int, title: string, finish: bool}> the server-rendered lesson + finish slides, in page order
 */
function guideSlides(string $html): array
{
    preg_match_all('/<section class="guide-slide" data-slide="(\d+)"( data-slide-finish)? data-title="([^"]*)"/', $html, $matches, PREG_SET_ORDER);

    return array_map(fn (array $match) => ['index' => (int) $match[1], 'title' => html_entity_decode($match[3], ENT_QUOTES), 'finish' => $match[2] !== ''], $matches);
}

it('renders a welcome screen, one slide per stage 0 lesson, then the ready to build slide', function () {
    $html = guidePage();
    $slides = guideSlides($html);
    $titles = collect(stageZeroLessons())->pluck('title_en')->all();

    expect($slides)->toHaveCount(8)
        ->and(array_column($slides, 'index'))->toBe(range(0, 7))
        ->and(array_column(array_slice($slides, 0, 7), 'title'))->toBe($titles)
        ->and($slides[7])->toBe(['index' => 7, 'title' => __('stages.guide_page.gate_title'), 'finish' => true])
        ->and(substr_count($html, 'aria-roledescription="slide"'))->toBe(9)
        // the welcome screen comes first and keeps the blueprint
        ->and(strpos($html, 'data-slide-intro'))->toBeLessThan(strpos($html, 'data-slide="0"'))
        ->and($html)->toContain('data-blueprint');

    foreach (range(1, 7) as $number) {
        expect(strpos($html, 'id="lesson-'.$number.'"'))->toBeGreaterThan(strpos($html, 'data-slide="'.($number - 1).'"'));
    }
});

it('is a focus page: a slim top bar instead of the site header', function () {
    $html = guidePage();

    expect($html)
        ->toContain('aria-label="'.__('stages.focus.close').'"')
        ->toContain('href="'.route('projects.show', $this->project).'"')
        ->toContain('data-progress')
        ->toContain('data-lessons-open')
        ->not->toContain('aria-label="'.__('project.back').'"');
});

it('puts the workspace gate form and the resources on the final slide', function () {
    $html = guidePage();
    $finish = strpos($html, '<section class="guide-slide" data-slide="7" data-slide-finish');

    expect($finish)->not->toBeFalse()
        ->and(strpos($html, 'id="workspace"'))->toBeGreaterThan($finish)
        ->and(strpos($html, 'action="'.route('stage-progress.complete', $this->guideStep).'"'))->toBeGreaterThan($finish)
        // resources are tucked into "Want to learn more?" under the gate
        ->and(strpos($html, 'id="resources-heading"'))->toBeGreaterThan(strpos($html, 'data-gate-form'))
        ->and(strrpos($html, 'id="lesson-7"'))->toBeLessThan($finish);
});

it('has one bottom bar with Back and one big button, hidden until the script runs', function () {
    $html = guidePage();
    $script = 'js/guide/slides.js';

    // progress bar, lessons button, bottom bar
    expect(substr_count($html, 'data-player-chrome hidden'))->toBe(3)
        ->and($html)->toContain('data-prev')
        ->toContain('data-next')
        ->toContain('data-label-start="'.__('stages.focus.start').'"')
        ->toContain('data-label-skip="'.__('stages.focus.skip').'"')
        ->toContain('data-label-lesson="'.__('stages.focus.next_lesson').'"')
        ->toContain('aria-live="polite" aria-atomic="true" data-slide-status')
        ->toContain('<script type="module" src="'.asset($script).'?v='.filemtime(public_path($script)).'"></script>')
        // no more part tabs, sidebar rail or lesson select
        ->not->toContain('data-part-tab')
        ->not->toContain('data-lesson-select')
        ->not->toContain('data-tick=');
});

it('splits every lesson into two screens: learn, then your turn', function () {
    $html = guidePage();
    $withPractice = collect(stageZeroLessons())
        ->filter(fn (array $lesson) => filled(StageGuide::lessonText($lesson, 'logic')) || filled(StageGuide::lessonText($lesson, 'try')))
        ->count();

    expect(substr_count($html, 'data-part="learn"'))->toBe(7)
        ->and(substr_count($html, 'data-part="practice"'))->toBe($withPractice)
        // the old extra screens are gone
        ->and($html)->not->toContain('data-part="intro"')
        ->not->toContain('data-part="lines"')
        ->not->toContain('data-part="done"');

    $lesson = substr($html, strpos($html, 'id="lesson-2"'));
    $positions = array_map(fn (string $needle) => strpos($lesson, $needle), [
        'data-part="learn"', 'id="lesson-2-title"', '<pre dir="ltr"', 'data-notes', 'data-part="practice"',
    ]);

    expect($positions)->toBe(collect($positions)->sort()->values()->all());
});

it('explains the code with one short note per line, under the code', function () {
    $rows = collect(stageZeroLessons())->sum(fn (array $lesson) => count(StageGuide::lessonText($lesson, 'explain') ?? []));

    expect($rows)->toBeGreaterThan(0)
        ->and(substr_count(guidePage(), ' data-note>'))->toBe($rows);
});

it('shows no flip cards and no step-by-step reveal', function () {
    expect(guidePage())->not->toContain('data-flip')
        ->not->toContain('data-tag-card')
        ->not->toContain(' data-line>')
        ->not->toContain('data-label-line');
});

it('opens "How it works" as a hint and greets a changed page with a friendly message', function () {
    $html = guidePage();

    expect($html)->toContain('<details class="hint')
        ->toContain(__('stages.focus.need_hint'))
        ->toContain('data-message="'.e(__('stages.focus.try_success')).'"')
        ->toContain(e(__('stages.focus.try_hint')));
});

it('shows the lesson number and title on the first screen of each lesson', function (string $locale) {
    $html = guidePage($locale);

    expect($html)->toContain(e(__('stages.lesson_of', ['current' => 3, 'total' => 7], $locale)))
        ->toContain('class="lesson-title mt-2 font-serif')
        ->toContain('class="lesson-lead');
})->with(['en', 'ar']);

it('shows the page name from <title> on the preview tab', function () {
    preg_match('/<title>(.*?)<\/title>/s', stageZeroLessons()[0]['code'], $title);

    $html = guidePage();

    expect($title)->not->toBeEmpty()
        ->and($html)->toContain('data-browser-tab data-untitled="'.__('stages.untitled_page').'"')
        ->toContain('data-browser-tab-text>'.e(trim($title[1])).'</span>');
});

it('lists the lessons in a dialog, marking finished lessons', function () {
    $html = guidePage();

    expect($html)->toContain('<dialog data-lessons-dialog')
        ->toContain('href="#lesson-1" data-rail-item="0" data-goto="0"')
        ->toContain('href="#workspace" data-goto="7"')
        ->toContain('data-rail-summary')
        ->toContain(__('stages.focus.lessons_done', ['done' => 0, 'total' => 7]))
        ->toContain('rail-dot')
        ->and(substr_count($html, 'data-visited-label hidden'))->toBe(7);
});

it('renders the player in both languages with no raw keys', function (string $locale) {
    $html = guidePage($locale);

    expect($html)
        ->not->toContain('stages.')
        ->not->toContain('catalog.')
        ->toContain(e(__('stages.focus.continue', [], $locale)))
        ->toContain(e(__('stages.focus.back', [], $locale)))
        ->toContain(__('stages.lesson_menu', [], $locale))
        ->toContain(__('stages.visited', [], $locale))
        ->toContain(__('stages.parts.learn', [], $locale))
        ->toContain('<pre dir="ltr"');
})->with(['en', 'ar']);

it('has the player keys in both languages, in logical arabic order', function () {
    $keys = ['lesson_menu', 'lesson_of', 'visited', 'untitled_page', 'parts.learn', 'parts.practice'];
    $focusKeys = array_map(fn (string $key) => 'focus.'.$key, array_keys(trans('stages.focus', [], 'en')));

    foreach ([...$keys, ...$focusKeys] as $key) {
        expect(trans("stages.{$key}", [], 'en'))->not->toBe("stages.{$key}")
            ->and(trans("stages.{$key}", [], 'ar'))->not->toBe("stages.{$key}");
    }

    expect(array_keys(trans('stages.focus', [], 'ar')))->toBe(array_keys(trans('stages.focus', [], 'en')))
        // "الدرس" starts with alef (U+0627) then lam (U+0644)
        ->and(mb_substr(trans('stages.lesson_of', [], 'ar'), 0, 2))->toBe("\u{0627}\u{0644}");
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

it('keeps the long layout and the site header for a guide without lessons', function () {
    finishStep(workspaceStep($this->project, 'intro-web-dev-guide'));
    finishStep(workspaceStep($this->project, 'intro-web-dev-build'));
    // The navbar and hero have lessons and their builds no workspace yet: mark them done by hand to reach the about guide.
    foreach (['navbar-guide', 'navbar-build', 'hero-guide', 'hero-build'] as $slug) {
        workspaceStep($this->project, $slug)->update(['status' => 'completed', 'completed_at' => now()]);
    }
    $aboutGuide = workspaceStep($this->project, 'about-guide');
    $aboutGuide->update(['status' => 'in_progress']);

    $html = $this->actingAs($this->learner)
        ->get(route('stage-guide.show', [$this->project, $aboutGuide->stage]))
        ->assertOk()
        ->assertSee(__('stages.concepts'))
        ->assertSee(__('stages.examples'))
        ->getContent();

    expect($html)->not->toContain('data-guide-player')
        ->not->toContain('data-slide=')
        ->not->toContain('js/guide/slides.js')
        ->not->toContain('data-lessons-dialog')
        ->toContain('aria-label="'.__('project.back').'"')
        ->toContain('id="workspace"');
});

it('fits the welcome screen in the viewport: header, a full-height card, the bottom bar', function () {
    $html = guidePage();
    $script = file_get_contents(public_path('js/guide/slides.js'));

    expect($html)
        ->toContain('html[data-guide-welcome] body { height: 100dvh; min-height: 0; }')
        ->toContain('html[data-guide-welcome] [data-slide-intro] { height: 100%; padding: clamp(12px, 3vh, 28px); }')
        ->toContain('html[data-guide-welcome] [data-guide-player] > [data-player-chrome] { position: static; flex-shrink: 0; }')
        ->toContain('.welcome-title { font-size: clamp(32px, 6vh, 52px); }')
        ->toContain('class="welcome-title ')
        ->and($script)->toContain("document.documentElement.toggleAttribute('data-guide-welcome', step.kind === 'welcome')");
});
