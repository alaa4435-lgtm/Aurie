<?php

use App\ActivityAction;
use App\Models\ActivityLog;
use App\Models\GuideLessonStructure;
use App\Models\GuideTextOverride;
use App\Models\Project;
use App\Models\Stage;
use App\Models\StageGuide;
use App\Models\Template;
use App\Models\User;
use App\Services\ProjectGeneratorService;
use App\Support\GuideLessonSteps;
use App\Support\GuideLessonTexts;
use Database\Seeders\StageBuildSeeder;
use Database\Seeders\StageGuideSeeder;
use Database\Seeders\StageSeeder;
use Database\Seeders\TemplateSeeder;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;

beforeEach(function () {
    $this->withoutVite();
    $this->seed([TemplateSeeder::class, StageSeeder::class, StageGuideSeeder::class, StageBuildSeeder::class]);
    $this->admin = User::factory()->admin()->create();
    $this->stage = Stage::query()->where('slug', 'navbar-guide')->firstOrFail();
    $this->lesson = $this->stage->guide->lessons[0];
    $this->actingAs($this->admin);
});

/**
 * Saves the editor's form for the first lesson of the navbar guide with these steps.
 *
 * @param  array{steps: list<string>, lines: list<array{0: string, 1: string}>}|string  $structure
 * @param  array<string, array{en: string, ar: string}>  $texts  by step key
 */
function saveLessonSteps(array|string $structure, array $texts = []): TestResponse
{
    $test = test();
    $guide = $test->stage->guide()->firstOrFail();
    $form = [
        ...$guide->only(['objective_en', 'objective_ar', 'estimated_minutes']),
        ...collect(['concepts_en', 'concepts_ar', 'requirements_en', 'requirements_ar'])->mapWithKeys(fn (string $field): array => [$field => implode("\n", $guide->{$field})])->all(),
        'lesson_steps' => [$test->lesson['key'] => is_array($structure) ? json_encode($structure) : $structure],
    ];

    foreach ($texts as $step => $text) {
        $form['lesson_texts'][$test->lesson['key']][$step]['text'] = $text;
    }

    return $test->from(route('admin.content.edit', $test->stage))->put(route('admin.content.guide.update', $test->stage), $form);
}

/**
 * The navbar's first lesson with a link to a blog after the "Projects" and "Contact" links, as step 6.
 *
 * @param  array<string, mixed>  $lesson
 * @return array{steps: list<string>, lines: list<array{0: string, 1: string}>}
 */
function withBlogStep(array $lesson): array
{
    $structure = GuideLessonSteps::structure($lesson);
    $structure['steps'][] = 'added-blog';
    $contact = collect($structure['lines'])->search(fn (array $line): bool => str_contains($line[1], '#contact'));
    array_splice($structure['lines'], $contact + 1, 0, [['added-blog', '    <li class="blog"><a href="#blog">Blog</a></li>']]);

    return $structure;
}

function blogTexts(): array
{
    return ['added-blog' => ['en' => 'One more link: your blog.', 'ar' => 'رابط آخر: مدونتك.']];
}

/**
 * The lesson as learners get it.
 *
 * @return array<string, mixed>
 */
function shownLesson(): array
{
    return GuideLessonTexts::applyTo(test()->stage->guide()->firstOrFail())->lessons[0];
}

it('reads the steps of every seeded lesson and builds the same lesson back', function () {
    foreach (StageGuide::query()->get() as $guide) {
        foreach ($guide->lessons as $lesson) {
            $structure = GuideLessonSteps::structure($lesson);
            $decoded = GuideLessonSteps::decode(GuideLessonSteps::encode($structure), $lesson);
            $built = GuideLessonSteps::build($lesson, $structure, []);

            expect($decoded)->toBe($structure)
                ->and(GuideLessonSteps::stepsWithoutCode($structure))->toBe([])
                ->and($built['code'])->toBe($lesson['code'])
                ->and(array_map(fn (array $step): array => collect($step)->except('key')->all(), $built['steps']))->toBe($lesson['steps']);
        }
    }
});

it('adds a step: its code joins the lesson, and learners get its screen, the full code and the editor with it', function () {
    saveLessonSteps(withBlogStep($this->lesson), blogTexts())->assertSessionHasNoErrors()->assertSessionHas('toast');

    $lesson = shownLesson();
    $guide = $this->stage->guide()->firstOrFail();
    $steps = $guide->lessonSteps($lesson);
    $blog = '<li class="blog"><a href="#blog">Blog</a></li>';

    expect($lesson['steps'])->toHaveCount(count($this->lesson['steps']) + 1)
        ->and($lesson['steps'][5])->toMatchArray(['key' => 'added-blog', 'mark' => 'li.blog', 'text_en' => 'One more link: your blog.', 'text_ar' => 'رابط آخر: مدونتك.'])
        ->and(collect($lesson['steps'])->pluck('lines')->flatten()->sort()->values()->all())->toBe(range(1, count(explode("\n", $lesson['code']))))
        ->and($steps[5]['new_lines'])->toBe([$blog])
        ->and($steps[4]['code'])->not->toContain('#blog')
        ->and($steps[5]['code'])->toBe($lesson['code'])
        ->and($lesson['code'])->toContain($blog);

    // The guide's own row is as the seeder wrote it
    expect($guide->lessons[0])->toBe($this->lesson)
        ->and(GuideLessonStructure::query()->sole()->only(['stage_id', 'lesson_key', 'updated_by']))->toBe(['stage_id' => $this->stage->id, 'lesson_key' => $this->lesson['key'], 'updated_by' => $this->admin->id])
        ->and(ActivityLog::query()->where('action', ActivityAction::GuideUpdated->value)->count())->toBe(1);

    $learner = User::factory()->create(['email_verified_at' => now()]);
    $learner->forceFill(['role' => 'learner', 'status' => 'active'])->save();
    $project = app(ProjectGeneratorService::class)->generate($learner, Template::where('slug', 'portfolio')->firstOrFail(), 'My Site');
    $project->stageProgress()->update(['status' => 'in_progress']);

    $page = $this->get(route('admin.content.preview', ['stage' => $this->stage, 'lang' => 'en']))->assertOk()->getContent();
    $learnerPage = $this->actingAs($learner)->get(route('stage-guide.show', [$project, $this->stage]))->assertOk()->getContent();

    foreach ([$page, $learnerPage] as $html) {
        $first = Str::before(Str::after($html, 'id="lesson-1"'), 'id="lesson-2"');

        expect(substr_count($first, 'data-part="step"'))->toBe(6)
            ->and($first)->toContain('One more link: your blog.')
            ->and(Str::before(Str::after($first, 'data-try-code'), '</textarea>'))->toContain(e($blog));
    }
});

it('saves the same steps again without a change, and new texts of an added step as one', function () {
    $logs = fn (): int => ActivityLog::query()->where('action', ActivityAction::GuideUpdated->value)->count();

    saveLessonSteps(withBlogStep($this->lesson), blogTexts());
    saveLessonSteps(withBlogStep($this->lesson), blogTexts())->assertSessionHasNoErrors();
    expect($logs())->toBe(1);

    saveLessonSteps(withBlogStep($this->lesson), ['added-blog' => ['en' => 'New words.', 'ar' => 'كلمات جديدة.']])->assertSessionHasNoErrors();
    expect($logs())->toBe(2)
        ->and(shownLesson()['steps'][5]['text_en'])->toBe('New words.')
        ->and(GuideTextOverride::query()->count())->toBe(0);
});

it('edits, moves and deletes the seeder steps, and their edited texts stay with them', function () {
    GuideTextOverride::factory()->for($this->stage)->create(['lesson_key' => $this->lesson['key'], 'block_key' => 'step-2', 'field' => 'text', 'locale' => 'en', 'text' => 'My words about the logo.']);
    $structure = GuideLessonSteps::structure($this->lesson);
    $structure['steps'] = ['step-1', 'step-3', 'step-2', 'step-4'];
    $structure['lines'] = array_values(array_filter($structure['lines'], fn (array $line): bool => $line[0] !== 'step-5'));
    $structure['lines'] = array_map(fn (array $line): array => [$line[0], str_replace('Sara', 'Lina', $line[1])], $structure['lines']);

    saveLessonSteps($structure)->assertSessionHasNoErrors();

    $lesson = shownLesson();
    expect(array_column($lesson['steps'], 'key'))->toBe(['step-1', 'step-3', 'step-2', 'step-4'])
        ->and($lesson['steps'][2]['text_en'])->toBe('My words about the logo.')
        ->and($lesson['steps'][1]['text_en'])->toBe($this->lesson['steps'][2]['text_en'])
        ->and($lesson['code'])->toContain('Lina')->not->toContain('Sara')->not->toContain('#contact')
        ->and($this->stage->guide->lessonSteps($lesson))->toHaveCount(4);
});

it('leaves out the edited text of a deleted step, and brings it back with the original steps', function () {
    GuideTextOverride::factory()->for($this->stage)->create(['lesson_key' => $this->lesson['key'], 'block_key' => 'step-3', 'field' => 'text', 'locale' => 'en', 'text' => 'My words about the list.']);
    $structure = GuideLessonSteps::structure($this->lesson);
    $structure['steps'] = ['step-1', 'step-2', 'step-4', 'step-5'];
    $structure['lines'] = array_values(array_filter($structure['lines'], fn (array $line): bool => $line[0] !== 'step-3'));

    saveLessonSteps($structure)->assertSessionHasNoErrors();

    $lesson = shownLesson();
    expect(array_keys($lesson['steps']))->toBe([0, 1, 2, 3])
        ->and(array_column($lesson['steps'], 'text_en'))->not->toContain('My words about the list.');
    $this->get(route('admin.content.preview', ['stage' => $this->stage, 'lang' => 'en']))->assertOk()->assertDontSee('My words about the list.');
    $this->get(route('admin.content.edit', $this->stage))->assertOk();

    saveLessonSteps(GuideLessonSteps::ORIGINAL)->assertSessionHasNoErrors();
    expect(shownLesson()['steps'][2]['text_en'])->toBe('My words about the list.');
});

it('shows a stored lesson structure of its stage', function () {
    GuideLessonStructure::factory()->for($this->stage)->create(['lesson_key' => $this->lesson['key']]);

    expect(shownLesson()['code'])->toBe('<p>Hello</p>')
        ->and(shownLesson()['steps'])->toHaveCount(1);
});

it('goes back to the original steps by request or by sending them, and removes the row', function (bool $byRequest) {
    saveLessonSteps(withBlogStep($this->lesson), blogTexts());
    saveLessonSteps($byRequest ? GuideLessonSteps::ORIGINAL : GuideLessonSteps::structure($this->lesson))->assertSessionHasNoErrors();

    expect(GuideLessonStructure::query()->count())->toBe(0)
        ->and(shownLesson())->toBe($this->lesson);
})->with(['by request' => true, 'the same steps' => false]);

it('stores nothing for steps nobody changed', function () {
    saveLessonSteps(GuideLessonSteps::structure($this->lesson))->assertSessionHasNoErrors();

    expect(GuideLessonStructure::query()->count())->toBe(0)
        ->and(ActivityLog::query()->where('action', ActivityAction::GuideUpdated->value)->count())->toBe(0);
});

it('keeps the steps when the seeder runs again', function () {
    saveLessonSteps(withBlogStep($this->lesson), blogTexts());
    config(['app.allow_lesson_reseed' => true]); // a throwaway test database
    $this->seed(StageGuideSeeder::class);

    expect(shownLesson()['code'])->toContain('#blog');
});

it('refuses steps a lesson cannot have', function (Closure $change) {
    $structure = $change(withBlogStep($this->lesson));

    saveLessonSteps($structure, blogTexts())->assertSessionHasErrors('lesson_steps.'.$this->lesson['key']);
    expect(GuideLessonStructure::query()->count())->toBe(0);
})->with([
    'not json' => [fn (array $s): string => 'nonsense'],
    'no steps' => [fn (array $s): array => ['steps' => [], 'lines' => []]],
    'unknown step' => [fn (array $s): array => [...$s, 'steps' => [...$s['steps'], 'step-99']]],
    'the same step twice' => [fn (array $s): array => [...$s, 'steps' => [...$s['steps'], 'step-1']]],
    'a line of no step' => [fn (array $s): array => [...$s, 'lines' => [...$s['lines'], ['added-ghost', '<p>']]]],
    'a line that is not text' => [fn (array $s): array => [...$s, 'lines' => [...$s['lines'], ['step-1', ['x']]]]],
    'two lines in one' => [fn (array $s): array => [...$s, 'lines' => [...$s['lines'], ['step-1', "a\nb"]]]],
    'a very long line' => [fn (array $s): array => [...$s, 'lines' => [...$s['lines'], ['step-1', str_repeat('a', 501)]]]],
    'too many lines' => [fn (array $s): array => [...$s, 'lines' => [...$s['lines'], ...array_fill(0, 200, ['step-1', 'a'])]]],
    'too many steps' => [fn (array $s): array => [...$s, 'steps' => array_map(fn (int $n): string => "added-{$n}", range(1, 21))]],
]);

it('asks for the code of every step and both texts of an added one, and keeps what was typed', function () {
    $structure = withBlogStep($this->lesson);
    $structure['lines'] = array_map(fn (array $line): array => $line[0] === 'added-blog' ? ['added-blog', '  '] : $line, $structure['lines']);
    $key = $this->lesson['key'];

    saveLessonSteps($structure, ['added-blog' => ['en' => 'Only English so far.', 'ar' => '']])
        ->assertSessionHasErrors(["lesson_steps.{$key}.added-blog", "lesson_texts.{$key}.added-blog.text.ar"]);
    saveLessonSteps(withBlogStep($this->lesson))
        ->assertSessionHasErrors(["lesson_texts.{$key}.added-blog.text.en", "lesson_texts.{$key}.added-blog.text.ar"]);

    $this->followingRedirects();
    saveLessonSteps($structure, ['added-blog' => ['en' => 'Only English so far.', 'ar' => '']])->assertOk()
        ->assertSee('data-step="added-blog"', false)
        ->assertSee('Only English so far.')
        ->assertSee(__('admin.content.lessons.step_code_required'));

    expect(GuideLessonStructure::query()->count())->toBe(0);
});

it('shows the editor with a code box per step, and what an added step has more', function () {
    $edit = route('admin.content.edit', $this->stage);
    $panel = fn (string $html): string => Str::before(Str::after($html, 'data-lesson-panel="'.$this->lesson['key'].'"'), '</section>');

    $before = $panel($this->get($edit)->assertOk()->getContent());
    expect(substr_count($before, ' data-step-code '))->toBe(5)
        ->and(substr_count($before, 'data-step-place'))->toBe(0)
        ->and($before)->toContain('data-add-step')->not->toContain('data-restore-steps');

    saveLessonSteps(withBlogStep($this->lesson), blogTexts());

    $html = $this->get($edit)->assertOk()->getContent();
    $after = $panel($html);
    expect(substr_count($after, ' data-step-code '))->toBe(6)
        ->and(substr_count($after, 'data-step-place'))->toBe(1)
        ->and($after)->toContain('data-restore-steps')
        ->and($html)->toContain('data-lesson-dot="'.$this->lesson['key'].'-en" data-state="edited"');
});

it('outlines what an added step makes', function (string $language, array $lines, ?string $mark) {
    $structure = ['steps' => ['step-1', 'added-a'], 'lines' => $lines];

    expect(GuideLessonSteps::markFor('added-a', $structure, $language))->toBe($mark);
})->with([
    'element' => ['html', [['step-1', '<ul>'], ['added-a', '  <li>One</li>'], ['step-1', '</ul>']], 'li'],
    'element with an id' => ['html', [['step-1', '<main>'], ['added-a', '<h2 class="x" id="top">Hi</h2>']], 'h2#top'],
    'one more of the same, with its own link' => ['html', [['step-1', '<li><a href="#a">A</a></li>'], ['added-a', '<li><a href="#b">B</a></li>']], 'a[href="#b"]'],
    'one more of the same class' => ['html', [['step-1', '<p class="card">A</p>'], ['added-a', '<p class="card">B</p>']], null],
    'nothing to see' => ['html', [['step-1', '<html>'], ['added-a', '<title>Hi</title>']], null],
    'whole rule' => ['css', [['step-1', 'h1 { }'], ['added-a', 'nav a:hover {'], ['added-a', '  color: gold;'], ['added-a', '}']], 'nav a'],
    'line in a rule' => ['css', [['step-1', '.card {'], ['added-a', '  color: gold;'], ['step-1', '}']], '.card'],
    'media query' => ['css', [['step-1', 'h1 { }'], ['added-a', '@media (max-width: 600px) {']], null],
    'markup in a selector' => ['css', [['step-1', 'h1 { }'], ['added-a', '</style><script> {']], null],
    'script' => ['javascript', [['step-1', 'let a;'], ['added-a', 'a = 1;']], null],
]);

it('does not let a learner change the steps', function () {
    $this->actingAs(User::factory()->create());

    saveLessonSteps(withBlogStep($this->lesson), blogTexts())->assertForbidden();
    expect(GuideLessonStructure::query()->count())->toBe(0)
        ->and(Project::query()->count())->toBe(0);
});

/**
 * The navbar's first lesson with a note after step $after (0 = first of all).
 *
 * @param  array<string, mixed>  $lesson
 * @return array{steps: list<string>, lines: list<array{0: string, 1: string}>}
 */
function withNote(array $lesson, int $after): array
{
    $structure = GuideLessonSteps::structure($lesson);
    array_splice($structure['steps'], $after, 0, ['added-note-tip']);

    return $structure;
}

function noteTexts(): array
{
    return ['added-note-tip' => [
        'title' => ['en' => 'Before you go on', 'ar' => 'قبل أن تتابع'],
        'text' => ['en' => 'Every link needs an `href`.', 'ar' => 'كل رابط يحتاج إلى `href`.'],
    ]];
}

/**
 * Saves the form with these texts by block key, field and language.
 *
 * @param  array{steps: list<string>, lines: list<array{0: string, 1: string}>}|string  $structure
 * @param  array<string, array<string, array{en: string, ar: string}>>  $texts
 */
function saveWithFields(array|string $structure, array $texts): TestResponse
{
    $test = test();
    $guide = $test->stage->guide()->firstOrFail();

    return $test->from(route('admin.content.edit', $test->stage))->put(route('admin.content.guide.update', $test->stage), [
        ...$guide->only(['objective_en', 'objective_ar', 'estimated_minutes']),
        ...collect(['concepts_en', 'concepts_ar', 'requirements_en', 'requirements_ar'])->mapWithKeys(fn (string $field): array => [$field => implode("\n", $guide->{$field})])->all(),
        'lesson_steps' => [$test->lesson['key'] => is_array($structure) ? json_encode($structure) : $structure],
        'lesson_texts' => [$test->lesson['key'] => $texts],
    ]);
}

it('adds a note: learners get it as its own screen in both languages, and the code stays the same', function () {
    saveWithFields(withNote($this->lesson, 2), noteTexts())->assertSessionHasNoErrors();

    $lesson = shownLesson();
    expect($lesson['code'])->toBe($this->lesson['code'])
        ->and($lesson['steps'][2])->toMatchArray(['key' => 'added-note-tip', 'type' => 'note', 'lines' => [], 'title_ar' => 'قبل أن تتابع'])
        ->and($this->stage->guide->lessonSteps($lesson)[2])->toMatchArray(['note' => true, 'title' => 'Before you go on', 'new_lines' => []]);

    foreach (['en' => ['Before you go on', 'Every link needs an'], 'ar' => ['قبل أن تتابع', 'كل رابط يحتاج إلى']] as $locale => [$title, $text]) {
        $html = $this->get(route('admin.content.preview', ['stage' => $this->stage, 'lang' => $locale]))->assertOk()->getContent();
        $first = Str::before(Str::after($html, 'id="lesson-1"'), 'id="lesson-2"');
        $note = Str::before(Str::after($first, 'data-note-screen'), '</div>');

        expect(substr_count($first, 'data-part="step"'))->toBe(count($this->lesson['steps']) + 1)
            ->and(substr_count($first, 'data-note-screen'))->toBe(1)
            ->and($note)->toContain($title)->toContain($text)->toContain('<code dir="ltr"')
            // The note is the third screen
            ->and(explode('data-part="step"', $first)[3])->toContain('data-note-screen');
    }
});

it('moves and deletes a note, and restoring the original steps removes it', function () {
    saveWithFields(withNote($this->lesson, 0), noteTexts());
    expect(shownLesson()['steps'][0]['key'])->toBe('added-note-tip');

    saveWithFields(withNote($this->lesson, 5), noteTexts())->assertSessionHasNoErrors();
    expect(array_column(shownLesson()['steps'], 'key'))->toBe(['step-1', 'step-2', 'step-3', 'step-4', 'step-5', 'added-note-tip'])
        ->and(shownLesson()['steps'][5]['text_en'])->toBe('Every link needs an `href`.');

    saveWithFields(GuideLessonSteps::structure($this->lesson), [])->assertSessionHasNoErrors();
    expect(GuideLessonStructure::query()->count())->toBe(0);

    saveWithFields(withNote($this->lesson, 3), noteTexts());
    saveWithFields(GuideLessonSteps::ORIGINAL, [])->assertSessionHasNoErrors();
    expect(GuideLessonStructure::query()->count())->toBe(0)
        ->and(shownLesson())->toBe($this->lesson);
});

it('asks for the title and text of a note in both languages', function () {
    $key = $this->lesson['key'];
    $texts = noteTexts();
    $texts['added-note-tip']['title']['ar'] = '';
    $texts['added-note-tip']['text']['en'] = ' ';

    saveWithFields(withNote($this->lesson, 1), $texts)
        ->assertSessionHasErrors(["lesson_texts.{$key}.added-note-tip.title.ar", "lesson_texts.{$key}.added-note-tip.text.en"])
        ->assertSessionDoesntHaveErrors(["lesson_texts.{$key}.added-note-tip.title.en", "lesson_steps.{$key}.added-note-tip"]);

    $texts = noteTexts();
    $texts['added-note-tip']['title']['en'] = str_repeat('a', 201);
    saveWithFields(withNote($this->lesson, 1), $texts)->assertSessionHasErrors("lesson_texts.{$key}.added-note-tip.title.en");

    expect(GuideLessonStructure::query()->count())->toBe(0);
});

it('shows a new note with its fields and the "New" chip until it is saved', function () {
    $texts = noteTexts();
    $texts['added-note-tip']['title']['ar'] = '';

    $this->followingRedirects();
    $html = saveWithFields(withNote($this->lesson, 1), $texts)->assertOk()->getContent();
    $note = Str::before(Str::after($html, 'data-step="added-note-tip"'), 'data-step-deleted');

    expect($note)->toContain('data-note-block')->toContain('Before you go on')->toContain(__('admin.content.lessons.new'))
        ->toContain('data-note-title="ar"')->toContain(__('admin.content.lessons.delete_note'))->not->toContain('data-step-code');

    $this->followRedirects = false;
    saveWithFields(withNote($this->lesson, 1), noteTexts());
    $saved = Str::before(Str::after($this->get(route('admin.content.edit', $this->stage))->getContent(), 'data-step="added-note-tip"'), 'data-step-deleted');

    expect($saved)->toContain('Before you go on')->not->toContain('>'.__('admin.content.lessons.new').'<');
});

it('refuses code in a note, and a lesson of notes only', function (Closure $change) {
    saveWithFields($change(withNote($this->lesson, 1)), noteTexts())->assertSessionHasErrors('lesson_steps.'.$this->lesson['key']);
    expect(GuideLessonStructure::query()->count())->toBe(0);
})->with([
    'a line of a note' => [fn (array $s): array => [...$s, 'lines' => [...$s['lines'], ['added-note-tip', '<p>']]]],
    'notes only' => [fn (array $s): array => ['steps' => ['added-note-tip'], 'lines' => []]],
]);

/**
 * Saves the form with this full code written by hand ('' = built from the steps).
 *
 * @param  array{steps: list<string>, lines: list<array{0: string, 1: string}>}|string|null  $structure  null: the steps are not sent
 */
function saveFullCode(?string $code, array|string|null $structure = null, array $texts = []): TestResponse
{
    $test = test();
    $guide = $test->stage->guide()->firstOrFail();
    $form = [
        ...$guide->only(['objective_en', 'objective_ar', 'estimated_minutes']),
        ...collect(['concepts_en', 'concepts_ar', 'requirements_en', 'requirements_ar'])->mapWithKeys(fn (string $field): array => [$field => implode("\n", $guide->{$field})])->all(),
        'lesson_code' => [$test->lesson['key'] => $code],
        'lesson_texts' => [$test->lesson['key'] => $texts],
    ];

    if ($structure !== null) {
        $form['lesson_steps'] = [$test->lesson['key'] => is_array($structure) ? json_encode($structure) : $structure];
    }

    return $test->from(route('admin.content.edit', $test->stage))->put(route('admin.content.guide.update', $test->stage), $form);
}

it('builds the full code from the steps when they are added, edited, moved and deleted', function () {
    $code = fn (): string => shownLesson()['code'];

    saveLessonSteps(withBlogStep($this->lesson), blogTexts());
    expect($code())->toContain("#contact\">Contact</a></li>\n    <li class=\"blog\"><a href=\"#blog\">Blog</a></li>\n  </ul>");

    $edited = withBlogStep($this->lesson);
    $edited['lines'] = array_map(fn (array $line): array => $line[0] === 'added-blog' ? [$line[0], '    <li><a href="#news">News</a></li>   '] : $line, $edited['lines']);
    saveLessonSteps($edited, blogTexts());
    expect($code())->toContain("    <li><a href=\"#news\">News</a></li>\n  </ul>")->not->toContain('#blog');

    // Moving changes the order of the screens only
    $moved = $edited;
    $moved['steps'] = ['step-1', 'added-blog', 'step-2', 'step-3', 'step-4', 'step-5'];
    $before = $code();
    saveLessonSteps($moved, blogTexts());
    expect($code())->toBe($before);

    saveLessonSteps(GuideLessonSteps::structure($this->lesson));
    expect($code())->toBe($this->lesson['code']);
});

it('assembles the full code in the editor exactly as the server does, for every lesson', function () {
    $lessons = StageGuide::query()->get()->flatMap(fn (StageGuide $guide): array => $guide->lessons)
        ->filter(fn (array $lesson): bool => ($lesson['steps'] ?? []) !== [])->values();
    $module = 'file:///'.str_replace('\\', '/', public_path('js/admin/full-code.js'));
    $script = <<<JS
        import { assemble, writeLines, placeLines } from '{$module}';
        let input = '';
        process.stdin.on('data', (chunk) => { input += chunk; });
        process.stdin.on('end', () => {
            const result = JSON.parse(input).map(({ steps, lines }) => {
                const start = lines.map(([step, text]) => ({ step, text }));
                const first = steps[0];
                const own = start.filter((line) => line.step === first).map((line) => line.text);
                const written = writeLines(start.map((line) => ({ ...line })), first, [...own, '  <p>One more</p>   '].join('\\n'));
                const moved = placeLines(written, first, written.at(-1));
                const kept = moved.filter((line) => steps.length === 1 || line.step !== steps.at(-1));
                const pack = (list) => ({ lines: list.map((line) => [line.step, line.text]), code: assemble(list) });

                return { start: assemble(start), cases: [pack(written), pack(moved), { ...pack(kept), deleted: steps.length > 1 }] };
            });
            process.stdout.write(JSON.stringify(result));
        });
        JS;

    $structures = $lessons->map(fn (array $lesson): array => GuideLessonSteps::structure($lesson))->all();
    $run = Process::input(json_encode($structures))->run(['node', '--input-type=module', '-e', $script]);
    expect($run->successful())->toBeTrue($run->errorOutput());

    foreach (json_decode($run->output(), true) as $index => $result) {
        $lesson = $lessons[$index];
        $structure = $structures[$index];

        expect($result['start'])->toBe(GuideLessonSteps::assemble($structure))
            ->and($result['start'])->toBe(rtrim(implode("\n", array_map('rtrim', explode("\n", $lesson['code'])))));

        foreach ($result['cases'] as $case) {
            $steps = ($case['deleted'] ?? false) ? array_slice($structure['steps'], 0, -1) : $structure['steps'];
            $decoded = GuideLessonSteps::decode(json_encode(['steps' => $steps, 'lines' => $case['lines']]), $lesson);

            expect($decoded)->not->toBeNull()
                ->and(GuideLessonSteps::build($lesson, $decoded, [])['code'])->toBe($case['code']);
        }
    }
});

it('saves a full code written by hand and gives it to the learner, while the step screens keep the steps', function () {
    $manual = "<nav>\n  <a href=\"#top\">Written by hand</a>\n</nav>";
    saveFullCode($manual)->assertSessionHasNoErrors();

    $row = GuideLessonStructure::query()->sole();
    expect($row->manual_code)->toBe($manual)
        ->and($row->structure())->toBe(GuideLessonSteps::structure($this->lesson))
        ->and(shownLesson()['manual_code'])->toBe($manual)
        ->and(shownLesson()['code'])->toBe($this->lesson['code']);

    $html = $this->get(route('admin.content.preview', ['stage' => $this->stage, 'lang' => 'en']))->assertOk()->getContent();
    $first = Str::before(Str::after($html, 'id="lesson-1"'), 'id="lesson-2"');
    $fullScreen = Str::before(Str::after($first, 'data-part="learn"'), 'data-part="practice"');
    $steps = Str::before(Str::after($first, 'data-part="step"'), 'data-part="learn"');

    expect($fullScreen)->toContain('Written by hand')
        ->and(Str::before(Str::after($first, 'data-try-code'), '</textarea>'))->toContain('Written by hand')
        ->and($steps)->not->toContain('Written by hand')->toContain('logo');

    // The editor opens Unlocked, and the lesson shows the mauve ring
    $editor = $this->get(route('admin.content.edit', $this->stage))->assertOk()->getContent();
    expect($editor)->toMatch('/<span class="[^"]*border-\[#935073\][^"]*"[^>]*data-manual-dot="'.$this->lesson['key'].'"/')
        ->and(Str::before(Str::after($editor, 'data-code-mode="unlocked"'), '>'))->toContain('aria-pressed="true"')
        ->and($editor)->toContain('name="lesson_code['.$this->lesson['key'].']" value="'.e($manual).'"');
});

it('builds the full code from the steps again after a re-sync, and restoring the original steps clears it', function () {
    $blogTexts = ['added-blog' => ['text' => blogTexts()['added-blog']]];
    saveFullCode('<p>Mine</p>', withBlogStep($this->lesson), $blogTexts);
    expect(GuideLessonStructure::query()->sole()->manual_code)->toBe('<p>Mine</p>');

    // Locked again (the steps stay)
    saveFullCode('', withBlogStep($this->lesson), $blogTexts)->assertSessionHasNoErrors();
    expect(GuideLessonStructure::query()->sole()->manual_code)->toBeNull()
        ->and(shownLesson())->not->toHaveKey('manual_code');

    saveFullCode('<p>Mine</p>', withBlogStep($this->lesson), $blogTexts);
    saveFullCode('<p>Mine</p>', GuideLessonSteps::ORIGINAL)->assertSessionHasNoErrors();
    expect(GuideLessonStructure::query()->count())->toBe(0)
        ->and(shownLesson())->toBe($this->lesson);

    // Only a full code, then back to Auto: nothing is left
    saveFullCode('<p>Mine</p>');
    saveFullCode("  \r\n ");
    expect(GuideLessonStructure::query()->count())->toBe(0);
});

it('refuses a full code that is too long', function () {
    saveFullCode(str_repeat('a', GuideLessonSteps::MAX_MANUAL_CODE_LENGTH + 1))->assertSessionHasErrors('lesson_code.'.$this->lesson['key']);
    expect(GuideLessonStructure::query()->count())->toBe(0);
});
