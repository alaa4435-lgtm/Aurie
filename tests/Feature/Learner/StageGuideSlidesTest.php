<?php

use App\Models\Stage;
use App\Models\StageGuide;
use Database\Seeders\StageBuildSeeder;
use Database\Seeders\StageGuideSeeder;
use Database\Seeders\StageSeeder;
use Database\Seeders\TemplateSeeder;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Str;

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

    // 7 lessons, the optional language of the site, then the ready to build slide
    expect($slides)->toHaveCount(9)
        ->and(array_column($slides, 'index'))->toBe(range(0, 8))
        ->and(array_column(array_slice($slides, 0, 8), 'title'))->toBe($titles)
        ->and($slides[8])->toBe(['index' => 8, 'title' => __('stages.guide_page.gate_title'), 'finish' => true])
        ->and(substr_count($html, 'aria-roledescription="slide"'))->toBe(10)
        // the welcome screen comes first and keeps the blueprint
        ->and(strpos($html, 'data-slide-intro'))->toBeLessThan(strpos($html, 'data-slide="0"'))
        ->and($html)->toContain('data-blueprint');

    foreach (range(1, 8) as $number) {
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
    $finish = strpos($html, '<section class="guide-slide" data-slide="8" data-slide-finish');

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

it('splits every lesson into its steps, the full code, then your turn', function () {
    $html = guidePage();
    $withPractice = collect(stageZeroLessons())
        ->filter(fn (array $lesson) => filled(StageGuide::lessonText($lesson, 'logic')) || filled(StageGuide::lessonText($lesson, 'try')))
        ->count();

    expect(substr_count($html, 'data-part="learn"'))->toBe(8)
        ->and(substr_count($html, 'data-part="step"'))->toBe(collect(stageZeroLessons())->sum(fn (array $lesson) => count($lesson['steps'])))
        ->and(substr_count($html, 'data-part="practice"'))->toBe($withPractice)
        // the old extra screens are gone
        ->and($html)->not->toContain('data-part="intro"')
        ->not->toContain('data-part="lines"')
        ->not->toContain('data-part="done"');

    $lesson = substr($html, strpos($html, 'id="lesson-2"'));
    // build it step by step first (step 1 carries the lesson title), then see the full code, then try it
    $positions = array_map(fn (string $needle) => strpos($lesson, $needle), [
        'data-part="step"', 'id="lesson-2-title"', 'data-part="learn" data-part-title="'.__('stages.parts.full_code').'"',
        e(__('stages.full_code_lead')), 'data-part="practice"',
    ]);

    expect($positions)->not->toContain(false)
        ->and($positions)->toBe(collect($positions)->sort()->values()->all());
});

it('explains the code in the step screens, not again in notes under the code', function () {
    $html = guidePage();

    expect(substr_count($html, 'data-step-result="'))->toBe(collect(stageZeroLessons())->sum(fn (array $lesson) => count($lesson['steps'])))
        ->and($html)->not->toContain(' data-note>');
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
        ->toContain('data-message="'.e(__('stages.focus.try_success')).'"');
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

it('shows the page name on the "Your turn" result header when the page has a <title>', function () {
    $html = guidePage();
    $practice = Str::betweenFirst($html, 'id="lesson-1-editor"', 'data-result-footer');
    $header = Str::betweenFirst(Str::after($practice, 'data-result-panel'), '>', 'data-fit-box');

    expect($header)->toContain('data-browser-tab data-untitled="'.__('stages.untitled_page').'"')
        ->and(strpos($header, '>'.__('stages.result').'</span>'))->toBeLessThan(strpos($header, 'data-browser-tab '))
        ->and(strpos($header, 'data-browser-tab '))->toBeLessThan(strpos($header, 'data-try-status'));
});

it('lays out code and result side by side with one card under both, on every lesson screen', function () {
    $html = guidePage();
    $step = Str::betweenFirst($html, 'data-part="step"', 'data-part="');
    $learn = Str::betweenFirst($html, 'data-part="learn"', 'data-part="practice"');

    foreach (['step' => $step, 'learn' => $learn] as $part => $screen) {
        // one shared component: [code | result], then the beige card, in that order
        expect($screen)->toContain('data-panels-block')
            ->and(strpos($screen, 'data-panel-code'))->toBeLessThan(strpos($screen, 'data-panel-result'))
            // no separate "Code" / "Result" labels: each panel's own h-10 header says what it is
            ->and($screen)->not->toContain('mb-2 text-sm font-semibold text-[#502D55]');
    }

    // a step explains its new line(s) in the card under both panels
    expect(strpos($step, 'data-panel-result'))->toBeLessThan(strpos($step, 'data-below-panels'))
        ->and($step)->toContain('class="mt-4 rounded-2xl bg-[#F8F4E9] p-4 sm:p-5" data-below-panels');

    // the result fills its row (scaled to fit), the code block stretches and scrolls inside when the row is capped
    expect(substr_count($html, 'data-step-result="'))->toBeGreaterThan(0)
        ->toBe(preg_match_all('/<iframe[^>]*data-step-result="[^>]*data-fit[^>]*>/', $html))
        ->and($html)->toContain('<figcaption class="flex h-10 shrink-0 items-center')
        ->toContain('<div class="flex h-10 shrink-0 gap-1.5 border-b border-[#ECE4DC] bg-[#F8F4E9]')
        ->toContain('<pre dir="ltr" class="min-h-0 flex-1 overflow-auto')
        ->toContain('[data-panels] > * { max-height: var(--panels-max, none); }')
        ->toContain('function sizePanels()');
});

it('teaches the tab icon in stage 0 and shows the sample picture on the preview tab', function () {
    $lesson = collect(stageZeroLessons())->firstWhere('title_en', 'An icon for your tab');

    expect($lesson)->not->toBeNull()
        ->and($lesson['code'])->toContain('<link rel="icon" href="icon.png">')
        ->and($lesson['preview'])->toBeTrue()
        ->and(guidePage())->toContain('src="'.asset('images/guide/icon.png').'"');

    foreach (['icon.png', 'star.png', 'heart.png'] as $file) {
        expect(public_path("images/guide/{$file}"))->toBeFile();
    }
});

it('shows a tab icon only for the sample files, never for a typed address', function (string $href, bool $shown) {
    $html = Blade::render('<x-guide.browser :srcdoc="$page" label="Result" />', [
        'page' => '<html><head><title>Me</title><link rel="icon" href="'.$href.'"></head><body></body></html>',
    ]);

    preg_match('/<img src="([^"]*)"[^>]*data-browser-tab-icon>/', $html, $icon);

    expect($icon[1])->toBe($shown ? asset("images/guide/{$href}") : '')
        ->and($html)->not->toContain('src="'.$href.'"');
})->with([
    'a sample file' => ['star.png', true],
    'a file that does not exist' => ['logo.png', false],
    'an outside address' => ['https://example.com/x.png', false],
]);

it('lists the lessons in a dialog, marking finished lessons', function () {
    $html = guidePage();

    expect($html)->toContain('<dialog data-lessons-dialog')
        ->toContain('href="#lesson-1" data-rail-item="0" data-goto="0"')
        ->toContain('href="#workspace" data-goto="8"')
        ->toContain('data-rail-summary')
        // the optional language lesson is listed but not counted
        ->toContain(__('stages.focus.lessons_done', ['done' => 0, 'total' => 7]))
        ->toContain('rail-dot')
        ->and(substr_count($html, 'data-visited-label hidden'))->toBe(8);
});

it('renders the player in both languages with no raw keys', function (string $locale) {
    $html = guidePage($locale);

    expect($html)
        // a small gap above the lesson title, and only the bottom bar's height (plus a little) under the panels
        ->toContain('pb-28 pt-6 text-[#2B1730] sm:px-8 sm:pt-8" data-guide-player')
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
        ->assertSee(__('stages.guide_page.gate_progress', ['done' => 0, 'total' => 7]));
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
    // Mark the navbar and hero steps done by hand to reach the about guide.
    foreach (['navbar-guide', 'navbar-build', 'hero-guide', 'hero-build'] as $slug) {
        workspaceStep($this->project, $slug)->update(['status' => 'completed', 'completed_at' => now()]);
    }
    $aboutGuide = workspaceStep($this->project, 'about-guide');
    makeClassicGuide($aboutGuide->stage);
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
        // the card never scrolls: no scrollbar, the blueprint shrinks until it fits
        ->toContain('align-content: center; overflow: hidden;')
        ->not->toContain('overflow-y: auto; padding-block')
        ->and($script)->toContain("document.documentElement.toggleAttribute('data-guide-welcome', step.kind === 'welcome')")
        ->toContain('function fitBlueprint()')
        ->toContain("window.addEventListener('resize', fitBlueprint)");
});

it('places the highlight bands of a step by the code line height, so smaller lines on short screens keep them aligned', function () {
    $html = Blade::render('<x-guide.code-block code="a" language="html" :highlight="[[3, 2]]" />');

    expect($html)->toContain('0 calc(16px + 2 * var(--code-line, 24px)) / 4px calc(2 * var(--code-line, 24px)) no-repeat')
        ->toContain('data-code-highlight')
        ->and(guidePage())->toContain('.lesson-part [data-example] pre { --code-line: 20px; font-size: 12px; line-height: 20px; }');
});

it('hides the lessons before the code is coloured, and measures an editor only while it is on the screen', function () {
    $html = guidePage();

    // Modules run in page order: the slides first, so the colours never lay out every lesson at once
    expect(strpos($html, 'js/guide/slides.js'))->toBeInt()
        ->toBeLessThan(strpos($html, 'js/guide/code-colors.js'));

    $layer = file_get_contents(public_path('js/editor/colored-textarea.js'));
    $place = Str::betweenFirst($layer, 'function place() {', "\n    }\n");

    // Nothing is measured on a hidden screen; the observer places the colours as soon as the editor is shown
    expect(strpos($place, 'if (!textarea.offsetParent) {'))->toBeInt()
        ->toBeLessThan(strpos($place, 'getComputedStyle(textarea)'))
        ->and($layer)->toContain('new ResizeObserver(place)')
        ->toContain('resized.observe(textarea)');
});
