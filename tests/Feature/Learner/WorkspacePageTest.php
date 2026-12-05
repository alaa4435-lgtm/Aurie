<?php

use App\Models\StageBuild;
use App\Models\StageProgress;
use App\Models\User;
use App\Services\ProjectProgressService;
use App\Services\StageBuildVerifier;
use Database\Seeders\StageBuildSeeder;
use Database\Seeders\StageGuideSeeder;
use Database\Seeders\StageSeeder;
use Database\Seeders\TemplateSeeder;
use Illuminate\Validation\ValidationException;

beforeEach(function () {
    $this->withoutVite();
    $this->seed([TemplateSeeder::class, StageSeeder::class, StageGuideSeeder::class, StageBuildSeeder::class]);

    $this->learner = workspaceLearner();
    $this->project = workspaceProjectAtStageZeroBuild($this->learner);
    $this->build = workspaceStep($this->project, 'intro-web-dev-build');
    $this->url = route('workspace.show', [$this->project, $this->build->stage]);
});

// ───────────────────────── Access ─────────────────────────

it('opens an unlocked build step for its owner', function () {
    $this->actingAs($this->learner)->get($this->url)
        ->assertOk()
        ->assertSee(__('catalog.stages.intro-web-dev'))
        ->assertSee('In the CSS tab, give the h1 a color.');
});

it('refuses another learner', function () {
    $this->actingAs(workspaceLearner())->get($this->url)->assertForbidden();
});

it('blocks admins and guests', function () {
    $admin = User::factory()->create(['email_verified_at' => now()]);
    $admin->forceFill(['role' => 'admin', 'status' => 'active'])->save();

    $this->actingAs($admin)->get($this->url)->assertForbidden();
    auth()->logout();
    $this->get($this->url)->assertRedirect(route('login'));
});

it('refuses a locked build step', function () {
    $this->build->update(['status' => 'locked']);

    $this->actingAs($this->learner)->get($this->url)->assertForbidden();
});

it('returns 404 for a guide step', function () {
    $guide = workspaceStep($this->project, 'intro-web-dev-guide');

    $this->actingAs($this->learner)
        ->get(route('workspace.show', [$this->project, $guide->stage]))
        ->assertNotFound();
});

it('opens a completed build step for review and editing', function () {
    $this->build->update(['status' => 'completed', 'completed_at' => now()]);

    $this->actingAs($this->learner)->get($this->url)
        ->assertOk()
        ->assertSee(__('workspace.completed_note'))
        ->assertDontSee('data-complete-form', false);
});

// ───────────────────────── Rendering ─────────────────────────

it('renders fully translated with a left-to-right editor', function (string $locale) {
    $html = $this->actingAs($this->learner)->withSession(['locale' => $locale])->get($this->url)
        ->assertOk()
        ->assertSee('dir="ltr" data-editor-host', false)
        ->assertSee(__('workspace.complete', [], $locale))
        ->assertSee(__('workspace.open_guide', [], $locale))
        ->getContent();

    expect($html)->not->toContain('workspace.')
        ->not->toContain('stages.');
})->with(['en', 'ar']);

it('shows the arabic instructions from the database in arabic', function () {
    $this->actingAs($this->learner)->withSession(['locale' => 'ar'])->get($this->url)
        ->assertSee('<html lang="ar" dir="rtl">', false)
        ->assertSee('في تبويب CSS أعطِ الـ h1 لوناً.');
});

it('sandboxes the preview with scripts only', function () {
    $html = $this->actingAs($this->learner)->get($this->url)->getContent();

    expect($html)->toContain('<iframe sandbox="allow-scripts"')
        ->not->toContain('allow-same-origin');
});

it('shows only the tabs of the stage, with the first one open and the others locked', function () {
    $response = $this->actingAs($this->learner)->get($this->url);

    $response->assertSee('data-tab="html"', false)
        ->assertSee('data-tab="css"', false)
        ->assertSee('data-tab="js"', false)
        ->assertSee(__('workspace.tab_locked'));
});

it('links back to the guide and the roadmap', function () {
    $guide = workspaceStep($this->project, 'intro-web-dev-guide');

    $this->actingAs($this->learner)->get($this->url)
        ->assertSee('href="'.route('stage-guide.show', [$this->project, $guide->stage]).'"', false)
        ->assertSee('href="'.route('projects.show', $this->project).'"', false);
});

it('fills the editor with the starter code until code is saved', function () {
    $this->actingAs($this->learner)->get($this->url)
        ->assertSee('&lt;!-- Write your heading and paragraph here --&gt;', false)
        ->assertSee('/* Give your h1 a color here */');

    $this->build->update(['css_code' => 'h1 { color: teal; }']);

    $this->actingAs($this->learner)->get($this->url)
        ->assertSee('h1 { color: teal; }')
        ->assertDontSee('/* Give your h1 a color here */');
});

it('loads monaco from a pinned jsdelivr version and the workspace scripts as modules', function () {
    $this->actingAs($this->learner)->get($this->url)
        ->assertSee('cdn.jsdelivr.net\/npm\/monaco-editor@0.52.2\/min', false)
        ->assertSee('<script type="module" src="'.asset('js/workspace/main.js').'?v='.filemtime(public_path('js/workspace/main.js')).'"></script>', false);

    expect(file_exists(public_path('js/workspace/main.js')))->toBeTrue()
        ->and(file_exists(public_path('js/workspace/preview.js')))->toBeTrue()
        ->and(file_get_contents(public_path('js/workspace/preview.js')))->not->toContain('allow-same-origin');
});

it('hides tabs that the stage does not use', function () {
    StageBuild::where('stage_id', $this->build->stage_id)->update(['tabs' => json_encode(['html', 'css'])]);

    $this->actingAs($this->learner)->get($this->url)
        ->assertSee('data-tab="css"', false)
        ->assertDontSee('data-tab="js"', false)
        ->assertDontSee('data-fallback="js"', false);
});

// ───────────────────────── Code theme ─────────────────────────

it('uses the shared dusk code theme and jetbrains mono in a calm editor', function () {
    $this->actingAs($this->learner)->get($this->url)
        ->assertSee('<link rel="stylesheet" href="'.asset('css/code-theme.css').'?v='.filemtime(public_path('css/code-theme.css')).'">', false)
        ->assertSee('family=JetBrains+Mono', false)
        ->assertSee('style="background: var(--code-dot-html)"', false)
        ->assertSee(__('workspace.preview_hint'));

    $main = file_get_contents(public_path('js/workspace/main.js'));
    $theme = file_get_contents(public_path('js/editor/monaco-theme.js'));

    expect($main)->toContain("from '../editor/monaco-theme.js'")
        ->toContain('defineAurieTheme(monaco)')
        ->not->toContain("theme: 'vs-dark'")
        ->and($theme)->toContain("fontFamily: \"'JetBrains Mono'")
        ->toContain('minimap: { enabled: false }')
        ->toContain("lightbulb: { enabled: 'off' }");
});

it('keeps every code colour readable on the editor background', function () {
    preg_match_all('/--code-([a-z]+):\s*(#[0-9A-Fa-f]{6})/', file_get_contents(public_path('css/code-theme.css')), $matches);
    $colours = array_combine($matches[1], $matches[2]);

    $luminance = function (string $hex): float {
        $channels = array_map(function (string $pair): float {
            $value = hexdec($pair) / 255;

            return $value <= 0.03928 ? $value / 12.92 : (($value + 0.055) / 1.055) ** 2.4;
        }, str_split(ltrim($hex, '#'), 2));

        return 0.2126 * $channels[0] + 0.7152 * $channels[1] + 0.0722 * $channels[2];
    };
    $contrast = function (string $a, string $b) use ($luminance): float {
        [$light, $dark] = [max($luminance($a), $luminance($b)), min($luminance($a), $luminance($b))];

        return ($light + 0.05) / ($dark + 0.05);
    };

    foreach (['text', 'tag', 'attr', 'string', 'property', 'number', 'keyword', 'function', 'comment', 'punct', 'gutter'] as $token) {
        expect($contrast($colours[$token], $colours['bg']))->toBeGreaterThanOrEqual(4.5, "--code-{$token}");
    }
});

it('selects code with a see-through highlight that keeps every colour readable', function () {
    $css = file_get_contents(public_path('css/code-theme.css'));
    preg_match_all('/--code-([a-z]+):\s*(#[0-9A-Fa-f]{6})/', $css, $matches);
    $colours = array_combine($matches[1], $matches[2]);

    // #RRGGBBAA with alpha below FF: never a solid block over the code
    expect(preg_match('/--code-selection:\s*#([0-9A-Fa-f]{6})([0-9A-Fa-f]{2});/', $css, $selection))->toBe(1)
        ->and(hexdec($selection[2]))->toBeLessThan(255)->toBeGreaterThan(0)
        ->and($css)->toMatch('/--code-selection-soft:\s*#[0-9A-Fa-f]{6}[0-9A-Fa-f]{2};/')
        // the textarea selection keeps its text colour and uses the see-through colour
        ->toContain('textarea.code-font::selection { color: inherit; background: var(--code-selection); }')
        ->not->toContain('color: transparent; background: var(--code-selection)');

    // what the eye sees: the selection blended over the editor background
    $rgb = fn (string $hex): array => array_map('hexdec', str_split(ltrim($hex, '#'), 2));
    $alpha = hexdec($selection[2]) / 255;
    $blended = '#'.implode('', array_map(
        fn (int $over, int $under): string => sprintf('%02X', (int) round($under + ($over - $under) * $alpha)),
        $rgb($selection[1]), $rgb($colours['bg']),
    ));

    $luminance = function (string $hex) use ($rgb): float {
        $channels = array_map(function (int $value): float {
            $value /= 255;

            return $value <= 0.03928 ? $value / 12.92 : (($value + 0.055) / 1.055) ** 2.4;
        }, $rgb($hex));

        return 0.2126 * $channels[0] + 0.7152 * $channels[1] + 0.0722 * $channels[2];
    };
    $contrast = fn (string $a, string $b): float => (max($luminance($a), $luminance($b)) + 0.05) / (min($luminance($a), $luminance($b)) + 0.05);

    // the highlight is visible, and the code inside it stays readable
    expect($contrast($blended, $colours['bg']))->toBeGreaterThanOrEqual(1.4);

    foreach (['text', 'tag', 'attr', 'string', 'property', 'number', 'keyword', 'function', 'comment', 'punct'] as $token) {
        expect($contrast($colours[$token], $blended))->toBeGreaterThanOrEqual(4.5, "--code-{$token} inside a selection");
    }

    // Monaco: see-through selection colours, and no selection foreground that would recolour the code
    expect(file_get_contents(public_path('js/editor/monaco-theme.js')))
        ->toContain("'editor.selectionBackground': c.selection")
        ->toContain("'editor.inactiveSelectionBackground': c['selection-soft']")
        ->toContain("'editor.selectionHighlightBackground': c['selection-soft']")
        ->not->toContain('selectionForeground');
});

it('has the new workspace keys in both languages', function () {
    $focusKeys = array_map(fn (string $key) => 'focus.'.$key, array_keys(trans('workspace.focus', [], 'en')));

    expect(array_keys(trans('workspace.focus', [], 'ar')))->toBe(array_keys(trans('workspace.focus', [], 'en')));

    foreach (['preview_hint', ...$focusKeys] as $key) {
        expect(trans("workspace.{$key}", [], 'en'))->not->toBe("workspace.{$key}")
            ->and(trans("workspace.{$key}", [], 'ar'))->not->toBe("workspace.{$key}");
    }
});

// ───────────────────────── Layout (the owner's mockup) ─────────────────────────

it('has a slim header with the project and the stage instead of the site header', function () {
    $html = $this->actingAs($this->learner)->get($this->url)->assertOk()->getContent();

    expect($html)
        ->toContain('aria-label="'.__('workspace.focus.close').'"')
        ->toContain(__('catalog.templates.'.$this->project->template->slug.'.name'))
        // one heading in the house format "Project | Stage", also in the browser tab
        // (phones show the stage; the project part stays for screen readers)
        ->toContain('<span class="sr-only sm:not-sr-only"><span class="font-medium text-[#6E5B70]">'.e($project = __('catalog.templates.'.$this->project->template->slug.'.name')).'</span> | </span><span class="font-semibold">'.__('catalog.stages.intro-web-dev').'</span></h1>')
        ->toContain('<title>'.e($project).' | '.__('catalog.stages.intro-web-dev').' · Aurie</title>')
        ->toContain('data-save-status')
        ->not->toContain('aria-label="'.__('project.back').'"');
});

it('names the tabs after the files, one step each, in order', function () {
    $html = $this->actingAs($this->learner)->get($this->url)->getContent();

    expect($html)->toContain('role="tablist" aria-label="'.__('workspace.focus.steps').'"')
        ->and(strpos($html, 'index.html'))->toBeLessThan(strpos($html, 'style.css'))
        ->and(strpos($html, 'style.css'))->toBeLessThan(strpos($html, 'script.js'))
        ->and(__('workspace.focus.files', [], 'ar'))->toBe(__('workspace.focus.files', [], 'en'));
});

it('keeps the to-do list of the open step in a panel above the bottom bar', function () {
    $html = $this->actingAs($this->learner)->get($this->url)->getContent();

    expect($html)->toContain('aria-controls="ws-todo" data-todo-toggle')
        ->toContain('id="ws-todo"')
        ->toContain(e(__('workspace.focus.step_of', ['current' => 1, 'total' => 3])).' · <span dir="ltr">index.html</span>')
        ->toContain('data-step-text="html">In the HTML tab')
        ->toContain('class="hidden" data-step-text="css">In the CSS tab')
        // the extra "watch the preview" line belongs to the last step
        ->toContain('class="hidden" data-step-text="js">Watch the preview')
        ->not->toContain(__('workspace.checks_title'));
});

it('has one big button: check my work, then the next file, then complete', function () {
    $html = $this->actingAs($this->learner)->get($this->url)->getContent();

    expect($html)->toContain('data-primary data-mode="check"')
        ->toContain('<span data-primary-text>'.__('workspace.check_my_work').'</span>')
        ->toContain('class="hidden shrink-0" data-complete-form data-finish')
        ->toContain(__('workspace.reset_tab'));

    $main = file_get_contents(public_path('js/workspace/main.js'));
    expect($main)->toContain("mode === 'next'")
        ->toContain("labels.next.replace('__FILE__'");
});

it('lets phones switch between the code and the result', function () {
    $html = $this->actingAs($this->learner)->get($this->url)->getContent();

    expect($html)->toContain('data-view="code"')
        ->toContain('data-view="result"')
        ->toContain('data-pane="code"')
        ->toContain('class="hidden min-h-0 min-w-0 flex-1 flex-col bg-[#F8F4E9] p-4 sm:p-5 lg:col-start-2 lg:row-start-2 lg:flex" aria-label="'.__('workspace.live_preview').'" data-pane="result"');
});

it('celebrates a finished stage with the star medal and brand confetti on the roadmap', function () {
    $component = file_get_contents(resource_path('views/components/roadmap/stage-completed.blade.php'));

    expect($component)->toContain('data-stage-completed-medal')
        ->toContain('stage-done-confetti')
        ->toContain("matchMedia('(prefers-reduced-motion: reduce)')")
        ->not->toContain('slate-')
        ->not->toContain('shadow-deep');
});

it('keeps arabic labels joined and code in the instructions left to right', function () {
    $html = $this->actingAs($this->learner)->withSession(['locale' => 'ar'])->get($this->url)->getContent();

    // letter-spacing breaks the joined arabic letters
    expect(substr_count($html, 'tracking-[0.08em]'))->toBe(substr_count($html, 'tracking-[0.08em] rtl:tracking-normal'))
        ->and($html)->toContain('data-step-text="html">')
        ->toContain('<code dir="ltr"')
        ->and(file_get_contents(public_path('js/workspace/main.js')))->toContain('function formatted(check)');
});

it('puts reset with the file tabs, as an icon button with a name', function () {
    $html = $this->actingAs($this->learner)->get($this->url)->getContent();
    $strip = substr($html, strpos($html, 'role="tablist"'), strpos($html, 'data-save-error') - strpos($html, 'role="tablist"'));

    expect($strip)->toContain('aria-label="'.__('workspace.reset_tab').'" title="'.__('workspace.reset_tab').'" class="inline-flex min-h-[44px] min-w-[44px]')
        ->toContain('<span class="hidden xl:inline">'.__('workspace.reset_tab').'</span>')
        ->and(substr_count($html, 'data-reset-tab'))->toBe(1);
});

// ───────────────────────── Audit fixes (2026-12-05) ─────────────────────────

it('fills the screen as one column, so nothing hides behind a fixed bar', function () {
    $this->build->update(['status' => 'completed', 'completed_at' => now()]);
    $html = $this->actingAs($this->learner)->get($this->url)->getContent();

    // the completed note is in the column too, and no height is worked out by hand
    expect($html)->toContain('data-completed-note')
        ->toContain('<div class="ws-page flex flex-col overflow-hidden">')
        ->toContain('.ws-page { height: 100vh; height: 100dvh; }')
        ->not->toContain('calc(100vh')
        ->not->toContain('fixed inset-x-0 bottom-0')
        ->not->toContain('fixed bottom-[5.5rem]');
});

it('docks the to-do list above the preview instead of over the code', function () {
    $html = $this->actingAs($this->learner)->get($this->url)->getContent();

    expect($html)->toContain('lg:grid lg:grid-cols-2 lg:grid-rows-[auto_minmax(0,1fr)]')
        ->toContain('class="hidden shrink-0 border-b border-[#ECE4DC] bg-white lg:col-start-2 lg:row-start-1')
        ->toContain('lg:col-start-1 lg:row-span-2 lg:row-start-1 lg:flex" aria-label="'.__('workspace.code_editor').'" data-pane="code"')
        // the bar shows a short count while the list is open, and always on phones
        ->toContain('[data-todo-toggle][aria-expanded="true"] [data-todo-message] { display: none; }')
        ->toContain('data-todo-count')
        ->toContain('[data-todo-panel] code { display: inline-block; max-width: 100%; vertical-align: top; overflow-wrap: anywhere; text-align: left; }');
});

it('loads built tailwind on learner pages, never the cdn', function () {
    $this->actingAs($this->learner)->get($this->url)->assertDontSee('cdn.tailwindcss.com', false);

    expect(file_get_contents(resource_path('views/layouts/project.blade.php')))->toContain("@vite('resources/css/learner.css')")
        ->and(file_get_contents(base_path('vite.config.js')))->toContain("'resources/css/learner.css'")
        ->and(file_get_contents(base_path('tailwind.learner.config.js')))
        ->toContain("'./resources/views/**/*.blade.php'")
        ->toContain("'./public/js/**/*.js'")
        ->toContain("'./app/**/*.php'");
});

it('uses brand colours only for the passed states', function () {
    $html = $this->actingAs($this->learner)->get($this->url)->getContent();
    $main = file_get_contents(public_path('js/workspace/main.js'));

    foreach (['#E7F4EC', '#1F5E3E', '#1F7A4D', '#9A8A9C'] as $offPalette) {
        expect($html)->not->toContain($offPalette)
            ->and($main)->not->toContain($offPalette);
    }

    expect($html)->toContain('.ws-dot-todo { background: transparent; box-shadow: inset 0 0 0 1.5px #935073; }');
});

it('lets keyboards move between the file tabs and names the editor after the file', function () {
    $html = $this->actingAs($this->learner)->get($this->url)->getContent();
    $main = file_get_contents(public_path('js/workspace/main.js'));

    expect($html)->toMatch('/data-tab="html" aria-controls="ws-panel-html"\s+tabindex="0"/')
        ->toMatch('/data-tab="css" aria-controls="ws-panel-css"\s+tabindex="-1"/')
        ->toContain('<h2 id="ws-todo-title" tabindex="-1"')
        ->and($main)->toContain("ArrowRight: 1, ArrowLeft: -1, Home: 'first', End: 'last'")
        ->toContain('button.tabIndex = tab === state.active ? 0 : -1;')
        ->toContain('editor.updateOptions({ ariaLabel: labels.editor[tab] });')
        ->toContain("todoPanel.addEventListener('keydown'");
});

it('shows that the code is saved from the start, also on phones', function () {
    $html = $this->actingAs($this->learner)->get($this->url)->getContent();

    expect($html)->toContain('<span class="sr-only sm:not-sr-only" role="status" aria-live="polite" data-save-status>'.__('workspace.saved').'</span>');
});

it('gives the language switch big enough tap areas', function () {
    $html = $this->actingAs($this->learner)->get($this->url)->getContent();

    expect($html)->toContain('inline-flex min-h-[44px] min-w-[44px] items-center justify-center rounded')
        ->not->toContain('min-h-[32px] items-center rounded');
});

it('makes stage 0 learners write the h1 lookup themselves', function () {
    $starter = $this->build->stage->buildSpec->starterFor('js');

    // the starter only hints: on its own it passes neither javascript check
    expect($starter)->toContain('hint: document.querySelector')
        ->not->toContain("querySelector('h1')")
        ->and(collect(app(StageBuildVerifier::class)->verify($this->build->stage->buildSpec, ['html' => '', 'css' => '', 'js' => $starter])['tabs']['js']['checks'])->pluck('passed')->all())
        ->toBe([false, false])
        ->and(implode(' ', $this->build->stage->buildSpec->instructions()))->not->toContain('press Complete');
});

it('completes stage 0 only when the javascript finds the h1 and changes its text', function (string $js, bool $completes) {
    $starter = $this->build->stage->buildSpec->starterFor('js');
    $this->build->update(['js_code' => str_replace('{starter}', $starter, $js)] + array_diff_key(stageZeroPassingCode(), ['js_code' => true]));

    $complete = fn () => app(ProjectProgressService::class)->completeStage($this->build->fresh());

    if ($completes) {
        $complete();
        expect($this->build->fresh()->status)->toBe(StageProgress::STATUS_COMPLETED);
    } else {
        expect($complete)->toThrow(ValidationException::class);
        expect($this->build->fresh()->status)->not->toBe(StageProgress::STATUS_COMPLETED);
    }
})->with([
    'starter unchanged' => ['{starter}', false],
    'the two example lines added' => ["{starter}\nconst heading = document.querySelector('h1');\nheading.textContent = 'Hi!';", true],
    'x.textContent = 1' => ['x.textContent = 1;', false],
    'lookup only' => ["const heading = document.querySelector('h1');", false],
    'the write inside a comment' => ["const heading = document.querySelector('h1');\n// heading.textContent = 'Hi!';", false],
    'lookup deleted but write kept' => ["heading.textContent = 'Hi!';", false],
]);
