<?php

use App\ActivityAction;
use App\Models\ActivityLog;
use App\Models\Stage;
use App\Models\StageBuild;
use App\Models\StageProgress;
use App\Models\User;
use App\Support\LessonUpdater;
use App\Support\WorkspaceChecks;
use Database\Seeders\StageBuildSeeder;
use Database\Seeders\StageGuideSeeder;
use Database\Seeders\StageSeeder;
use Database\Seeders\TemplateSeeder;
use Illuminate\Support\Facades\DB;

/**
 * The "Workspace" tab of the admin stage editor: the texts and starter code of stage_builds, never its check rules.
 */
beforeEach(function () {
    $this->withoutVite();
    $this->seed([TemplateSeeder::class, StageSeeder::class, StageGuideSeeder::class, StageBuildSeeder::class]);
    $this->admin = User::factory()->admin()->create(['name' => 'Ada Admin']);
    $this->guide = Stage::query()->where('slug', 'hero-guide')->whereHas('template', fn ($query) => $query->where('slug', 'portfolio'))->firstOrFail();
    $this->spec = $this->guide->build->buildSpec;
});

/**
 * The stage editor's form with these workspace fields.
 *
 * @param  array<string, mixed>|null  $workspace
 * @return array<string, mixed>
 */
function workspaceForm(Stage $guide, ?array $workspace): array
{
    $row = $guide->guide;

    return [
        'objective_en' => $row->objective_en, 'objective_ar' => $row->objective_ar,
        'concepts_en' => implode("\n", $row->concepts_en), 'concepts_ar' => implode("\n", $row->concepts_ar),
        'requirements_en' => implode("\n", $row->requirements_en), 'requirements_ar' => implode("\n", $row->requirements_ar),
        'estimated_minutes' => $row->estimated_minutes,
        ...($workspace === null ? [] : ['workspace' => $workspace]),
    ];
}

/**
 * Every workspace field as the page holds it, with the line endings a browser sends.
 *
 * @return array<string, mixed>
 */
function unchangedWorkspace(StageBuild $spec): array
{
    $crlf = fn (?string $text): string => str_replace("\n", "\r\n", (string) $text);

    return [
        'instructions' => ['en' => $spec->instructions_en, 'ar' => $spec->instructions_ar],
        'checks' => array_map(fn (array $checks) => array_map(fn (array $check) => ['en' => $crlf($check['message_en']), 'ar' => $crlf($check['message_ar'])], $checks), $spec->checks),
        'extras' => $spec->extras ?? [],
        'starter' => collect($spec->visibleTabs())->mapWithKeys(fn (string $tab) => [$tab => $crlf($spec->{'starter_'.$tab})])->all(),
    ];
}

function saveWorkspace(Stage $guide, ?array $workspace)
{
    return test()->actingAs(test()->admin)->put(route('admin.content.guide.update', $guide), workspaceForm($guide, $workspace));
}

// ───────────────────────── Who, and the page ─────────────────────────

it('is closed to guests and learners, and changes nothing for them', function () {
    $before = $this->spec->fresh()->toArray();
    $form = workspaceForm($this->guide, ['instructions' => ['en' => ['Mine index.html']]]);
    $update = route('admin.content.guide.update', $this->guide);

    $this->get(route('admin.content.edit', $this->guide))->assertRedirect(route('login'));
    $this->put($update, $form)->assertRedirect(route('login'));

    $this->actingAs(User::factory()->create());
    $this->get(route('admin.content.edit', $this->guide))->assertForbidden();
    $this->put($update, $form)->assertForbidden();

    expect($this->spec->fresh()->toArray())->toBe($before);
});

it('shows every stage\'s workspace in English and Arabic', function (string $locale) {
    $this->actingAs($this->admin)->withSession(['locale' => $locale]);

    foreach (Stage::guides()->get() as $guide) {
        $response = $this->get(route('admin.content.edit', $guide))->assertOk()
            ->assertSee(__('admin.content.tabs.workspace', [], $locale))
            ->assertSee(__('admin.workspace.checks_note', [], $locale))
            ->assertSee(__('admin.workspace.learners_keep', [], $locale))
            ->assertDontSee('admin.workspace.');

        foreach ($guide->build->buildSpec->visibleTabs() as $tab) {
            $response->assertSee('data-show-workspace="'.$tab.'"', false)->assertSee('name="workspace[starter]['.$tab.']"', false);
        }
    }
})->with(['en', 'ar']);

it('has no Workspace tab for a stage without a workspace', function () {
    $this->actingAs($this->admin)->get(route('admin.content.edit', adminGuideStage()))->assertOk()
        ->assertDontSee('data-set-section="workspace"', false);
});

it('shows starter code as text, never as HTML', function () {
    $this->spec->update(['starter_html' => '</textarea><script>alert(1)</script>']);

    $this->actingAs($this->admin)->get(route('admin.content.edit', $this->guide))->assertOk()
        ->assertDontSee('<script>alert(1)</script>', false)
        ->assertSee('&lt;/textarea&gt;&lt;script&gt;alert(1)&lt;/script&gt;', false);
});

// ───────────────────────── Saving ─────────────────────────

it('saves the texts and the starter code, and logs who changed what', function () {
    $checks = $this->spec->checks;

    saveWorkspace($this->guide, [
        'instructions' => ['en' => [1 => 'In style.css, my own words.'], 'ar' => [0 => 'في الملف index.html نص جديد.']],
        'checks' => ['html' => [1 => ['en' => 'Write your name.']]],
        'extras' => ['css' => [0 => ['ar' => 'خطوة اختيارية جديدة']]],
        'starter' => ['css' => "/* mine */\r\n\r\n.hero { }\r\n"],
    ])->assertRedirect(route('admin.content.edit', $this->guide))->assertSessionHas('toast', __('admin.saved'));

    $spec = $this->spec->fresh();
    $expected = $checks;
    $expected['html'][1]['message_en'] = 'Write your name.';

    expect($spec->instructions_en[1])->toBe('In style.css, my own words.')
        ->and($spec->instructions_en[0])->toBe($this->spec->instructions_en[0])
        ->and($spec->instructions_ar[0])->toBe('في الملف index.html نص جديد.')
        ->and($spec->checks)->toEqual($expected)
        ->and($spec->extras['css'][0]['ar'])->toBe('خطوة اختيارية جديدة')
        ->and($spec->starter_css)->toBe("/* mine */\n\n.hero { }\n")
        ->and($spec->starter_html)->toBe($this->spec->starter_html);

    $log = ActivityLog::query()->where('action', ActivityAction::WorkspaceUpdated->value)->sole();
    expect($log->user_id)->toBe($this->admin->id)
        ->and($log->description)->toContain($this->guide->build->title)->toContain('style.css instruction (en)')->toContain('index.html instruction (ar)')
        ->toContain('index.html to-do 2 (en)')->toContain('optional step style.css 1 (ar)')->toContain('starter style.css')->not->toContain('starter index.html');

    $this->get(route('admin.activity.index'))->assertOk()->assertSee('Ada Admin')->assertSee('index.html to-do 2 (en)');
});

it('changes and logs nothing when the form is saved as it was', function () {
    foreach (Stage::guides()->get() as $guide) {
        $row = fn () => (array) DB::table('stage_builds')->where('stage_id', $guide->build->id)->first();
        $before = $row();

        saveWorkspace($guide, unchangedWorkspace($guide->build->buildSpec))->assertSessionHasNoErrors();
        expect($row())->toBe($before);
    }

    saveWorkspace($this->guide, null)->assertSessionHasNoErrors();
    expect(ActivityLog::query()->where('action', ActivityAction::WorkspaceUpdated->value)->count())->toBe(0);
});

it('never takes a check rule, a new item or another column from the form', function () {
    $before = $this->spec->fresh()->toArray();

    saveWorkspace($this->guide, ['checks' => ['html' => [0 => ['type' => 'title_not_empty', 'selector' => 'p'], 9 => ['en' => 'New']], 'js' => [['en' => 'New']]]])->assertSessionHasNoErrors();
    saveWorkspace($this->guide, ['mode' => 'document'])->assertSessionHasErrors('workspace');
    saveWorkspace($this->guide, ['starter' => ['js' => 'alert(1)']])->assertSessionHasNoErrors();

    expect($this->spec->fresh()->toArray())->toBe($before);
});

it('refuses empty texts, a lost file name and too much code', function (array $workspace, string $field) {
    $before = $this->spec->fresh()->toArray();

    saveWorkspace($this->guide, $workspace)->assertSessionHasErrors($field);
    expect($this->spec->fresh()->toArray())->toBe($before);
})->with([
    'empty instruction' => [['instructions' => ['en' => [0 => ' ']]], 'workspace.instructions.en.0'],
    'empty to-do label' => [['checks' => ['css' => [0 => ['ar' => '']]]], 'workspace.checks.css.0.ar'],
    'empty optional step' => [['extras' => ['css' => [0 => ['en' => '']]]], 'workspace.extras.css.0.en'],
    'long text' => [['instructions' => ['en' => [0 => 'index.html '.str_repeat('a', 2000)]]], 'workspace.instructions.en.0'],
    'no file name' => [['instructions' => ['en' => [0 => 'Build a hero.']]], 'workspace.instructions.en.0'],
    'over 100 KB in bytes' => [['starter' => ['html' => str_repeat('م', 51201)]], 'workspace.starter.html'],
]);

it('keeps a starter file of exactly 100 KB', function () {
    $code = str_repeat('م', 51200);

    saveWorkspace($this->guide, ['starter' => ['html' => $code]])->assertSessionHasNoErrors();
    expect($this->spec->fresh()->starter_html)->toBe($code);
});

it('shows the unsaved text and its error after a failed save', function () {
    $this->actingAs($this->admin)->from(route('admin.content.edit', $this->guide))->followingRedirects()
        ->put(route('admin.content.guide.update', $this->guide), workspaceForm($this->guide, ['instructions' => ['en' => [0 => 'Build a big hero.']]]))
        ->assertOk()->assertSee('Build a big hero.')->assertSee(__('admin.workspace.keep_file_name', ['file' => 'index.html']));
});

it('leaves the code learners saved as it is', function () {
    $project = adminProject(User::factory()->create(), ['template_id' => $this->guide->template_id]);
    $progress = StageProgress::query()->updateOrCreate(['project_id' => $project->id, 'stage_id' => $this->guide->build->id], ['status' => StageProgress::STATUS_IN_PROGRESS, 'html_code' => '<h1>Mine</h1>']);
    $before = $progress->fresh()->toArray();

    saveWorkspace($this->guide, ['starter' => ['html' => '<!-- new -->']])->assertSessionHasNoErrors();

    expect($progress->fresh()->toArray())->toBe($before)
        ->and($this->spec->fresh()->codeFor($progress->fresh())['html'])->toBe('<h1>Mine</h1>');
});

// ───────────────────────── Restore original ─────────────────────────

it('restores the original of the chosen section only', function () {
    $original = $this->spec->fresh()->toArray();
    // An old rule beside the edited label: both come back
    $checks = $this->spec->checks;
    $checks['html'][0] = [...$checks['html'][0], 'selector' => 'div.old', 'message_en' => 'Changed'];
    $this->spec->update(['checks' => $checks, 'instructions_en' => ['Changed index.html', 'Changed style.css'], 'starter_html' => 'Changed', 'extras' => ['css' => [['en' => 'Changed', 'ar' => 'x']]]]);

    $this->actingAs($this->admin)->get(route('admin.content.edit', $this->guide))->assertSee('data-restore-section', false);

    saveWorkspace($this->guide, ['restore' => ['html', 'starter-html', 'extras-css', 'nonsense']])->assertSessionHasNoErrors();
    $spec = $this->spec->fresh();

    expect($spec->checks)->toEqual($original['checks'])
        ->and($spec->extras)->toEqual($original['extras'])
        ->and($spec->starter_html)->toBe($original['starter_html'])
        ->and($spec->instructions_en)->toBe([$original['instructions_en'][0], 'Changed style.css'])
        ->and(ActivityLog::query()->where('action', ActivityAction::WorkspaceUpdated->value)->sole()->description)->toContain('index.html (original restored)');

    saveWorkspace($this->guide, ['restore' => ['css']]);
    expect($this->spec->fresh()->instructions_en)->toBe($original['instructions_en']);
    $this->get(route('admin.content.edit', $this->guide))->assertDontSee('data-restore-section', false);
});

it('has the last lesson update as the original of every workspace', function () {
    $latest = [];

    foreach (['fix-lesson-blockers', 'improve-lesson-checks', 'one-continuous-page', 'picture-lessons', 'arabic-websites', 'accept-valid-css', 'approved-lesson-texts'] as $file) {
        foreach (json_decode(file_get_contents(database_path("migrations/data/lesson-updates/{$file}.json")), true) as $entry) {
            if ($entry['table'] === 'stage_builds') {
                $latest[$entry['stage'].' '.$entry['column']] = $entry['new'];
            }
        }
    }

    expect($latest)->not->toBeEmpty();

    foreach ($latest as $name => $value) {
        [$template, $slug, $column] = preg_split('/[\/ ]/', $name);
        $stage = Stage::query()->where('slug', $slug)
            ->when($template === 'shared', fn ($query) => $query->whereNull('template_id'), fn ($query) => $query->whereHas('template', fn ($query) => $query->where('slug', $template)))->firstOrFail();

        expect(LessonUpdater::fingerprint(StageBuildSeeder::original($stage)[$column]))->toBe(LessonUpdater::fingerprint($value), $name);
    }
});

// ───────────────────────── Lesson update migrations ─────────────────────────

it('keeps and lists what the admin saved here when a lesson update runs, until it is restored', function () {
    $update = function (): array {
        ob_start();
        $kept = (new LessonUpdater)->apply(['arabic-websites', 'accept-valid-css', 'approved-lesson-texts']);
        ob_end_clean();

        return $kept;
    };

    expect($update())->toBe([]);

    saveWorkspace($this->guide, ['checks' => ['css' => [0 => ['en' => 'My own label.']]]])->assertSessionHasNoErrors();
    $saved = $this->spec->fresh()->toArray();

    expect($update())->toBe(['portfolio/hero-build checks'])
        ->and($this->spec->fresh()->toArray())->toBe($saved);

    saveWorkspace($this->guide, ['restore' => ['css']]);
    expect($update())->toBe([]);
});

// ───────────────────────── The checks in words ─────────────────────────

it('puts every check into words and lists the names it looks for', function () {
    foreach (StageBuild::all() as $spec) {
        foreach ($spec->checks as $checks) {
            foreach ($checks as $check) {
                expect(WorkspaceChecks::describe($check))->not->toBeEmpty()
                    ->each->not->toContain('admin.workspace')->not->toStartWith('Another check');
            }
        }
    }

    expect(WorkspaceChecks::names($this->spec->checks['html']))->toBe(['<section>', '.hero', '<h1>', '<p>', '<a>', '.btn', 'href="#projects"'])
        ->and(WorkspaceChecks::names([['type' => 'element_count', 'selector' => '#contact form :is(input, textarea)[required]']]))->toBe(['#contact', '<form>', '<input>', '<textarea>'])
        ->and(WorkspaceChecks::names([['type' => 'element_count', 'selector' => 'input:not([type="email"]):not(.x)']]))->toBe(['<input>'])
        ->and(WorkspaceChecks::describe($this->spec->checks['css'][0]))->toContain('`.hero` or `.hero div` or `.hero h1` or `.hero p` has `text-align` or `.hero` has `display: flex` or `.hero` has `display: grid`')
        ->and(WorkspaceChecks::describe(['type' => 'css_selector_matches', 'target' => '#features', 'property' => 'grid-template-columns', 'contains' => ['auto-fit', 'auto-fill']]))->toBe(['`#features` has `grid-template-columns: auto-fit`']);
});
