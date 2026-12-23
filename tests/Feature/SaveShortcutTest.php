<?php

use Database\Seeders\StageBuildSeeder;
use Database\Seeders\StageGuideSeeder;
use Database\Seeders\StageSeeder;
use Database\Seeders\TemplateSeeder;
use Illuminate\Support\Facades\Process;

/**
 * Ctrl+S (⌘S) on every page (2026-12-23): it never opens the browser's "Save page as" and presses the page's save button.
 */
function saveShortcutScript(): string
{
    return str_replace("\r\n", "\n", file_get_contents(public_path('js/save-shortcut.js')));
}

it('loads the shortcut in every layout', function (string $layout) {
    expect(file_get_contents(resource_path("views/layouts/{$layout}.blade.php")))
        ->toContain("<script src=\"{{ asset('js/save-shortcut.js') }}\" defer></script>");
})->with(['app', 'guest', 'admin', 'project']);

it('takes Ctrl+S and ⌘S on any keyboard and leaves pages with their own handler alone', function () {
    expect(saveShortcutScript())
        ->toContain("const isS = event.code === 'KeyS' || (event.key || '').toLowerCase() === 's';")
        ->toContain('return isS && (event.ctrlKey || event.metaKey) && !event.altKey && !event.shiftKey;')
        ->toContain("window.addEventListener('keydown', function (event) {\n        if (!isSaveKeys(event) || event.defaultPrevented) {")
        ->toContain("event.preventDefault();\n\n        const button = target();")
        ->toContain('button.form.requestSubmit(button);')
        ->toContain("button.setAttribute('aria-keyshortcuts', 'Control+S Meta+S');");
});

it('presses the right button: the one in the form being typed in, else the page save button', function () {
    $script = <<<'JS'
        const listeners = {};
        const make = (shortcut, form = null) => ({ dataset: { saveShortcut: shortcut }, disabled: false, getAttribute: () => null, clicks: 0, click() { this.clicks++; }, type: 'button', form });
        const pageSave = make('');
        const nameSave = make('focus');
        const nameForm = { querySelector: () => nameSave };
        let active = { closest: () => null };
        Object.defineProperty(globalThis, 'navigator', { value: { platform: 'Win32', userAgent: '' }, configurable: true });
        globalThis.window = { addEventListener: (type, fn) => { listeners[type] = fn; } };
        globalThis.document = {
            get activeElement() { return active; },
            addEventListener() {},
            querySelectorAll: () => [nameSave, pageSave],
        };
        await import('./public/js/save-shortcut.js');
        const press = (extra = {}) => { const event = { code: 'KeyS', key: 'س', ctrlKey: true, metaKey: false, altKey: false, shiftKey: false, repeat: false, defaultPrevented: false, prevented: false, preventDefault() { this.prevented = true; }, ...extra }; listeners.keydown(event); return event.prevented; };

        const prevented = press();
        const pageAfterFirst = pageSave.clicks;
        active = { closest: () => nameForm };
        press({ metaKey: true, ctrlKey: false });
        const nameAfter = nameSave.clicks;
        active = { closest: () => null };
        press({ defaultPrevented: true });
        press({ shiftKey: true });
        process.stdout.write(JSON.stringify({ prevented, pageAfterFirst, nameAfter, pageEnd: pageSave.clicks }));
        JS;

    $run = Process::path(base_path())->run(['node', '--input-type=module', '-e', $script]);
    expect($run->successful())->toBeTrue($run->errorOutput());

    expect(json_decode($run->output(), true))->toBe(['prevented' => true, 'pageAfterFirst' => 1, 'nameAfter' => 1, 'pageEnd' => 1]);
});

it('marks the save buttons of the workspace, the profile, the settings and the project name', function () {
    expect(file_get_contents(resource_path('views/learner/workspace/show.blade.php')))->toContain('data-save-now data-save-shortcut')
        ->and(file_get_contents(resource_path('views/profile/edit.blade.php')))->toContain('data-save-shortcut>')->toContain('data-save-shortcut="focus"')
        ->and(file_get_contents(resource_path('views/admin/settings/edit.blade.php')))->toContain('data-save-shortcut')
        ->and(file_get_contents(resource_path('views/components/project/title-editor.blade.php')))->toContain('data-title-save data-save-shortcut="focus"');
});

it('serves the shortcut on a learner page and on the workspace', function () {
    $this->withoutVite();
    $this->seed([TemplateSeeder::class, StageSeeder::class, StageGuideSeeder::class, StageBuildSeeder::class]);
    $learner = workspaceLearner();
    $project = workspaceProjectAtStageZeroBuild($learner);
    $step = workspaceStep($project, 'intro-web-dev-build');

    $workspace = $this->actingAs($learner)->get(route('workspace.show', [$project, $step->stage]))->getContent();
    $profile = $this->actingAs($learner)->get(route('profile.edit'))->assertOk()->getContent();

    expect($workspace)->toContain(asset('js/save-shortcut.js'))
        ->and($workspace)->toContain('aria-keyshortcuts="Control+S Meta+S" data-save-now data-save-shortcut')
        ->and($profile)->toContain(asset('js/save-shortcut.js'));
});
