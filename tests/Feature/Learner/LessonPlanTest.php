<?php

use App\Models\Stage;
use App\Models\StageProgress;
use App\Models\Template;
use App\Models\User;
use App\Services\ProjectGeneratorService;
use App\Services\ProjectProgressService;
use App\Support\GuideLessonPlan;
use App\Support\GuideLessonTexts;
use Database\Seeders\StageBuildSeeder;
use Database\Seeders\StageGuideSeeder;
use Database\Seeders\StageSeeder;
use Database\Seeders\TemplateSeeder;

/**
 * Learners and an arranged guide (stage_guides.lesson_plan): the lessons they see, and their ticks.
 */
beforeEach(function () {
    $this->withoutVite();
    $this->seed([TemplateSeeder::class, StageSeeder::class, StageGuideSeeder::class, StageBuildSeeder::class]);
    $this->stage = Stage::query()->where('slug', 'intro-web-dev-guide')->firstOrFail();
    $this->guide = $this->stage->guide;
    $this->keys = array_map(GuideLessonTexts::key(...), $this->guide->lessons);
});

function planLearner(): StageProgress
{
    $learner = User::factory()->create(['email_verified_at' => now()]);
    $learner->forceFill(['role' => 'learner', 'status' => 'active'])->save();
    $project = app(ProjectGeneratorService::class)->generate($learner, Template::query()->where('slug', 'portfolio')->firstOrFail(), 'My site');

    return $project->stageProgress()->where('stage_id', test()->stage->id)->firstOrFail();
}

function planGuidePage(StageProgress $progress): string
{
    return test()->actingAs($progress->project->user)->get(route('stage-guide.show', [$progress->project_id, $progress->stage_id]))->assertOk()->getContent();
}

/**
 * @return array<string, mixed>
 */
function plannedLesson(string $key = 'added-lesson-one'): array
{
    return GuideLessonPlan::lesson($key, 'html', ['steps' => ['added-a'], 'lines' => [['added-a', '<h2>Hello</h2>']]], [
        'lesson' => ['title' => ['en' => 'My own lesson', 'ar' => 'درس جديد'], 'intro' => ['en' => 'An intro.', 'ar' => 'مقدمة.'], 'try' => ['en' => 'Change it.', 'ar' => 'غيّره.']],
        'added-a' => ['text' => ['en' => 'A heading.', 'ar' => 'عنوان.']],
    ], null, '');
}

/**
 * @param  array{order?: list<string>, hidden?: list<string>, no_try?: list<string>}  $change
 * @param  list<array<string, mixed>>  $added
 */
function planGuide(array $change, array $added = []): void
{
    $guide = test()->stage->guide()->firstOrFail();
    $state = GuideLessonPlan::state($guide->lessons, [...$change, 'added' => $added]);
    $guide->update(['lesson_plan' => GuideLessonPlan::store($guide->lessons, $state, array_column($added, null, 'key'), $guide->lesson_plan)]);
}

/**
 * The titles in the lessons list, and whether each has its tick.
 *
 * @return array<string, bool>
 */
function railTicks(string $html): array
{
    preg_match_all('/data-rail-item="\d+".*?<span class="flex-1">([^<]*).*?<\/a>/s', $html, $items);

    return array_combine(array_map(fn (string $title): string => html_entity_decode(trim($title), ENT_QUOTES), $items[1]), array_map(
        fn (string $item): bool => preg_match('/<svg data-rail-tick class="([^"]*)"/', $item, $class) === 1 && ! str_contains($class[1], 'hidden'),
        $items[0],
    ));
}

it('keeps every tick on its own lesson when lessons are added, hidden and moved', function () {
    [$ada, $ben] = [planLearner(), planLearner()];
    $ada->update(['tried_lessons' => [0, 2]]);
    $ben->update(['tried_lessons' => [1]]);
    $titles = array_column($this->guide->lessons, 'title_en');
    $ticked = fn (StageProgress $progress): array => array_keys(array_filter(railTicks(planGuidePage($progress))));

    expect($ticked($ada))->toBe([$titles[0], $titles[2]])->and($ticked($ben))->toBe([$titles[1]]);

    // The third lesson first, a new one second, the second lesson hidden
    planGuide(['order' => [$this->keys[2], 'added-lesson-one', $this->keys[0]], 'hidden' => [$this->keys[1]]], [plannedLesson()]);

    expect(array_slice(array_keys(railTicks(planGuidePage($ada))), 0, 3))->toBe([$titles[2], 'My own lesson', $titles[0]])
        ->and(array_keys(railTicks(planGuidePage($ada))))->not->toContain($titles[1])
        ->and($ticked($ada))->toBe([$titles[2], $titles[0]])
        ->and($ticked($ben))->toBe([]);

    // Ben tries the new lesson: only his
    $this->actingAs($ben->project->user)->postJson(route('stage-progress.tries', $ben), ['lesson' => 1000])
        ->assertSuccessful()->assertJsonPath('tried', [1, 1000]);
    expect($ticked($ben))->toBe(['My own lesson'])->and($ticked($ada))->toBe([$titles[2], $titles[0]]);

    // Back to the original: the hidden lesson's tick is still there
    planGuide([]);
    expect($ticked($ben))->toBe([$titles[1]])->and($ticked($ada))->toBe([$titles[0], $titles[2]]);
});

it('does not count a hidden lesson or one without "Your turn"', function () {
    $progress = planLearner();
    $before = app(ProjectProgressService::class)->requiredTries($progress);
    planGuide(['hidden' => [$this->keys[1]], 'no_try' => [$this->keys[2]]]);
    $progress = $progress->fresh();

    expect(app(ProjectProgressService::class)->requiredTries($progress))->toBe(array_values(array_diff($before, [1, 2])));

    foreach ([1, 2] as $lesson) {
        $this->actingAs($progress->project->user)->postJson(route('stage-progress.tries', $progress), ['lesson' => $lesson])->assertUnprocessable();
    }

    $html = planGuidePage($progress);
    preg_match('/<section id="lesson-2".*?(?=<section class="guide-slide")/s', $html, $lesson);
    expect($lesson[0])->toContain('data-lesson-number="2"')->not->toContain('data-part="practice"')->not->toContain('data-requires-try')
        ->and(substr_count($html, 'data-requires-try data-tried'))->toBe(count($before) - 2);
});

it('starts at a new place only when the list of lessons changed', function () {
    $progress = planLearner();
    $key = fn (): string => preg_match('/data-storage-key="([^"]+)"/', planGuidePage($progress), $match) ? $match[1] : '';
    $original = $key();

    expect($original)->toBe('aurie.guide.'.$progress->id);
    planGuide(['no_try' => [$this->keys[2]]]);
    expect($key())->toBe($original);
    planGuide(['order' => [$this->keys[1], $this->keys[0]]]);
    $moved = $key();
    expect($moved)->not->toBe($original);
    planGuide(['hidden' => [$this->keys[0]]]);
    expect($key())->not->toBe($original)->not->toBe($moved);
    planGuide([]);
    expect($key())->toBe($original);
});

it('shows an added lesson in both languages', function () {
    $progress = planLearner();
    planGuide([], [plannedLesson()]);

    expect(planGuidePage($progress))->toContain('My own lesson')->toContain('A heading.')->toContain('Change it.');
    $this->withSession(['locale' => 'ar']);
    app()->setLocale('ar');
    expect(planGuidePage($progress))->toContain('درس جديد');
});

it('stores only what differs, never gives a number twice and keeps optional lessons last', function () {
    $lessons = $this->guide->lessons;
    $store = fn (array $change, array $added, ?array $saved): ?array => GuideLessonPlan::store($lessons, GuideLessonPlan::state($lessons, [...$change, 'added' => $added]), array_column($added, null, 'key'), $saved);

    expect($store([], [], null))->toBeNull()->and($store(['order' => $this->keys], [], null))->toBeNull();

    $first = $store([], [plannedLesson()], null);
    expect($first['added'][0]['number'])->toBe(1000)->and($first['last_number'])->toBe(1000)
        // The guide's optional last lesson stays after the new one
        ->and(array_slice($first['order'], -2))->toBe(['added-lesson-one', end($this->keys)]);

    $restored = $store([], [], $first);
    expect($restored)->toBe(['last_number' => 1000])
        ->and($store([], [plannedLesson('added-lesson-two')], $restored)['added'][0]['number'])->toBe(1001);
});

it('shows a lesson that a later update adds and forgets one that is gone', function () {
    $lessons = $this->guide->lessons;
    $plan = ['order' => [$this->keys[1], 'gone', $this->keys[0]], 'hidden' => ['gone-too']];
    $shown = array_map(GuideLessonTexts::key(...), GuideLessonPlan::apply($lessons, $plan));

    expect($shown)->toHaveCount(count($lessons))->and(array_slice($shown, 0, 3))->toBe([$this->keys[1], $this->keys[0], $this->keys[2]])
        ->and(GuideLessonPlan::apply(GuideLessonPlan::apply($lessons, $plan), $plan))->toBe(GuideLessonPlan::apply($lessons, $plan));
});

it('refuses a plan the editor cannot send', function (string $json) {
    expect(GuideLessonPlan::decode($json, $this->guide->lessons))->toBeNull();
})->with([
    'not JSON' => 'nope',
    'a missing list' => '{"order":[],"hidden":[],"added":[]}',
    'a lesson that is no text' => '{"order":[1],"hidden":[],"no_try":[],"added":[]}',
    'a bad key' => '{"order":[],"hidden":[],"no_try":[],"added":[{"key":"<b>","language":"html"}]}',
    'the same key twice' => '{"order":[],"hidden":[],"no_try":[],"added":[{"key":"added-lesson-a","language":"html"},{"key":"added-lesson-a","language":"css"}]}',
]);
