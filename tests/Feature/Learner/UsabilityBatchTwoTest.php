<?php

use App\Models\Stage;
use App\Models\Template;
use Database\Seeders\StageBuildSeeder;
use Database\Seeders\StageGuideSeeder;
use Database\Seeders\StageSeeder;
use Database\Seeders\TemplateSeeder;
use Illuminate\Support\Facades\Lang;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;

/**
 * Batch 2 of the usability report (2026-12-12): phones and keyboards.
 * C7 phone turned sideways, C8 no auto-indent, C11 hover preview on touch screens, C12 leaving the editor
 * with the keyboard, C13 simpler words, K4 the "Next" line wraps, K6 44px roadmap links, K7 Reset word.
 * The laptop layout must not change: every new rule is limited to phones, touch screens or the keyboard.
 */
beforeEach(function () {
    $this->withoutVite();
    $this->seed([TemplateSeeder::class, StageSeeder::class, StageGuideSeeder::class, StageBuildSeeder::class]);
});

function batchTwoFile(string $path): string
{
    return str_replace("\r\n", "\n", file_get_contents(base_path($path)));
}

/** The Stage 0 workspace page (it has index.html, style.css and script.js). */
function batchTwoWorkspace(string $locale = 'en'): string
{
    $learner = workspaceLearner();
    $project = workspaceProjectAtStageZeroBuild($learner);

    return test()->actingAs($learner)->withSession(['locale' => $locale])
        ->get(route('workspace.show', [$project, workspaceStep($project, 'intro-web-dev-build')->stage]))
        ->assertSuccessful()
        ->getContent();
}

/** @return array<string, mixed> */
function batchTwoConfig(string $html): array
{
    return json_decode(Str::betweenFirst($html, '<script type="application/json" id="workspace-config">', '</script>'), true);
}

it('C7: lays code and result side by side on a phone turned sideways, with a thin header and the to-do list as a drawer', function () {
    $html = batchTwoWorkspace();
    $landscape = Str::betweenFirst($html, '@media (orientation: landscape) and (max-height: 500px) and (max-width: 1023px) {', "\n    }\n");

    expect($landscape)
        ->toContain('[data-ws-header-row] { height: 2.75rem; }')
        ->toContain('[data-view-switch] { display: none; }')
        ->toContain('[data-workspace] { display: grid; grid-template-columns: minmax(0, 1fr) minmax(0, 1fr);')
        ->toContain('[data-pane] { display: flex !important; }')
        ->toContain('.ws-drawer { position: fixed;')
        // the popover stays on the result side (its start offset from the normal layout is undone)
        ->toContain('inset-inline-start: auto; inset-inline-end: .5rem;')
        ->and($html)->toContain('data-ws-header-row')->toContain('data-view-switch')->toContain('data-ws-bar-row')
        // At least 8 lines: smaller lines in Monaco (and the fallback) while sideways
        ->and(batchTwoFile('public/js/workspace/main.js'))
        ->toContain("window.matchMedia('(orientation: landscape) and (max-height: 500px) and (max-width: 1023px)')")
        ->toContain('{ fontSize: 14, lineHeight: 22, padding: { top: 8, bottom: 8 } }')
        ->and($landscape)->toContain('[data-fallback] { font-size: 14px; line-height: 22px;');
});

it('C8: turns off auto-indent and keeps Tab as 2 spaces, in Monaco and in the plain editor', function () {
    $main = batchTwoFile('public/js/workspace/main.js');

    expect(batchTwoFile('public/js/editor/monaco-theme.js'))
        ->toContain("autoIndent: 'none',")
        ->toContain('formatOnType: false,')
        ->toContain('tabSize: 2,')
        ->toContain('insertSpaces: true,')
        ->toContain('detectIndentation: false,')
        ->and($main)->toContain('model.updateOptions({ tabSize: 2, insertSpaces: true })')
        ->toContain("area.setRangeText('  ', area.selectionStart, area.selectionEnd, 'end');");
});

it('C11: shows a hover switch above the result on touch screens only', function (string $locale) {
    $html = batchTwoWorkspace($locale);
    $config = batchTwoConfig($html);

    expect($html)->toContain('role="switch" aria-checked="false" aria-labelledby="ws-hover-label" data-hover-switch')
        ->toContain(e(__('workspace.hover_preview', [], $locale)))
        ->toContain('.ws-hover-row { display: none; }')
        ->toContain('@media (hover: none) { .ws-hover-row { display: flex; } }')
        ->and($config['labels']['hoverOn'])->toBe(__('workspace.hover_on', [], $locale))
        ->and($config['labels']['hoverOff'])->toBe(__('workspace.hover_off', [], $locale))
        ->and(batchTwoFile('public/js/workspace/main.js'))->toContain('preview.setHover(on);');
})->with(['en', 'ar']);

it('C11: the hover preview shows the :hover styles with the same weight and keeps the lines', function () {
    if (! Process::run(['node', '--version'])->successful()) {
        $this->markTestSkipped('Node is not installed.');
    }

    $url = 'file:///'.str_replace('\\', '/', public_path('js/workspace/preview.js'));
    $script = "import('{$url}').then((m) => console.log(JSON.stringify([m.showHoverStyles('a { color: white; }\\nnav a:hover { color: gold; }'), m.buildDocument('<p>Hi</p>', 'a:hover{color:red}', '', 'n', { hover: true }).includes('a:not(.aurie-never){color:red}'), m.buildDocument('<p>Hi</p>', 'a:hover{color:red}', '', 'n').includes('a:hover{color:red}')])))";
    $result = Process::run(['node', '-e', $script]);
    [$css, $on, $off] = json_decode(trim($result->output()), true);

    expect($css)->toBe("a { color: white; }\nnav a:not(.aurie-never) { color: gold; }")
        ->and($on)->toBeTrue()
        ->and($off)->toBeTrue();
});

it('C11: has no switch when the step has no style.css', function () {
    $build = Stage::where('slug', 'intro-web-dev-build')->firstOrFail()->buildSpec;
    $build->update(['tabs' => ['html']]);

    expect(batchTwoWorkspace())->not->toContain('aria-labelledby="ws-hover-label"')->not->toContain('data-hover-row>');
});

it('C12: Escape then Tab leaves the editor, and the editor and buttons show a focus ring', function (string $locale) {
    $html = batchTwoWorkspace($locale);
    $main = batchTwoFile('public/js/workspace/main.js');

    expect($main)
        ->toContain('function leaveEditor(backwards)')
        ->toContain('if (event.keyCode === monaco.KeyCode.Tab && escaped) {')
        ->toContain('leaveEditor(event.shiftKey);')
        ->toContain("if (event.key === 'Tab' && !escaped && !event.shiftKey) {")
        ->and($html)->toContain(':where(.ws-page) :is(a, button, [role="switch"]):focus-visible { outline: 2px solid #935073;')
        ->toContain('html[data-keyboard] [data-editor-host]:focus-within::after')
        ->and(batchTwoConfig($html)['labels']['leaveEditor'])->toBe(__('workspace.leave_editor', [], $locale));
})->with(['en', 'ar']);

it('C13: the projects grid to-do keeps the hard code in the example only', function () {
    $check = collect(Stage::query()->where('slug', 'projects-build')->firstOrFail()->buildSpec->checks['css'])
        ->first(fn (array $check) => str_contains($check['message_en'], 'grid'));

    foreach (['message_en', 'message_ar'] as $key) {
        $words = preg_replace('/`[^`]*`/', '', $check[$key]);

        expect($words)->not->toContain('repeat(')->not->toContain('minmax')->not->toContain('auto-fit')
            ->and($check[$key])->toContain('`.grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(160px, 1fr)); }`');
    }

    expect($check['message_en'])->toStartWith('Put the cards side by side in a grid.')
        ->and($check['message_ar'])->toStartWith('ضع البطاقات جنباً إلى جنب في شبكة.');
});

it('C13: says "hero" and "media query" in simple Arabic, with the English word in brackets once', function () {
    $seeders = batchTwoFile('database/seeders/StageBuildSeeder.php').batchTwoFile('database/seeders/StageGuideSeeder.php');

    expect($seeders)->not->toContain('قسم hero')
        ->not->toMatch('/[\'"]media query ي/u')
        ->toContain('القسم الرئيسي (hero)')
        ->toContain('قاعدة حجم الشاشة (media query)')
        ->toContain('قاعدة لحجم الشاشة (media query)');

    // Each hero workspace names it with the English word once (in its goal), then in plain Arabic
    foreach (['portfolio', 'landing-page'] as $template) {
        $build = Stage::query()->where('template_id', Template::where('slug', $template)->value('id'))->where('slug', 'hero-build')->firstOrFail()->buildSpec;
        $arabic = json_encode([$build->instructions_ar ?? null, collect($build->checks)->flatten(1)->pluck('message_ar')], JSON_UNESCAPED_UNICODE);

        expect(substr_count($arabic, '(hero)'))->toBe(1, $template)
            ->and($arabic)->toContain('القسم الرئيسي');
    }
});

it('C13: gives the call to action stage a child-friendly name in both languages', function () {
    expect(__('catalog.stages.cta', [], 'en'))->toBe('Sign-up Section')
        ->and(__('catalog.stages.cta', [], 'ar'))->toBe('قسم التسجيل')
        ->and(__('stages.cta.title', [], 'en'))->toBe('Sign-up Section')
        ->and(__('stages.cta.title', [], 'ar'))->toBe('قسم التسجيل')
        ->and(Stage::where('slug', 'cta-guide')->value('title'))->toBe('Sign-up Section')
        ->and(batchTwoFile('database/seeders/StageGuideSeeder.php').batchTwoFile('database/seeders/StageBuildSeeder.php'))
        ->not->toContain('دعوة لاتخاذ إجراء')->not->toContain('يطلب الإجراء');
});

it('K4: keeps the "Next" line of the to-do chip to one line with an ellipsis on every screen (2026-12-23)', function () {
    $html = batchTwoWorkspace();

    expect($html)->toContain('class="ws-next-line min-w-0 flex-1 truncate')
        ->not->toContain('.ws-next-line { white-space: normal;');
});

it('K6: gives the roadmap Workspace and Guide links a 44px tap height on phones', function () {
    $learner = workspaceLearner();
    $project = workspaceProject($learner);
    finishStep(workspaceStep($project, 'intro-web-dev-guide'));
    finishStep(workspaceStep($project, 'intro-web-dev-build'));

    $html = $this->actingAs($learner)->get(route('projects.show', $project))->assertSuccessful()->getContent();

    foreach (['workspace', 'guide'] as $link) {
        expect(Str::betweenFirst($html, '<a href', "data-roadmap-review=\"{$link}\""))->not->toBeEmpty();
        preg_match('/class="([^"]*)" data-roadmap-review="'.$link.'"/', $html, $match);

        expect($match[1] ?? '')->toContain('min-h-[44px]')->toContain('inline-flex')->toContain('lg:min-h-0');
    }
});

it('K7: shows reset as an icon only, named in its tooltip in english and arabic (2026-12-23, the owner removed the word)', function (string $locale) {
    $html = batchTwoWorkspace($locale);
    $name = e(__('workspace.reset_tab', [], $locale));

    expect($html)->toContain('aria-label="'.$name.'" title="'.$name.'" data-reset-tab')
        ->not->toContain('data-reset-word')
        ->and(Lang::has('workspace.reset_short'))->toBeFalse();
})->with(['en', 'ar']);

it('keeps the laptop layout: every new rule is limited to phones, touch screens or the keyboard', function () {
    $html = batchTwoWorkspace();
    $style = Str::between($html, '.ws-page { height: 100vh;', '</style>');

    expect($style)
        ->toContain('@media (orientation: landscape) and (max-height: 500px) and (max-width: 1023px)')
        ->toContain('@media (hover: none) { .ws-hover-row { display: flex; } }')
        ->toContain('@media (max-width: 699px) {')
        ->toContain('html[data-keyboard] [data-editor-host]:focus-within::after');
});
