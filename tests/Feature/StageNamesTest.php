<?php

use App\ActivityAction;
use App\Http\Resources\StageProgressResource;
use App\Models\ActivityLog;
use App\Models\Certificate;
use App\Models\Stage;
use App\Models\StageProgress;
use App\Models\User;
use App\Services\AiAssistantService;
use App\Support\StageNames;
use Database\Seeders\StageBuildSeeder;
use Database\Seeders\StageGuideSeeder;
use Database\Seeders\StageSeeder;
use Database\Seeders\TemplateSeeder;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

/**
 * A stage name the admin wrote (stages.name_en, stages.name_ar) is shown everywhere the stage is named,
 * in its own language only; without one the original from the language files is shown.
 */
beforeEach(function () {
    $this->withoutVite();
    $this->seed([TemplateSeeder::class, StageSeeder::class, StageGuideSeeder::class, StageBuildSeeder::class]);
    $this->learner = workspaceLearner();
    $this->admin = User::factory()->admin()->create();
});

const NEW_NAMES = ['en' => 'Top <Area> & More', 'ar' => 'أعلى <الموقع> & أكثر'];

function partStage(string $part): Stage
{
    return Stage::query()->where('slug', $part.'-guide')->firstOrFail();
}

function renamePart(string $part): void
{
    StageNames::save(partStage($part), NEW_NAMES);
}

/** The page in a language, where the new name is escaped like any text and the original one is gone. */
function namedPage(string $locale, string $url, User $user, array $session = []): string
{
    app()->setLocale($locale);
    $html = test()->actingAs($user)->withSession(['locale' => $locale, ...$session])->get($url)->assertOk()->getContent();
    expect($html)->toContain(e(NEW_NAMES[$locale]))->not->toContain('<Area>')->not->toContain('<الموقع>');

    return $html;
}

it('shows the new name on the roadmap, the guide and the workspace', function (string $locale) {
    renamePart('navbar');
    $project = workspaceProject($this->learner);
    $project->stageProgress()->update(['status' => StageProgress::STATUS_COMPLETED]);
    [$guide, $build] = [workspaceStep($project, 'navbar-guide'), workspaceStep($project, 'navbar-build')];
    $name = e(NEW_NAMES[$locale]);
    $old = __('catalog.stages.navbar', [], $locale);

    expect(namedPage($locale, route('projects.show', $project), $this->learner))->toContain("1. {$name}")->not->toContain("1. {$old}");

    $page = namedPage($locale, route('stage-guide.show', [$project, $guide->stage]), $this->learner);
    expect($page)->toContain("<title>{$name}")
        ->toMatch('/<h1[^>]*>'.preg_quote($name, '/').'<\/h1>/u')
        ->toContain('<span class="font-semibold text-[#F6DBC0]">'.$name.'</span>')
        ->toContain('data-title="'.$name.'"');

    $page = namedPage($locale, route('workspace.show', [$project, $build->stage]), $this->learner);
    expect($page)->toContain(' | '.$name.' · Aurie</title>')
        ->and(Str::between($page, 'data-workspace-title', '</h1>'))->toContain($name)->not->toContain($old);
})->with(['en', 'ar']);

it('shows the new name on certificates: the page, the dialog and the profile, the issued ones too', function (string $locale) {
    $project = workspaceProjectAtStageZeroBuild($this->learner);
    $build = workspaceStep($project, 'intro-web-dev-build');
    finishStep($build);
    $certificate = Certificate::sole();
    renamePart('intro-web-dev');
    $name = e(NEW_NAMES[$locale]);
    $old = __('catalog.stages.intro-web-dev', [], $locale);

    expect(namedPage($locale, route('certificates.show', $certificate), $this->learner))->toContain("<title>{$name} | ")->not->toContain($old);
    expect(namedPage($locale, route('projects.show', $project), $this->learner, ['stage-completed' => $build->id]))
        ->toContain(e(__('certificate.dialog_text', ['stage' => NEW_NAMES[$locale]], $locale)));
    expect(namedPage($locale, route('profile.show', ['username' => $this->learner->username, 'tab' => 'certificates']), $this->learner))->not->toContain($old);
})->with(['en', 'ar']);

it('shows the new name on the home page: the first screen and the drawing of the website', function (string $locale) {
    renamePart('navbar');
    app()->setLocale($locale);
    $html = $this->withSession(['locale' => $locale])->get(route('welcome'))->assertOk()->getContent();
    $name = e(NEW_NAMES[$locale]);

    expect($html)->toContain(e(__('workspace.demo_stage', ['number' => 1, 'name' => NEW_NAMES[$locale]], $locale)))
        ->and(Str::between($html, 'build-block build-navbar', '</li>'))->toContain($name)
        ->and(Str::between($html, 'build-block build-hero', '</li>'))->toContain(__('catalog.stages.hero', [], $locale));
})->with(['en', 'ar']);

it('shows the new name in the admin content list, editor and preview', function (string $locale) {
    renamePart('hero');
    $name = e(NEW_NAMES[$locale]);
    $stages = Stage::query()->where('slug', 'hero-guide')->get();

    // "hero" is one name for both projects
    expect($stages)->toHaveCount(2);
    $list = namedPage($locale, route('admin.content.index'), $this->admin);

    foreach ($stages as $stage) {
        expect(Str::between($list, 'data-content-stage="'.$stage->id.'"', '</a>'))->toContain($name)
            ->and(namedPage($locale, route('admin.content.edit', $stage), $this->admin))->toContain("<title>{$name} | ")->toContain('aria-current="page">'.$name.'</span>')
            ->and(namedPage($locale, route('admin.content.preview', $stage), $this->admin))->toContain("<title>{$name}");
    }
})->with(['en', 'ar']);

it('shows the new name in the activity log and on the page of a user, old rows too, and leaves project titles alone', function (string $locale) {
    $log = fn (ActivityAction $action, User $user, string $details) => ActivityLog::query()->create(['user_id' => $user->id, 'action' => $action->value, 'description' => $details]);
    $log(ActivityAction::StageCompleted, $this->learner, 'Hero · Contact · Hero Section');
    $log(ActivityAction::GuideCompleted, $this->learner, 'My landing page · Hero');
    $log(ActivityAction::ProjectCreated, $this->learner, 'Hero Section');
    $log(ActivityAction::ResourceAdded, $this->admin, 'Hero Section · Hero');
    $log(ActivityAction::WorkspaceUpdated, $this->admin, 'Hero ('.Stage::query()->where('title', 'Hero')->firstOrFail()->template->name.') · Step 1');
    renamePart('hero');
    $name = e(NEW_NAMES[$locale]);

    $page = namedPage($locale, route('admin.activity.index'), $this->admin);
    expect($page)->toContain("<bdi>Hero · Contact · {$name}</bdi>")
        ->toContain("<bdi>My landing page · {$name}</bdi>")
        ->toContain('<bdi>Hero Section</bdi>')
        ->toContain("<bdi>{$name} · Hero</bdi>")
        ->toContain("<bdi>{$name} (".__('catalog.templates.landing-page.name', [], $locale).') · Step 1</bdi>');

    // The filter for stage events lists them with the new name
    expect(namedPage($locale, route('admin.activity.index', ['group' => 'stages']), $this->admin))->toContain("<bdi>My landing page · {$name}</bdi>")->not->toContain('<bdi>Hero Section</bdi>');
    expect(namedPage($locale, route('admin.users.show', $this->learner), $this->admin))->toContain("My landing page · {$name}");
})->with(['en', 'ar']);

it('uses the new name in the message about a stage to fix, the project data and the AI mentor', function (string $locale) {
    renamePart('hero');
    app()->setLocale($locale);
    $project = workspaceProject($this->learner);
    $project->stageProgress()->update(['status' => StageProgress::STATUS_COMPLETED]);
    $project->update(['status' => 'completed']);

    foreach ($project->stageProgress()->with('stage')->get() as $step) {
        if ($step->stage->isBuild() && $step->stage->template_id !== null && $step->stage->slug !== 'hero-build') {
            $step->update(partPassingCode('portfolio', $step->stage->partSlug()));
        }
    }

    $this->actingAs($this->learner)->withSession(['locale' => $locale])->postJson(route('projects.publish', $project))
        ->assertJsonPath('fix.message', __('project.complete.fix_stage', ['stage' => NEW_NAMES[$locale]], $locale));

    $step = workspaceStep($project, 'hero-build');
    expect((new StageProgressResource($step))->resolve()['title'])->toBe(NEW_NAMES[$locale]);

    $prompt = (new ReflectionMethod(AiAssistantService::class, 'prompt'))->invoke(app(AiAssistantService::class), 'explain', $step->stage->buildSpec, []);
    expect($prompt)->toContain('Stage: '.NEW_NAMES[$locale]);
})->with(['en', 'ar']);

it('keeps the original in a language without a new name, and for every other stage', function () {
    StageNames::save(partStage('hero'), ['en' => 'Big Welcome', 'ar' => '']);

    foreach (['en', 'ar'] as $locale) {
        app()->setLocale($locale);
        request()->attributes->remove(StageNames::class);

        foreach (Stage::all() as $stage) {
            $part = $stage->partSlug();
            $name = $part === 'hero' && $locale === 'en' ? 'Big Welcome' : __("catalog.stages.{$part}");
            expect($stage->localizedTitle())->toBe($name)->and(StageNames::of($part))->toBe($name);
        }
    }

    // A part without a name in the language files keeps its stored title
    expect((new Stage(['slug' => 'a-new-part-guide', 'title' => 'Stored title']))->localizedTitle())->toBe('Stored title');
});

it('stores only what differs from the original, in every step of the part, and nothing after it is restored', function () {
    $hero = partStage('hero');
    $original = __('catalog.stages.hero', [], 'en');
    $stored = fn (): array => Stage::query()->whereNotNull('name_en')->orWhereNotNull('name_ar')->pluck('name_en', 'slug')->all();

    expect(StageNames::save($hero, ['en' => $original, 'ar' => '']))->toBeFalse()
        ->and($stored())->toBe([])
        ->and(StageNames::save($hero, ['en' => 'Big Welcome']))->toBeTrue()
        ->and($stored())->toEqualCanonicalizing(['hero-guide' => 'Big Welcome', 'hero-build' => 'Big Welcome'])
        // Guide and workspace, in both projects
        ->and(Stage::query()->where('name_en', 'Big Welcome')->count())->toBe(4)
        ->and(StageNames::save($hero, ['en' => 'Big Welcome']))->toBeFalse()
        ->and(StageNames::save($hero, ['en' => $original]))->toBeTrue()
        ->and($stored())->toBe([])
        // The stored title and the language files stay the originals
        ->and($hero->fresh()->title)->toBe('Hero Section');
});

it('names stages through StageNames only, never straight from the language files', function () {
    $direct = [];

    foreach (['app', 'resources/views'] as $folder) {
        foreach (File::allFiles(base_path($folder)) as $file) {
            if ($file->getFilename() !== 'StageNames.php' && str_contains($file->getContents(), 'catalog.stages')) {
                $direct[] = $file->getRelativePathname();
            }
        }
    }

    expect($direct)->toBe([]);
});

it('never cuts the name on the first screen of a guide: what does not fit is cut at the end', function () {
    $this->actingAs($this->admin)->get(route('admin.content.preview', partStage('navbar')))->assertOk()
        ->assertSee('padding-block: clamp(16px, 4vh, 56px); align-content: safe center; }', false);
});
