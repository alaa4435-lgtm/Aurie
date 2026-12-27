<?php

use App\ActivityAction;
use App\Models\ActivityLog;
use App\Models\Stage;
use App\Models\User;
use App\Support\StageEditorVersion;
use App\Support\StageNames;
use Database\Seeders\StageBuildSeeder;
use Database\Seeders\StageGuideSeeder;
use Database\Seeders\StageSeeder;
use Database\Seeders\TemplateSeeder;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;

/**
 * The name of a stage in the stage editor: a box per language, stored only when it differs from the original.
 */
beforeEach(function () {
    $this->withoutVite();
    $this->seed([TemplateSeeder::class, StageSeeder::class, StageGuideSeeder::class, StageBuildSeeder::class]);
    $this->stage = Stage::query()->where('slug', 'navbar-guide')->firstOrFail();
    $this->admin = User::factory()->admin()->create();
    $this->actingAs($this->admin);
});

/**
 * @param  array<string, mixed>  $fields
 */
function saveName(array $fields, ?Stage $stage = null): TestResponse
{
    $stage ??= test()->stage;
    $guide = $stage->guide()->firstOrFail();

    return test()->from(route('admin.content.edit', $stage))->put(route('admin.content.guide.update', $stage), [
        ...$guide->only(['objective_en', 'objective_ar', 'estimated_minutes']),
        ...collect(['concepts_en', 'concepts_ar', 'requirements_en', 'requirements_ar'])->mapWithKeys(fn (string $field): array => [$field => implode("\n", $guide->{$field})])->all(),
        ...$fields,
    ]);
}

/** The stored names of a part: [en, ar]. */
function storedNames(string $part = 'navbar'): array
{
    return array_values(Stage::query()->where('slug', $part.'-guide')->firstOrFail()->only(['name_en', 'name_ar']));
}

function nameBox(string $locale, ?Stage $stage = null): string
{
    return Str::before(Str::after(test()->get(route('admin.content.edit', $stage ?? test()->stage))->assertOk()->getContent(), '<div data-locale="'.$locale.'" data-text-block="stage_name">'), '<div data-locale=');
}

it('offers the name in both languages, starting from the original', function () {
    foreach (['en', 'ar'] as $locale) {
        $original = __('catalog.stages.navbar', [], $locale);

        expect(nameBox($locale))->toContain('name="stage_name_'.$locale.'"')
            ->toContain('value="'.$original.'"')->toContain('data-default="'.$original.'"')
            ->toContain('data-reset-text="stage_name_'.$locale.'"')
            ->toMatch('/<button[^>]*class="[^"]*\bhidden\b/')
            ->not->toContain('stage_name_'.$locale.'-help');
    }
});

it('saves a name, shows it as edited, and logs one change of the stage', function () {
    $log = ActivityLog::query()->where('action', ActivityAction::GuideUpdated->value);

    saveName(['stage_name_en' => '  Site   Menu ', 'stage_name_ar' => __('catalog.stages.navbar', [], 'ar')])->assertSessionHasNoErrors()->assertRedirect(route('admin.content.edit', $this->stage));

    expect(storedNames())->toBe(['Site Menu', null])
        ->and(nameBox('en'))->toContain('value="Site Menu"')->toContain('data-default="Navigation Bar"')->not->toMatch('/<button[^>]*class="[^"]*\bhidden\b/')
        ->and($log->count())->toBe(1)
        // The row keeps the stored title, so it always follows the name of today
        ->and($log->first()->description)->toBe($this->stage->title)
        ->and($log->first()->details())->toBe('Site Menu');

    // Saving the same again changes nothing
    saveName(['stage_name_en' => 'Site Menu', 'stage_name_ar' => __('catalog.stages.navbar', [], 'ar')])->assertSessionHasNoErrors();
    expect($log->count())->toBe(1);
});

it('brings the original back with "Restore original" or an empty box', function (?string $sent) {
    StageNames::save($this->stage, ['en' => 'Site Menu', 'ar' => 'قائمة الموقع']);

    saveName(['stage_name_en' => $sent, 'stage_name_ar' => 'قائمة الموقع'])->assertSessionHasNoErrors();

    expect(storedNames())->toBe([null, 'قائمة الموقع'])
        ->and($this->stage->fresh()->localizedTitle())->toBe('Navigation Bar');
})->with(['Navigation Bar', '', null]);

it('says that "hero" and "footer" are one name for both projects, and changes it in both', function (string $locale) {
    app()->setLocale($locale);
    session(['locale' => $locale]);
    $heroes = Stage::query()->where('slug', 'hero-guide')->orderBy('id')->get();
    $projects = implode($locale === 'ar' ? '، ' : ', ', [__('catalog.templates.portfolio.name'), __('catalog.templates.landing-page.name')]);

    foreach ($heroes as $hero) {
        expect(nameBox($locale, $hero))->toContain(e(__('admin.content.stage_name_shared', ['projects' => $projects])));
    }

    saveName(['stage_name_'.$locale => 'New 1'], $heroes[0])->assertSessionHasNoErrors();
    expect(nameBox($locale, $heroes[1]))->toContain('value="New 1"');
})->with(['en', 'ar']);

it('refuses a name that is too long and keeps what was typed', function () {
    $long = str_repeat('a', StageNames::MAX_LENGTH + 1);

    saveName(['stage_name_en' => $long])->assertSessionHasErrors('stage_name_en');
    expect(storedNames())->toBe([null, null]);

    $this->followingRedirects();
    $page = saveName(['stage_name_en' => $long])->assertOk()->getContent();
    expect(Str::before(Str::after($page, 'data-text-block="stage_name">'), '<div data-locale='))->toContain('id="stage_name_en-error"')->toContain('value="'.$long.'"');
});

it('refuses a name that is not a text', function () {
    saveName(['stage_name_en' => ['x']])->assertSessionHasErrors('stage_name_en');
});

it('keeps the names when a form does not send them', function () {
    StageNames::save($this->stage, ['en' => 'Site Menu']);

    saveName([])->assertSessionHasNoErrors();
    expect(storedNames()[0])->toBe('Site Menu');
});

it('does not overwrite a name another admin saved in between, from the other project too', function () {
    [$portfolio, $landing] = Stage::query()->where('slug', 'hero-guide')->orderBy('id')->get()->all();
    $version = StageEditorVersion::of($portfolio);
    saveName(['stage_name_en' => 'Theirs'], $landing)->assertSessionHasNoErrors();

    saveName(['stage_name_en' => 'Mine', 'loaded_version' => $version], $portfolio)->assertSessionHas('stage_changed');
    expect(storedNames('hero'))->toBe(['Theirs', null]);
});

it('stores nothing when the editor only asks before the save', function () {
    $guide = $this->stage->guide;
    $this->putJson(route('admin.content.guide.check', $this->stage), [
        ...$guide->only(['objective_en', 'objective_ar', 'estimated_minutes']),
        ...collect(['concepts_en', 'concepts_ar', 'requirements_en', 'requirements_ar'])->mapWithKeys(fn (string $field): array => [$field => implode("\n", $guide->{$field})])->all(),
        'stage_name_en' => 'Site Menu',
    ])->assertOk();

    expect(storedNames())->toBe([null, null]);
});

it('never changes the file names, and is closed to learners', function () {
    // The form has no field for a file name, and one that is sent is refused
    saveName(['workspace' => ['files' => ['html' => 'home.html']]])->assertSessionHasErrors('workspace');
    saveName(['stage_name_en' => 'Site Menu'])->assertSessionHasNoErrors();
    expect(__('workspace.focus.files'))->toMatchArray(['html' => 'index.html', 'css' => 'style.css'])
        ->and($this->get(route('admin.content.edit', $this->stage))->getContent())->not->toMatch('/<(input|textarea)[^>]*value="index\.html"/');

    $this->actingAs(workspaceLearner());
    saveName(['stage_name_en' => 'Hacked'])->assertForbidden();
    expect(storedNames()[0])->toBe('Site Menu');
});

it('puts the unsaved count under "Save all" on a phone, so it never covers a long stage name', function () {
    $page = $this->actingAs($this->admin)->get(route('admin.content.edit', $this->stage))->assertOk()->getContent();
    $group = Str::before(Str::after($page, '<div class="flex shrink-0 flex-col-reverse items-end gap-1.5 sm:flex-row sm:items-center sm:gap-3" data-save-group>'), '</button>');

    expect($group)->toContain('data-unsaved')->toContain('data-save-all')
        ->and($page)->toContain('<h1 class="break-words ');
});
