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
use Dom\HTMLDocument;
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
        ->and($guide->lessons)->toHaveCount(8); // 7 lessons and the optional language of the site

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

it('teaches every seeded guide as lessons', function () {
    expect(StageGuide::whereNull('lessons')->count())->toBe(0);
});

it('teaches the portfolio navbar guide as four short lessons in both languages', function () {
    $guide = Stage::query()
        ->where('template_id', Template::where('slug', 'portfolio')->value('id'))
        ->where('slug', 'navbar-guide')
        ->firstOrFail()
        ->guide;

    expect($guide->hasLessons())->toBeTrue()
        ->and($guide->lessons)->toHaveCount(4)
        ->and($guide->examples)->toBeNull()
        ->and(collect($guide->lessons)->pluck('language')->all())->toBe(['html', 'css', 'css', 'css']);

    // Everything the Navbar workspace checks is taught, including the list's own space the later previews remove
    $code = collect($guide->lessons)->pluck('code')->implode("\n");

    foreach (['<nav>', 'class="logo"', '<ul>', '<li>', 'href="#about"', 'href="#projects"', 'href="#contact"', 'display: flex;', 'list-style: none;', 'margin: 0;', 'padding: 0;', 'background:', 'padding: 16px 32px;', 'a:hover'] as $taught) {
        expect($code)->toContain($taught);
    }

    foreach ($guide->lessons as $lesson) {
        foreach (['title', 'intro', 'logic', 'try'] as $field) {
            expect($lesson["{$field}_en"])->not->toBeEmpty()
                ->and($lesson["{$field}_ar"])->not->toBeEmpty();
        }

        expect($lesson['explain_ar'])->toHaveCount(count($lesson['explain_en']));

        // A css lesson styles its own navbar: the code is not already in the "Before" page.
        if ($lesson['language'] === 'css') {
            expect($lesson['preview_html'])->toContain('<nav>')
                ->and($guide->lessonDocument($lesson, withStyle: false))->not->toContain($lesson['code']);
        }
    }
});

it('explains every line of every guide lesson step by step, with the part it makes outlined', function () {
    $guides = StageGuide::with('stage')->get()->filter->hasLessons();

    expect($guides)->toHaveCount(12);

    foreach ($guides as $guide) {
        foreach ($guide->lessons as $number => $lesson) {
            $number = $guide->stage->slug.' lesson '.($number + 1);
            expect($lesson['steps'] ?? [])->not->toBeEmpty($number);

            $lineCount = count(preg_split('/\R/u', $lesson['code']));
            $taught = collect($lesson['steps'])->pluck('lines')->flatten();

            // every line once (blank lines and closing braces included), none out of range
            expect($taught->sort()->values()->all())->toBe(range(1, $lineCount), "lesson {$number}");

            $steps = $guide->lessonSteps($lesson);

            expect(end($steps)['code'])->toBe($lesson['code'], "lesson {$number}");

            foreach ($lesson['steps'] as $index => $step) {
                expect($step['text_en'])->not->toBeEmpty()
                    ->and($step['text_ar'])->not->toBeEmpty()
                    ->and($steps[$index]['new_lines'])->not->toBeEmpty();

                if ($step['mark'] !== null) {
                    $page = HTMLDocument::createFromString($steps[$index]['document'], LIBXML_NOERROR);

                    expect($page->querySelectorAll($step['mark'])->length)->toBeGreaterThan(0, "lesson {$number} step {$index}: {$step['mark']}")
                        ->and($steps[$index]['document'])->toContain($step['mark'].'{outline:');
                }
            }
        }
    }
});

it('builds each step from the lesson lines so far and marks only the new ones', function () {
    $guide = new StageGuide;
    $lesson = ['language' => 'html', 'code' => "<ul>\n  <li>One</li>\n  <li>Two</li>\n</ul>", 'steps' => [
        ['lines' => [1, 4], 'mark' => 'ul', 'text_en' => 'A list.', 'text_ar' => 'قائمة.'],
        ['lines' => [2], 'mark' => null, 'text_en' => 'One item.', 'text_ar' => 'عنصر.'],
        ['lines' => [3], 'mark' => null, 'text_en' => 'Another.', 'text_ar' => 'آخر.'],
    ]];

    $steps = $guide->lessonSteps($lesson);

    expect($steps[0]['code'])->toBe("<ul>\n</ul>")
        ->and($steps[0]['new'])->toBe([[1, 2]])
        ->and($steps[0]['document'])->toContain('ul{outline:')
        ->and($steps[1]['code'])->toBe("<ul>\n  <li>One</li>\n</ul>")
        ->and($steps[1]['new'])->toBe([[2, 1]])
        ->and($steps[1]['new_lines'])->toBe(['<li>One</li>'])
        ->and($steps[1]['document'])->not->toContain('{outline:')
        ->and($steps[2]['code'])->toBe($lesson['code']);
});

it('teaches the portfolio hero guide as four short lessons in both languages', function () {
    $guide = Stage::query()
        ->where('template_id', Template::where('slug', 'portfolio')->value('id'))
        ->where('slug', 'hero-guide')
        ->firstOrFail()
        ->guide;

    expect($guide->hasLessons())->toBeTrue()
        ->and($guide->lessons)->toHaveCount(4)
        ->and(collect($guide->lessons)->pluck('language')->all())->toBe(['html', 'css', 'css', 'css']);

    foreach ($guide->lessons as $lesson) {
        foreach (['title', 'intro', 'logic', 'try'] as $field) {
            expect($lesson["{$field}_en"])->not->toBeEmpty()
                ->and($lesson["{$field}_ar"])->not->toBeEmpty();
        }

        expect($lesson['explain_ar'])->toHaveCount(count($lesson['explain_en']))
            ->and(array_diff($lesson['tags'], array_keys(GuideTags::all())))->toBe([]);

        if ($lesson['language'] === 'css') {
            expect($lesson['preview_html'])->toContain('class="hero"')
                ->and($guide->lessonDocument($lesson, withStyle: false))->not->toContain($lesson['code']);
        }
    }
});

it('teaches every landing page guide as short lessons in both languages', function (string $part, array $languages, string $marker) {
    $guide = Stage::query()
        ->where('template_id', Template::where('slug', 'landing-page')->value('id'))
        ->where('slug', "{$part}-guide")
        ->firstOrFail()
        ->guide;

    expect($guide->hasLessons())->toBeTrue()
        ->and($guide->examples)->toBeNull()
        ->and(collect($guide->lessons)->pluck('language')->all())->toBe($languages)
        ->and($guide->concepts_ar)->toHaveCount(count($guide->concepts_en))
        ->and($guide->requirements_ar)->toHaveCount(count($guide->requirements_en));

    foreach ($guide->lessons as $lesson) {
        foreach (['title', 'intro', 'logic', 'try'] as $field) {
            expect($lesson["{$field}_en"])->not->toBeEmpty()
                ->and($lesson["{$field}_ar"])->not->toBeEmpty();
        }

        expect($lesson['explain_ar'])->toHaveCount(count($lesson['explain_en']))
            ->and(array_diff($lesson['tags'], array_keys(GuideTags::all())))->toBe([]);

        // css and javascript lessons work on their own part; a css "Before" page does not have the code yet
        if ($lesson['language'] !== 'html') {
            expect($lesson['preview_html'])->toContain($marker);
        }

        if ($lesson['language'] === 'css') {
            expect($guide->lessonDocument($lesson, withStyle: false))->not->toContain($lesson['code']);
        }
    }
})->with([
    'header' => ['header', ['html', 'css', 'css', 'css'], 'class="site-header"'],
    // the last css lesson of hero, features and cta is the optional picture lesson
    'hero' => ['hero', ['html', 'css', 'css', 'css'], 'class="hero"'],
    'features' => ['features', ['html', 'css', 'css', 'css', 'css'], 'class="features"'],
    'cta' => ['cta', ['html', 'css', 'css', 'css'], 'class="cta"'],
    'footer' => ['footer', ['html', 'css', 'javascript'], 'id="year"'],
]);

it('teaches the remaining portfolio guides as short lessons in both languages', function (string $part, array $languages, string $marker) {
    $guide = Stage::query()
        ->where('template_id', Template::where('slug', 'portfolio')->value('id'))
        ->where('slug', "{$part}-guide")
        ->firstOrFail()
        ->guide;

    expect($guide->hasLessons())->toBeTrue()
        ->and($guide->examples)->toBeNull()
        ->and(collect($guide->lessons)->pluck('language')->all())->toBe($languages)
        ->and($guide->concepts_ar)->toHaveCount(count($guide->concepts_en))
        ->and($guide->requirements_ar)->toHaveCount(count($guide->requirements_en));

    foreach ($guide->lessons as $lesson) {
        foreach (['title', 'intro', 'logic', 'try'] as $field) {
            expect($lesson["{$field}_en"])->not->toBeEmpty()
                ->and($lesson["{$field}_ar"])->not->toBeEmpty();
        }

        expect($lesson['explain_ar'])->toHaveCount(count($lesson['explain_en']))
            ->and(array_diff($lesson['tags'], array_keys(GuideTags::all())))->toBe([]);

        if ($lesson['language'] !== 'html') {
            expect($lesson['preview_html'])->toContain($marker);
        }

        if ($lesson['language'] === 'css') {
            expect($guide->lessonDocument($lesson, withStyle: false))->not->toContain($lesson['code']);
        }
    }
})->with([
    // about and projects end with the picture lesson (optional in about)
    'about' => ['about', ['html', 'css', 'css', 'css'], 'class="skills"'],
    'projects' => ['projects', ['html', 'css', 'css', 'css'], 'class="grid"'],
    'contact' => ['contact', ['html', 'css', 'css'], '<form>'],
    'footer' => ['footer', ['html', 'css', 'javascript'], 'id="year"'],
]);

it('shows the remaining portfolio guides in the guide player', function (string $locale) {
    foreach (['about' => 4, 'projects' => 4, 'contact' => 3, 'footer' => 3] as $part => $count) {
        $step = $this->project->stageProgress()->whereHas('stage', fn ($query) => $query->where('slug', "{$part}-guide"))->firstOrFail();
        $step->update(['status' => 'in_progress']);

        $html = $this->actingAs($this->learner)
            ->withSession(['locale' => $locale])
            ->get(route('stage-guide.show', [$this->project, $step->stage]))
            ->assertSuccessful()
            ->getContent();

        expect(lessonSections($html))->toHaveCount($count)
            ->and(substr_count($html, 'data-part="practice"'))->toBe($count)
            ->and($html)->not->toContain('stages.');
    }
})->with(['en', 'ar']);

it('shows every landing page guide in the guide player', function (string $locale) {
    $project = app(ProjectGeneratorService::class)
        ->generate($this->learner, Template::where('slug', 'landing-page')->firstOrFail(), 'My Landing');

    foreach (['header' => 4, 'hero' => 4, 'features' => 5, 'cta' => 4, 'footer' => 3] as $part => $count) {
        $step = $project->stageProgress()->whereHas('stage', fn ($query) => $query->where('slug', "{$part}-guide"))->firstOrFail();
        $step->update(['status' => 'in_progress']);

        $html = $this->actingAs($this->learner)
            ->withSession(['locale' => $locale])
            ->get(route('stage-guide.show', [$project, $step->stage]))
            ->assertSuccessful()
            ->getContent();

        expect(lessonSections($html))->toHaveCount($count)
            ->and(substr_count($html, 'data-part="practice"'))->toBe($count)
            ->and($html)->not->toContain('stages.');
    }
})->with(['en', 'ar']);

it('shows a drawn mouse pointer over the menu links in the navbar hover lesson only', function () {
    $guide = Stage::query()
        ->where('template_id', Template::where('slug', 'portfolio')->value('id'))
        ->where('slug', 'navbar-guide')
        ->firstOrFail()
        ->guide;

    [$hover] = array_values(array_filter($guide->lessons, fn (array $lesson): bool => str_contains($lesson['code'], ':hover')));
    $pointer = json_encode('nav ul a');

    expect($hover['pointer'])->toBe('nav ul a')
        // the learn result, every step result and the practice editor's template all carry the pointer
        ->and($guide->lessonDocument($hover))->toContain("var selector = {$pointer};")->toContain('[data-pointer-on]')
        ->and(collect($guide->lessonSteps($hover))->every(fn (array $step): bool => str_contains($step['document'], 'data-pointer-on')))->toBeTrue()
        ->and($guide->previewTemplate($hover))->toContain('data-pointer-on')
        // it sits inside the page, before </body>
        ->and(strpos($guide->lessonDocument($hover), 'data-pointer-on'))->toBeLessThan(strrpos($guide->lessonDocument($hover), '</body>'))
        // no pointer on the "Before" view or on the other lessons
        ->and($guide->lessonDocument($hover, withStyle: false))->not->toContain('data-pointer-on');

    foreach ($guide->lessons as $lesson) {
        if ($lesson !== $hover) {
            expect($guide->lessonDocument($lesson))->not->toContain('data-pointer-on');
        }
    }
});

it('encodes the pointer selector so it can never close the script', function () {
    $script = StageGuide::pointerScript('a</script><script>alert(1)</script>');

    expect(substr_count($script, '</script>'))->toBe(1)
        ->and($script)->toContain('</script>');
});

it('explains the logo spot, the # in the links, where the menu goes and what the class is for', function () {
    $guide = Stage::query()
        ->where('template_id', Template::where('slug', 'portfolio')->value('id'))
        ->where('slug', 'navbar-guide')
        ->firstOrFail()
        ->guide;
    $steps = collect($guide->lessons[0]['steps']);
    $text = fn (string $field) => $steps->pluck($field)->implode("\n");

    expect($text('text_en'))
        ->toContain('It goes at the very top of the page, where visitors look for the menu first.')
        ->toContain('This is the logo spot: the first thing in the bar')
        ->toContain('later you can put a small logo picture here instead')
        ->toContain('class="logo" is its name tag: CSS uses it to style your logo')
        ->toContain('the # means "on this same page": the link jumps to the part with id="about"')
        ->toContain('Keep the links in the same order as the sections on your page')
        // every explanation exists in Arabic as well
        ->and($text('text_ar'))->toContain('مكان الشعار')->toContain('علامة # تعني');

    $landing = Stage::query()
        ->where('template_id', Template::where('slug', 'landing-page')->value('id'))
        ->where('slug', 'header-guide')
        ->firstOrFail()
        ->guide;
    $landingText = collect($landing->lessons[0]['steps'])->pluck('text_en')->implode("\n");

    expect($landingText)->toContain('The logo spot: the product name')
        ->toContain('a # alone means "the top of this page"')
        ->toContain('href="#features" means "on this page');
});

it('shows a lesson without steps with its code first', function () {
    $guide = introGuide();
    $lesson = collect($guide->lessons)->first(fn (array $lesson): bool => ($lesson['steps'] ?? []) === []);

    if ($lesson === null) {
        $lesson = [...$guide->lessons[0], 'steps' => []];
    }

    $html = view('components.guide.lesson-learn', [
        'afterSteps' => false, 'lesson' => $lesson, 'guide' => $guide, 'id' => 'lesson-9', 'title' => 'A title',
        'text' => fn (string $field) => StageGuide::lessonText($lesson, $field), 'hasPreview' => true, 'isCompare' => false,
        'document' => $guide->lessonDocument($lesson), 'explain' => [], 'lessonOf' => 'Lesson 9', 'eyebrow' => 'Lesson 9 · A title',
        'heading' => '',
    ])->render();

    expect($html)->toContain('data-part="learn" data-part-title="'.__('stages.parts.learn').'"')
        ->toContain('<h2 id="lesson-9-title"')
        ->not->toContain(__('stages.parts.full_code'));
});

it('shows the navbar lessons in the guide player', function (string $locale) {
    foreach (app(ProjectProgressService::class)->orderedSteps($this->project)->take(2) as $step) {
        finishStep($step);
    }

    $stage = Stage::query()
        ->where('template_id', $this->project->template_id)
        ->where('slug', 'navbar-guide')
        ->firstOrFail();

    $html = $this->actingAs($this->learner)
        ->withSession(['locale' => $locale])
        ->get(route('stage-guide.show', [$this->project, $stage]))
        ->assertSuccessful()
        ->getContent();

    expect(lessonSections($html))->toHaveCount(4)
        ->and($html)->toContain(e(__('stages.lesson_of', ['current' => 4, 'total' => 4], $locale)))
        ->and(substr_count($html, 'data-part="learn"'))->toBe(4)
        ->and(substr_count($html, 'data-part="practice"'))->toBe(4)
        // 5 + 7 + 4 + 2 step screens, each showing its own result
        ->and(substr_count($html, 'data-part="step"'))->toBe(18)
        ->and(substr_count($html, 'data-step-result="'))->toBe(18)
        ->and($html)->toContain(e(__('stages.step_of', ['current' => 7, 'total' => 7], $locale)))
        ->and($html)->toContain('data-code-highlight')
        // the notes live in the steps now, not twice under the code
        ->and($html)->not->toContain('data-notes')
        ->and($html)->not->toContain('stages.');
})->with(['en', 'ar']);

// ───────────────────────── Page ─────────────────────────

it('renders the stage 0 lessons with no raw translation keys', function (string $locale) {
    $html = lessonsPage($this->project, $this->learner, $locale);

    expect($html)
        ->not->toContain('stages.')
        ->not->toContain('catalog.')
        ->not->toContain('GuideTags')
        ->toContain(__('stages.guide_page.gate_title', [], $locale))
        ->toContain(__('stages.parts.learn', [], $locale))
        ->toContain(__('stages.how_it_works', [], $locale))
        ->toContain(__('stages.challenge', [], $locale))
        ->toContain(e(__('stages.lesson_number', ['number' => 7], $locale)));

    expect(lessonSections($html))->toHaveCount(8);
})->with(['en', 'ar']);

it('shows each lesson in the required order: steps, the full code, then your turn', function () {
    $lesson = lessonSections(lessonsPage($this->project, $this->learner))[6];

    $positions = collect(['data-part="step"', 'id="lesson-6-title"', 'data-part="learn"', __('stages.parts.full_code'), 'data-result', __('stages.challenge'), __('stages.how_it_works')])
        ->map(fn (string $needle) => strpos($lesson, $needle));

    expect($positions->contains(false))->toBeFalse()
        ->and($positions->all())->toBe($positions->sort()->values()->all());
});

it('keeps the lesson tags as data without showing tag cards', function () {
    expect(introGuide()->lessons[0]['tags'])->toContain('doctype')
        ->and(lessonsPage($this->project, $this->learner))->not->toContain('data-tag-card');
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
            ->and(substr_count($section, 'data-part="learn"'))->toBe(1, "lesson {$number}");
    }

    expect($sections[5])->toContain(__('stages.before'))->toContain(__('stages.after'));
});

it('lets the javascript lesson run scripts inside its result', function () {
    $section = lessonSections(lessonsPage($this->project, $this->learner))[6];

    expect($section)
        ->toContain('sandbox="allow-scripts"')
        ->toContain('addEventListener(&#039;click&#039;');
});

it('has an always-open try it yourself editor with run, reset and a friendly message for previewed lessons', function () {
    $section = lessonSections(lessonsPage($this->project, $this->learner))[2];

    expect($section)
        // no button to reach the editor: it is open inside the challenge
        ->not->toContain('data-try aria-expanded')
        ->toContain('data-challenge')
        ->toContain('id="lesson-2-editor" class="mt-3 grid grid-cols-[minmax(0,1fr)] gap-4 min-[900px]:grid-cols-2 min-[900px]:grid-rows-[auto_auto_auto] min-[900px]:gap-y-0" data-editor')
        ->toContain('data-language="html"')
        ->toContain('data-preview-base="'.e('<meta charset="utf-8">'.StageGuide::PREVIEW_BASE_STYLE).'"')
        ->toContain('<textarea id="lesson-2-code" dir="ltr"')
        ->toContain('data-run')
        ->toContain('data-reset')
        // live result right under the editor + a status line for Run
        ->toContain('sandbox="allow-scripts" data-live="data-live"')
        ->toContain('data-message="'.e(__('stages.focus.try_success')).'"')
        ->toContain('data-unchanged="'.__('stages.change_first').'"')
        ->toContain(__('stages.try_it_yourself'));
});

it('puts only the lesson code in each try it yourself editor, never the preview lines', function () {
    $sections = lessonSections(lessonsPage($this->project, $this->learner));

    foreach (introGuide()->lessons as $index => $lesson) {
        $number = $index + 1;

        if (! preg_match('/<textarea id="lesson-'.$number.'-code"[^>]*>(.*?)<\/textarea>/s', $sections[$number], $editor)) {
            continue; // no challenge editor in this lesson
        }

        expect(html_entity_decode($editor[1], ENT_QUOTES))->toBe(StageGuide::editorCode($lesson), "lesson {$number}")
            ->and($editor[1])->not->toContain('&lt;meta charset')
            ->not->toContain('font-family:system-ui');
    }

    // the css lesson's editor is coloured as css and gets a preview template for its result
    expect($sections[5])->toContain('data-try-code data-language="css"')
        ->toContain('data-preview-template=')
        ->toContain('data-preview-code="'.StageGuide::PREVIEW_CODE.'"');
});

it('writes no raw closing tags inside the page script, so nothing can split it', function () {
    $html = lessonsPage($this->project, $this->learner);
    $start = strpos($html, 'function previewOf');
    $script = substr($html, $start, strpos($html, '</script>', $start) - $start);

    // a literal </head> in the script is where dev tools (and some proxies) insert markup
    expect($start)->not->toBeFalse()
        ->and($script)->not->toContain('</head>')
        ->not->toContain('</body>')
        ->not->toContain('</html>');
});

it('keeps code blocks, the editor and the code in the step notes left to right in arabic', function () {
    $section = lessonSections(lessonsPage($this->project, $this->learner, 'ar'))[2];

    expect($section)
        ->toContain('<pre dir="ltr" class="min-h-0 flex-1 overflow-auto p-4 text-left')
        ->toContain('<textarea id="lesson-2-code" dir="ltr"')
        // the new line(s) of a step sit in a left-to-right row of code chips
        ->toContain('<div class="flex flex-wrap gap-1.5" dir="ltr">')
        // "</h1>" inside the arabic sentence is wrapped so it is not flipped
        ->toContain('<code dir="ltr" style="unicode-bidi: isolate" class="'.GuideText::CODE_CLASS.'">&lt;/h1&gt;</code>');
});

it('ends with the short build checklist, resources and the complete form', function () {
    $html = lessonsPage($this->project, $this->learner);
    $progress = $this->project->stageProgress()->where('stage_id', introGuide()->stage_id)->first();

    expect($html)
        ->toContain('id="workspace"')
        ->toContain((string) GuideText::format(__('stages.checklist.intro-web-dev')[1]))
        ->toContain(__('stages.focus.more_resources'))
        ->toContain('action="'.route('stage-progress.complete', $progress).'"')
        ->and(strrpos($html, 'id="lesson-8"'))->toBeLessThan(strpos($html, 'id="workspace"'));
});

it('renders a guide without lessons in the concepts and examples layout', function () {
    $service = app(ProjectProgressService::class);

    $steps = $service->orderedSteps($this->project)->values();

    foreach ($steps->take(2) as $step) {
        finishStep($step);
    }

    // The navbar and hero builds have no workspace yet, so they are marked done by hand to reach the about guide.
    foreach ($steps->slice(2, 4) as $step) {
        $step->fresh()->update(['status' => 'completed', 'completed_at' => now()]);
    }
    $steps[6]->fresh()->update(['status' => 'in_progress']);

    $aboutStage = Stage::where('slug', 'about-guide')->where('template_id', $this->project->template_id)->first();
    makeClassicGuide($aboutStage);

    $html = $this->actingAs($this->learner)
        ->get(route('stage-guide.show', [$this->project, $aboutStage]))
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

it('colours the code blocks and the try it yourself editor, which stays one real textarea', function () {
    $html = lessonsPage($this->project, $this->learner);
    $section = lessonSections($html)[2];

    expect($html)->toContain('<script type="module" src="'.asset('js/guide/code-colors.js').'"></script>')
        ->toContain('<link rel="stylesheet" href="'.asset('css/code-theme.css').'?v='.filemtime(public_path('css/code-theme.css')).'">')
        ->and($section)->toContain('<code class="code-font" data-highlight="html">')
        // the learner types in one textarea; the colours are drawn under it by JavaScript
        ->toContain('<textarea id="lesson-2-code" dir="ltr"')
        ->toContain('class="code-font code-input block')
        ->toContain('data-language="html"');

    $guideScript = file_get_contents(public_path('js/guide/code-colors.js'));
    $layer = file_get_contents(public_path('js/editor/colored-textarea.js'));

    expect($guideScript)->toContain("from '../editor/highlight.js'")
        ->toContain("from '../editor/colored-textarea.js'")
        ->toContain('colorTextarea(textarea')
        // Tab's two spaces recolour the code too
        ->toContain("textarea.dispatchEvent(new Event('input'))");

    // The layer copies the textarea's own font and box, wraps at its text width and follows its scroll,
    // so the cursor and the selection stay on the letters (an earlier layer drifted: it had another font)
    expect($layer)->toContain("'fontFamily'")
        ->toContain("'lineHeight'")
        ->toContain("'letterSpacing'")
        ->toContain("'paddingLeft'")
        ->toContain("'whiteSpace'")
        ->toContain('textarea.clientWidth')
        ->toContain('textarea.scrollTop')
        ->toContain("setAttribute('aria-hidden', 'true')");
});

it('never hides the caret of a coloured editor', function () {
    $layer = file_get_contents(public_path('js/editor/colored-textarea.js'));
    $css = file_get_contents(public_path('css/code-theme.css'));

    // The caret has its own light colour, not the see-through text colour
    expect($layer)->toContain('textarea.style.caretColor = `var(--code-text, ${CARET_FALLBACK})`;')
        ->toContain("const CARET_FALLBACK = '#F3ECE4';")
        ->not->toContain('caretColor = style.color')
        ->not->toMatch("/caretColor\s*=\s*['\"]transparent/");

    // getComputedStyle is live: the text colour is read before the letters turn see-through
    expect(strpos($layer, 'const textColor = style.color;'))->toBeLessThan(strpos($layer, "textarea.style.color = 'transparent';"));

    // A second guard in the stylesheet, and no rule anywhere makes a caret transparent
    expect($css)->toContain('textarea[data-colored] { caret-color: var(--code-text) !important; }')
        ->toContain('--code-text: #F3ECE4;')
        ->not->toMatch('/caret-color:\s*transparent/');

    // When typing scrolls the guide page, the caret stays above the fixed Back/Next bar
    expect(lessonsPage($this->project, $this->learner))->toContain('html { scroll-padding-top: 5.5rem; scroll-padding-bottom: 7rem; }');

    // Monaco draws its own cursor in a visible colour
    expect(file_get_contents(public_path('js/editor/monaco-theme.js')))->toContain("'editorCursor.foreground': c.attr");
});

it('colours the workspace code even before the full editor loads', function () {
    $main = file_get_contents(public_path('js/workspace/main.js'));

    expect($main)->toContain("import { colorTextarea } from '../editor/colored-textarea.js';")
        ->toContain('colorTextarea(areas.get(tab), LANGUAGES[tab])')
        // code put in by the page (not typed) is recoloured as well
        ->toContain('colors.get(tab).refresh();')
        ->and(file_get_contents(public_path('js/editor/monaco-theme.js')))->toContain("base: 'vs-dark'");
});

it('has a portfolio hero lesson for a background color or a picture, before the button', function () {
    $guide = Stage::query()
        ->where('template_id', Template::where('slug', 'portfolio')->value('id'))
        ->where('slug', 'hero-guide')
        ->firstOrFail()
        ->guide;
    $lesson = $guide->lessons[2];

    expect($lesson['title_en'])->toBe('A color or a picture behind')
        ->and($lesson['tags'])->toBe(['css-background', 'css-background-image'])
        ->and($lesson['code'])->toContain('background-color: lavender;')
        ->toContain('background-image: url("/images/guide/hero.svg");')
        ->toContain('background-size: cover;')
        ->and($lesson['steps'])->toHaveCount(5)
        ->and($guide->lessons[3]['title_en'])->toBe('Make a button')
        ->and(public_path('images/guide/hero.svg'))->toBeFile();
});

it('keeps long code lines inside the code box on phones instead of widening the lesson', function () {
    $html = lessonsPage($this->project, $this->learner);

    expect($html)->toContain('class="grid grid-cols-[minmax(0,1fr)] gap-4 lg:grid-cols-2" data-panels>')
        ->toContain('<div class="flex min-w-0 flex-col" data-panel-code>');
});

// ───────────────────────── The guides fit the finished website ─────────────────────────

/** The guide of one part of a template. */
function partGuide(string $template, string $slug): StageGuide
{
    return Stage::where('slug', "{$slug}-guide")
        ->where('template_id', Template::where('slug', $template)->value('id'))
        ->firstOrFail()
        ->guide;
}

it('colours only the navbar links, so the project links stay visible on the finished portfolio', function () {
    $lessons = partGuide('portfolio', 'navbar')->lessons;

    expect($lessons[2]['code'])->toContain('nav a, .logo {')
        ->and($lessons[3]['code'])->toContain('nav a:hover {');

    foreach ($lessons as $lesson) {
        expect($lesson['code'].($lesson['preview_html'] ?? ''))->not->toMatch('/^a(:hover|,| \{)/m');
    }
});

it('tells the learner to scroll only once the landing header can stick', function () {
    $steps = collect(partGuide('landing-page', 'header')->lessons[3]['steps'])->toJson();

    expect($steps)->not->toContain('does not scroll')
        ->toContain('Scroll inside the result: the bar stays at the top.');
});

it('suggests hover colours that differ from the one already in the sign-up button lesson', function () {
    $lesson = partGuide('landing-page', 'cta')->lessons[2];

    expect($lesson['code'])->toContain('background: white;')
        ->and($lesson['try_en'])->not->toContain('white')
        ->and($lesson['try_ar'])->not->toContain('white');
});

it('says near the form that it is for practice, in the guide and in the workspace starter', function (string $template, string $part) {
    $note = 'This form is for practice. The button shows a message and sends nothing.';
    $stage = Stage::where('slug', "{$part}-build")
        ->where('template_id', Template::where('slug', $template)->value('id'))->firstOrFail();

    expect(collect(partGuide($template, $part)->lessons[0]['explain_en'])->firstWhere('code', '<form>')['text'])->toBe($note)
        ->and($stage->buildSpec->starter_html)->toContain("<!-- {$note} -->");
})->with([['portfolio', 'contact'], ['landing-page', 'cta']]);

it('gives the landing features a title on a row of its own, and the workspace asks for it', function () {
    $lessons = partGuide('landing-page', 'features')->lessons;
    $build = Stage::where('slug', 'features-build')->firstOrFail()->buildSpec;

    expect($lessons[0]['code'])->toContain('<h2>Features</h2>')
        ->and($lessons[1]['code'])->toContain(".features h2 {\n  grid-column: 1 / -1;\n}")
        ->and($lessons[2]['preview_html'])->toContain('.features h2 { grid-column:1 / -1; }')
        ->and($lessons[3]['preview_html'])->toContain('.features h2 { grid-column:1 / -1; }')
        ->and($build->starter_html)->toContain('A title in an <h2>')
        ->and($build->checks['html'])->toHaveCount(3)
        ->and(collect($build->checks['css'][0]['checks'])->firstWhere('target', '#features h2')['property'])->toBe('grid-column');
});

it('links the landing hero video to the background color the guide teaches', function () {
    $video = Stage::where('slug', 'hero-guide')
        ->where('template_id', Template::where('slug', 'landing-page')->value('id'))->firstOrFail()
        ->resources->firstWhere('type', 'video');

    expect($video->title_en)->toContain('background color')
        ->and($video->title_en)->not->toContain('opacity');
});
