<?php

use App\Models\Stage;
use App\Models\User;
use App\Support\GuideLessonPlan;
use App\Support\GuideLessonSteps;
use App\Support\GuideLessonTexts;
use App\Support\GuideTryGoals;
use App\Support\StageEditorVersion;
use Database\Seeders\StageBuildSeeder;
use Database\Seeders\StageGuideSeeder;
use Database\Seeders\StageSeeder;
use Database\Seeders\TemplateSeeder;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;

/**
 * The stage editor's lessons: add, move, hide and restore them, and "Your turn" on or off (stage_guides.lesson_plan).
 */
beforeEach(function () {
    $this->withoutVite();
    $this->seed([TemplateSeeder::class, StageSeeder::class, StageGuideSeeder::class, StageBuildSeeder::class]);
    $this->stage = Stage::query()->where('slug', 'navbar-guide')->firstOrFail();
    $this->lessons = $this->stage->guide->lessons;
    $this->keys = array_map(GuideLessonTexts::key(...), $this->lessons);
    $this->actingAs(User::factory()->admin()->create());
});

/**
 * @param  array<string, mixed>  $extra
 * @return array<string, mixed>
 */
function planForm(array $extra = []): array
{
    $guide = test()->stage->guide()->firstOrFail();

    return [
        ...$guide->only(['objective_en', 'objective_ar', 'estimated_minutes']),
        ...collect(['concepts_en', 'concepts_ar', 'requirements_en', 'requirements_ar'])->mapWithKeys(fn (string $field): array => [$field => implode("\n", $guide->{$field})])->all(),
        ...$extra,
    ];
}

/**
 * @param  array<string, mixed>  $change
 */
function planJson(array $change = []): string
{
    return json_encode([...GuideLessonPlan::state(test()->lessons, null), ...$change]);
}

/**
 * The form with one complete CSS lesson, first in the guide.
 *
 * @return array<string, mixed>
 */
function newLessonForm(string $key = 'added-lesson-one'): array
{
    $both = fn (string $text): array => ['en' => $text, 'ar' => $text.' ع'];

    return planForm([
        'lesson_plan' => planJson(['order' => [$key, ...test()->keys], 'added' => [['key' => $key, 'language' => 'css']]]),
        'lesson_texts' => [$key => [
            'lesson' => ['title' => $both('Round corners'), 'intro' => $both('Soft edges.'), 'try' => $both('Change the size.'), 'logic' => ['en' => '', 'ar' => '']],
            'added-a' => ['text' => $both('It rounds the box.')],
        ]],
        'lesson_steps' => [$key => json_encode(['steps' => ['added-a'], 'lines' => [['added-a', '.box { border-radius: 8px; }']]])],
        'lesson_code' => [$key => ''],
        'lesson_preview' => [$key => '<div class="box">Box</div>'],
    ]);
}

function savePlan(array $form): TestResponse
{
    return test()->from(route('admin.content.edit', test()->stage))->put(route('admin.content.guide.update', test()->stage), $form);
}

/**
 * @return array<string, mixed>|null
 */
function savedPlan(): ?array
{
    return test()->stage->guide()->firstOrFail()->lesson_plan;
}

function planPreview(string $locale = 'en'): string
{
    return test()->get(route('admin.content.preview', ['stage' => test()->stage, 'lang' => $locale]))->assertOk()->getContent();
}

it('adds a complete lesson, in both languages, and never touches the original ones', function () {
    savePlan(newLessonForm())->assertSessionHasNoErrors()->assertSessionHas('toast');
    $guide = $this->stage->guide()->firstOrFail();

    expect($guide->lessons)->toBe($this->lessons)
        ->and($guide->lesson_plan['added'])->toHaveCount(1)
        ->and($guide->lesson_plan['added'][0])->toMatchArray(['key' => 'added-lesson-one', 'number' => 1000, 'language' => 'css', 'title_ar' => 'Round corners ع', 'code' => '.box { border-radius: 8px; }'])
        ->and(planPreview())->toContain('Round corners')->toContain('It rounds the box.')->toContain('Change the size.')
        ->and(planPreview('ar'))->toContain('Round corners ع');

    // The same save again changes nothing
    $version = StageEditorVersion::of($this->stage);
    savePlan(newLessonForm())->assertSessionHasNoErrors();
    expect(StageEditorVersion::of($this->stage))->toBe($version);

    // The editor opens with it: its own texts, no "Reset", no original steps
    $html = $this->get(route('admin.content.edit', $this->stage))->assertOk()->getContent();
    $panel = Str::before(Str::after($html, 'data-lesson-panel="added-lesson-one"'), '</section>');
    expect($panel)->toContain('Round corners ع')->toContain('.box { border-radius: 8px; }')->toContain('&lt;div class=&quot;box&quot;')
        ->toContain(__('admin.content.lessons.try_any_change'))->not->toContain('data-reset-text')->not->toContain('data-restore-steps');
});

it('names what a new lesson still needs', function (string $path, mixed $value, string $error, string $message) {
    $form = newLessonForm();
    Arr::set($form, $path, $value);

    savePlan($form)->assertSessionHasErrors([$error => __($message, ['max' => 12, 'attribute' => __('admin.content.lessons.code_language')])]);
    expect(savedPlan())->toBeNull();
})->with([
    'a title in Arabic' => ['lesson_texts.added-lesson-one.lesson.title.ar', '', 'lesson_texts.added-lesson-one.lesson.title.ar', 'admin.content.lessons.required'],
    'an introduction' => ['lesson_texts.added-lesson-one.lesson.intro', null, 'lesson_texts.added-lesson-one.lesson.intro.en', 'admin.content.lessons.required'],
    'the text of "Your turn"' => ['lesson_texts.added-lesson-one.lesson.try.en', ' ', 'lesson_texts.added-lesson-one.lesson.try.en', 'admin.content.lessons.required'],
    'a hint in both languages or none' => ['lesson_texts.added-lesson-one.lesson.logic.en', 'Hint', 'lesson_texts.added-lesson-one.lesson.logic.ar', 'admin.content.lessons.required'],
    'the text of its step' => ['lesson_texts.added-lesson-one.added-a.text.ar', '', 'lesson_texts.added-lesson-one.added-a.text.ar', 'admin.content.lessons.required'],
    'a step' => ['lesson_steps.added-lesson-one', '{"steps":[],"lines":[]}', 'lesson_steps.added-lesson-one', 'admin.content.lessons.step_required'],
    'steps at all' => ['lesson_steps', [], 'lesson_steps.added-lesson-one', 'admin.content.lessons.step_required'],
    'code in its step' => ['lesson_steps.added-lesson-one', '{"steps":["added-a"],"lines":[["added-a"," "]]}', 'lesson_steps.added-lesson-one.added-a', 'admin.content.lessons.step_code_required'],
    'a result page' => ['lesson_preview.added-lesson-one', '', 'lesson_preview.added-lesson-one', 'admin.content.lessons.required'],
]);

it('refuses an unknown code language, a broken plan, no lessons and more than 12', function () {
    $lesson = fn (string $language): string => planJson(['order' => ['added-lesson-one'], 'hidden' => [], 'added' => [['key' => 'added-lesson-one', 'language' => $language]]]);
    savePlan([...newLessonForm(), 'lesson_plan' => $lesson('php')])->assertSessionHasErrors('lesson_language.added-lesson-one');
    savePlan(planForm(['lesson_plan' => '{}']))->assertSessionHasErrors('lesson_plan');

    $limit = __('admin.content.lessons.lesson_count_limit', ['max' => 12]);
    savePlan(planForm(['lesson_plan' => planJson(['order' => [], 'hidden' => $this->keys])]))->assertSessionHasErrors(['lesson_plan' => $limit]);
    $many = array_map(fn (int $number): array => ['key' => 'added-lesson-'.$number, 'language' => 'html'], range(1, 13 - count($this->keys)));
    savePlan(planForm(['lesson_plan' => planJson(['added' => $many])]))->assertSessionHasErrors(['lesson_plan' => $limit]);
    expect(savedPlan())->toBeNull();
});

it('keeps an unsaved lesson, its order and a removed one when the save fails', function () {
    $form = newLessonForm();
    $form['lesson_texts']['added-lesson-one']['lesson']['title']['ar'] = '';
    $form['lesson_plan'] = planJson(['order' => [$this->keys[1], 'added-lesson-one', ...array_slice($this->keys, 2)], 'hidden' => [$this->keys[0]], 'added' => [['key' => 'added-lesson-one', 'language' => 'css']]]);
    $this->followingRedirects();
    $html = savePlan($form)->assertOk()->getContent();
    preg_match_all('/data-lesson-item="([^"]+)"([^>]*)>/', Str::before($html, '<template id="lesson-tab-template">'), $items);
    $panel = Str::before(Str::after($html, 'data-lesson-panel="added-lesson-one"'), '</section>');

    expect($items[1])->toBe([$this->keys[1], 'added-lesson-one', ...array_slice($this->keys, 2), $this->keys[0]])
        ->and(end($items[2]))->toContain('data-removed')
        ->and($panel)->toContain('Soft edges. ع')->toContain('.box { border-radius: 8px; }')->toContain('data-new-lesson')->toContain('aria-invalid="true"');
});

it('hides, moves and restores lessons, and keeps the texts of a hidden one', function () {
    savePlan(planForm(['lesson_texts' => [$this->keys[0] => ['lesson' => ['title' => ['en' => 'My menu']]]]]))->assertSessionHasNoErrors();
    savePlan(planForm(['lesson_plan' => planJson(['order' => [$this->keys[2], $this->keys[1], ...array_slice($this->keys, 3)], 'hidden' => [$this->keys[0]]])]))->assertSessionHasNoErrors();

    expect(planPreview())->not->toContain('My menu')
        ->and($this->get(route('admin.content.edit', $this->stage))->getContent())->toContain(__('admin.content.lessons.hidden_lessons'))->toContain('My menu');

    savePlan(planForm(['lesson_plan' => planJson()]))->assertSessionHasNoErrors();
    expect(savedPlan())->toBeNull()->and(planPreview())->toContain('My menu');
});

it('removes "Your turn" and puts it back with its text', function () {
    $task = html_entity_decode($this->lessons[0]['try_en']);
    savePlan(planForm(['lesson_plan' => planJson(['no_try' => [$this->keys[0]]])]))->assertSessionHasNoErrors();
    $practices = substr_count(planPreview(), 'data-part="practice"');

    savePlan(planForm(['lesson_plan' => planJson()]))->assertSessionHasNoErrors();
    expect(substr_count(planPreview(), 'data-part="practice"'))->toBe($practices + 1)->and($task)->not->toBe('');
});

it('needs no text for a new lesson\'s "Your turn" once it is taken out', function () {
    $form = newLessonForm();
    unset($form['lesson_texts']['added-lesson-one']['lesson']['try'], $form['lesson_texts']['added-lesson-one']['lesson']['logic']);
    $plan = json_decode($form['lesson_plan'], true);
    $form['lesson_plan'] = json_encode([...$plan, 'no_try' => ['added-lesson-one']]);
    savePlan($form)->assertSessionHasNoErrors();

    expect(savedPlan()['no_try'])->toBe(['added-lesson-one']);
});

it('gives a new lesson a new number after "Restore original"', function () {
    savePlan(newLessonForm())->assertSessionHasNoErrors();
    savePlan(planForm(['lesson_plan' => planJson()]))->assertSessionHasNoErrors();
    expect(savedPlan())->toBe(['last_number' => 1000]);
    savePlan(newLessonForm('added-lesson-two'))->assertSessionHasNoErrors();
    expect(savedPlan()['added'][0]['number'])->toBe(1001);
});

it('shows the fixed goal beside an original "Your turn"', function () {
    $goals = GuideTryGoals::describe($this->stage->guide, $this->lessons[1]);
    $html = $this->get(route('admin.content.edit', $this->stage))->getContent();
    $panel = Str::before(Str::after($html, 'data-lesson-panel="'.$this->keys[1].'"'), '</section>');

    expect($goals)->toHaveCount(1)->and($goals[0])->toContain('justify-content')->toContain('center')
        ->and(html_entity_decode($panel))->toContain($goals[0])->toContain(__('admin.content.lessons.try_goal_fixed'));
});

it('warns before a save that hides the only lesson teaching a name the checks look for', function () {
    $lost = $this->putJson(route('admin.content.guide.check', $this->stage), planForm(['lesson_plan' => planJson(['order' => array_slice($this->keys, 1), 'hidden' => [$this->keys[0]]])]))
        ->assertOk()->json('lost');

    expect($lost)->not->toBe([])->and($lost[0]['place'])->toBe(__('admin.content.mismatch.lessons'))->and(savedPlan())->toBeNull();
});

it('refuses a plan over another admin\'s newer one', function () {
    $opened = StageEditorVersion::of($this->stage);
    savePlan(newLessonForm())->assertSessionHas('toast');
    savePlan(planForm(['loaded_version' => $opened, 'lesson_plan' => planJson(['hidden' => [$this->keys[1]]])]))->assertSessionHas('stage_changed');

    expect(savedPlan()['added'])->toHaveCount(1)->and(savedPlan())->not->toHaveKey('hidden');
});

it('writes neither new column in an ordinary save', function () {
    DB::enableQueryLog();
    savePlan(planForm(['objective_en' => 'Another goal', 'lesson_plan' => planJson()]))->assertSessionHasNoErrors();
    $writes = collect(DB::getQueryLog())->pluck('query')->filter(fn (string $query): bool => str_starts_with($query, 'update `stage_guides`'))->implode("\n");

    expect($writes)->toContain('objective_en')->not->toContain('lesson_plan')->not->toContain('gate_texts');
});

it('keeps the code, page and texts of a hidden lesson through a failed save', function () {
    $key = $this->keys[1]; // a CSS lesson
    $steps = GuideLessonSteps::encode(GuideLessonSteps::structure($this->lessons[1]));
    savePlan(planForm([
        'lesson_steps' => [$key => $steps], 'lesson_code' => [$key => '/* my own code */'], 'lesson_preview' => [$key => '<p>My own page</p>'],
        'lesson_texts' => [$key => ['lesson' => ['intro' => ['en' => 'My own intro']]]],
    ]))->assertSessionHasNoErrors();

    // Hidden: its fields are not sent, like a disabled fieldset, while another lesson's are
    $hidden = [
        'lesson_plan' => planJson(['order' => array_values(array_diff($this->keys, [$key])), 'hidden' => [$key]]),
        'lesson_steps' => [$this->keys[0] => GuideLessonSteps::encode(GuideLessonSteps::structure($this->lessons[0]))],
        'lesson_code' => [$this->keys[0] => ''],
    ];
    savePlan(planForm($hidden))->assertSessionHasNoErrors();

    $this->followingRedirects();
    $html = savePlan(planForm([...$hidden, 'objective_en' => '']))->assertOk()->getContent();
    $panel = Str::before(Str::after($html, 'data-lesson-panel="'.$key.'"'), '</section>');
    expect($panel)->toContain('/* my own code */')->toContain('&lt;p&gt;My own page&lt;/p&gt;')->toContain('My own intro');
});

it('keeps an added lesson\'s own code when it is removed in a save that fails', function () {
    savePlan([...newLessonForm(), 'lesson_code' => ['added-lesson-one' => '/* my own code */']])->assertSessionHasNoErrors();

    $this->followingRedirects();
    $html = savePlan(planForm(['objective_en' => '', 'lesson_plan' => planJson(), 'lesson_code' => [$this->keys[0] => '']]))->assertOk()->getContent();
    $panel = Str::before(Str::after($html, 'data-lesson-panel="added-lesson-one"'), '</section>');
    expect($panel)->toContain('/* my own code */')->toContain(__('admin.content.lessons.deleted_note'));
});
