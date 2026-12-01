<?php

use App\Models\Project;
use App\Models\Stage;
use App\Models\StageGuide;
use App\Models\Template;
use App\Models\User;
use App\Services\ProjectGeneratorService;
use App\Services\ProjectProgressService;
use App\Support\GuideTags;
use App\Support\GuideText;
use Database\Seeders\StageBuildSeeder;
use Database\Seeders\StageGuideSeeder;
use Database\Seeders\StageSeeder;
use Database\Seeders\TemplateSeeder;
use Illuminate\Support\Arr;

beforeEach(function () {
    $this->withoutVite();
    $this->seed([TemplateSeeder::class, StageSeeder::class, StageGuideSeeder::class, StageBuildSeeder::class]);

    $this->learner = User::factory()->create(['email_verified_at' => now()]);
    $this->learner->forceFill(['role' => 'learner', 'status' => 'active'])->save();

    $this->project = app(ProjectGeneratorService::class)
        ->generate($this->learner, Template::where('slug', 'portfolio')->firstOrFail(), 'My Site');
});

function introGuide(): StageGuide
{
    return Stage::where('slug', 'intro-web-dev-guide')->firstOrFail()->guide;
}

function lessonsPage(Project $project, User $user, string $locale = 'en'): string
{
    return test()->actingAs($user)
        ->withSession(['locale' => $locale])
        ->get(route('stage-guide.show', [$project, Stage::where('slug', 'intro-web-dev-guide')->first()]))
        ->assertSuccessful()
        ->getContent();
}

/**
 * @return array<int, string> lesson number => that lesson's HTML
 */
function lessonSections(string $html): array
{
    preg_match_all('/<section id="lesson-(\d+)".*?<\/section>/s', $html, $matches, PREG_SET_ORDER);

    return collect($matches)->mapWithKeys(fn (array $match) => [(int) $match[1] => $match[0]])->all();
}

// ───────────────────────── Data ─────────────────────────

it('stores the stage 0 lessons with every field', function () {
    $guide = introGuide();

    expect($guide->hasLessons())->toBeTrue()
        ->and($guide->lessons)->toHaveCount(7);

    foreach ($guide->lessons as $lesson) {
        expect($lesson)->toHaveKeys([
            'title_en', 'title_ar', 'intro_en', 'intro_ar', 'tags', 'language', 'code',
            'preview', 'compare', 'preview_html', 'explain_en', 'explain_ar', 'logic_en', 'logic_ar', 'try_en', 'try_ar',
        ])->and($lesson['language'])->toBeIn(['html', 'css', 'javascript'])
            ->and($lesson['explain_ar'])->toHaveCount(count($lesson['explain_en']));
    }
});

it('only uses tag keys that exist in GuideTags', function () {
    $usedTags = StageGuide::whereNotNull('lessons')->get()
        ->flatMap(fn (StageGuide $guide) => collect($guide->lessons)->pluck('tags')->flatten())
        ->unique();

    expect($usedTags)->not->toBeEmpty()
        ->and($usedTags->diff(array_keys(GuideTags::all()))->values()->all())->toBe([]);
});

it('stores arabic text in logical character order', function () {
    // "هيكل صفحة الويب" typed letter by letter, first letter first.
    $expected = "\u{0647}\u{064A}\u{0643}\u{0644} \u{0635}\u{0641}\u{062D}\u{0629} \u{0627}\u{0644}\u{0648}\u{064A}\u{0628}";

    expect(introGuide()->lessons[0]['title_ar'])->toBe($expected)
        ->and(mb_substr($expected, 0, 1))->toBe('ه');

    expect(lessonsPage($this->project, $this->learner, 'ar'))->toContain($expected);
});

it('keeps the other guides without lessons', function () {
    expect(StageGuide::whereNull('lessons')->count())->toBe(11);
});

// ───────────────────────── Page ─────────────────────────

it('renders the stage 0 lessons with no raw translation keys', function (string $locale) {
    $html = lessonsPage($this->project, $this->learner, $locale);

    expect($html)
        ->not->toContain('stages.')
        ->not->toContain('catalog.')
        ->not->toContain('GuideTags')
        ->toContain(e(__('stages.guide_page.whole_site', [], $locale)))
        ->toContain(__('stages.guide_page.gate_title', [], $locale))
        ->toContain(__('stages.line_by_line', [], $locale))
        ->toContain(__('stages.how_it_works', [], $locale))
        ->toContain(__('stages.challenge', [], $locale))
        ->toContain(e(__('stages.lesson_number', ['number' => 7], $locale)));

    expect(lessonSections($html))->toHaveCount(7);
})->with(['en', 'ar']);

it('shows each lesson in the required order', function () {
    $lesson = lessonSections(lessonsPage($this->project, $this->learner))[6];

    $positions = collect(['id="lesson-6-title"', 'data-tag-card=', '<pre dir="ltr"', __('stages.result'), __('stages.line_by_line'), __('stages.how_it_works'), __('stages.challenge')])
        ->map(fn (string $needle) => strpos($lesson, $needle));

    expect($positions->contains(false))->toBeFalse()
        ->and($positions->all())->toBe($positions->sort()->values()->all());
});

it('renders tag cards with a sandboxed sample or a not shown note', function () {
    $html = lessonsPage($this->project, $this->learner);
    $lessonOne = lessonSections($html)[1];

    // doctype has no sample, body has one
    expect($lessonOne)
        ->toContain('data-tag-card="doctype"')
        ->toContain(__('stages.not_shown'))
        ->toContain('data-tag-card="body"')
        ->toContain('loading="lazy"')
        ->toContain('&lt;p&gt;I am inside the body, so you can see me.&lt;/p&gt;');
});

it('sandboxes every iframe and never allows same origin', function () {
    $html = lessonsPage($this->project, $this->learner);

    preg_match_all('/<iframe\b[^>]*>/s', $html, $iframes);

    expect($iframes[0])->not->toBeEmpty();

    foreach ($iframes[0] as $iframe) {
        expect($iframe)->toContain('sandbox=')
            ->not->toContain('allow-same-origin');
    }
});

it('shows before and after for compare lessons, one result otherwise, none without preview', function () {
    $sections = lessonSections(lessonsPage($this->project, $this->learner));
    $lessons = introGuide()->lessons;

    foreach ($sections as $number => $section) {
        $lesson = $lessons[$number - 1];
        $expected = ! $lesson['preview'] ? 0 : ($lesson['compare'] ? 2 : 1);

        expect(substr_count($section, 'data-preview="data-preview"'))->toBe($expected, "lesson {$number}")
            ->and(substr_count($section, 'data-part="code"'))->toBe(1, "lesson {$number}");
    }

    expect($sections[5])->toContain(__('stages.before'))->toContain(__('stages.after'))
        ->and($sections[7])->not->toContain('data-result')->not->toContain('data-try');
});

it('lets the javascript lesson run scripts inside its result', function () {
    $section = lessonSections(lessonsPage($this->project, $this->learner))[6];

    expect($section)
        ->toContain('sandbox="allow-scripts"')
        ->toContain('addEventListener(&#039;click&#039;');
});

it('has an always-open try it yourself editor with run and reset for previewed lessons', function () {
    $section = lessonSections(lessonsPage($this->project, $this->learner))[2];

    expect($section)
        // no button to reach the editor: it is open inside the challenge
        ->not->toContain('data-try aria-expanded')
        ->toContain('data-challenge')
        ->toContain('id="lesson-2-editor" class="mt-5 border-t border-[#ECE4DC] bg-white p-4 sm:p-5" data-editor>')
        ->toContain('<textarea id="lesson-2-code" dir="ltr"')
        ->toContain('data-run')
        ->toContain('data-reset')
        // live result right under the editor + a status line for Run
        ->toContain('sandbox="allow-scripts" data-live="data-live"')
        ->toContain('data-message="'.__('stages.result_updated').'"')
        ->toContain('data-unchanged="'.__('stages.change_first').'"')
        ->toContain(__('stages.try_it_yourself'));
});

it('keeps code blocks, the editor and line by line chips left to right in arabic', function () {
    $section = lessonSections(lessonsPage($this->project, $this->learner, 'ar'))[2];

    expect($section)
        ->toContain('<pre dir="ltr" class="overflow-x-auto p-4 text-left')
        ->toContain('<textarea id="lesson-2-code" dir="ltr"')
        ->toContain('<code dir="ltr" class="self-start justify-self-start break-all rounded-md bg-[#2A1630] px-2 py-1 text-left')
        // "</h1>" inside the arabic sentence is wrapped so it is not flipped
        ->toContain('<code dir="ltr" class="'.GuideText::CODE_CLASS.'">&lt;/h1&gt;</code>');
});

it('ends with a requirement checklist, resources and the complete form', function () {
    $html = lessonsPage($this->project, $this->learner);
    $progress = $this->project->stageProgress()->where('stage_id', introGuide()->stage_id)->first();

    expect($html)
        ->toContain('id="workspace"')
        ->toContain('In the CSS tab, give the h1 a color.')
        ->toContain(__('stages.learning_resources'))
        ->toContain('action="'.route('stage-progress.complete', $progress).'"')
        ->and(strrpos($html, 'id="lesson-7"'))->toBeLessThan(strpos($html, 'id="workspace"'));
});

it('renders a guide without lessons in the concepts and examples layout', function () {
    $service = app(ProjectProgressService::class);

    foreach ($service->orderedSteps($this->project)->take(2) as $step) {
        finishStep($step);
    }

    $html = $this->actingAs($this->learner)
        ->get(route('stage-guide.show', [$this->project, Stage::where('slug', 'navbar-guide')->where('template_id', $this->project->template_id)->first()]))
        ->assertSuccessful()
        ->assertSee(__('stages.concepts'))
        ->assertSee(__('stages.examples'))
        ->assertSee(__('stages.guide_page.gate_open'))
        ->getContent();

    expect(lessonSections($html))->toBe([])
        ->and($html)->not->toContain('<iframe');
});

it('has every lesson translation key in both locales', function () {
    $keys = ['what_it_does', 'use_it', 'not_shown', 'result', 'before', 'after', 'line_by_line', 'how_it_works',
        'challenge', 'try_it_yourself', 'run', 'reset', 'copy', 'copied', 'lesson_number', 'challenge_todo', 'challenge_done', 'change_first'];

    foreach (['en', 'ar'] as $locale) {
        foreach ($keys as $key) {
            expect(trans("stages.{$key}", [], $locale))->not->toBe("stages.{$key}", "{$locale}: stages.{$key} is missing");
        }
    }

    expect(array_keys(Arr::dot(trans('stages', [], 'ar'))))
        ->toEqualCanonicalizing(array_keys(Arr::dot(trans('stages', [], 'en'))));
});

it('lists a youtube video first in the resources of every guide', function () {
    Stage::guides()->with('resources')->get()->each(function (Stage $stage) {
        $first = $stage->resources->first();

        expect($first->type)->toBe('video', "{$stage->slug} has no video first")
            ->and($first->url)->toMatch('#^https://www\.youtube\.com/watch\?v=[A-Za-z0-9_-]{11}$#')
            ->and($first->title_ar)->toEndWith('(بالإنجليزية)');
    });
});

it('shows the video with a play icon and its type label', function () {
    $html = lessonsPage($this->project, $this->learner);

    expect($html)
        ->toContain('href="https://www.youtube.com/watch?v=UB1O30fR-EE" target="_blank" rel="noopener noreferrer"')
        ->toContain('Traversy Media: HTML crash course for absolute beginners')
        ->toContain(__('stages.guide_page.resource_types.video'));
});

it('keeps lists out of stage 0, they belong to the navigation bar stage', function () {
    $tags = collect(introGuide()->lessons)->pluck('tags')->flatten();
    $titles = collect(introGuide()->lessons)->pluck('title_en');

    expect($tags)->not->toContain('ul')->not->toContain('li')
        ->and($titles)->not->toContain('Lists');
});

it('colours the code blocks and the try it yourself editors', function () {
    $html = lessonsPage($this->project, $this->learner);
    $section = lessonSections($html)[2];

    expect($html)->toContain('<script type="module" src="'.asset('js/guide/code-colors.js').'"></script>')
        ->toContain('<link rel="stylesheet" href="'.asset('css/code-theme.css').'">')
        ->and($section)->toContain('<code class="code-font" data-highlight="html">')
        ->toContain('class="code-editor flex-1 overflow-hidden rounded-xl bg-[#2A1630]" dir="ltr" data-code-editor')
        ->toContain('<pre class="p-4 text-left text-[#F3ECE4]" aria-hidden="true"><code data-code-colours></code></pre>');

    expect(file_get_contents(public_path('js/guide/code-colors.js')))->toContain("from '../editor/highlight.js'");
});
