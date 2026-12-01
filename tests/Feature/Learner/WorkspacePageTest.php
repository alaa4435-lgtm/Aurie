<?php

use App\Models\StageBuild;
use App\Models\User;
use Database\Seeders\StageBuildSeeder;
use Database\Seeders\StageGuideSeeder;
use Database\Seeders\StageSeeder;
use Database\Seeders\TemplateSeeder;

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
        ->assertSee('<script type="module" src="'.asset('js/workspace/main.js').'"></script>', false);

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
        ->assertSee('<link rel="stylesheet" href="'.asset('css/code-theme.css').'">', false)
        ->assertSee('family=JetBrains+Mono', false)
        ->assertSee('style="background: var(--code-dot-html)"', false)
        ->assertSee(__('workspace.need_help'))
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

it('has the new workspace keys in both languages', function () {
    foreach (['need_help', 'preview_hint'] as $key) {
        expect(trans("workspace.{$key}", [], 'en'))->not->toBe("workspace.{$key}")
            ->and(trans("workspace.{$key}", [], 'ar'))->not->toBe("workspace.{$key}");
    }
});
