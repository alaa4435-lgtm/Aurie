<?php

use App\ActivityAction;
use App\Models\ActivityLog;
use App\Models\GuideTextOverride;
use App\Models\Project;
use App\Models\Stage;
use App\Models\StageGuide;
use App\Models\StageProgress;
use App\Models\Template;
use App\Models\User;
use App\Services\ProjectGeneratorService;
use App\Support\GuideLessonTexts;
use Database\Seeders\StageBuildSeeder;
use Database\Seeders\StageGuideSeeder;
use Database\Seeders\StageSeeder;
use Database\Seeders\TemplateSeeder;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;

beforeEach(function () {
    $this->withoutVite();
    $this->seed([TemplateSeeder::class, StageSeeder::class, StageGuideSeeder::class, StageBuildSeeder::class]);
    $this->admin = User::factory()->admin()->create();
});

function navbarGuideStage(): Stage
{
    return Stage::query()->where('slug', 'navbar-guide')->firstOrFail();
}

/**
 * A learner with a portfolio project whose every step is open, and the URL of a guide in it.
 */
function openGuideUrl(Stage $stage): array
{
    $learner = User::factory()->create(['email_verified_at' => now()]);
    $learner->forceFill(['role' => 'learner', 'status' => 'active'])->save();
    $project = app(ProjectGeneratorService::class)->generate($learner, Template::where('slug', 'portfolio')->firstOrFail(), 'My Site');
    $project->stageProgress()->update(['status' => 'in_progress']);

    return [$learner, route('stage-guide.show', [$project, $stage])];
}

/**
 * The editor form as the page sends it, with $texts in place: [lesson key, block, field, locale, text].
 *
 * @param  list<array{0: string, 1: string, 2: string, 3: string, 4: string}>  $texts
 * @return array<string, mixed>
 */
function lessonTextsForm(Stage $stage, array $texts = []): array
{
    $guide = $stage->guide()->firstOrFail();
    $form = [
        ...collect($guide->only(['objective_en', 'objective_ar', 'estimated_minutes']))->all(),
        ...collect(['concepts_en', 'concepts_ar', 'requirements_en', 'requirements_ar'])->mapWithKeys(fn (string $field): array => [$field => implode("\n", $guide->{$field})])->all(),
    ];

    foreach (GuideLessonTexts::defaults($guide) as $id => $default) {
        [$lesson, $block, $field, $locale] = explode('|', $id);
        $form['lesson_texts'][$lesson][$block][$field][$locale] = $default;
    }

    foreach ($texts as [$lesson, $block, $field, $locale, $text]) {
        $form['lesson_texts'][$lesson][$block][$field][$locale] = $text;
    }

    return $form;
}

it('gives every lesson a key that is unique in its guide and has no dot', function () {
    StageGuide::query()->get()->each(function (StageGuide $guide) {
        $keys = collect($guide->lessons)->pluck('key');

        expect($keys->filter()->count())->toBe(count($guide->lessons))
            ->and($keys->unique()->count())->toBe($keys->count())
            ->and($keys->filter(fn (string $key): bool => preg_match('/^[a-z0-9-]+$/', $key) !== 1)->all())->toBe([]);

        // Guides seeded before the keys existed find the same key from the English title
        foreach ($guide->lessons as $lesson) {
            expect(GuideLessonTexts::key(Arr::except($lesson, 'key')))->toBe($lesson['key']);
        }
    });
});

it('leaves every guide exactly as the seeder wrote it when there are no overrides', function () {
    StageGuide::query()->get()->each(function (StageGuide $guide) {
        $lessons = $guide->lessons;

        expect(GuideLessonTexts::applyTo($guide)->lessons)->toBe($lessons)
            ->and($guide->isDirty())->toBeFalse();
    });
});

it('lists only text the learner sees, never code', function () {
    foreach (StageGuide::query()->get() as $guide) {
        foreach ($guide->lessons as $lesson) {
            $blocks = collect(GuideLessonTexts::blocks($lesson));
            $hasSteps = ($lesson['steps'] ?? []) !== [];

            expect($blocks->pluck('field')->unique()->diff(['title', 'intro', 'try', 'logic', 'text'])->all())->toBe([])
                ->and($blocks->where('type', 'step')->count())->toBe(count($lesson['steps'] ?? []))
                ->and($blocks->where('type', 'note')->count())->toBe($hasSteps ? 0 : count($lesson['explain_en'] ?? []));

            foreach ($blocks as $block) {
                foreach (GuideLessonTexts::LOCALES as $locale) {
                    expect(GuideLessonTexts::read($lesson, $block['block'], $block['field'], $locale))->not->toBe('');
                }
            }
        }
    }
});

it('shows an override only in its own text and its own language, on every screen that uses it', function () {
    $stage = navbarGuideStage();
    $lesson = $stage->guide->lessons[0];
    $title = GuideLessonTexts::read($lesson, 'lesson', 'title', 'en');
    $step = GuideLessonTexts::read($lesson, 'step-1', 'text', 'en');
    GuideTextOverride::factory()->for($stage)->create(['lesson_key' => $lesson['key'], 'block_key' => 'step-1', 'field' => 'text', 'locale' => 'en', 'text' => 'A brand new first step.']);

    $lessons = GuideLessonTexts::applyTo($stage->guide()->first())->lessons;
    expect($lessons[0]['steps'][0]['text_en'])->toBe('A brand new first step.')
        ->and($lessons[0]['steps'][0]['text_ar'])->toBe($lesson['steps'][0]['text_ar'])
        ->and($lessons[0]['title_en'])->toBe($title)
        ->and(array_slice($lessons, 1))->toBe(array_slice($stage->guide->lessons, 1));

    [$learner, $url] = openGuideUrl($stage);
    $this->actingAs($learner)->get($url)->assertOk()->assertSee('A brand new first step.')->assertDontSee(e($step), false);
    $this->withSession(['locale' => 'ar'])->get($url)->assertOk()->assertDontSee('A brand new first step.');
});

it('escapes an override: tags are text, inline code keeps its look', function () {
    $stage = navbarGuideStage();
    $key = $stage->guide->lessons[0]['key'];
    GuideTextOverride::factory()->for($stage)->create(['lesson_key' => $key, 'block_key' => 'lesson', 'field' => 'intro', 'text' => 'Use <nav> and `display: flex` <script>alert(1)</script>']);

    [$learner, $url] = openGuideUrl($stage);
    $this->actingAs($learner)->get($url)->assertOk()
        ->assertDontSee('<script>alert(1)</script>', false)
        ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)
        ->assertSee('>display: flex</code>', false);
});

it('saves only the texts that changed, with who and when, and logs it once', function () {
    $stage = navbarGuideStage();
    $key = $stage->guide->lessons[1]['key'];

    $this->actingAs($this->admin)
        ->put(route('admin.content.guide.update', $stage), lessonTextsForm($stage, [[$key, 'lesson', 'title', 'ar', "عنوان جديد\r\nللدرس"]]))
        ->assertSessionHasNoErrors()
        ->assertSessionHas('toast', __('admin.saved'));

    $override = GuideTextOverride::query()->sole();
    expect($override->only(['stage_id', 'lesson_key', 'block_key', 'field', 'locale', 'text', 'updated_by']))->toBe([
        'stage_id' => $stage->id, 'lesson_key' => $key, 'block_key' => 'lesson', 'field' => 'title', 'locale' => 'ar', 'text' => "عنوان جديد\nللدرس", 'updated_by' => $this->admin->id,
    ]);
    expect(ActivityLog::query()->where('action', ActivityAction::GuideUpdated->value)->count())->toBe(1);

    // The same form again changes nothing and logs nothing
    $this->put(route('admin.content.guide.update', $stage), lessonTextsForm($stage, [[$key, 'lesson', 'title', 'ar', "عنوان جديد\nللدرس"]]));
    expect(ActivityLog::query()->where('action', ActivityAction::GuideUpdated->value)->count())->toBe(1)
        ->and(GuideTextOverride::query()->count())->toBe(1);
});

it('resets a text to the seeder default by removing its override, and the page is as before', function () {
    $stage = navbarGuideStage();
    [$learner, $url] = openGuideUrl($stage);
    $before = $this->actingAs($learner)->get($url)->getContent();
    $key = $stage->guide->lessons[0]['key'];

    $this->actingAs($this->admin)->put(route('admin.content.guide.update', $stage), lessonTextsForm($stage, [[$key, 'lesson', 'try', 'en', 'Something else to try.']]))->assertSessionHasNoErrors();
    expect(GuideTextOverride::query()->count())->toBe(1);

    $this->put(route('admin.content.guide.update', $stage), lessonTextsForm($stage))->assertSessionHasNoErrors();
    expect(GuideTextOverride::query()->count())->toBe(0);

    $after = $this->actingAs($learner)->get($url)->getContent();
    $token = '/(csrf-token" content=|name="_token" value=)"[^"]+"/';
    expect(preg_replace($token, '', $after))->toBe(preg_replace($token, '', $before));
});

it('keeps the overrides when the seeder runs again, and new defaults show only where nothing was edited', function () {
    $stage = navbarGuideStage();
    [$first, $second] = $stage->guide->lessons;
    GuideTextOverride::factory()->for($stage)->create(['lesson_key' => $first['key'], 'field' => 'title', 'text' => 'My own title']);

    // A new default text for both titles (as if the owner changed the seeder), then the seeder again
    $guide = $stage->guide()->first();
    $guide->update(['lessons' => [array_replace($first, ['title_en' => 'Old default']), array_replace($second, ['title_en' => 'Old default 2']), ...array_slice($guide->lessons, 2)]]);
    config(['app.allow_lesson_reseed' => true]); // a throwaway test database
    $this->seed(StageGuideSeeder::class);

    $lessons = GuideLessonTexts::applyTo($stage->guide()->first())->lessons;
    expect(GuideTextOverride::query()->sole()->text)->toBe('My own title')
        ->and($lessons[0]['title_en'])->toBe('My own title')
        ->and($lessons[1]['title_en'])->toBe($second['title_en']);
});

it('ignores keys the guide does not have and never lets the form change the lessons', function () {
    $stage = navbarGuideStage();
    $lessons = $stage->guide->lessons;
    $form = lessonTextsForm($stage, [['no-such-lesson', 'lesson', 'title', 'en', 'Ghost'], [$lessons[0]['key'], 'step-99', 'text', 'en', 'Ghost']]);
    $form['lessons'] = [['key' => 'x', 'code' => '<script>bad()</script>']];
    $form['examples'] = [['code' => 'bad']];

    $this->actingAs($this->admin)->put(route('admin.content.guide.update', $stage), $form)->assertSessionHasNoErrors();

    expect($stage->guide()->first()->lessons)->toBe($lessons)
        ->and(GuideTextOverride::query()->count())->toBe(0);
});

it('requires every lesson text and keeps the edits after an error', function () {
    $stage = navbarGuideStage();
    $key = $stage->guide->lessons[2]['key'];
    $errorKey = "lesson_texts.{$key}.step-1.text.ar";

    $this->actingAs($this->admin)
        ->from(route('admin.content.edit', $stage))
        ->followingRedirects()
        ->put(route('admin.content.guide.update', $stage), lessonTextsForm($stage, [[$key, 'step-1', 'text', 'ar', ''], [$key, 'lesson', 'intro', 'en', 'Kept while I fix it.']]))
        ->assertOk()
        ->assertSee(__('admin.content.lessons.required'))
        ->assertSee('Kept while I fix it.');

    expect(GuideTextOverride::query()->count())->toBe(0);
    $this->put(route('admin.content.guide.update', $stage), lessonTextsForm($stage, [[$key, 'step-1', 'text', 'ar', '']]))->assertSessionHasErrors($errorKey);
});

it('shows the lessons tab: every lesson, its blocks in order, the code locked and the edited texts marked', function () {
    $stage = navbarGuideStage();
    $lessons = $stage->guide->lessons;
    GuideTextOverride::factory()->for($stage)->create(['lesson_key' => $lessons[0]['key'], 'block_key' => 'step-2', 'field' => 'text', 'locale' => 'ar', 'text' => 'نص معدَّل']);

    $html = $this->actingAs($this->admin)->get(route('admin.content.edit', $stage))->assertOk()
        ->assertSee('data-set-section="lessons"', false)
        ->assertSee(__('admin.content.lessons.code_note'))
        ->assertSee('نص معدَّل')
        ->getContent();

    expect(substr_count($html, 'data-show-lesson='))->toBe(count($lessons))
        ->and(substr_count($html, 'data-locked-code'))->toBe(count($lessons))
        ->and($html)->not->toMatch('/<textarea[^>]*name="lesson_texts[^"]*\[code\]/')
        ->and($html)->toMatch('/<textarea[^>]*name="lesson_texts\['.$lessons[0]['key'].'\]\[step-2\]\[text\]\[ar\]"[^>]*dir="rtl"/');

    // The one edited block shows its badge; every other badge is hidden
    preg_match_all('/<span[^>]*class="([^"]*)"[^>]*data-edited-badge/', $html, $badges);
    expect(collect($badges[1])->reject(fn (string $class): bool => str_contains($class, 'hidden'))->count())->toBe(1);

    // Blocks in page order: title, intro, steps, then the task and the hint
    $first = GuideLessonTexts::blocks($lessons[0]);
    $positions = array_map(fn (array $block): int => strpos($html, "text-{$lessons[0]['key']}-{$block['block']}-{$block['field']}-en\""), $first);
    expect($positions)->toBe(collect($positions)->sort()->values()->all());
});

it('marks the lessons with edited texts and, per language, those with an empty text', function () {
    $stage = navbarGuideStage();
    [$first, $second, $third] = array_column($stage->guide->lessons, 'key');
    GuideTextOverride::factory()->for($stage)->create(['lesson_key' => $first, 'field' => 'title', 'text' => 'My own title']);
    $dot = fn (string $html, string $lesson, string $locale): string => preg_match('/data-lesson-dot="'.$lesson.'-'.$locale.'" data-state="(\w+)"/', $html, $match) ? $match[1] : 'no dot';

    $html = $this->actingAs($this->admin)->get(route('admin.content.edit', $stage))->assertOk()
        ->assertSeeInOrder(['data-lesson-legend', __('admin.content.lessons.legend.edited'), __('admin.content.lessons.legend.missing')], false)
        ->getContent();
    expect($dot($html, $first, 'en'))->toBe('edited')
        ->and($dot($html, $second, 'en'))->toBe('none')
        ->and($dot($html, $second, 'ar'))->toBe('none');

    // An empty text is never saved: it shows while the admin fixes the form
    $html = $this->from(route('admin.content.edit', $stage))->followingRedirects()
        ->put(route('admin.content.guide.update', $stage), lessonTextsForm($stage, [[$third, 'lesson', 'intro', 'ar', '']]))
        ->assertOk()->getContent();
    expect($dot($html, $third, 'ar'))->toBe('missing')
        ->and($dot($html, $second, 'ar'))->toBe('none');
});

it('labels the blocks in the order of the learner page and shows each step with its own code', function () {
    $stage = navbarGuideStage();
    $lesson = collect($stage->guide->lessons)->first(fn (array $lesson): bool => ($lesson['steps'] ?? []) !== []);
    $html = $this->actingAs($this->admin)->get(route('admin.content.edit', $stage))->assertOk()->getContent();
    $panel = Str::before(Str::after($html, 'data-lesson-panel="'.$lesson['key'].'"'), '</section>');

    preg_match_all('/<label for="[^"]*-en"[^>]*data-block-label>(.*?)<\/label>/s', $panel, $labels);
    $steps = array_map(fn (int $number): string => "Step {$number} · explanation", range(1, count($lesson['steps'])));
    expect(array_map(fn (string $label): string => trim(strip_tags($label)), $labels[1]))
        ->toBe(['Title', 'Introduction', ...$steps, 'Your turn', 'Hint'])
        ->and(substr_count($panel, 'data-block-code'))->toBe(count($lesson['steps']));

    // The step's block: its label, its first line of code, then its text (the code box is a textarea too)
    $line = trim(preg_split('/\R/u', $lesson['code'])[$lesson['steps'][0]['lines'][0] - 1]);
    $step = Str::after($panel, 'data-text-block="step"');
    expect(strpos($step, 'data-block-label'))->toBeLessThan(strpos($step, e($line)))
        ->and(strpos($step, e($line)))->toBeLessThan(strpos($step, 'name="lesson_texts'));
});

it('shows the English text above the Arabic box only', function () {
    $stage = navbarGuideStage();
    $lesson = $stage->guide->lessons[0];
    GuideTextOverride::factory()->for($stage)->create(['lesson_key' => $lesson['key'], 'field' => 'intro', 'text' => 'The edited English intro.']);
    $html = $this->actingAs($this->admin)->get(route('admin.content.edit', $stage))->assertOk()->getContent();

    // Every reference opens an Arabic block, which the page shows only while Arabic is selected
    $html = Str::before($html, '<template id="lesson-step-template">');
    $texts = collect($stage->guide->lessons)->sum(fn (array $lesson): int => count(GuideLessonTexts::blocks($lesson)));
    expect(preg_match_all('/<div data-locale="ar">\s*<div id="[^"]+-reference" dir="ltr" lang="en"/', $html))->toBe($texts)
        ->and(preg_match_all('/data-reference>/', $html))->toBe($texts)
        ->and($html)->toMatch('/data-reference-of="text-'.$lesson['key'].'-lesson-intro-en">The edited English intro\.</')
        ->and($html)->toContain('[data-lang="en"] [data-locale="ar"]');
});

it('links each lesson to its place in the preview, in both languages', function () {
    $stage = navbarGuideStage();
    $html = $this->actingAs($this->admin)->get(route('admin.content.edit', $stage))->assertOk()->getContent();

    foreach ($stage->guide->lessons as $index => $lesson) {
        $panel = Str::before(Str::after($html, 'data-lesson-panel="'.$lesson['key'].'"'), '</section>');

        foreach (GuideLessonTexts::LOCALES as $locale) {
            expect($panel)->toContain('href="'.route('admin.content.preview', ['stage' => $stage, 'lang' => $locale]).'#lesson-'.($index + 1).'" target="_blank"');
        }
    }
});

it('previews the learner page with the saved texts, in the asked language, and stores nothing', function () {
    $stage = navbarGuideStage();
    GuideTextOverride::factory()->for($stage)->create(['lesson_key' => $stage->guide->lessons[1]['key'], 'field' => 'title', 'locale' => 'ar', 'text' => 'عنوان للمعاينة']);
    $counts = fn (): array => [Project::query()->count(), StageProgress::query()->count(), ActivityLog::query()->count()];
    $before = $counts();

    $this->actingAs($this->admin)->get(route('admin.content.preview', ['stage' => $stage, 'lang' => 'ar']))->assertOk()
        ->assertSee('<html lang="ar" dir="rtl">', false)
        ->assertSee('id="lesson-2"', false)
        ->assertSee('عنوان للمعاينة')
        ->assertSee(route('admin.content.edit', $stage), false)
        ->assertDontSee('/stage-progress/', false)
        ->assertDontSee('data-gate-form>', false);
    $this->get(route('admin.content.preview', ['stage' => $stage, 'lang' => 'en']))->assertOk()
        ->assertSee('<html lang="en" dir="ltr">', false)
        ->assertDontSee('عنوان للمعاينة');

    // The admin's own language did not change
    $this->get(route('admin.content.edit', $stage))->assertSee('<html lang="en"', false);
    expect($counts())->toBe($before);
});

it('previews every guide with lessons, and refuses a stage without them', function () {
    $this->actingAs($this->admin);

    foreach (Stage::query()->guides()->with('guide')->get() as $stage) {
        $this->get(route('admin.content.preview', ['stage' => $stage, 'lang' => 'en']))->assertStatus($stage->guide?->hasLessons() ? 200 : 404);
    }

    $this->get(route('admin.content.preview', Stage::query()->builds()->firstOrFail()))->assertNotFound();
});

it('does not let a learner see or save lesson texts', function () {
    $stage = navbarGuideStage();
    $learner = User::factory()->create();

    $this->actingAs($learner)->get(route('admin.content.edit', $stage))->assertForbidden();
    $this->actingAs($learner)->get(route('admin.content.preview', $stage))->assertForbidden();
    $this->actingAs($learner)->put(route('admin.content.guide.update', $stage), lessonTextsForm($stage, [[$stage->guide->lessons[0]['key'], 'lesson', 'title', 'en', 'Hacked']]))->assertForbidden();

    expect(GuideTextOverride::query()->count())->toBe(0);
});
