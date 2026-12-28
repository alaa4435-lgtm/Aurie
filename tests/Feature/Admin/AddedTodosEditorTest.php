<?php

use App\Models\ActivityLog;
use App\Models\Stage;
use App\Models\StageBuild;
use App\Models\StageProgress;
use App\Models\User;
use App\Services\StageBuildVerifier;
use App\Support\AddedTodos;
use App\Support\StageEditorVersion;
use Database\Seeders\StageBuildSeeder;
use Database\Seeders\StageGuideSeeder;
use Database\Seeders\StageSeeder;
use Database\Seeders\TemplateSeeder;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;

/**
 * The to-dos the admin adds in the "Workspace" tab: guidance, or required after the safety test and a confirmation.
 */
beforeEach(function () {
    $this->withoutVite();
    $this->seed([TemplateSeeder::class, StageSeeder::class, StageGuideSeeder::class, StageBuildSeeder::class]);
    $this->admin = User::factory()->admin()->create();
    $this->stage = todoStage('hero-guide');
});

function todoStage(string $slug, string $template = 'portfolio'): Stage
{
    return Stage::query()->where('slug', $slug)
        ->when($slug !== 'intro-web-dev-guide', fn ($query) => $query->whereHas('template', fn ($query) => $query->where('slug', $template)))->firstOrFail();
}

function todoSpec(): StageBuild
{
    return StageBuild::query()->where('stage_id', test()->stage->build->id)->firstOrFail();
}

/**
 * @param  array<string, mixed>  $fields
 * @return array<string, mixed>
 */
function smallTodo(array $fields = []): array
{
    return ['id' => 'added-a', 'en' => 'Add a `<small>` note.', 'ar' => 'أضف ملاحظة `<small>`.', 'required' => true, 'type' => 'count', 'selector' => 'small', 'min' => 1, 'example' => '<small>Note</small>', ...$fields];
}

/**
 * @return array<string, mixed>
 */
function guidanceTodo(string $id = 'added-g'): array
{
    return ['id' => $id, 'en' => 'Read it aloud.', 'ar' => 'اقرأه بصوت مسموع.', 'required' => false];
}

/**
 * @param  array<string, list<array<string, mixed>>>  $added
 * @param  array<string, mixed>  $workspace
 * @return array<string, mixed>
 */
function todoForm(array $added, array $workspace = [], array $fields = []): array
{
    $guide = test()->stage->guide()->firstOrFail();

    return [
        ...$guide->only(['objective_en', 'objective_ar', 'estimated_minutes']),
        ...collect(['concepts_en', 'concepts_ar', 'requirements_en', 'requirements_ar'])->mapWithKeys(fn (string $field): array => [$field => implode("\n", $guide->{$field})])->all(),
        ...$fields,
        'workspace' => ['added' => array_map(json_encode(...), $added), ...$workspace],
    ];
}

function askTodos(array $added, array $workspace = [], array $fields = []): TestResponse
{
    return test()->actingAs(test()->admin)->putJson(route('admin.content.guide.check', test()->stage), todoForm($added, $workspace, $fields));
}

function saveTodos(array $added, array $workspace = [], array $fields = []): TestResponse
{
    return test()->actingAs(test()->admin)->from(route('admin.content.edit', test()->stage))->put(route('admin.content.guide.update', test()->stage), todoForm($added, $workspace, $fields));
}

/** Saves like the editor: asks first, and confirms what it is asked. */
function confirmTodos(array $added, array $workspace = [], array $fields = []): TestResponse
{
    return saveTodos($added, [...$workspace, 'confirmed' => askTodos($added, $workspace, $fields)->json('required.confirmation')], $fields);
}

const UNSAFE_FIELD = 'workspace.added.html.0';

// ───────────────────────── The page ─────────────────────────

it('offers to add a to-do in every file, with checks for HTML and CSS only', function (string $locale) {
    $this->actingAs($this->admin)->withSession(['locale' => $locale]);

    foreach (Stage::guides()->with('build.buildSpec')->get() as $stage) {
        $page = $this->get(route('admin.content.edit', $stage))->assertOk()->assertDontSee('admin.workspace.')->getContent();

        foreach ($stage->build->buildSpec->visibleTabs() as $file) {
            preg_match('/<template id="added-todo-template-'.$file.'">.*?<\/template>/s', $page, $template);
            expect($page)->toContain('data-added-todos="'.$file.'"')
                ->and(str_contains($template[0], 'data-kind="required"'))->toBe($file !== 'js')
                ->and(str_contains($template[0], 'value="title"'))->toBe($file === 'html' && $stage->is_global);
        }
    }
})->with(['en', 'ar']);

// ───────────────────────── Saving ─────────────────────────

it('saves guidance without a question, and removes it again', function () {
    $before = todoSpec()->toArray();
    askTodos(['html' => [guidanceTodo()], 'css' => []])->assertExactJson(['lost' => []]);

    saveTodos(['html' => [guidanceTodo()], 'css' => []])->assertSessionHasNoErrors();
    expect(todoSpec()->added_todos)->toEqual(['html' => [guidanceTodo()]])
        ->and(todoSpec()->checks)->toEqual($before['checks'])
        ->and(json_encode(ActivityLog::query()->latest('id')->first()))->toContain('index.html added to-dos');

    // Without the list nothing changes; an empty list removes them
    saveTodos([])->assertSessionHasNoErrors();
    expect(todoSpec()->added_todos)->not->toBeNull();
    saveTodos(['html' => []])->assertSessionHasNoErrors();
    expect(todoSpec()->added_todos)->toBeNull();
});

it('asks before a to-do becomes required: learners in the middle of the stage, and names no lesson teaches', function () {
    foreach (['hero-guide', 'hero-build', 'about-guide'] as $slug) {
        $project = workspaceProject(workspaceLearner());
        $project->stageProgress()->update(['status' => StageProgress::STATUS_LOCKED]);
        workspaceStep($project, $slug)->update(['status' => StageProgress::STATUS_IN_PROGRESS]);
    }
    $twice = workspaceProject($project->user);
    $twice->stageProgress()->update(['status' => StageProgress::STATUS_LOCKED]);

    $todos = ['html' => [smallTodo()], 'css' => [smallTodo(['id' => 'added-b', 'type' => 'css', 'selector' => 'h1', 'property' => 'opacity', 'example' => 'h1 { opacity: 1; }'])]];
    unset($todos['css']);
    $answer = askTodos($todos)->assertOk();

    expect($answer->json('required.learners'))->toBe(__('admin.workspace.added.learners_now', ['count' => 2]))
        ->and($answer->json('required.todos.0.untaught'))->toContain('&lt;small&gt;')
        ->and($answer->json('lost'))->toBe([])
        ->and(todoSpec()->added_todos)->toBeNull();
});

it('names an untaught CSS property, and nothing when the lessons teach it all', function () {
    $this->stage = todoStage('features-guide', 'landing-page');
    $css = fn (string $property, string $example): array => ['css' => [smallTodo(['type' => 'css', 'selector' => 'h2', 'property' => $property, 'example' => $example])]];

    expect(askTodos($css('opacity', 'h2 { opacity: 1; }'))->assertOk()->json('required.todos.0.untaught'))->toContain('opacity')
        ->and(askTodos($css('padding', 'h2 { padding: 0; }'))->assertOk()->json('required.todos.0.untaught') ?? '')->not->toContain('padding');
});

it('refuses a required to-do that was not confirmed, and one confirmed for another check', function () {
    saveTodos(['html' => [smallTodo()]])->assertSessionHasErrors(UNSAFE_FIELD);

    $confirmation = askTodos(['html' => [smallTodo()]])->json('required.confirmation');
    saveTodos(['html' => [smallTodo(['selector' => 'em', 'example' => '<em>a</em>'])]], ['confirmed' => $confirmation])->assertSessionHasErrors(UNSAFE_FIELD);
    expect(todoSpec()->added_todos)->toBeNull();

    saveTodos(['html' => [smallTodo()]], ['confirmed' => $confirmation])->assertSessionHasNoErrors()->assertSessionHas('toast', __('admin.saved'));
    expect(todoSpec()->added_todos)->toEqual(['html' => [smallTodo()]]);
});

it('asks again only when the check changes, not for a new text', function () {
    confirmTodos(['html' => [smallTodo()]])->assertSessionHasNoErrors();

    askTodos(['html' => [smallTodo(['en' => 'New words for `<small>`.'])]])->assertExactJson(['lost' => []]);
    saveTodos(['html' => [smallTodo(['en' => 'New words for `<small>`.'])]])->assertSessionHasNoErrors();
    expect(todoSpec()->added_todos['html'][0]['en'])->toBe('New words for `<small>`.');

    saveTodos(['html' => [smallTodo(['min' => 2, 'example' => '<small>a</small><small>b</small>'])]])->assertSessionHasErrors(UNSAFE_FIELD);
    // Guidance that becomes required asks too
    saveTodos(['html' => [guidanceTodo('added-a')]])->assertSessionHasNoErrors();
    saveTodos(['html' => [smallTodo()]])->assertSessionHasErrors(UNSAFE_FIELD);
});

// ───────────────────────── The safety test ─────────────────────────

it('refuses a required to-do when the sample solution with its example fails', function (array $fields) {
    $answer = askTodos(['html' => [smallTodo($fields)]]);
    expect($answer->status())->toBe(422, (string) $answer->getContent());
    saveTodos(['html' => [smallTodo($fields)]])->assertSessionHasErrors([UNSAFE_FIELD => __('admin.workspace.added.unsafe')]);

    expect(todoSpec()->added_todos)->toBeNull();
})->with([
    'the example does not pass its own check' => [['example' => '<b>Note</b>']],
    'against an original check (one hero only)' => [['selector' => 'section.hero', 'min' => 2, 'example' => '<section class="hero">Second</section>']],
    'the example is hidden in a comment' => [['example' => '<!-- <small>Note</small> -->']],
    'a state no page is in' => [['selector' => 'small:hover']],
]);

it('refuses CSS that does not belong to an element of the solution, and code of another language', function (string $selector, string $example) {
    $this->stage = todoStage('about-guide');
    saveTodos(['css' => [smallTodo(['type' => 'css', 'selector' => $selector, 'property' => 'opacity', 'example' => $example])]])
        ->assertSessionHasErrors(['workspace.added.css.0' => __('admin.workspace.added.unsafe')]);
})->with([
    'no such element' => ['.badge', '.badge { opacity: 1; }'],
    'HTML in style.css' => ['h1', '<h1>opacity</h1>'],
]);

it('tries the whole stage: a to-do that needs another one\'s example keeps it', function (string $change) {
    $badge = smallTodo(['selector' => '.badge', 'example' => '<b class="badge">New</b>']);
    $style = smallTodo(['id' => 'added-b', 'type' => 'css', 'selector' => '.badge', 'property' => 'opacity', 'example' => '.badge { opacity: 1; }']);
    // Landing page hero: its style.css still has room for a required to-do
    $this->stage = todoStage('features-guide', 'landing-page');
    todoSpec()->update(['checks' => ['html' => todoSpec()->checks['html'], 'css' => array_slice(todoSpec()->checks['css'], 0, 3)]]);
    confirmTodos(['html' => [$badge], 'css' => [$style]])->assertSessionHasNoErrors();
    $saved = todoSpec()->added_todos;

    $response = match ($change) {
        'removed' => saveTodos(['html' => []]),
        'guidance' => saveTodos(['html' => [guidanceTodo('added-a')]]),
        'restored' => saveTodos([], ['restore' => ['html']]),
    };

    $response->assertSessionHasErrors(['workspace.added.css.0' => __('admin.workspace.added.unsafe')]);
    expect(todoSpec()->added_todos)->toEqual($saved);
})->with(['removed', 'guidance', 'restored']);

it('refuses a required to-do in a stage without a sample solution', function () {
    $this->stage->build->update(['slug' => 'my-own-build']);

    saveTodos(['html' => [smallTodo()]])->assertSessionHasErrors([UNSAFE_FIELD => __('admin.workspace.added.unsafe')]);
    saveTodos(['html' => [guidanceTodo()]])->assertSessionHasNoErrors();
});

it('does not refuse another change because of a to-do that no longer passes', function () {
    // An update of the original checks can do this; the admin must still be able to save a text
    $todos = ['html' => [smallTodo(['example' => '<b>No small here</b>'])]];
    todoSpec()->update(['added_todos' => $todos]);

    // The browser always sends the whole list, changed or not
    saveTodos($todos, ['instructions' => ['en' => [0 => 'In index.html, my own words.']]])->assertSessionHasNoErrors();
    expect(todoSpec()->instructions_en[0])->toBe('In index.html, my own words.');
});

// ───────────────────────── Limits and fields ─────────────────────────

it('keeps at most five required to-dos in a file, the original ones included', function () {
    foreach (StageBuild::query()->with('stage.pair')->get() as $build) {
        $this->stage = $build->stage->pair;

        foreach (array_intersect(['html', 'css'], $build->visibleTabs()) as $file) {
            $room = AddedTodos::MAX_REQUIRED - count($build->checks[$file]);
            $todos = array_map(fn (int $number): array => smallTodo($file === 'html'
                ? ['id' => "added-{$number}"]
                : ['id' => "added-{$number}", 'type' => 'css', 'selector' => '*', 'property' => 'orphans', 'example' => '* { orphans: 2; }']), range(0, $room));

            askTodos([$file => $todos])->assertUnprocessable()->assertJsonValidationErrors(["workspace.added.{$file}.{$room}" => __('admin.workspace.added.required_full')]);

            if ($room > 0) {
                askTodos([$file => array_slice($todos, 0, $room)])->assertOk()->assertJsonCount($room, 'required.todos');
            }
        }
    }
});

it('keeps at most five guidance to-dos in a file', function () {
    $todos = array_map(fn (int $number): array => guidanceTodo("added-{$number}"), range(1, 6));

    saveTodos(['html' => $todos])->assertSessionHasErrors(['workspace.added.html.5' => __('admin.workspace.added.guidance_full', ['max' => 5])]);
    saveTodos(['html' => array_slice($todos, 0, 5)])->assertSessionHasNoErrors();
});

it('takes guidance only in script.js, and no title check in a part of a page', function () {
    $this->stage = todoStage('footer-guide');
    saveTodos(['js' => [smallTodo()]])->assertSessionHasErrors('workspace.added.js.0.type');
    saveTodos(['html' => [smallTodo(['type' => 'title', 'example' => '<title>a</title>'])]])->assertSessionHasErrors('workspace.added.html.0.type');
    saveTodos(['js' => [guidanceTodo()]])->assertSessionHasNoErrors();
    expect(todoSpec()->added_todos)->toEqual(['js' => [guidanceTodo()]]);
});

it('says what is wrong with a field', function (array $fields, string $field) {
    saveTodos(['html' => [smallTodo($fields)]])->assertSessionHasErrors("workspace.added.html.0.{$field}");
    expect(session('errors')->first("workspace.added.html.0.{$field}"))->not->toContain('validation.')
        ->and(todoSpec()->added_todos)->toBeNull();
})->with([
    'no English' => [['en' => ' '], 'en'],
    'no Arabic' => [['ar' => ''], 'ar'],
    'no selector' => [['selector' => ''], 'selector'],
    'a broken selector' => [['selector' => 'h1['], 'selector'],
    'zero elements' => [['min' => 0], 'min'],
    'no example' => [['example' => ''], 'example'],
    'an unknown check' => [['type' => 'js_pattern'], 'type'],
]);

it('refuses a list that is not one', function (string $json) {
    $this->actingAs($this->admin)->put(route('admin.content.guide.update', $this->stage), [...todoForm([]), 'workspace' => ['added' => ['html' => $json]]])
        ->assertSessionHasErrors('workspace.added.html');
    expect(todoSpec()->added_todos)->toBeNull();
})->with(['not json', '{"a":1}', '["a"]', '[{"id":"<b>"}]', '[{"id":"added-a"},{"id":"added-a"}]']);

it('keeps the unsaved to-dos in the form after a failed save', function () {
    saveTodos(['html' => [smallTodo(['example' => '<b>My unsaved example</b>'])]]);

    $this->get(route('admin.content.edit', $this->stage))->assertOk()
        ->assertSee('&lt;b&gt;My unsaved example&lt;/b&gt;', false)
        ->assertSee(__('admin.workspace.added.unsafe'));
});

// ───────────────────────── Originals, restore, two admins, learners ─────────────────────────

it('never lets the form change or remove an original check', function () {
    $checks = todoSpec()->checks;
    saveTodos(['html' => [['id' => 'added-a', 'en' => 'x', 'ar' => 'س', 'required' => false, 'type' => 'count', 'message_en' => 'mine']]], [
        'checks' => ['html' => [0 => ['en' => $checks['html'][0]['message_en'], 'ar' => $checks['html'][0]['message_ar'], 'type' => 'title_not_empty', 'selector' => 'b']]],
    ])->assertSessionHasNoErrors();

    expect(todoSpec()->checks)->toEqual($checks)
        ->and(array_keys(todoSpec()->added_todos['html'][0]))->toEqualCanonicalizing(['id', 'en', 'ar', 'required']);
});

it('deletes the added to-dos of a file with "Restore original", after a confirmation in the page', function () {
    confirmTodos(['html' => [smallTodo()], 'css' => [guidanceTodo()]])->assertSessionHasNoErrors();

    $this->get(route('admin.content.edit', $this->stage))->assertOk()
        ->assertSee('data-restore-todos-dialog', false)->assertSee(__('admin.workspace.added.deleted_too'))
        ->assertSeeInOrder(['value="html" data-saved="" data-restore-input', 'data-restore-section'], false);

    saveTodos([], ['restore' => ['html']])->assertSessionHasNoErrors();
    expect(todoSpec()->added_todos)->toEqual(['css' => [guidanceTodo()]])
        ->and(todoSpec()->checks)->toEqual(StageBuildSeeder::original($this->stage->build)['checks']);
});

it('does not overwrite the to-dos another admin saved in between', function () {
    $version = StageEditorVersion::of($this->stage);
    saveTodos(['html' => [guidanceTodo('added-first')]])->assertSessionHasNoErrors();

    saveTodos(['html' => [guidanceTodo('added-second')]], [], ['loaded_version' => $version])->assertSessionHas('stage_changed');
    expect(todoSpec()->added_todos['html'][0]['id'])->toBe('added-first');
});

it('shows learners nothing of a refused to-do, and never touches their code', function () {
    $learner = workspaceLearner();
    $step = workspaceStep(workspaceProject($learner), 'hero-build');
    $step->update(['status' => StageProgress::STATUS_IN_PROGRESS, ...partPassingCode('portfolio', 'hero')]);
    $before = $step->fresh()->toArray();

    saveTodos(['html' => [smallTodo(['example' => '<b>x</b>', 'en' => 'Never seen.'])]])->assertSessionHasErrors();
    confirmTodos(['html' => [smallTodo()]])->assertSessionHasNoErrors();

    expect($step->fresh()->toArray())->toBe($before);
});

it('is closed to learners', function () {
    $this->actingAs(workspaceLearner())->put(route('admin.content.guide.update', $this->stage), todoForm(['html' => [guidanceTodo()]]))->assertForbidden();
    expect(todoSpec()->added_todos)->toBeNull();
});

// ───────────────────────── The "missing link" messages ─────────────────────────

it('lets the admin edit the missing-link message of a links check, and learners read it', function (string $guide, string $template, string $missing) {
    $this->stage = todoStage($guide, $template);
    $before = todoSpec()->checks;
    $index = collect($before['html'])->search(fn (array $check): bool => isset($check['missing_en']));

    $this->actingAs($this->admin)->get(route('admin.content.edit', $this->stage))->assertOk()
        ->assertSee("name=\"workspace[checks][html][{$index}][missing_en]\"", false)->assertSee("name=\"workspace[checks][html][{$index}][missing_ar]\"", false);
    saveTodos([], ['checks' => ['html' => [$index => ['missing_en' => 'Not there yet: :missing.', 'missing_ar' => 'لم تُكتب بعد: :missing.']]]])->assertSessionHasNoErrors();

    $expected = $before;
    $expected['html'][$index]['missing_en'] = 'Not there yet: :missing.';
    $expected['html'][$index]['missing_ar'] = 'لم تُكتب بعد: :missing.';
    expect(todoSpec()->checks)->toEqual($expected);

    $result = app(StageBuildVerifier::class)->verify(todoSpec(), ['html' => '<nav></nav>', 'css' => '', 'js' => '']);
    expect($result['tabs']['html']['checks'][$index]['message'])->toContain('Not there yet: ')->toContain($missing);

    // "Restore original" brings it back
    saveTodos([], ['restore' => ['html']])->assertSessionHasNoErrors();
    expect(todoSpec()->checks)->toEqual($before);
})->with([
    ['navbar-guide', 'portfolio', '`#about`'],
    ['footer-guide', 'landing-page', '`#signup`'],
]);

it('refuses a missing-link message without :missing, an empty one, and one for another check', function () {
    $this->stage = todoStage('navbar-guide');
    $checks = todoSpec()->checks;
    $index = collect($checks['html'])->search(fn (array $check): bool => isset($check['missing_en']));
    $other = $index === 0 ? 1 : 0;

    saveTodos([], ['checks' => ['html' => [$index => ['missing_en' => 'Some links are missing.']]]])->assertSessionHasErrors("workspace.checks.html.{$index}.missing_en");
    saveTodos([], ['checks' => ['html' => [$index => ['missing_ar' => '']]]])->assertSessionHasErrors("workspace.checks.html.{$index}.missing_ar");
    saveTodos([], ['checks' => ['html' => [$other => ['missing_en' => 'Mine: :missing']]]]);

    expect(todoSpec()->checks)->toEqual($checks);
});

it('says under the value of a CSS check and the address of a link check that it must be written exactly', function (string $locale) {
    $html = $this->withSession(['locale' => $locale])->actingAs($this->admin)->get(route('admin.content.edit', $this->stage))->assertOk()->getContent();
    $line = __('admin.workspace.added.exact_value', [], $locale);

    foreach (['html' => 'href', 'css' => 'value'] as $file => $field) {
        $id = "added-{$file}-__TODO__-{$field}";
        expect($html)->toContain('<p id="'.$id.'-help" class="text-xs text-[#6E5B70]">'.$line.'</p>')->toContain('aria-describedby="'.$id.'-help"');
    }

    // Only there: not under the selector, the smallest number or the property
    expect(substr_count($html, $line))->toBe(2);
})->with(['en', 'ar']);

it('shows "Required" as a labelled switch: on for a required to-do, off for guidance, none in script.js', function (string $locale) {
    todoSpec()->update(['added_todos' => ['html' => [guidanceTodo(), smallTodo()]]]);
    $page = $this->actingAs($this->admin)->withSession(['locale' => $locale])->get(route('admin.content.edit', $this->stage))->assertOk()->getContent();
    $card = fn (int $index): string => Str::before(Str::after($page, 'id="added-html-'.$index.'-title"'), 'data-remove-todo');

    foreach ([0 => 'guidance', 1 => 'required'] as $index => $kind) {
        preg_match('/<input[^>]*data-kind="required"[^>]*>/', $card($index), $switch);
        expect($switch[0])->toContain('type="checkbox" role="switch"')
            ->toContain('aria-labelledby="added-html-'.$index.'-switch added-html-'.$index.'-title"')
            ->toContain('aria-describedby="added-html-'.$index.'-'.$kind.'"')
            ->and((bool) preg_match('/\schecked\b/', $switch[0]))->toBe($kind === 'required')
            ->and($card($index))->toContain('id="added-html-'.$index.'-switch">'.trans('admin.workspace.added.required', locale: $locale).'</span>');
    }

    expect($page)->toContain(trans('admin.workspace.added.required_note', locale: $locale))->not->toContain('type="radio" name="added-');

    preg_match('/<template id="added-todo-template-js">.*?<\/template>/s', $this->get(route('admin.content.edit', todoStage('footer-guide')))->getContent(), $template);
    expect($template[0])->not->toContain('role="switch"')->toContain(trans('admin.workspace.added.guidance_note', locale: $locale));
})->with(['en', 'ar']);

it('shows the example box as a place to type: a placeholder and a help line, left to right', function (string $locale, string $placeholder, string $help) {
    $page = $this->actingAs($this->admin)->withSession(['locale' => $locale])->get(route('admin.content.edit', $this->stage))->assertOk()->getContent();

    foreach (['html', 'css'] as $file) {
        $id = "added-{$file}-__TODO__-example";
        preg_match('/<textarea id="'.$id.'"[^>]*>/', $page, $box);

        expect($box[0])->toContain('placeholder="'.$placeholder.'"')->toContain('dir="ltr"')->toContain('aria-describedby="'.$id.'-help"')->not->toContain('aria-invalid')
            ->and($page)->toMatch('/<p id="'.$id.'-help"[^>]*>'.preg_quote($help, '/').'<\/p>/');
    }

    // With an error both lines describe the box, and the message is the same as before
    saveTodos(['html' => [smallTodo(['example' => ''])]]);
    $page = $this->get(route('admin.content.edit', $this->stage))->getContent();
    preg_match('/<textarea id="added-html-0-example"[^>]*>/', $page, $box);
    expect($box[0])->toContain('aria-describedby="added-html-0-example-help added-html-0-example-error"')->toContain('aria-invalid="true"')
        ->and($page)->toMatch('/<p id="added-html-0-example-error"[^>]*>'.preg_quote(__('admin.content.lessons.required', [], $locale), '/').'<\/p>/');
})->with([
    ['en', 'Write a short code example here that passes this check.', 'This example is only used to test the check. Learners do not see it.'],
    ['ar', 'اكتب هنا مثالاً قصيراً من الكود ينجح في هذا الفحص.', 'يُستخدم هذا المثال لاختبار الفحص فقط، ولا يراه المتعلّمون.'],
]);

it('hints at a ready example of the chosen check, built from the filled fields when that is simple', function () {
    $cases = [
        ['title', [], '<title>My page</title>'],
        ['count', ['min' => '1'], '<h2>One</h2> <h2>Two</h2>'],
        ['count', ['selector' => 'li', 'min' => '3'], '<li>One</li> <li>Two</li> <li>Three</li>'],
        ['count', ['selector' => 'li', 'min' => '9'], '<li>One</li> <li>Two</li> <li>Three</li> <li>Four</li> …'],
        ['count', ['selector' => 'img', 'min' => '1'], '<img>'],
        ['text', [], '<h1>Hello</h1>'],
        ['text', ['selector' => 'a.btn.big'], '<a class="btn big">Hello</a>'],
        ['text', ['selector' => '#top'], '<div id="top">Hello</div>'],
        ['text', ['selector' => '.hero > p'], '<h1>Hello</h1>'],
        ['link', [], '<a href="about.html">About</a>'],
        ['link', ['href' => '#contact'], '<a href="#contact">My link</a>'],
        ['css', [], 'h1 { color: red; }'],
        ['css', ['selector' => '.card', 'property' => 'padding'], '.card { padding: …; }'],
        ['css', ['selector' => '.card', 'property' => 'color', 'value' => 'purple'], '.card { color: purple; }'],
    ];
    $script = "import { exampleHint } from './public/js/admin/example-hint.js'; let text = ''; process.stdin.on('data', (part) => text += part).on('end', () => console.log(JSON.stringify(JSON.parse(text).map(([type, fields]) => exampleHint(type, Array.isArray(fields) ? {} : fields)))));";
    $run = Process::path(base_path())->input(json_encode($cases))->run(['node', '--input-type=module', '-e', $script]);

    expect($run->successful())->toBeTrue($run->errorOutput())
        ->and(json_decode($run->output(), true))->toBe(array_column($cases, 2));
});

it('never sends the example to a learner or to the AI mentor', function () {
    config(['ai.api_key' => 'test-key-1234567890', 'ai.enabled' => true, 'ai.daily_limit' => 30, 'ai.fake' => false]);
    Http::fake(['*' => Http::response(['candidates' => [['content' => ['role' => 'model', 'parts' => [['text' => 'Look at the title.']]], 'finishReason' => 'STOP']]])]);
    confirmTodos(['html' => [smallTodo(['example' => '<small>SECRETEXAMPLE</small>'])]])->assertSessionHasNoErrors();
    expect(todoSpec()->added_todos['html'][0]['example'])->toContain('SECRETEXAMPLE');

    $project = workspaceProject($learner = workspaceLearner());
    $step = workspaceStep($project, 'hero-build');
    $project->stageProgress()->where('id', '<', $step->id)->update(['status' => StageProgress::STATUS_COMPLETED]);
    $step->update(['status' => StageProgress::STATUS_IN_PROGRESS]);
    $this->actingAs($learner);
    $code = ['html_code' => '<p>Hi</p>', 'css_code' => 'p { color: red; }', 'js_code' => ''];

    $pages = [
        $this->get(route('workspace.show', [$project, $step->stage]))->assertOk()->assertSee('Add a', false),
        $this->get(route('stage-guide.show', [$project, $this->stage]))->assertOk(),
        $this->get(route('projects.show', $project))->assertOk(),
        $this->postJson(route('stage-progress.verify', $step), $code)->assertOk(),
        $this->postJson(route('ai.hint', $step), ['tab' => 'html', 'html' => $code['html_code'], 'css' => $code['css_code'], 'js' => ''])->assertOk(),
    ];

    foreach ($pages as $page) {
        expect($page->getContent())->not->toContain('SECRETEXAMPLE');
    }

    Http::assertSentCount(1);

    foreach (Http::recorded() as [$request]) {
        expect($request->body())->not->toContain('SECRETEXAMPLE');
    }
});
