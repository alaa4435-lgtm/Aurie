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
use Illuminate\Foundation\Vite;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;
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
        ->assertSee(__('catalog.stages.intro-web-dev'));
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
        ->assertDontSee('data-completed-note', false)
        ->assertDontSee('data-complete-form', false)
        ->assertSee('data-finish', false);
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

it('gives the to-do lines from the database in arabic, with code left to right', function () {
    $this->actingAs($this->learner)->withSession(['locale' => 'ar'])->get($this->url)
        ->assertSee('<html lang="ar" dir="rtl">', false);

    $css = $this->postJson(route('stage-progress.verify', $this->build), ['html' => '', 'css' => '', 'js' => ''])
        ->assertOk()
        ->json('tabs.css.checks.0');

    expect($css['message'])->toContain('أضف قاعدة للـ h1')
        ->and($css['html'])->toContain('<code dir="ltr"');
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
    $this->withVite(); // the code font is a Vite file

    $this->actingAs($this->learner)->get($this->url)
        ->assertSee('<link rel="stylesheet" href="'.asset('css/code-theme.css').'?v='.filemtime(public_path('css/code-theme.css')).'">', false)
        ->assertSee('<link rel="stylesheet" href="'.app(Vite::class)->asset('resources/fonts/mono.css').'"', false)
        ->assertSee('style="background: var(--code-dot-html)"', false)
        // the preview header stays short: no "Updates as you type"
        ->assertDontSee(__('workspace.preview_hint'));

    $main = file_get_contents(public_path('js/workspace/main.js'));
    $theme = file_get_contents(public_path('js/editor/monaco-theme.js'));

    expect(file_get_contents(resource_path('fonts/mono.css')))->toContain("font-family: 'JetBrains Mono'");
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

it('keeps the to-do list of the open step in a drawer that opens from the bottom bar', function () {
    $html = $this->actingAs($this->learner)->get($this->url)->getContent();

    expect($html)->toContain('aria-controls="ws-todo" data-todo-toggle')
        ->toContain('id="ws-todo"')
        // the step label is the panel's heading; the stage goal (2026-12-08) and the checks sit below it
        ->toContain('data-step-label>'.e(__('workspace.focus.step_of', ['current' => 1, 'total' => 3])).' · <span dir="ltr">index.html</span></h2>')
        ->toContain('<h2 id="ws-todo-title" tabindex="-1"')
        ->toContain('data-checks></ul>')
        ->not->toContain('data-step-text')
        ->not->toContain('In the HTML tab')
        ->not->toContain('In the CSS tab')
        ->toContain('Watch the preview')
        ->toContain('data-goal>')
        ->not->toContain('>'.__('workspace.focus.todo').'</h2>')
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
        ->toContain("labels.next).replace('__FILE__'");
});

it('lets phones switch between the code and the result', function () {
    $html = $this->actingAs($this->learner)->get($this->url)->getContent();

    expect($html)->toContain('data-view="code"')
        ->toContain('data-view="result"')
        ->toContain('data-pane="code"')
        ->toContain('class="ws-card hidden min-h-0 min-w-0 flex-1 flex-col overflow-hidden lg:col-start-2 lg:row-start-1 lg:flex" aria-label="'.__('workspace.live_preview').'" data-pane="result"');
});

it('celebrates a finished stage with the check circle and brand confetti on the roadmap', function () {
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
        ->and(file_get_contents(public_path('js/workspace/main.js')))->toContain('function formatted(check)');
});

it('puts reset with the file tabs as an icon only, between copy and the wider-editor button (2026-12-23)', function () {
    $html = $this->actingAs($this->learner)->get($this->url)->getContent();
    $strip = substr($html, strpos($html, 'role="tablist"'), strpos($html, 'data-save-error') - strpos($html, 'role="tablist"'));
    $reset = Str::betweenFirst($strip, 'data-reset-tab', '</button>');

    expect($strip)->toContain('aria-label="'.__('workspace.reset_tab').'" title="'.__('workspace.reset_tab').'" data-reset-tab')
        ->and($reset)->not->toContain('<span')
        ->and(strpos($strip, 'data-copy'))->toBeLessThan(strpos($strip, 'data-reset-tab'))
        ->and(strpos($strip, 'data-reset-tab'))->toBeLessThan(strpos($strip, 'data-expand'))
        ->and(substr_count($html, ' data-reset-tab'))->toBe(1);
});

// ───────────────────────── Audit fixes (2026-12-05) ─────────────────────────

it('fills the screen as one column, so nothing hides behind a fixed bar', function () {
    $this->build->update(['status' => 'completed', 'completed_at' => now()]);
    $html = $this->actingAs($this->learner)->get($this->url)->getContent();

    // no height is worked out by hand
    expect($html)->toContain('<div class="ws-page flex flex-col overflow-hidden">')
        ->toContain('.ws-page { height: 100vh; height: 100dvh; }')
        ->not->toContain('calc(100vh')
        ->not->toContain('fixed inset-x-0 bottom-0')
        ->not->toContain('fixed bottom-[5.5rem]');
});

it('puts the to-do list in a popover that floats above the bottom bar (2026-12-23: no longer pushes the code up)', function () {
    $html = $this->actingAs($this->learner)->get($this->url)->getContent();
    $workspace = Str::betweenFirst($html, 'data-workspace>', 'relative z-30 shrink-0 border-t');

    expect($html)->toContain('lg:grid lg:grid-cols-2 lg:grid-rows-[minmax(0,1fr)] lg:gap-4" data-workspace>')
        ->toContain('lg:col-start-1 lg:row-start-1 lg:flex" aria-label="'.__('workspace.code_editor').'" data-pane="code"')
        // the popover lives in the bottom bar, after the code and the preview, and floats above the chip
        ->toContain('<section id="ws-todo" class="ws-drawer ws-card hidden" role="region" aria-labelledby="ws-todo-title" data-todo-panel>')
        ->toContain('.ws-drawer { position: absolute; z-index: 44; bottom: calc(100% + .5rem); inset-inline-start: .5rem;')
        ->toContain('[data-todo-scroll] { max-height: min(50vh, 26rem); }')
        ->toContain('@media (max-height: 700px) { [data-todo-scroll] { max-height: 40vh; } }')
        ->not->toContain('ws-drawer-tail')
        ->toContain('[data-todo-toggle][aria-expanded="true"] { border-color: #CDB9C7; }')
        ->toContain('[data-todo-panel]:not(.hidden) { animation: ws-drawer-in .15s ease-out; }')
        ->and(strpos($html, 'data-pane="result"'))->toBeLessThan(strpos($html, 'id="ws-todo"'))
        ->and($workspace)->not->toContain('id="ws-todo"')
        ->and($html)
        ->toContain('[data-todo-panel] code { display: inline-block; max-width: 100%; vertical-align: top; overflow-wrap: anywhere; text-align: left; }');
});

it('shows the first likely mistake under the code and loads the shared checker with its texts', function () {
    $html = $this->actingAs($this->learner)->get($this->url)->getContent();
    $config = json_decode(Str::betweenFirst($html, '<script type="application/json" id="workspace-config">', '</script>'), true);

    expect($html)->toContain('data-code-problem></p>')
        ->toContain('/js/code-check.js?v=')
        // imported modules get a version, so nobody runs an old copy
        ->toContain('<script type="importmap">')
        // right under the code (after the editor's text boxes), never inside the to-do drawer
        ->and(strpos($html, 'data-code-problem></p>'))->toBeGreaterThan(strrpos($html, 'data-fallback='))
        ->and(strpos($html, 'data-code-problem></p>'))->toBeLessThan(strpos($html, 'id="ws-todo"'))
        ->and(strpos($html, '/js/code-check.js'))->toBeLessThan(strpos($html, '/js/workspace/main.js'))
        ->and($config['labels']['codeCheck'])->toBe(__('code_check'))
        ->and($config['labels']['jsError'])->toBe(__('workspace.js_error'));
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
        ->toContain('editor.updateOptions({ ariaLabel: editorLabel(tab) });')
        ->toContain('const editorLabel = (tab) => `${labels.editor[tab]}. ${labels.leaveEditor}`;')
        ->toContain("[todoPanel, todoToggle].forEach((element) => element.addEventListener('keydown'");
});

it('shows that the code is saved from the start on the save button itself, also on phones (2026-12-23)', function () {
    $html = $this->actingAs($this->learner)->get($this->url)->getContent();
    $button = Str::betweenFirst($html, 'data-save-now', '</button>');

    expect($button)->toContain('data-save-state="saved"')
        ->toContain('<span class="sr-only sm:not-sr-only" data-save-label>'.__('workspace.saved').'</span>')
        ->toContain('data-saved-icon')
        // no separate "Saved" text next to it any more
        ->and($html)->not->toContain('<span class="inline-flex items-center gap-1.5 text-xs text-[#6E5B70]" title="'.__('workspace.saved').'">')
        // the live region is never display:none, so screen readers hear every save
        ->toContain('<span class="sr-only" role="status" aria-live="polite" data-save-status></span>');
});

it('says "Save" while there are changes, "Saving..." on the way and "Saved" once stored', function (string $locale) {
    $html = $this->actingAs($this->learner)->withSession(['locale' => $locale])->get($this->url)->getContent();
    $config = json_decode(Str::betweenFirst($html, '<script type="application/json" id="workspace-config">', '</script>'), true);
    $main = str_replace("\r\n", "\n", file_get_contents(public_path('js/workspace/main.js')));

    expect($config['labels'])->toMatchArray([
        'save' => __('workspace.focus.save_short', [], $locale),
        'saving' => __('workspace.saving', [], $locale),
        'saved' => __('workspace.saved', [], $locale),
    ])
        ->and($main)->toContain('saveLabel.textContent = { unsaved: labels.save, saving: labels.saving, saved: labels.saved }[saveState];')
        ->toContain('function onCodeChange(tab, value) {')
        ->toContain("    setSaveState('unsaved');\n    preview.schedule(state.code);")
        ->toContain("setSaveState(saveTimer === null ? 'saved' : 'unsaved');")
        ->and($html)->toContain('.ws-save[data-save-state="saved"] [data-saved-icon] { display: block; }');
})->with(['en', 'ar']);

it('gives the language switch big enough tap areas', function () {
    $html = $this->actingAs($this->learner)->get($this->url)->getContent();

    expect($html)->toContain('inline-flex min-h-[44px] min-w-[44px] items-center justify-center rounded')
        ->not->toContain('min-h-[32px] items-center rounded');
});

it('makes stage 0 learners write the h1 lookup themselves', function () {
    $starter = $this->build->stage->buildSpec->starterFor('js');

    // the starter only hints: on its own it passes neither javascript check
    // two short single-line comments, no long hint that wraps
    expect($starter)->toBe("// 1. Find your h1\n\n// 2. Change its text")
        ->not->toContain("querySelector('h1')")
        ->and(collect(app(StageBuildVerifier::class)->verify($this->build->stage->buildSpec, ['html' => '', 'css' => '', 'js' => $starter])['tabs']['js']['checks'])->pluck('passed')->all())
        ->toBe([false, false])
        ->and(implode(' ', $this->build->stage->buildSpec->instructions()))->not->toContain('press Complete');
});

it('accepts a stage 0 lookup by the h1\'s own class or id, but not one that finds another element', function (string $js, bool $finds) {
    $html = '<!DOCTYPE html><html><head><title>My page</title></head><body><h1 class="title" id="main">Hello</h1><p class="intro">Welcome.</p></body></html>';
    $checks = app(StageBuildVerifier::class)->verify($this->build->stage->buildSpec, ['html' => $html, 'css' => '.title { color: plum; }', 'js' => $js]);

    expect($checks['tabs']['js']['checks'][0]['passed'])->toBe($finds)
        // the css check is semantic too: .title is the h1
        ->and($checks['tabs']['css']['passed'])->toBeTrue();
})->with([
    'querySelector by class' => ["const heading = document.querySelector('.title');", true],
    'getElementById' => ["const heading = document.getElementById('main');", true],
    'getElementsByClassName' => ["const heading = document.getElementsByClassName('title')[0];", true],
    'the class of the paragraph' => ["const heading = document.querySelector('.intro');", false],
    'a class nobody has' => ["const heading = document.querySelector('.heading');", false],
]);

it('tells stage 0 learners in the goal that the javascript replaces the heading text', function () {
    $goal = $this->build->stage->buildSpec->instructions('en');

    expect(collect($goal)->first(fn (string $line): bool => str_contains($line, 'script.js')))
        ->toContain('When the page loads, your JavaScript replaces the heading text you wrote')
        ->not->toContain('index.html');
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

// ───────────────────────── Mockup v2 (2026-12-05): cards, editor tools, preview sizes ─────────────────────────

it('has the mockup tools: save progress, a wider editor, copy and preview sizes', function (string $locale) {
    $html = $this->actingAs($this->learner)->withSession(['locale' => $locale])->get($this->url)->getContent();
    $main = file_get_contents(public_path('js/workspace/main.js'));

    expect($html)->toContain('data-save-now')
        ->toContain(e(__('workspace.focus.save', [], $locale)))
        ->toContain('aria-label="'.e(__('workspace.focus.expand', [], $locale)).'"')
        ->toContain('aria-label="'.e(__('workspace.focus.copy', [], $locale)).'"')
        // one preview size only (the owner removed desktop / tablet / phone)
        ->not->toContain('data-device')
        ->toContain('[data-workspace][data-expanded] { grid-template-columns: minmax(0, 1fr); }')
        ->and($main)->toContain("\$('[data-save-now]')")
        ->toContain("workspace.toggleAttribute('data-expanded', expanded)")
        ->toContain('navigator.clipboard?.writeText(state.code[state.active]')
        ->not->toContain('DEVICE_WIDTHS');

    foreach (['save', 'expand', 'collapse', 'copy', 'copied', 'copy_failed', 'page_title', 'untitled'] as $key) {
        expect(trans("workspace.focus.{$key}", [], $locale))->not->toBe("workspace.focus.{$key}");
    }
})->with(['en', 'ar']);

it('shows the page title the learner wrote above the preview, and it follows their changes', function () {
    $this->build->update(['html_code' => '<html><head><title>My &amp; portfolio</title></head><body></body></html>']);
    $html = $this->actingAs($this->learner)->get($this->url)->getContent();
    $main = str_replace("\r\n", "\n", file_get_contents(public_path('js/workspace/main.js')));

    expect($html)->toContain('data-untitled="'.__('workspace.focus.untitled').'">My &amp; portfolio</span>')
        ->toContain('<span class="sr-only">'.__('workspace.focus.page_title').':</span>')
        ->and($main)->toContain("new DOMParser().parseFromString(state.code.html ?? '', 'text/html').title.trim()")
        ->toContain("if (tab === 'html') {\n        renderPageTitle();");

    $this->build->update(['html_code' => '<p>No title yet</p>']);
    expect($this->get($this->url)->getContent())->toContain('data-untitled="'.__('workspace.focus.untitled').'">'.__('workspace.focus.untitled').'</span>');
});

it('uses the mockup background and compact app buttons', function () {
    $html = $this->actingAs($this->learner)->get($this->url)->getContent();

    expect($html)->toContain('<header class="z-30 shrink-0 border-b border-[#EBE2EA] bg-[#FCF7F6]">')
        ->toContain('flex-col gap-2 bg-[#F6F0F1] p-2')
        ->not->toContain('bg-[#F8F4E9]')
        ->toContain('.ws-btn { align-items: center;')
        ->toContain('data-save-now data-save-shortcut data-save-state="saved" class="ws-btn ws-save inline-flex"')
        ->toContain('data-open-guide class="ws-btn inline-flex"')
        ->toContain('data-primary data-mode="check" class="ws-btn ws-btn-primary inline-flex shrink-0"')
        ->toContain('data-complete class="ws-btn ws-btn-primary inline-flex"');
});

// ───────────────────────── Review fixes (2026-12-05) ─────────────────────────

it('shows the next unfinished item in the bar, and "All done" once the file passes, also on a completed stage', function (string $locale) {
    $this->build->update(['status' => 'completed', 'completed_at' => now()]);
    $html = $this->actingAs($this->learner)->withSession(['locale' => $locale])->get($this->url)->getContent();
    $bar = Str::betweenFirst($html, 'aria-controls="ws-todo" data-todo-toggle', '</button>');
    $config = json_decode(Str::betweenFirst($html, '<script type="application/json" id="workspace-config">', '</script>'), true);
    $main = file_get_contents(public_path('js/workspace/main.js'));

    expect($bar)->toContain('data-todo-fraction>')
        ->toContain('data-todo-ring')
        ->toContain('data-todo-count>')
        ->not->toContain('data-todo-message')
        ->and($html)->toContain('" data-finish>')
        ->toContain(e(__('workspace.focus.close', [], $locale)))
        ->not->toContain('data-complete-form')
        ->and($config['labels']['todoNext'])->toBe(__('workspace.focus.todo_next', ['item' => '__ITEM__'], $locale))
        // 2026-12-23: the chip says "All done" again once every item passes (the owner's bottom bar redesign)
        ->and($config['labels'])->not->toHaveKeys(['stepDone', 'stageCompleted'])
        ->and($config['labels']['allDone'])->toBe(__('workspace.focus.all_done', [], $locale))
        ->and(file_get_contents(public_path('js/workspace/todo-chip.js')))->toContain('const next = notice ?? checks.find((check) => !check.passed) ?? problem ?? null;')
        ->and($main)->toContain('todoCount.replaceChildren(lead, formatted(nextCheck), after);')
        ->toContain('todoCount.textContent = labels.allDone;')
        ->not->toContain('todoMessage');
})->with(['en', 'ar']);

it('lets the to-do list scroll with a visible scrollbar and a fade instead of cutting a row', function () {
    $html = $this->actingAs($this->learner)->get($this->url)->getContent();
    $main = file_get_contents(public_path('js/workspace/main.js'));

    expect($html)->toContain('scrollbar-color: #CDB9C7 transparent; scrollbar-gutter: stable;')
        ->toContain('[data-todo-scroll][data-more] [data-todo-fade] { display: block; }')
        ->toContain('data-todo-fade></div>')
        ->and($main)->toContain('function updateTodoFade()')
        ->toContain("\$('[data-todo-scroll]').addEventListener('scroll', updateTodoFade");
});

it('keeps the workspace chrome short: tools in the file strip, labelled header buttons, normal-case files', function () {
    $html = $this->actingAs($this->learner)->get($this->url)->getContent();
    $strip = substr($html, strpos($html, 'role="tablist"'), strpos($html, 'data-save-error') - strpos($html, 'role="tablist"'));

    expect($strip)->toContain('data-copy')
        ->toContain('data-expand')
        ->toContain('data-reset-tab')
        ->and($html)->not->toContain('>'.__('workspace.code_editor').'</p>')
        ->toContain('title="'.__('workspace.focus.save').'" aria-keyshortcuts="Control+S Meta+S" data-save-now')
        ->toContain('target="_blank" rel="noopener" title="'.__('workspace.open_guide').'" data-open-guide')
        ->toContain('<span>'.__('workspace.focus.guide').'</span><span class="sr-only"> ('.__('workspace.focus.new_tab').')</span>')
        ->not->toContain('uppercase tracking-[0.04em]')
        ->and(file_get_contents(public_path('css/code-theme.css')))->toContain('--code-dot-js: #935073;')
        ->not->toContain('#D9963F')
        ->not->toContain('font-style: italic')
        ->and(file_get_contents(public_path('js/editor/monaco-theme.js')))->not->toContain("fontStyle: 'italic'");
});

it('shows the stage completed card in brand colours only', function () {
    $component = file_get_contents(resource_path('views/components/roadmap/stage-completed.blade.php'));

    expect($component)->not->toContain('#E7F4EC')
        ->not->toContain('#1F7A4D')
        ->toContain('bg-[#F6DBC0] text-[#502D55]');
});

// ───────────────────────── To-do drawer (2026-12-05) ─────────────────────────

it('opens the drawer by itself the first time each file of the stage is opened, without taking focus', function () {
    $html = $this->actingAs($this->learner)->get($this->url)->getContent();
    $config = json_decode(Str::betweenFirst($html, '<script type="application/json" id="workspace-config">', '</script>'), true);
    $main = file_get_contents(public_path('js/workspace/main.js'));

    expect($config['todoSeenKey'])->toBe('aurie-todo-seen-'.$this->build->id)
        ->and($main)->toContain('window.localStorage.getItem(config.todoSeenKey)')
        ->toContain('window.localStorage.setItem(config.todoSeenKey, JSON.stringify([...seen, tab]));')
        ->toContain("    setTodoOpen(true, false, 'auto');\n\n    try {")
        ->toContain("showView('code');\n        autoOpenTodo(tab);")
        ->toContain('autoOpenTodo(state.active);');
});

it('keeps the list the learner opened while they type; an automatic one closes on the first keystroke', function () {
    $main = file_get_contents(public_path('js/workspace/main.js'));

    expect($main)->toContain("if (isTodoOpen() && state.todoOpenedBy === 'auto') {\n        setTodoOpen(false);\n    }")
        ->toContain('state.todoOpenedBy = open ? by : null;')
        // the check button opens it automatically (only when it is closed), the to-do button by the learner
        ->toMatch("/if \\(!isTodoOpen\\(\\)\\) \\{\\s+setTodoOpen\\(true, true, 'auto'\\);/")
        ->toContain("todoToggle.addEventListener('click', () => setTodoOpen(!isTodoOpen(), true));")
        // clicks in the code or the preview never close it
        ->not->toMatch("/addEventListener\\('pointerdown'[^\\n]*setTodoOpen/")
        ->not->toContain("window.addEventListener('blur'")
        ->toContain("if (event.key === 'Escape' && isTodoOpen()) {\n        setTodoOpen(false, true);")
        ->toContain('(open ? todoTitle : todoToggle).focus({ preventScroll: true });');
});

// ───────────────────────── Beginner walkthrough fixes (2026-12-08) ─────────────────────────

it('shows the stage goal at the top of the to-do list, with the open file\'s line marked', function (string $locale) {
    $html = $this->actingAs($this->learner)->withSession(['locale' => $locale])->get($this->url)->getContent();
    $goal = Str::betweenFirst($html, 'data-goal>', '</ul>');
    $lines = $this->build->stage->buildSpec->instructions($locale);

    expect($goal)->toContain(e(__('workspace.focus.goal', [], $locale)))
        ->and(substr_count($goal, '<li '))->toBe(count($lines))
        ->and($goal)->toMatch('/data-goal-file="html"\s+data-current\s*>/')
        ->not->toMatch('/data-goal-file="css"\s+data-current/')
        ->toContain('data-goal-file="css"')
        ->toContain('data-goal-file="js"')
        ->toContain('index.html')
        ->and(file_get_contents(public_path('js/workspace/main.js')))
        ->toContain("line.toggleAttribute('data-current', line.dataset.goalFile === tab)");
})->with(['en', 'ar']);

it('says why a file is locked when the learner clicks it', function (string $locale) {
    $html = $this->actingAs($this->learner)->withSession(['locale' => $locale])->get($this->url)->getContent();
    $config = json_decode(Str::betweenFirst($html, '<script type="application/json" id="workspace-config">', '</script>'), true);
    $main = file_get_contents(public_path('js/workspace/main.js'));

    expect($html)->toContain('role="status" aria-live="polite" data-locked-note></p>')
        ->and($config['labels']['lockedNote'])->toBe(__('workspace.focus.locked_note', ['file' => '__FILE__', 'done' => '__DONE__', 'total' => '__TOTAL__'], $locale))
        ->and($main)->toContain("if (!isUnlocked(tab)) {\n        showLockedNote(tab);")
        ->toContain('const blocking = tabs.slice(0, tabs.indexOf(tab)).find((name) => !tabPassed(name));');
})->with(['en', 'ar']);

it('says file, not tab, in every english workspace text about the code files', function () {
    // :tab is a placeholder name, not a word the learner reads
    $texts = collect(Arr::dot(trans('workspace', [], 'en')))->except(['focus.new_tab', 'leave_editor']) // leave_editor names the Tab key
        ->map(fn (string $text): string => preg_replace('/:\w+/', '', $text));

    expect($texts->filter(fn (string $text): bool => (bool) preg_match('/\btabs?\b/i', $text))->keys()->all())->toBe([]);
});

it('resets a tab to the short starter that comes from the database', function () {
    $html = $this->actingAs($this->learner)->get($this->url)->getContent();
    $config = json_decode(Str::betweenFirst($html, '<script type="application/json" id="workspace-config">', '</script>'), true);

    expect($config['starter']['js'])->toBe("// 1. Find your h1\n\n// 2. Change its text")
        ->and(file_get_contents(public_path('js/workspace/main.js')))->toContain("editor.setValue(tab, config.starter[tab] ?? '');");
});

it('shows the website icon in the preview tab, and a slightly bigger logo over a smaller title in the header', function () {
    $html = $this->actingAs($this->learner)->get($this->url)->getContent();

    expect($html)->toContain('<img src="'.asset('favicon.svg').'" alt="" class="h-3.5 w-3.5 shrink-0 rounded-sm" data-page-title-icon>')
        ->toContain('hidden shrink-0 !text-[26px] text-[#502D55] sm:inline-flex"')
        ->toContain('<h1 class="min-w-0 truncate font-serif text-sm text-[#2B1730] sm:text-[17px]" data-workspace-title>');
});
