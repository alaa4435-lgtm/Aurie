<?php

use App\Models\AiMessage;
use App\Support\AiSettings;
use Database\Seeders\StageBuildSeeder;
use Database\Seeders\StageGuideSeeder;
use Database\Seeders\StageSeeder;
use Database\Seeders\TemplateSeeder;
use Illuminate\Support\Str;

/**
 * The workspace on phones (640px and below): one slim bar, the robot's menu, the to-do sheet, a short top bar.
 * The styles are in learner.css; wider screens keep the bar tested in WorkspaceBottomBarTest.
 */
beforeEach(function () {
    $this->withoutVite();
    $this->seed([TemplateSeeder::class, StageSeeder::class, StageGuideSeeder::class, StageBuildSeeder::class]);
    config(['ai.api_key' => 'test-key-1234567890', 'ai.enabled' => true, 'ai.daily_limit' => 30]);

    $this->learner = workspaceLearner();
    $this->project = workspaceProjectAtStageZeroBuild($this->learner);
    $this->step = workspaceStep($this->project, 'intro-web-dev-build');
    $this->url = route('workspace.show', [$this->project, $this->step->stage]);
});

function phoneSource(string $file): string
{
    return str_replace("\r\n", "\n", file_get_contents(base_path($file)));
}

/** The phone block of learner.css, from its media query to the end of the file. */
function phoneStyles(): string
{
    return Str::after(phoneSource('resources/css/learner.css'), '@media (max-width: 640px) and (orientation: portrait), (max-width: 640px) and (min-height: 501px) {');
}

function robotMenu(string $html): string
{
    return Str::betweenFirst($html, '<div class="ws-robot-menu ws-card hidden" data-robot-panel>', 'data-ws-bar-row>');
}

it('gives the robot a menu with labelled items and the requests left, in both languages', function (string $locale) {
    $menu = robotMenu($this->actingAs($this->learner)->withSession(['locale' => $locale])->get($this->url)->getContent());

    expect($menu)->toContain('role="menu" aria-label="'.e(__('ai.label', [], $locale)).'"')
        ->toContain('<span>'.e(__('ai.menu.explain', [], $locale)).'</span>')
        ->toContain('<span>'.e(__('ai.menu.hint', [], $locale)).'</span>')
        ->toContain('<span>'.e(__('ai.last_answer', [], $locale)).'</span>')
        ->toContain(e(__('ai.left_today', ['count' => 30], $locale)))
        ->and(substr_count($menu, 'role="menuitem"'))->toBe(3)
        ->and(__('ai.menu.explain', [], 'ar'))->not->toBe(__('ai.menu.explain', [], 'en'));
})->with(['en', 'ar']);

it('marks Last answer in the menu only when there is one', function () {
    $without = robotMenu($this->actingAs($this->learner)->get($this->url)->getContent());
    expect($without)->toContain('data-robot-item="last" aria-disabled="true"')
        ->toContain('class="ws-robot-new hidden"');

    AiMessage::factory()->create(['user_id' => $this->learner->id, 'project_id' => $this->project->id, 'stage_id' => $this->step->stage_id]);

    $with = robotMenu($this->actingAs($this->learner)->get($this->url)->getContent());
    expect($with)->toContain('data-robot-item="last" aria-disabled="false"')
        ->toContain('class="ws-robot-new"');
});

it('says in the menu that the assistant is off', function () {
    AiSettings::update(false, 30);

    expect(robotMenu($this->actingAs($this->learner)->get($this->url)->getContent()))->toContain('data-robot-left>'.e(__('ai.off')).'</p>');
});

it('closes the robot menu on a tap outside, Esc and a choice, and gives the focus back to the robot', function () {
    $menu = phoneSource('public/js/workspace/robot-menu.js');

    expect($menu)->toContain("button.setAttribute('aria-expanded', String(isOpen()));")
        ->toContain("button.setAttribute('aria-haspopup', 'menu');")
        ->toContain("if (event.key === 'Escape') {\n            close();")
        ->toContain("document.addEventListener('pointerdown'")
        ->toContain("if (item) {\n            close();\n            onChoose(item.dataset.robotItem);")
        ->toContain('button.focus({ preventScroll: true });');
});

it('gives the to-do sheet a title, a grabber, a close button and a dim, and makes it a dialog on phones', function (string $locale) {
    $html = $this->actingAs($this->learner)->withSession(['locale' => $locale])->get($this->url)->getContent();
    $sheet = Str::betweenFirst($html, '<section id="ws-todo"', '</section>');
    $main = phoneSource('public/js/workspace/main.js');

    expect($sheet)->toContain('<span class="ws-sheet-only ws-sheet-grabber" aria-hidden="true"></span>')
        ->toContain('class="ws-sheet-only ws-sheet-title">'.e(__('workspace.focus.todo_title', [], $locale)).' <span dir="ltr" data-todo-sheet-count>0/0</span></p>')
        ->toContain('aria-label="'.e(__('workspace.focus.todo_hide', [], $locale)).'"')
        ->toContain('data-checks')
        ->and($html)->toContain('<div class="ws-dim hidden" aria-hidden="true" data-todo-dim></div>')
        ->toContain('aria-expanded="false" aria-controls="ws-todo" data-todo-toggle')
        ->and($main)->toContain("todoPanel.setAttribute('role', PHONE.matches ? 'dialog' : 'region');")
        ->toContain("todoDim.addEventListener('click', () => setTodoOpen(false, true));")
        ->toContain('(open ? todoTitle : todoToggle).focus({ preventScroll: true });');
})->with(['en', 'ar']);

it('keeps the sheet in the page flow and at most 45% high, so it never covers the code', function () {
    expect(phoneStyles())->toContain("position: static;\n        display: flex;")
        ->toContain('max-height: 45dvh;')
        ->toContain('env(safe-area-inset-bottom, 0px)')
        ->not->toMatch('/^\s+(margin-|padding-|border-)?(left|right):/m')
        ->and(phoneSource('resources/views/layouts/project.blade.php'))->not->toContain('viewport-fit');
});

it('hides the phone parts on wider screens and uses one media query everywhere', function () {
    $css = phoneSource('resources/css/learner.css');

    expect($css)->toContain(".ws-sheet-only,\n.ws-dim,\n.ws-robot-menu {\n    display: none;\n}")
        ->and(phoneSource('public/js/workspace/robot-menu.js'))->toContain("window.matchMedia('(max-width: 640px) and (orientation: portrait), (max-width: 640px) and (min-height: 501px)')")
        ->and(phoneStyles())->toContain('.ws-page [data-open-guide]')
        ->toContain('.ws-page .ws-chip .ws-next-line');
});

it('has a one-line phone version of every long message, and no "Next:" on the big button', function (string $locale) {
    $html = $this->actingAs($this->learner)->withSession(['locale' => $locale])->get($this->url)->getContent();
    $config = json_decode(Str::betweenFirst($html, '<script type="application/json" id="workspace-config">', '</script>'), true);
    $labels = $config['mentor']['labels'];

    foreach ($labels['short'] as $key => $text) {
        expect($labels)->toHaveKey($key)
            ->and(mb_strlen($text))->toBeLessThanOrEqual(36);
    }

    expect(array_keys($labels['short']))->toContain('error', 'limited', 'throttled')
        ->and($config['labels']['openFile'])->toBe(__('workspace.focus.open_file', ['file' => '__FILE__'], $locale))
        ->and(phoneSource('public/js/workspace/main.js'))->toContain('PHONE.matches ? labels.openFile : labels.next');
})->with(['en', 'ar']);

it('loads the menu script with a version, so no one runs an old copy', function () {
    expect($this->actingAs($this->learner)->get($this->url)->getContent())->toContain(trim(json_encode(asset('js/workspace/robot-menu.js')), '"'));
});
