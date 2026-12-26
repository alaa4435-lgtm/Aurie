<?php

use App\Models\GuideLessonPreview;
use App\Models\GuideTextOverride;
use App\Models\Stage;
use App\Models\StageBuild;
use App\Models\StageGuide;
use App\Models\User;
use App\Support\GuideLessonTexts;
use Database\Seeders\StageBuildSeeder;
use Database\Seeders\StageGuideSeeder;
use Database\Seeders\StageSeeder;
use Database\Seeders\TemplateSeeder;
use Illuminate\Testing\TestResponse;

/**
 * Lessons live in the database (the admin edits them): changes go live through a migration that updates a value only
 * while it still holds an earlier seeder value, the seeders refuse to run again, and the preview HTML is admin-editable.
 */
beforeEach(function () {
    $this->withoutVite();
    $this->seed([TemplateSeeder::class, StageSeeder::class, StageGuideSeeder::class, StageBuildSeeder::class]);
    $this->heroGuide = Stage::query()->where('slug', 'hero-guide')->whereHas('template', fn ($query) => $query->where('slug', 'portfolio'))->firstOrFail();
    $this->heroBuild = Stage::query()->where('slug', 'hero-build')->whereHas('template', fn ($query) => $query->where('slug', 'portfolio'))->firstOrFail();
});

const OLD_HERO_LOGIC = 'Keep the color even when you use a picture: it shows while the picture loads, or if the picture is missing. Pick a light picture so the dark text stays easy to read.';
const OLD_HERO_INSTRUCTION = 'In style.css (the look), center the hero text, add space inside, make your name big, give the hero a background, and turn the link into a button with a hover color.';

function lessonUpdates(): object
{
    return require database_path('migrations/2026_12_24_211010_make_lesson_fixes_live.php');
}

/**
 * The hero guide and workspace as an older install has them: dimgray, the old texts, the old instruction.
 */
function makeHeroOld(Stage $guideStage, Stage $buildStage): void
{
    $guide = $guideStage->guide;
    $lessons = collect($guide->lessons)->map(function (array $lesson): array {
        unset($lesson['key']); // older rows have no lesson key: it is found from the title
        $lesson['code'] = str_replace('darkslategray', 'dimgray', $lesson['code']);
        $lesson['preview_html'] = str_replace('darkslategray', 'dimgray', (string) $lesson['preview_html']) ?: null;
        $lesson['steps'] = array_map(fn (array $step): array => [...$step, 'text_en' => str_replace('darkslategray', 'dimgray', $step['text_en']), 'text_ar' => str_replace('darkslategray', 'dimgray', $step['text_ar'])], $lesson['steps'] ?? []);

        if (GuideLessonTexts::key($lesson) === 'a-color-or-a-picture-behind') {
            $lesson['logic_en'] = OLD_HERO_LOGIC;
            $lesson['logic_ar'] = 'احتفظ باللون حتى عند استخدام صورة: فهو يظهر أثناء تحميل الصورة، أو إذا لم توجد. واختر صورة فاتحة حتى يبقى النص الداكن سهل القراءة.';
        }

        return $lesson;
    });
    $guide->update(['lessons' => $lessons->all()]);

    $build = $buildStage->buildSpec;
    $build->update(['instructions_en' => [$build->instructions_en[0], OLD_HERO_INSTRUCTION]]);
}

function heroLesson(Stage $stage, string $key): array
{
    return collect(GuideLessonTexts::applyTo($stage->guide()->first())->lessons)->first(fn (array $lesson) => GuideLessonTexts::key($lesson) === $key);
}

// ───────────────────────── The migration ─────────────────────────

it('updates every value that still holds the old seeder value, and changes nothing on a second run', function () {
    makeHeroOld($this->heroGuide, $this->heroBuild);

    lessonUpdates()->up();

    expect(heroLesson($this->heroGuide, 'center-and-size')['code'])->toContain('color: darkslategray;')->not->toContain('dimgray')
        ->and(heroLesson($this->heroGuide, 'a-color-or-a-picture-behind')['preview_html'])->toContain('color:darkslategray;')
        ->and(heroLesson($this->heroGuide, 'make-a-button')['preview_html'])->toContain('color:darkslategray;')
        ->and(heroLesson($this->heroGuide, 'a-color-or-a-picture-behind')['logic_en'])->toContain('add a dark layer on top')
        ->and($this->heroBuild->buildSpec()->first()->instructions_en[1])->toContain('background color or picture');

    $before = [StageGuide::all()->toArray(), StageBuild::all()->toArray()];
    lessonUpdates()->up();

    expect([StageGuide::all()->toArray(), StageBuild::all()->toArray()])->toBe($before);
});

it('keeps what the admin changed and lists it', function () {
    makeHeroOld($this->heroGuide, $this->heroBuild);
    $admin = User::factory()->admin()->create();
    GuideTextOverride::create(['stage_id' => $this->heroGuide->id, 'lesson_key' => 'a-color-or-a-picture-behind', 'block_key' => 'lesson', 'field' => 'logic', 'locale' => 'en', 'text' => 'My own words.']);
    GuideLessonPreview::create(['stage_id' => $this->heroGuide->id, 'lesson_key' => 'make-a-button', 'preview_html' => '<p>Mine</p>', 'updated_by' => $admin->id]);
    $build = $this->heroBuild->buildSpec;
    $build->update(['instructions_en' => [$build->instructions_en[0], 'The admin wrote this.']]);

    ob_start();
    lessonUpdates()->up();
    $output = ob_get_clean();

    $base = collect($this->heroGuide->guide()->first()->lessons);

    expect(heroLesson($this->heroGuide, 'a-color-or-a-picture-behind')['logic_en'])->toBe('My own words.')
        ->and($base->first(fn ($lesson) => GuideLessonTexts::key($lesson) === 'a-color-or-a-picture-behind')['logic_en'])->toBe(OLD_HERO_LOGIC)
        ->and(heroLesson($this->heroGuide, 'make-a-button')['preview_html'])->toBe('<p>Mine</p>')
        ->and($base->first(fn ($lesson) => GuideLessonTexts::key($lesson) === 'make-a-button')['preview_html'])->toContain('dimgray')
        ->and($build->fresh()->instructions_en[1])->toBe('The admin wrote this.')
        // The rest still changes
        ->and(heroLesson($this->heroGuide, 'center-and-size')['code'])->toContain('darkslategray')
        ->and($output)->toContain('portfolio/hero-guide lesson a-color-or-a-picture-behind logic_en')
        ->and($output)->toContain('portfolio/hero-guide lesson make-a-button preview_html')
        ->and($output)->toContain('portfolio/hero-build instructions_en');
});

it('removes a text override an earlier migration wrote once the lesson itself says the text', function () {
    makeHeroOld($this->heroGuide, $this->heroBuild);
    $written = 'Keep the color even when you use a picture: it shows while the picture loads, or if the picture is missing. When text sits on a picture, add a dark layer on top so the text stays easy to read: background-image: linear-gradient(rgba(0, 0, 0, 0.5), rgba(0, 0, 0, 0.5)), url("/images/guide/hero.svg"); and color: white for the text.';
    GuideTextOverride::create(['stage_id' => $this->heroGuide->id, 'lesson_key' => 'a-color-or-a-picture-behind', 'block_key' => 'lesson', 'field' => 'logic', 'locale' => 'en', 'text' => $written]);

    lessonUpdates()->up();

    $base = collect($this->heroGuide->guide()->first()->lessons)->first(fn ($lesson) => GuideLessonTexts::key($lesson) === 'a-color-or-a-picture-behind');

    expect(GuideTextOverride::where('stage_id', $this->heroGuide->id)->count())->toBe(0)
        ->and($base['logic_en'])->toBe($written);
});

it('does nothing on a fresh install: the seeders already wrote the new values', function () {
    $before = [StageGuide::all()->toArray(), StageBuild::all()->toArray()];

    ob_start();
    lessonUpdates()->up();
    $output = ob_get_clean();

    // Later updates (the checks accept the logical sides, then more valid CSS) moved some values on: this one leaves them alone
    $later = collect(['arabic-websites', 'accept-valid-css', 'approved-lesson-texts'])
        ->flatMap(fn (string $file) => json_decode(file_get_contents(database_path("migrations/data/lesson-updates/{$file}.json")), true))
        ->map(fn (array $entry) => $entry['stage'].' '.($entry['column'] ?? ''))->all();
    $kept = collect(explode("\n", trim($output)))->filter()->map(fn (string $line) => trim(preg_replace('/^.*?: /', '', $line)));

    expect($kept->every(fn (string $line) => in_array($line, $later, true)))->toBeTrue($output)
        ->and([StageGuide::all()->toArray(), StageBuild::all()->toArray()])->toBe($before);
});

/**
 * The owner's rewritten Arabic (2026-12-25) on an install that still has the earlier texts.
 */
function rewrittenArabicUpdate(): object
{
    return require database_path('migrations/2026_12_25_150000_make_rewritten_arabic_live.php');
}

function makeArabicOld(Stage $guideStage): void
{
    $lessons = $guideStage->guide->lessons;
    $button = collect($lessons)->search(fn (array $lesson): bool => GuideLessonTexts::key($lesson) === 'make-a-button');
    $lessons[$button]['explain_ar'][3]['text'] = 'لون آخر تحت الفأرة.';
    $lessons[$button]['logic_ar'] = 'لون hover يخبر الزائر أن الزر قابل للضغط.';
    $guideStage->guide->update(['lessons' => $lessons]);
}

it('makes the rewritten arabic live where the earlier text still stands, once', function () {
    makeArabicOld($this->heroGuide);

    ob_start();
    rewrittenArabicUpdate()->up();
    $output = ob_get_clean();
    $lesson = heroLesson($this->heroGuide, 'make-a-button');

    expect($output)->toBe('')
        ->and($lesson['explain_ar'][3]['text'])->toBe('لون آخر عند مرور الفأرة.')
        ->and($lesson['logic_ar'])->toBe('لون حالة hover يخبر الزائر أن الزر قابل للضغط.');

    $before = [StageGuide::all()->toArray(), StageBuild::all()->toArray()];
    ob_start();
    rewrittenArabicUpdate()->up();

    expect(ob_get_clean())->toBe('')
        ->and([StageGuide::all()->toArray(), StageBuild::all()->toArray()])->toBe($before);
});

it('keeps arabic the admin wrote and lists it', function () {
    makeArabicOld($this->heroGuide);
    $lessons = $this->heroGuide->guide->fresh()->lessons;
    $button = collect($lessons)->search(fn (array $lesson): bool => GuideLessonTexts::key($lesson) === 'make-a-button');
    $lessons[$button]['logic_ar'] = 'نص كتبه المشرف.';
    $this->heroGuide->guide->update(['lessons' => $lessons]);

    ob_start();
    rewrittenArabicUpdate()->up();
    $output = ob_get_clean();
    $lesson = heroLesson($this->heroGuide, 'make-a-button');

    expect($output)->toContain('portfolio/hero-guide lesson make-a-button logic_ar')
        ->and(substr_count($output, 'Kept'))->toBe(1)
        ->and($lesson['logic_ar'])->toBe('نص كتبه المشرف.')
        ->and($lesson['explain_ar'][3]['text'])->toBe('لون آخر عند مرور الفأرة.');
});

it('makes the attribute wording live, keeps what the admin wrote and changes nothing on a second run', function () {
    $intro = Stage::query()->where('slug', 'intro-web-dev-guide')->firstOrFail();
    $navbar = Stage::query()->where('slug', 'navbar-guide')->firstOrFail();
    $new = heroLesson($intro, 'links-and-attributes')['explain_ar'][1]['text'];

    $lessons = $intro->guide->lessons;
    $links = collect($lessons)->search(fn (array $lesson): bool => GuideLessonTexts::key($lesson) === 'links-and-attributes');
    $lessons[$links]['explain_ar'][1]['text'] = str_replace('هذه السمة', 'هذه الخاصية', $new);
    $intro->guide->update(['lessons' => $lessons]);

    $lessons = $navbar->guide->lessons;
    $lessons[0]['logic_ar'] = 'نص كتبه المشرف.';
    $navbar->guide->update(['lessons' => $lessons]);

    $contact = Stage::query()->where('slug', 'contact-guide')->firstOrFail();
    $lessons = $contact->guide->lessons;
    $lessons[0]['explain_ar'][3]['text'] = 'This form is for practice. It does not send anything yet.';
    $contact->guide->update(['lessons' => $lessons]);

    $run = function (): string {
        ob_start();
        (require database_path('migrations/2026_12_25_160000_name_html_attributes_in_arabic.php'))->up();

        return ob_get_clean();
    };

    $output = $run();
    $before = StageGuide::all()->toArray();

    expect($new)->toContain('هذه السمة')
        ->and(heroLesson($intro, 'links-and-attributes')['explain_ar'][1]['text'])->toBe($new)
        ->and(heroLesson($navbar, 'the-menu-in-html')['logic_ar'])->toBe('نص كتبه المشرف.')
        ->and(heroLesson($contact, 'three-fields-and-a-button')['explain_ar'][3]['text'])->toBe('هذا النموذج للتدريب فقط، ولا يرسل أي شيء حالياً.')
        ->and(substr_count($output, 'Kept'))->toBe(1)
        ->and($output)->toContain('portfolio/navbar-guide lesson the-menu-in-html logic_ar')
        ->and($run())->toBe($output)
        ->and(StageGuide::all()->toArray())->toBe($before);
});

it('keeps the contact form note the admin wrote', function () {
    $contact = Stage::query()->where('slug', 'contact-guide')->firstOrFail();
    $lessons = $contact->guide->lessons;

    expect($lessons[0]['explain_ar'][3]['text'])->toBe('هذا النموذج للتدريب فقط. يُظهر الزر رسالة ولا يُرسل أي شيء.'); // the seeder says the later text

    $lessons[0]['explain_ar'][3]['text'] = 'نص كتبه المشرف.';
    $contact->guide->update(['lessons' => $lessons]);

    ob_start();
    (require database_path('migrations/2026_12_25_160000_name_html_attributes_in_arabic.php'))->up();

    expect(ob_get_clean())->toContain('portfolio/contact-guide lesson three-fields-and-a-button explain_ar.3.text')
        ->and(heroLesson($contact, 'three-fields-and-a-button')['explain_ar'][3]['text'])->toBe('نص كتبه المشرف.');
});

it('translates the practice note of both forms where it is still in english, and keeps what the admin wrote', function (string $slug, string $other) {
    $guide = fn (string $slug): StageGuide => Stage::query()->where('slug', $slug)->firstOrFail()->guide;
    $note = fn (string $slug): string => collect($guide($slug)->lessons[0]['explain_ar'])->firstWhere('code', '<form>')['text'];
    $write = function (string $slug, string $text) use ($guide): void {
        $lessons = $guide($slug)->lessons;
        $row = collect($lessons[0]['explain_ar'])->search(fn (array $row): bool => $row['code'] === '<form>');
        $lessons[0]['explain_ar'][$row]['text'] = $text;
        $guide($slug)->update(['lessons' => $lessons]);
    };
    $run = function (): string {
        ob_start();
        (require database_path('migrations/2026_12_26_100000_translate_practice_form_notes.php'))->up();

        return ob_get_clean();
    };
    $arabic = 'هذا النموذج للتدريب فقط، ولا يرسل أي شيء حالياً.';

    $write($slug, 'This form is for practice. It does not send anything yet.');
    $write($other, 'نص كتبه المشرف.');
    $output = $run();
    $before = StageGuide::all()->toArray();

    expect($note($slug))->toBe($arabic)
        ->and($note($other))->toBe('نص كتبه المشرف.')
        ->and(substr_count($output, 'Kept'))->toBe(1)
        ->and($output)->toContain("/{$other} lesson ")
        ->and($run())->toBe($output)
        ->and(StageGuide::all()->toArray())->toBe($before);
})->with([['cta-guide', 'contact-guide'], ['contact-guide', 'cta-guide']]);

it('makes the approved texts live after the looser checks, keeps what the admin wrote and changes nothing on a second run', function () {
    $entries = collect(json_decode(file_get_contents(database_path('migrations/data/lesson-updates/approved-lesson-texts.json')), true));
    $contact = Stage::query()->where('slug', 'contact-guide')->firstOrFail();
    $seeded = [StageGuide::all()->toArray(), StageBuild::all()->toArray()];
    $run = function (): string {
        ob_start();
        (require database_path('migrations/2026_12_26_140000_make_approved_lesson_texts_live.php'))->up();

        return ob_get_clean();
    };

    // A fresh install already says them
    expect($run())->toBe('')
        ->and([StageGuide::all()->toArray(), StageBuild::all()->toArray()])->toBe($seeded);

    // An install that has just run the looser checks
    foreach (json_decode(file_get_contents(database_path('migrations/data/lesson-updates/accept-valid-css.json')), true) as $entry) {
        [$template, $slug] = explode('/', $entry['stage']);
        Stage::query()->where('slug', $slug)->whereHas('template', fn ($query) => $query->where('slug', $template))->firstOrFail()->buildSpec->update(['checks' => $entry['new']]);
    }
    $lessons = $contact->guide->lessons;
    $lessons[0]['steps'][7]['text_en'] = '<button type="submit"> sends the form.';
    $lessons[0]['steps'][7]['text_ar'] = 'نص كتبه المشرف.';
    $contact->guide->update(['lessons' => $lessons]);
    $this->heroBuild->buildSpec->update(['instructions_en' => ['Mine.', 'Mine too.']]);

    $output = $run();
    $lesson = heroLesson($contact, 'three-fields-and-a-button');

    expect(substr_count($output, 'Kept'))->toBe(2)
        ->and($output)->toContain('portfolio/contact-guide lesson three-fields-and-a-button steps.7.text_ar')->toContain('portfolio/hero-build instructions_en')
        ->and($lesson['steps'][7]['text_en'])->toContain('is the Send button')
        ->and($lesson['steps'][7]['text_ar'])->toBe('نص كتبه المشرف.')
        ->and($this->heroBuild->buildSpec()->first()->instructions_en)->toBe(['Mine.', 'Mine too.'])
        ->and($run())->toBe($output);

    foreach ($entries->where('column', 'checks') as $entry) {
        [$template, $slug] = explode('/', $entry['stage']);
        expect(Stage::query()->where('slug', $slug)->whereHas('template', fn ($query) => $query->where('slug', $template))->firstOrFail()->buildSpec->checks)->toEqual($entry['new']);
    }
});

/**
 * The centered Contact form (2026-12-26) on an install that still has the form at the side.
 */
function centerContactForm(): string
{
    ob_start();
    (require database_path('migrations/2026_12_26_150000_center_the_contact_form.php'))->up();

    return ob_get_clean();
}

function makeContactFormOld(Stage $contact): void
{
    $contact->guide->update(['lessons' => collect($contact->guide->lessons)->map(function (array $lesson): array {
        if (GuideLessonTexts::key($lesson) === 'a-tidy-form') {
            $lesson['code'] = str_replace(["  margin: 0 auto;\n", "\n\n#contact h2 {\n  text-align: center;\n}"], '', $lesson['code']);
            array_splice($lesson['steps'], 10, 1);
            array_splice($lesson['steps'], 3, 1);

            foreach ([[1, 2, 5], [3], [4], [6, 7, 8, 13], [9], [10], [11], [12], [14, 15, 16, 17]] as $index => $lines) {
                $lesson['steps'][$index]['lines'] = $lines;
            }

            foreach (['explain_en', 'explain_ar'] as $rows) {
                array_splice($lesson[$rows], 6, 1);
                array_splice($lesson[$rows], 2, 1);
            }
        }

        if (GuideLessonTexts::key($lesson) === 'where-am-i-typing') {
            $lesson['preview_html'] = str_replace([' margin:0 auto;', "#contact h2 { text-align:center; }\n"], '', $lesson['preview_html']);
        }

        return $lesson;
    })->all()]);
}

it('centers the contact form with the approved texts, once', function () {
    $contact = Stage::query()->where('slug', 'contact-guide')->firstOrFail();
    $seeded = StageGuide::all()->map->lessons->all();
    $builds = StageBuild::all()->toArray();

    expect(centerContactForm())->toBe('')
        ->and(StageGuide::all()->map->lessons->all())->toBe($seeded); // a fresh install already has it

    makeContactFormOld($contact);
    expect(heroLesson($contact, 'a-tidy-form')['code'])->not->toContain('margin')
        ->and(centerContactForm())->toBe('');

    $lesson = heroLesson($contact, 'a-tidy-form');
    $lines = explode("\n", $lesson['code']);

    // The whole guide is what the seeder writes, and no check of any workspace changed
    expect(StageGuide::all()->map->lessons->all())->toEqual($seeded)
        ->and(StageBuild::all()->toArray())->toBe($builds)
        ->and($lesson['steps'])->toHaveCount(11)
        ->and($lesson['explain_en'])->toHaveCount(7)
        ->and($lines[4])->toBe('  margin: 0 auto;')
        ->and(array_slice($lines, 19))->toBe(['#contact h2 {', '  text-align: center;', '}'])
        ->and($lesson['steps'][3])->toMatchArray([
            'lines' => [5],
            'text_en' => 'margin: 0 auto shares the empty space equally between the left and the right, so the form moves to the center.',
            'text_ar' => 'margin: 0 auto يقسم المساحة الفارغة بالتساوي بين اليمين واليسار، فينتقل النموذج إلى الوسط.',
        ])
        ->and($lesson['steps'][10])->toMatchArray([
            'text_en' => 'text-align: center puts the title in the center, above the form.',
            'text_ar' => 'text-align: center يضع العنوان في الوسط فوق النموذج.',
        ])
        ->and($lesson['explain_en'][2])->toBe(['code' => 'margin: 0 auto;', 'text' => 'The same space on the left and the right, so the form sits in the center.'])
        ->and($lesson['explain_ar'][2])->toBe(['code' => 'margin: 0 auto;', 'text' => 'مساحة متساوية على اليمين واليسار، فيظهر النموذج في الوسط.'])
        ->and($lesson['explain_en'][6])->toBe(['code' => '#contact h2 { text-align: center; }', 'text' => 'The title sits in the center, above the form.'])
        ->and($lesson['explain_ar'][6])->toBe(['code' => '#contact h2 { text-align: center; }', 'text' => 'يظهر العنوان في الوسط فوق النموذج.'])
        // Every line of the code has its step
        ->and(collect($lesson['steps'])->flatMap->lines->sort()->values()->all())->toBe([1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12, 13, 14, 15, 16, 17, 18, 19, 20, 21, 22])
        ->and(heroLesson($contact, 'where-am-i-typing')['preview_html'])->toContain('margin:0 auto;')->toContain('#contact h2 { text-align:center; }');

    expect(centerContactForm())->toBe('')
        ->and(StageGuide::all()->map->lessons->all())->toEqual($seeded);
});

it('keeps the contact form lesson and result page the admin changed, and lists them', function () {
    $contact = Stage::query()->where('slug', 'contact-guide')->firstOrFail();
    makeContactFormOld($contact);
    $before = heroLesson($contact, 'a-tidy-form');

    // Their own words for a later step would move to another step: the lesson stays whole
    GuideTextOverride::create(['stage_id' => $contact->id, 'lesson_key' => 'a-tidy-form', 'block_key' => 'step-6', 'field' => 'text', 'locale' => 'en', 'text' => 'My own words.']);
    GuideLessonPreview::create(['stage_id' => $contact->id, 'lesson_key' => 'where-am-i-typing', 'preview_html' => '<p>Mine</p>']);

    $output = centerContactForm();
    $after = heroLesson($contact, 'a-tidy-form');

    expect($after['code'])->toBe($before['code'])
        ->and($after['steps'][5]['text_en'])->toBe('My own words.')
        ->and($after['steps'])->toHaveCount(9)
        ->and($after['explain_ar'])->toBe($before['explain_ar'])
        ->and(heroLesson($contact, 'where-am-i-typing')['preview_html'])->toBe('<p>Mine</p>')
        ->and($output)->toContain('portfolio/contact-guide lesson a-tidy-form code')
        ->toContain('portfolio/contact-guide lesson a-tidy-form steps')
        ->toContain('portfolio/contact-guide lesson where-am-i-typing preview_html')
        ->and(substr_count($output, 'Kept'))->toBe(5);
});

// ───────────────────────── The seeders ─────────────────────────

it('refuses to seed the lessons again on a database that has them', function (string $seeder) {
    $before = [Stage::all()->toArray(), StageGuide::all()->toArray(), StageBuild::all()->toArray()];

    expect(fn () => $this->seed($seeder))->toThrow(RuntimeException::class, 'Change them with a migration, not db:seed');
    expect([Stage::all()->toArray(), StageGuide::all()->toArray(), StageBuild::all()->toArray()])->toBe($before);
})->with([StageSeeder::class, StageGuideSeeder::class, StageBuildSeeder::class]);

it('seeds again only when ALLOW_LESSON_RESEED is set, e.g. on a throwaway copy', function () {
    config(['app.allow_lesson_reseed' => true]);

    $this->seed([StageSeeder::class, StageGuideSeeder::class, StageBuildSeeder::class]);

    expect(StageGuide::count())->toBe(12);
});

// ───────────────────────── Preview HTML in the admin ─────────────────────────

/**
 * Saves the hero guide's editor form with this preview HTML for "A color or a picture behind".
 */
function saveHeroPreview(Stage $stage, string $html): TestResponse
{
    $guide = $stage->guide()->firstOrFail();

    return test()->from(route('admin.content.edit', $stage))->put(route('admin.content.guide.update', $stage), [
        ...$guide->only(['objective_en', 'objective_ar', 'estimated_minutes']),
        ...collect(['concepts_en', 'concepts_ar', 'requirements_en', 'requirements_ar'])->mapWithKeys(fn (string $field): array => [$field => implode("\n", $guide->{$field})])->all(),
        'lesson_preview' => ['a-color-or-a-picture-behind' => $html],
    ]);
}

it('lets the admin change the preview HTML of a css lesson, and learners get it', function () {
    $this->actingAs(User::factory()->admin()->create());

    $this->get(route('admin.content.edit', $this->heroGuide))
        ->assertOk()
        ->assertSee('name="lesson_preview[a-color-or-a-picture-behind]"', false)
        ->assertSee('Result page HTML')
        ->assertDontSee('name="lesson_preview[name-sentence-button]"', false); // an HTML lesson is its own page

    saveHeroPreview($this->heroGuide, "<section class=\"hero\">\r\n  <h1>Mine</h1>\r\n</section>")->assertSessionHasNoErrors();

    expect(GuideLessonPreview::sole()->preview_html)->toBe("<section class=\"hero\">\n  <h1>Mine</h1>\n</section>")
        ->and(heroLesson($this->heroGuide, 'a-color-or-a-picture-behind')['preview_html'])->toBe("<section class=\"hero\">\n  <h1>Mine</h1>\n</section>")
        ->and(heroLesson($this->heroGuide, 'make-a-button')['preview_html'])->toContain('color:darkslategray;');
});

it('goes back to the lesson\'s own preview HTML when the admin sends it unchanged or empty', function (string $sent) {
    $this->actingAs(User::factory()->admin()->create());
    GuideLessonPreview::create(['stage_id' => $this->heroGuide->id, 'lesson_key' => 'a-color-or-a-picture-behind', 'preview_html' => '<p>Mine</p>']);
    $own = collect($this->heroGuide->guide->lessons)->first(fn ($lesson) => GuideLessonTexts::key($lesson) === 'a-color-or-a-picture-behind')['preview_html'];

    saveHeroPreview($this->heroGuide, $sent === 'own' ? $own : '')->assertSessionHasNoErrors();

    expect(GuideLessonPreview::count())->toBe(0);
})->with(['own', 'empty']);
