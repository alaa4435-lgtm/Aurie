<?php

use App\Models\GuideLessonStructure;
use App\Models\Stage;
use App\Models\StageBuild;
use App\Models\StageGuide;
use App\Models\Template;
use App\Models\User;
use App\Services\PictureService;
use App\Services\ProjectGeneratorService;
use App\Services\ProjectProgressService;
use App\Services\StageBuildVerifier;
use App\Support\GuideExamplePictures;
use App\Support\GuideLessonTexts;
use App\Support\GuideTryGoals;
use App\Support\LessonUpdater;
use Database\Seeders\StageBuildSeeder;
use Database\Seeders\StageGuideSeeder;
use Database\Seeders\StageSeeder;
use Database\Seeders\TemplateSeeder;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

/**
 * PART F: picture lessons. Every picture step but the Projects lesson (required since 2026-12-26) is optional: an optional lesson at the end of its guide and an
 * optional "make it yours" step in the workspace. Neither counts towards progress, the to-do list, Check my work
 * or the certificate, so a learner who skips them all still finishes a site with colours only.
 */
beforeEach(function () {
    $this->withoutVite();
    $this->seed([TemplateSeeder::class, StageSeeder::class, StageGuideSeeder::class, StageBuildSeeder::class]);
});

/** template, guide slug, lesson key, the CSS it teaches */
dataset('picture lessons', [
    'portfolio about' => ['portfolio', 'about-guide', 'your-photo-beside-the-words', 'border-radius: 50%;'],
    'portfolio projects' => ['portfolio', 'projects-guide', 'photos-in-your-cards', 'object-fit: cover;'],
    'landing hero' => ['landing-page', 'hero-guide', 'a-picture-beside-the-words', 'flex-wrap: wrap;'],
    'landing features' => ['landing-page', 'features-guide', 'a-picture-on-each-card', 'object-fit: cover;'],
    'landing sign-up' => ['landing-page', 'cta-guide', 'a-picture-beside-the-form', 'flex-wrap: wrap;'],
]);

dataset('optional picture lessons', [
    'portfolio about' => ['portfolio', 'about-guide'],
    'landing hero' => ['landing-page', 'hero-guide'],
    'landing features' => ['landing-page', 'features-guide'],
    'landing sign-up' => ['landing-page', 'cta-guide'],
]);

function pictureStage(string $template, string $slug): Stage
{
    return Stage::query()->where('slug', $slug)->whereHas('template', fn ($query) => $query->where('slug', $template))->firstOrFail();
}

function pictureMigration(): object
{
    return require database_path('migrations/2026_12_25_100100_make_picture_lessons_live.php');
}

it('ends the guide with a picture lesson that uses a name from My pictures and explains alt', function (string $template, string $slug, string $key, string $css) {
    $guide = pictureStage($template, $slug)->guide;
    $lesson = collect($guide->lessons)->last();

    preg_match_all('/<img\b[^>]*>/', $lesson['preview_html'], $images);

    expect(GuideLessonTexts::key($lesson))->toBe($key)
        ->and($lesson['optional'] ?? false)->toBe($key !== 'photos-in-your-cards')
        ->and($lesson['code'])->toContain($css)
        ->and($images[0])->not->toBeEmpty()
        // every picture has a bare name from My pictures and an alt text
        ->and(collect($images[0])->every(fn (string $img) => preg_match('/src="(starter-[a-z]+\.jpg)"/', $img, $src) === 1 && isset(GuideExamplePictures::PICTURES[$src[1]]) && preg_match('/alt="[^"]+"/', $img) === 1))->toBeTrue()
        // one plain sentence about alt, in both languages
        ->and($lesson['intro_en'])->toContain('alt describes the picture for people who cannot see it.')
        ->and($lesson['intro_ar'])->toContain('alt يصف الصورة لمن لا يستطيع رؤيتها.')
        // a starter photo name works when copied as it is; the learner may write their own picture's name instead
        ->and($lesson['intro_en'])->toContain('or use the name of your own uploaded picture.')->toMatch('/src="starter-[a-z]+\.jpg"/')
        ->and($lesson['steps'])->not->toBeEmpty()
        ->and(count($lesson['explain_en']))->toBeGreaterThanOrEqual(4)->toBeLessThanOrEqual(7)
        ->and(GuideTryGoals::for($guide, $lesson))->not->toBeEmpty();
})->with('picture lessons');

it('shows a drawn picture for each example name in the lesson result', function (string $template, string $slug) {
    $guide = pictureStage($template, $slug)->guide;
    $document = $guide->lessonDocument(collect($guide->lessons)->last());

    expect($document)->not->toMatch('/src="[a-z0-9-]+\.jpg"/')
        ->toMatch('#src="[^"]+/(learn-assets|images/guide)/[a-z-]+\.svg"#');
    foreach (GuideExamplePictures::PICTURES as $path) {
        expect(public_path($path))->toBeFile();
    }
})->with('picture lessons');

it('never counts an optional lesson: not required, not recordable, not in the guide progress', function (string $template, string $slug) {
    $learner = User::factory()->create();
    $project = app(ProjectGeneratorService::class)->generate($learner, Template::where('slug', $template)->firstOrFail(), 'Pictures');
    $progress = $project->stageProgress()->whereHas('stage', fn ($query) => $query->where('id', pictureStage($template, $slug)->id))->firstOrFail();
    $progress->update(['status' => 'in_progress']);
    $service = app(ProjectProgressService::class);
    $optional = count($progress->stage->guide->lessons) - 1;

    expect($service->requiredTries($progress))->not->toContain($optional)
        ->toHaveCount($optional);

    // trying every other lesson leaves nothing missing
    foreach ($service->requiredTries($progress) as $lesson) {
        $service->recordTry($progress->fresh(), $lesson);
    }
    expect($service->missingTries($progress->fresh()))->toBe([]);

    $this->actingAs($learner)->postJson(route('stage-progress.tries', $progress), ['lesson' => $optional])->assertStatus(422);

    $html = $this->actingAs($learner)->get(route('stage-guide.show', [$project, $progress->stage]))->assertSuccessful()->getContent();

    expect(substr_count($html, 'data-requires-try data-tried'))->toBe($optional)
        ->and($html)->toContain('data-optional-chip')
        ->and($html)->toContain('('.__('stages.optional').')')
        // the optional lesson stays outside "N of M lessons" and "Lesson N of M"
        ->and($html)->toContain(e(__('stages.focus.lessons_done', ['done' => 0, 'total' => $optional])))
        ->and($html)->toContain(e(__('stages.lesson_of', ['current' => $optional, 'total' => $optional])))
        ->and($html)->not->toContain(e(__('stages.lesson_of', ['current' => $optional + 1, 'total' => $optional + 1])))
        ->and($html)->toContain('data-optional-slide');
})->with('optional picture lessons');

it('counts and requires the photo lesson of the Projects guide like every lesson', function (string $locale) {
    $learner = User::factory()->create();
    $project = app(ProjectGeneratorService::class)->generate($learner, Template::where('slug', 'portfolio')->firstOrFail(), 'Pictures');
    $progress = $project->stageProgress()->whereHas('stage', fn ($query) => $query->where('id', pictureStage('portfolio', 'projects-guide')->id))->firstOrFail();
    $progress->update(['status' => 'in_progress']);

    expect(app(ProjectProgressService::class)->requiredTries($progress))->toBe([0, 1, 2, 3]);

    $html = $this->actingAs($learner)->withSession(['locale' => $locale])->get(route('stage-guide.show', [$project, $progress->stage]))->assertSuccessful()->getContent();
    expect($html)->toContain(e(__('stages.lesson_of', ['current' => 4, 'total' => 4], $locale)))
        ->not->toContain('data-optional-slide')->not->toContain('data-optional-chip')
        ->not->toContain('Skip this lesson')->not->toContain('تخطَّ هذا الدرس');

    $this->postJson(route('stage-progress.tries', $progress), ['lesson' => 3])->assertSuccessful();
})->with(['en', 'ar']);

it('makes the photo lesson required on an install that has it as optional, once, and keeps the admin intro', function () {
    $append = collect(json_decode(File::get(database_path('migrations/data/lesson-updates/picture-lessons.json')), true))
        ->first(fn (array $entry) => $entry['stage'] === 'portfolio/projects-guide')['append'];
    $guide = pictureStage('portfolio', 'projects-guide')->guide;
    $seeded = $guide->lessons;
    $run = function (): string {
        ob_start();
        (require database_path('migrations/2026_12_26_130000_require_card_photos_lesson.php'))->up();

        return (string) ob_get_clean();
    };
    $last = fn (): array => collect($guide->fresh()->lessons)->last();

    // a fresh install: nothing to do
    expect($run())->toBe('')->and($guide->fresh()->lessons)->toBe($seeded);

    $guide->update(['lessons' => [...array_slice($seeded, 0, 3), $append]]);
    expect($last()['optional'])->toBeTrue()
        ->and($run())->toBe('')
        ->and(array_filter($last(), fn (mixed $value) => $value !== null))->toEqual(array_filter(end($seeded), fn (mixed $value) => $value !== null))
        ->and($run())->toBe('');

    $guide->update(['lessons' => [...array_slice($seeded, 0, 3), [...$append, 'intro_en' => 'My own words.']]]);
    expect($run())->toContain('photos-in-your-cards intro_en')
        ->and($last()['intro_en'])->toBe('My own words.')
        ->and($last()['optional'])->toBeNull();
});

it('gives the workspaces with a picture an optional step, and the Navbar, Header and Footers none', function () {
    $withExtras = StageBuild::with('stage.template')->get()
        ->filter(fn (StageBuild $build) => filled($build->extras))
        ->map(fn (StageBuild $build) => ($build->stage->template?->slug ?? 'shared').'/'.$build->stage->slug)
        ->sort()->values()->all();

    // Stage 0's optional step is about the language of the site (PART G), not a picture
    expect($withExtras)->toBe([
        'landing-page/cta-build', 'landing-page/features-build', 'landing-page/hero-build',
        'portfolio/about-build', 'portfolio/hero-build', 'portfolio/projects-build', 'shared/intro-web-dev-build',
    ]);
});

it('writes each optional step with a name from My pictures, in both languages', function (string $template, string $part, string $name) {
    $build = pictureStage($template, "{$part}-build")->buildSpec;
    $all = collect($build->extras)->flatten(1);

    expect($all)->not->toBeEmpty()
        ->and($all->every(fn (array $extra) => filled($extra['en']) && filled($extra['ar'])))->toBeTrue()
        ->and($all->pluck('en')->implode(' '))->toContain($name);

    // a step that adds an <img> also says what alt is for
    $html = collect($build->extras['html'] ?? []);
    expect($html->every(fn (array $extra) => str_contains($extra['en'], 'alt="') && str_contains($extra['en'], 'alt describes the picture for people who cannot see it.')))->toBeTrue();
})->with([
    'portfolio hero' => ['portfolio', 'hero', 'url("starter-sunset.jpg")'],
    'portfolio about' => ['portfolio', 'about', 'src="starter-portrait.jpg"'],
    'portfolio projects' => ['portfolio', 'projects', 'src="starter-desk.jpg"'],
    'landing hero' => ['landing-page', 'hero', 'src="starter-plants.jpg"'],
    'landing features' => ['landing-page', 'features', 'src="starter-phone.jpg"'],
    'landing sign-up' => ['landing-page', 'cta', 'src="starter-plants.jpg"'],
]);

it('keeps the optional steps out of the to-do list and Check my work', function () {
    $build = pictureStage('portfolio', 'about-build')->buildSpec;
    $result = app(StageBuildVerifier::class)->verify($build, ['html' => '', 'css' => '', 'js' => '']);
    $messages = collect($result['tabs'])->flatMap(fn (array $tab) => collect($tab['checks'])->pluck('message'))->implode(' ');

    expect($messages)->not->toContain('starter-portrait.jpg')
        ->and(collect($build->checks)->flatten(4)->filter(fn ($value) => is_string($value) && str_contains($value, 'starter-portrait.jpg')))->toBeEmpty();
});

it('shows the optional steps under the to-do list of their file', function (string $locale) {
    $learner = workspaceLearner();
    $project = workspaceProject($learner);
    foreach (['intro-web-dev-guide', 'intro-web-dev-build', 'navbar-guide', 'navbar-build', 'hero-guide', 'hero-build', 'about-guide', 'about-build', 'projects-guide'] as $slug) {
        finishStep(workspaceStep($project, $slug));
    }

    $html = $this->actingAs($learner)->withSession(['locale' => $locale])
        ->get(route('workspace.show', [$project, workspaceStep($project, 'projects-build')->stage]))->assertSuccessful()->getContent();

    expect($html)->toContain('data-extras="html"')->toContain('data-extras="css"')
        ->toContain(e(__('workspace.extras_title', [], $locale)))
        ->toContain('object-fit: cover')
        // the code inside the step reads left to right on Arabic pages too
        ->toContain('<code dir="ltr" style="unicode-bidi: isolate"');
})->with(['en', 'ar']);

it('keeps the photo rows working on a phone: they wrap or stack, and never get wider than the screen', function () {
    $lesson = fn (string $template, string $slug) => collect(pictureStage($template, $slug)->guide->lessons)->last();

    // the gallery: three equal photos in the auto-fit grid, which puts one card per row on a phone
    expect($lesson('portfolio', 'projects-guide')['code'])->toContain('width: 100%;')->toContain('height: 180px;')->toContain('object-fit: cover;')->toContain('border-radius: 8px;')->toContain('gap: 24px;')->toContain('minmax(240px, 1fr)')
        ->and($lesson('portfolio', 'projects-guide')['preview_html'])->toContain('repeat(auto-fit, minmax(160px, 1fr))')
        ->and($lesson('portfolio', 'about-guide')['code'])->toContain('flex-shrink: 0;')
        ->and($lesson('landing-page', 'hero-guide')['code'])->toContain('flex-wrap: wrap;')->toContain('max-width: 100%;')
        // a tall portrait never fills a phone screen
        ->toContain("max-height: 320px;\n  object-fit: cover;")
        ->and($lesson('landing-page', 'cta-guide')['code'])->toContain('flex-wrap: wrap;')->toContain('max-width: 100%;')
        ->and($lesson('landing-page', 'features-guide')['preview_html'])->toContain('@media (max-width: 600px) { .features { grid-template-columns: 1fr; } }');
});

it('makes the picture lessons and steps live once, keeps what the admin changed, and leaves a fresh install alone', function () {
    // an install from before PART F: no picture lessons, no optional steps
    foreach (['portfolio/about-guide', 'portfolio/projects-guide', 'landing-page/hero-guide', 'landing-page/features-guide', 'landing-page/cta-guide'] as $guide) {
        [$template, $slug] = explode('/', $guide);
        $row = pictureStage($template, $slug)->guide;
        $row->update(['lessons' => collect($row->lessons)->reject(fn (array $lesson) => $lesson['optional'] ?? false)->values()->all()]);
    }
    StageBuild::query()->update(['extras' => null]);

    // the admin already wrote their own optional step in the sign-up workspace
    $cta = pictureStage('landing-page', 'cta-build')->buildSpec;
    $cta->update(['extras' => ['css' => [['en' => 'My own idea.', 'ar' => 'فكرتي.']]]]);
    $aboutBefore = count(pictureStage('portfolio', 'about-guide')->guide->lessons);

    ob_start();
    pictureMigration()->up();
    $output = ob_get_clean();

    $about = pictureStage('portfolio', 'about-guide')->guide->lessons;

    expect($about)->toHaveCount($aboutBefore + 1)
        ->and(GuideLessonTexts::key(end($about)))->toBe('your-photo-beside-the-words')
        ->and(pictureStage('portfolio', 'about-build')->buildSpec->extras['css'][0]['en'])->toContain('border-radius: 50%')
        ->and($cta->fresh()->extras['css'][0]['en'])->toBe('My own idea.')
        ->and($output)->toContain('landing-page/cta-build extras');

    // a second run changes nothing
    $snapshot = DB::table('stage_guides')->pluck('lessons', 'id')->all();
    ob_start();
    pictureMigration()->up();
    ob_end_clean();

    expect(DB::table('stage_guides')->pluck('lessons', 'id')->all())->toBe($snapshot);
});

it('adds nothing on a fresh install, where the seeders already wrote the picture lessons', function () {
    $before = DB::table('stage_guides')->pluck('lessons', 'id')->all();

    expect((new LessonUpdater)->apply(['picture-lessons']))->toBe([])
        ->and(DB::table('stage_guides')->pluck('lessons', 'id')->all())->toBe($before);
});

it('keeps the migration data in step with the seeders', function () {
    $seeder = new StageGuideSeeder;
    $lessons = (fn () => $this->pictureLessons())->call($seeder);
    $data = collect(json_decode(File::get(database_path('migrations/data/lesson-updates/picture-lessons.json')), true));
    $normal = fn (mixed $value): string => json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

    foreach ($lessons as $template => $parts) {
        foreach ($parts as $part => $lesson) {
            $entry = $data->first(fn (array $entry) => $entry['stage'] === "{$template}/{$part}-guide" && isset($entry['append']));
            // the Projects lesson moved on: card-photos-required (tested above) makes it required
            $changed = $lesson['key'] === 'photos-in-your-cards' ? ['optional', 'intro_en', 'intro_ar'] : [];
            expect($normal(Arr::except($entry['append'], $changed)))->toBe($normal(Arr::except($lesson, $changed)));
        }
    }

    // the picture steps only: Stage 0's language step ("shared") goes live with PART G
    $extras = collect((new ReflectionClassConstant(StageBuildSeeder::class, 'EXTRAS'))->getValue())->except('shared')->all();
    foreach ($extras as $template => $parts) {
        foreach ($parts as $part => $value) {
            $entry = $data->first(fn (array $entry) => $entry['stage'] === "{$template}/{$part}-build");
            expect($normal($entry['new']))->toBe($normal($value));
        }
    }
});

it('keeps an admin lesson structure and never moves a lesson the learner already tried', function () {
    $stage = pictureStage('portfolio', 'about-guide');
    GuideLessonStructure::create(['stage_id' => $stage->id, 'lesson_key' => 'skills-as-tags', 'lines' => [], 'steps' => []]);
    $keys = collect($stage->guide->lessons)->map(fn (array $lesson) => GuideLessonTexts::key($lesson))->all();

    expect(array_slice($keys, 0, 3))->toBe(['a-few-words-about-you', 'a-row-of-skills', 'skills-as-tags'])
        ->and(end($keys))->toBe('your-photo-beside-the-words');
});

describe('starter photos', function () {
    beforeEach(function () {
        // tiny placeholders in a folder of their own, never the real one
        $this->folder = 'testing-starter-photos-'.uniqid();
        File::ensureDirectoryExists(public_path($this->folder));
        config(['pictures.starter_photos_folder' => $this->folder]);
        $pixel = base64_decode('/9j/4AAQSkZJRgABAQEASABIAAD/2wBDAP//////////////////////////////////////////////////////////////////////////////////////wAALCAABAAEBAREA/8QAFAABAAAAAAAAAAAAAAAAAAAACf/EABQQAQAAAAAAAAAAAAAAAAAAAAD/2gAIAQEAAD8AKp//2Q==');
        File::put(public_path("{$this->folder}/starter-desk.jpg"), $pixel);
        File::put(public_path("{$this->folder}/starter-plants.webp"), $pixel);
        File::put(public_path("{$this->folder}/starter-dusk.jpg"), $pixel); // the same name as a drawn background
        File::put(public_path("{$this->folder}/starter-notes.png"), $pixel); // not JPG or WebP
        File::put(public_path("{$this->folder}/desk.jpg"), $pixel); // no starter- prefix
    });

    afterEach(function () {
        File::deleteDirectory(public_path($this->folder));
    });

    it('lists the starter photos beside the starter backgrounds, JPG and WebP only, named starter-', function () {
        $starters = app(PictureService::class)->starters();

        expect($starters)->toHaveKeys(['starter-desk.jpg', 'starter-plants.webp', 'starter-dusk.jpg', 'starter-ink.jpg'])
            ->not->toHaveKeys(['starter-notes.png', 'desk.jpg'])
            ->and($starters['starter-desk.jpg'])->toBe(asset("{$this->folder}/starter-desk.jpg"))
            // a photo never replaces a background with the same name
            ->and($starters['starter-dusk.jpg'])->toBe(asset('images/starter/starter-dusk.jpg'));
    });

    it('shows them in My pictures with the starter dot and lets the code use their names', function () {
        $learner = workspaceLearner();
        $project = workspaceProject($learner);
        foreach (['intro-web-dev-guide', 'intro-web-dev-build', 'navbar-guide', 'navbar-build', 'hero-guide', 'hero-build', 'about-guide'] as $slug) {
            finishStep(workspaceStep($project, $slug));
        }

        $starters = $this->actingAs($learner)->getJson(route('pictures.index'))->assertSuccessful()->json('starters');
        expect($starters['starter-desk.jpg'] ?? null)->toBe(asset("{$this->folder}/starter-desk.jpg"));

        $html = $this->actingAs($learner)->get(route('workspace.show', [$project, workspaceStep($project, 'about-build')->stage]))->assertSuccessful()->getContent();

        expect($html)->toContain('starter-plants.webp')
            ->and(app(PictureService::class)->mapFor($learner))->toHaveKey('starter-desk.jpg');
    });

    it('does not count them in the learner\'s picture limit', function () {
        $learner = User::factory()->create();

        expect(app(PictureService::class)->picturesOf($learner))->toHaveCount(0);
    });

    it('ships the 8 starter photos the lessons name: JPG, under 250 KB, no EXIF, each listed in LICENSES.md', function () {
        $folder = public_path('images/starter/photos');
        $names = ['starter-city.jpg', 'starter-desk.jpg', 'starter-food.jpg', 'starter-phone.jpg', 'starter-plants.jpg', 'starter-portrait.jpg', 'starter-sunset.jpg', 'starter-team.jpg'];
        $real = collect(File::files($folder))->map->getFilename()->reject(fn (string $name) => $name === 'LICENSES.md')->sort()->values()->all();
        $licences = File::get($folder.'/LICENSES.md');
        config(['pictures.starter_photos_folder' => 'images/starter/photos']); // this block points it at a test folder

        expect($real)->toBe($names)
            ->and(File::exists($folder.'/.gitkeep'))->toBeTrue()
            ->and(array_keys(app(PictureService::class)->starters()))->toContain(...$names);

        foreach ($names as $name) {
            $file = $folder.'/'.$name;
            [$width, $height, $type] = getimagesize($file);

            expect($type)->toBe(IMAGETYPE_JPEG, $name)
                ->and(filesize($file))->toBeLessThan(250 * 1024)
                ->and(str_contains(File::get($file), "Exif\0\0"))->toBeFalse($name.' has EXIF')
                ->and($licences)->toMatch('/^'.preg_quote($name, '/').' = \S/m');

            // the portrait is square (800), the others are 3:2 landscape
            $name === 'starter-portrait.jpg'
                ? expect([$width, $height])->toBe([800, 800])
                : expect(abs($width / $height - 1.5))->toBeLessThan(0.02, $name);
        }

        // every starter photo a lesson or an optional step names is one of them
        $used = collect([...StageGuide::all()->pluck('lessons')->flatten()->all(), ...StageBuild::all()->pluck('extras')->flatten()->all()])
            ->filter(fn ($value) => is_string($value))
            ->flatMap(fn (string $text) => preg_match_all('/starter-[a-z]+\.jpg/', $text, $found) ? $found[0] : [])
            ->unique()->sort()->values()->all();
        expect($names)->toContain(...$used);
    });
});

it('names a starter photo in every optional workspace step, with the own-picture choice in both languages', function () {
    $extras = StageBuild::all()->filter(fn (StageBuild $build) => filled($build->extras))
        ->flatMap(fn (StageBuild $build) => collect($build->extras)->flatten(1))
        ->filter(fn (array $extra) => str_contains($extra['en'], '.jpg'));

    expect($extras)->toHaveCount(6)
        ->and($extras->every(fn (array $extra) => preg_match('/"starter-[a-z]+\.jpg"/', $extra['en']) === 1
            && str_contains($extra['en'], 'or use the name of your own uploaded picture.')
            && str_contains($extra['ar'], 'أو استخدم اسم صورة رفعتها بنفسك.')))->toBeTrue();
});
