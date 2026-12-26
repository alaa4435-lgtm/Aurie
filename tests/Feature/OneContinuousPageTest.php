<?php

use App\Models\GuideLessonStructure;
use App\Models\GuideTextOverride;
use App\Models\Stage;
use App\Models\StageBuild;
use App\Models\StageGuide;
use App\Support\GuideLessonTexts;
use App\Support\GuideSolutions;
use Database\Seeders\StageBuildSeeder;
use Database\Seeders\StageGuideSeeder;
use Database\Seeders\StageSeeder;
use Database\Seeders\TemplateSeeder;
use Dom\HTMLDocument;

/**
 * PART C: the website is one continuous page. The first part's starter removes the browser's white edge and sets a
 * clean font, the brand name is in the Aurie logo font, and sections keep their space inside (padding), never
 * between them.
 */
beforeEach(function () {
    $this->withoutVite();
    $this->seed([TemplateSeeder::class, StageSeeder::class, StageGuideSeeder::class, StageBuildSeeder::class]);
});

const BODY_RULE = 'body { margin: 0; font-family: system-ui, "Segoe UI", Arial, sans-serif; }';

function continuousStage(string $template, string $slug): Stage
{
    return Stage::query()->where('slug', $slug)->whereHas('template', fn ($query) => $query->where('slug', $template))->firstOrFail();
}

function continuousLesson(string $template, string $slug, string $key): array
{
    return collect(continuousStage($template, $slug)->guide()->first()->lessons)->first(fn (array $lesson) => GuideLessonTexts::key($lesson) === $key);
}

it('starts the first part of each path with no white edge, a clean font and the brand name in the logo font', function (string $template, string $part, string $brand) {
    $css = continuousStage($template, "{$part}-build")->buildSpec->starter_css;

    expect($css)->toContain(BODY_RULE)
        ->toContain(".{$brand} { font-family: \"Pacifico\", system-ui, \"Segoe UI\", Arial, sans-serif;")
        ->toContain('text-decoration: none;');
})->with([
    'portfolio navbar' => ['portfolio', 'navbar', 'logo'],
    'landing header' => ['landing-page', 'header', 'brand'],
]);

it('keeps the landing brand link from being blue', function () {
    expect(continuousStage('landing-page', 'header-build')->buildSpec->starter_css)->toContain('color: inherit;');
});

it('adds no font lesson and no font check', function () {
    $checks = StageBuild::all()->flatMap(fn (StageBuild $build) => collect($build->checks)->flatten(3));

    expect($checks->filter(fn ($value) => is_string($value) && str_contains($value, 'font-family')))->toBeEmpty()
        ->and(StageGuide::all()->flatMap(fn (StageGuide $guide) => $guide->lessons)->pluck('tags')->flatten()->filter(fn ($tag) => str_contains((string) $tag, 'font-family')))->toBeEmpty();
});

it('explains the missing white edge and the logo font in one short guide sentence each', function (string $template, string $slug, string $key, string $brand) {
    $lesson = continuousLesson($template, $slug, $key);

    expect($lesson['intro_en'])->toContain('body { margin: 0 }')->toContain('white edge')->toContain("class=\"{$brand}\") is already in the Aurie logo font")
        ->and($lesson['intro_ar'])->toContain('body { margin: 0 }')->toContain("class=\"{$brand}\"");
})->with([
    'navbar' => ['portfolio', 'navbar-guide', 'one-row-with-flexbox', 'logo'],
    'header' => ['landing-page', 'header-guide', 'one-row', 'brand'],
]);

it('shows css lessons of a template guide as the website page, without a white frame; stage 0 keeps its frame', function () {
    $navbar = continuousStage('portfolio', 'navbar-guide')->guide;
    $colorLesson = collect($navbar->lessons)->first(fn (array $lesson) => GuideLessonTexts::key($lesson) === 'color-and-space');
    $stageZero = Stage::where('slug', 'intro-web-dev-guide')->firstOrFail()->guide;
    $cssLesson = collect($stageZero->lessons)->first(fn (array $lesson) => ($lesson['language'] ?? '') === 'css');

    expect($navbar->lessonDocument($colorLesson))->toContain(StageGuide::PAGE_BASE_STYLE)->not->toContain(StageGuide::PREVIEW_BASE_STYLE)
        ->and($navbar->previewTemplate($colorLesson))->toContain(StageGuide::PAGE_BASE_STYLE)
        ->and($stageZero->lessonDocument($cssLesson))->toContain(StageGuide::PREVIEW_BASE_STYLE);

    // the brand looks as it does on the learner's page: logo font, not blue, not underlined
    expect(StageGuide::PAGE_BASE_STYLE)->toContain('<link href="/css/logo-font.css" rel="stylesheet">')
        ->toContain('.logo,.brand{font-family:"Pacifico"')
        ->toContain('text-decoration:none')
        ->toContain(':where(a.logo,a.brand){color:inherit}');
});

it('gives every section of the guide code its space inside (padding), never a margin around it', function (string $template, string $part) {
    $solution = GuideSolutions::for($template, $part);
    $root = HTMLDocument::createFromString('<!DOCTYPE html><body>'.$solution['html_code'], LIBXML_NOERROR)->body->firstElementChild;
    $selectors = array_filter([$root->localName, $root->id !== '' ? "#{$root->id}" : null, ...array_map(fn (string $class) => ".{$class}", array_filter(explode(' ', $root->className)))]);
    $rootRules = collect(preg_match_all('/([^{}]+)\{([^}]*)\}/', $solution['css_code'], $matches, PREG_SET_ORDER) ? $matches : [])
        ->filter(fn (array $rule) => in_array(trim($rule[1]), $selectors, true));

    expect($rootRules->contains(fn (array $rule) => str_contains($rule[2], 'padding')))->toBeTrue("{$template} {$part}: no padding on ".implode(', ', $selectors))
        ->and($rootRules->contains(fn (array $rule) => preg_match('/(^|;)\s*margin/', $rule[2])))->toBeFalse();
})->with(fn () => collect(GuideSolutions::parts())
    ->flatMap(fn (array $parts, string $template) => collect($parts)->mapWithKeys(fn (string $part) => ["{$template} {$part}" => [$template, $part]]))
    ->all());

it('teaches the section padding in the lessons of the sections without a background', function (string $template, string $slug, string $key, string $rule) {
    $lesson = continuousLesson($template, $slug, $key);

    expect($lesson['code'])->toContain($rule)
        ->and(count($lesson['explain_en']))->toBeLessThanOrEqual(7)
        ->and(collect($lesson['steps'])->flatMap(fn (array $step) => $step['lines']))->toContain(substr_count($lesson['code'], "\n") + 1);
})->with([
    'about' => ['portfolio', 'about-guide', 'a-row-of-skills', "#about {\n  padding: 40px 20px;\n}"],
    'projects' => ['portfolio', 'projects-guide', 'a-grid-that-fits-any-screen', "#projects {\n  padding: 40px 20px;\n}"],
    'contact' => ['portfolio', 'contact-guide', 'a-tidy-form', "#contact {\n  padding: 40px 20px;\n}"],
    'features' => ['landing-page', 'features-guide', 'side-by-side', "#features {\n  padding: 40px 20px;\n}"],
]);

// ───────────────────────── Going live on an existing database ─────────────────────────

function continuousMigration(): object
{
    return require database_path('migrations/2026_12_24_230000_make_one_continuous_page_live.php');
}

/**
 * The navbar workspace, the navbar intro and the About lesson as an install from before PART C has them.
 */
function makeContinuousOld(): void
{
    $build = continuousStage('portfolio', 'navbar-build')->buildSpec;
    $build->update(['starter_css' => learnerHints($build->starter_css)]);

    $guide = continuousStage('portfolio', 'about-guide')->guide;
    $guide->update(['lessons' => collect($guide->lessons)->map(function (array $lesson): array {
        if (GuideLessonTexts::key($lesson) === 'a-row-of-skills') {
            $lesson['code'] = str_replace("\n\n#about {\n  padding: 40px 20px;\n}", '', $lesson['code']);
            $lesson['explain_en'] = array_slice($lesson['explain_en'], 0, -1);
            $lesson['explain_ar'] = array_slice($lesson['explain_ar'], 0, -1);
            $lesson['steps'] = array_slice($lesson['steps'], 0, -1);
        }

        return $lesson;
    })->all()]);

    $navbar = continuousStage('portfolio', 'navbar-guide')->guide;
    $navbar->update(['lessons' => collect($navbar->lessons)->map(fn (array $lesson): array => GuideLessonTexts::key($lesson) === 'one-row-with-flexbox'
        ? [...$lesson, 'intro_en' => 'display: flex puts the logo and the links side by side.']
        : $lesson)->all()]);
}

it('makes PART C live on an older database and changes nothing on a second run', function () {
    $new = [StageGuide::all()->toArray(), StageBuild::all()->toArray()];
    makeContinuousOld();

    continuousMigration()->up();

    expect(continuousStage('portfolio', 'navbar-build')->buildSpec->starter_css)->toContain(BODY_RULE)
        ->and(continuousLesson('portfolio', 'about-guide', 'a-row-of-skills')['code'])->toContain('#about {')
        ->and(continuousLesson('portfolio', 'navbar-guide', 'one-row-with-flexbox')['intro_en'])->toContain('white edge')
        ->and(collect(StageGuide::all()->toArray())->map(fn ($guide) => collect($guide)->except('updated_at')->all())->all())
        ->toBe(collect($new[0])->map(fn ($guide) => collect($guide)->except('updated_at')->all())->all());

    $after = [StageGuide::all()->toArray(), StageBuild::all()->toArray()];
    continuousMigration()->up();

    expect([StageGuide::all()->toArray(), StageBuild::all()->toArray()])->toBe($after);
});

it('keeps the starter and the lesson code the admin changed, and lists them', function () {
    makeContinuousOld();
    continuousStage('portfolio', 'navbar-build')->buildSpec->update(['starter_css' => '/* the admin wrote this */']);
    GuideLessonStructure::create(['stage_id' => continuousStage('portfolio', 'about-guide')->id, 'lesson_key' => 'a-row-of-skills', 'lines' => [], 'steps' => []]);

    ob_start();
    continuousMigration()->up();
    $output = ob_get_clean();

    expect(continuousStage('portfolio', 'navbar-build')->buildSpec->starter_css)->toBe('/* the admin wrote this */')
        ->and(collect(continuousStage('portfolio', 'about-guide')->guide->lessons)->first(fn ($lesson) => GuideLessonTexts::key($lesson) === 'a-row-of-skills')['code'])->not->toContain('#about')
        ->and($output)->toContain('portfolio/navbar-build starter_css')
        ->and($output)->toContain('portfolio/about-guide lesson a-row-of-skills code');
});

it('does nothing on a fresh install', function () {
    $before = [StageGuide::all()->toArray(), StageBuild::all()->toArray()];

    ob_start();
    continuousMigration()->up();
    $kept = collect(explode("\n", ob_get_clean()))->map(fn (string $line): string => trim(preg_replace('/^.*?: /', '', $line)))->filter()->values();

    // The centered Contact form moved these values on later: this update leaves them alone
    $later = collect(json_decode(file_get_contents(database_path('migrations/data/lesson-updates/center-contact-form.json')), true))
        ->map(fn (array $entry): string => "{$entry['stage']} lesson {$entry['lesson']} {$entry['path']}");

    expect($kept->all())->toEqualCanonicalizing($later->all())
        ->and([StageGuide::all()->toArray(), StageBuild::all()->toArray()])->toBe($before);
});

/**
 * The CTA "A dark box" lesson as before PART C: with border-radius and its step (the steps after it one line lower).
 */
function makeDarkBoxOld(): void
{
    $guide = continuousStage('landing-page', 'cta-guide')->guide;
    $guide->update(['lessons' => collect($guide->lessons)->map(function (array $lesson): array {
        if (GuideLessonTexts::key($lesson) !== 'a-dark-box') {
            return $lesson;
        }

        $lesson['code'] = str_replace("  padding: 40px 20px;\n}\n\n.cta form", "  padding: 40px 20px;\n  border-radius: 12px;\n}\n\n.cta form", $lesson['code']);
        $steps = array_map(fn (array $step): array => [...$step, 'lines' => array_map(fn (int $line) => $line >= 6 ? $line + 1 : $line, $step['lines'])], $lesson['steps']);
        array_splice($steps, 5, 0, [['lines' => [6], 'mark' => '.cta', 'text_en' => 'border-radius: 12px rounds the corners.', 'text_ar' => 'border-radius: 12px يجعل الزوايا مدورة.']]);
        $lesson['steps'] = $steps;

        return $lesson;
    })->all()]);
}

it('keeps a lesson whole when its steps would move under a step text the admin wrote, and lists it', function () {
    makeContinuousOld();
    makeDarkBoxOld();
    $cta = continuousStage('landing-page', 'cta-guide');
    $before = continuousLesson('landing-page', 'cta-guide', 'a-dark-box');
    // step 7 is ".cta form" before PART C: removing the border-radius step would put this text on the step after it
    GuideTextOverride::create(['stage_id' => $cta->id, 'lesson_key' => 'a-dark-box', 'block_key' => 'step-7', 'field' => 'text', 'locale' => 'en', 'text' => 'My words about the form.']);

    ob_start();
    continuousMigration()->up();
    $output = ob_get_clean();

    $after = continuousLesson('landing-page', 'cta-guide', 'a-dark-box');

    expect($after['code'])->toBe($before['code'])->toContain('border-radius: 12px;')
        ->and($after['steps'])->toBe($before['steps'])
        ->and($output)->toContain('landing-page/cta-guide lesson a-dark-box code')
        ->and($output)->toContain('landing-page/cta-guide lesson a-dark-box steps')
        // the rest still changes
        ->and(continuousLesson('portfolio', 'about-guide', 'a-row-of-skills')['code'])->toContain('#about {');
});

it('updates a lesson whose steps only grow at the end, and leaves an admin step text on its own step', function () {
    $features = continuousStage('landing-page', 'features-guide');
    $guide = $features->guide;
    $guide->update(['lessons' => collect($guide->lessons)->map(function (array $lesson): array {
        if (GuideLessonTexts::key($lesson) === 'side-by-side') {
            $lesson['code'] = str_replace("\n\n#features {\n  padding: 40px 20px;\n}", '', $lesson['code']);
            $lesson['explain_en'] = array_slice($lesson['explain_en'], 0, -1);
            $lesson['explain_ar'] = array_slice($lesson['explain_ar'], 0, -1);
            $lesson['steps'] = array_slice($lesson['steps'], 0, -1);
        }

        return $lesson;
    })->all()]);
    // the owner's Arabic for the grid-column step (step 4)
    GuideTextOverride::create(['stage_id' => $features->id, 'lesson_key' => 'side-by-side', 'block_key' => 'step-4', 'field' => 'text', 'locale' => 'ar', 'text' => 'العنوان داخل الشبكة أيضاً، فيأخذ صفاً كاملاً.']);

    continuousMigration()->up();

    $lesson = collect(GuideLessonTexts::applyTo($features->guide()->first())->lessons)->first(fn (array $lesson) => GuideLessonTexts::key($lesson) === 'side-by-side');

    expect($lesson['code'])->toContain('#features {')
        ->and($lesson['steps'][3]['text_ar'])->toBe('العنوان داخل الشبكة أيضاً، فيأخذ صفاً كاملاً.')
        ->and($lesson['steps'][4]['mark'])->toBe('#features');
});

it('never rounds the corners of a section with a background, which reaches the edges of the page', function (string $template, string $part) {
    $css = GuideSolutions::for($template, $part)['css_code'];
    $root = HTMLDocument::createFromString('<!DOCTYPE html><body>'.GuideSolutions::for($template, $part)['html_code'], LIBXML_NOERROR)->body->firstElementChild;
    $selectors = array_filter([$root->localName, $root->id !== '' ? "#{$root->id}" : null, ...array_map(fn (string $class) => ".{$class}", array_filter(explode(' ', $root->className)))]);
    $rules = collect(preg_match_all('/([^{}]+)\{([^}]*)\}/', $css, $matches, PREG_SET_ORDER) ? $matches : [])->filter(fn (array $rule) => in_array(trim($rule[1]), $selectors, true));

    expect($rules->contains(fn (array $rule) => str_contains($rule[2], 'border-radius')) && $rules->contains(fn (array $rule) => str_contains($rule[2], 'background')))->toBeFalse();
})->with(fn () => collect(GuideSolutions::parts())
    ->flatMap(fn (array $parts, string $template) => collect($parts)->mapWithKeys(fn (string $part) => ["{$template} {$part}" => [$template, $part]]))
    ->all());
