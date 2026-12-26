<?php

use App\Models\ActivityLog;
use App\Models\GuideLessonStructure;
use App\Models\Stage;
use App\Models\StageBuild;
use App\Models\User;
use App\Support\GuideLessonTexts;
use App\Support\WorkspaceChecks;
use Database\Seeders\StageBuildSeeder;
use Database\Seeders\StageGuideSeeder;
use Database\Seeders\StageSeeder;
use Database\Seeders\TemplateSeeder;

/**
 * The warning before a save that removes a name the workspace checks look for (stage-editor.js asks for it).
 */
beforeEach(function () {
    $this->withoutVite();
    $this->seed([TemplateSeeder::class, StageSeeder::class, StageGuideSeeder::class, StageBuildSeeder::class]);
    $this->admin = User::factory()->admin()->create();
    $this->guide = Stage::query()->where('slug', 'navbar-guide')->whereHas('template', fn ($query) => $query->where('slug', 'portfolio'))->firstOrFail();
    $this->spec = $this->guide->build->buildSpec;
});

/**
 * @param  array<string, mixed>  $fields
 * @return array<string, mixed>
 */
function mismatchForm(Stage $stage, array $fields = []): array
{
    $guide = $stage->guide;
    $lines = fn (string $field): string => implode("\r\n", $guide->{$field});

    return [
        ...$guide->only(['objective_en', 'objective_ar', 'estimated_minutes']),
        'concepts_en' => $lines('concepts_en'), 'concepts_ar' => $lines('concepts_ar'),
        'requirements_en' => $lines('requirements_en'), 'requirements_ar' => $lines('requirements_ar'),
        ...$fields,
    ];
}

it('says nothing about a stage that is saved as it is', function () {
    foreach (Stage::guides()->with(['guide', 'build.buildSpec'])->get() as $stage) {
        $spec = $stage->build->buildSpec;
        $form = mismatchForm($stage, [
            'lesson_code' => collect($stage->guide->lessons)->mapWithKeys(fn (array $lesson) => [GuideLessonTexts::key($lesson) => ''])->all(),
            'workspace' => [
                'instructions' => ['en' => $spec->instructions_en, 'ar' => $spec->instructions_ar],
                'starter' => collect($spec->visibleTabs())->mapWithKeys(fn (string $tab) => [$tab => $spec->{'starter_'.$tab}])->all(),
            ],
        ]);

        $this->actingAs($this->admin)->putJson(route('admin.content.guide.check', $stage), $form)->assertOk()->assertExactJson(['lost' => []]);
    }
});

it('names what the lesson code, the instructions and the starter code lose, and saves nothing', function () {
    $lessons = collect($this->guide->guide->lessons);
    $codes = $lessons->mapWithKeys(fn (array $lesson) => [GuideLessonTexts::key($lesson) => str_replace(['<nav', '</nav', 'nav '], ['<div', '</div', 'div '], $lesson['code'])]);
    $before = [$this->spec->fresh()->getAttributes(), $this->guide->guide->fresh()->getAttributes()];

    $lost = $this->actingAs($this->admin)->putJson(route('admin.content.guide.check', $this->guide), mismatchForm($this->guide, ['lesson_code' => $codes->all()]))
        ->assertOk()->json('lost');

    expect($lost)->toBe([['place' => __('admin.content.mismatch.lessons'), 'names' => ['<nav>']]])
        ->and([$this->spec->fresh()->getAttributes(), $this->guide->guide->fresh()->getAttributes()])->toBe($before)
        ->and(GuideLessonStructure::query()->count())->toBe(0)
        ->and(ActivityLog::query()->where('user_id', $this->admin->id)->count())->toBe(0);
});

it('notices a name that is gone from one file only', function (Closure $fields, string $place) {
    $lost = $this->actingAs($this->admin)->putJson(route('admin.content.guide.check', $this->guide), mismatchForm($this->guide, $fields->call($this)))->assertOk()->json('lost');

    expect($lost)->toBe([['place' => __('admin.content.mismatch.'.$place), 'names' => ['.logo']]]);
})->with([
    // The CSS lesson still says .logo
    'the HTML lesson' => [function () {
        $lesson = collect($this->guide->guide->lessons)->first(fn (array $lesson) => str_contains($lesson['code'], 'class="logo"'));

        return ['lesson_code' => [GuideLessonTexts::key($lesson) => str_replace('class="logo"', 'class="brand"', $lesson['code'])]];
    }, 'lessons'],
    'the HTML starter' => [function () {
        $this->spec->update(['starter_html' => '<nav class="top logo">logo</nav>', 'starter_css' => '.logo { color: gold; }']);

        return ['workspace' => ['starter' => ['html' => '<nav class="top">logo</nav>', 'css' => '.logo { color: gold; }']]];
    }, 'starter'],
]);

it('warns about instructions and starter code in the interface language', function () {
    $this->spec->update([
        'starter_html' => '<nav></nav>',
    ]);
    $form = mismatchForm($this->guide, ['workspace' => [
        'instructions' => ['en' => ['In index.html, write a menu.']],
        'checks' => ['html' => array_map(fn (array $check) => ['en' => 'Write the menu', 'ar' => $check['message_ar']], $this->spec->checks['html'])],
        'starter' => ['html' => '<div></div>'],
    ]]);

    $lost = $this->actingAs($this->admin)->withSession(['locale' => 'ar'])->putJson(route('admin.content.guide.check', $this->guide), $form)->assertOk()->json('lost');
    app()->setLocale('ar');

    $names = collect($lost)->pluck('names', 'place');

    expect($names->keys()->all())->toBe([__('admin.content.mismatch.instructions_en'), __('admin.content.mismatch.starter')])
        ->and($names[__('admin.content.mismatch.instructions_en')])->toContain('href="#about"')
        ->and($names[__('admin.content.mismatch.starter')])->toBe(['<nav>']);
});

it('never blocks the save itself', function () {
    $this->actingAs($this->admin)->put(route('admin.content.guide.update', $this->guide), mismatchForm($this->guide, ['workspace' => ['starter' => ['html' => '<p>Nothing the checks know</p>']]]))
        ->assertSessionHasNoErrors()->assertSessionHas('toast');

    expect(StageBuild::query()->find($this->spec->id)->starter_html)->toBe('<p>Nothing the checks know</p>');
});

it('answers administrators only, and leaves a wrong form to the normal save', function () {
    $this->actingAs(User::factory()->create())->putJson(route('admin.content.guide.check', $this->guide), mismatchForm($this->guide))->assertForbidden();
    $this->actingAs($this->admin)->putJson(route('admin.content.guide.check', $this->guide), mismatchForm($this->guide, ['objective_en' => '']))->assertUnprocessable();
    $this->putJson(route('admin.content.guide.check', $this->guide->build), mismatchForm($this->guide))->assertNotFound();
});

it('finds a name as code, not as an ordinary word', function (string $name, string $yes, string $no) {
    expect(WorkspaceChecks::isInCode($name, $yes))->toBeTrue()
        ->and(WorkspaceChecks::isInCode($name, $no))->toBeFalse();
})->with([
    ['<nav>', '<nav class="x">', '<navy>'],
    ['<a>', 'nav a:hover { color: gold; }', '<p>Pick a color</p>'],
    ['<a>', '<a href="#">', '<article>'],
    ['<h1>', "document.querySelector('h1')", '<h2>'],
    ['.logo', '<a class="brand logo">', '<a class="logo-font">'],
    ['.logo', '.logo { color: gold; }', '.my-logo {}'],
    ['#about', '<section id="about">', '<section id="about-me">'],
    ['href="#about"', "<a href='#about'>", '<a href="#about-me">'],
]);

it('finds a name in a sentence only when it is written as code', function (string $name, string $yes, string $no) {
    expect(WorkspaceChecks::isInText($name, $yes))->toBeTrue()
        ->and(WorkspaceChecks::isInText($name, $no))->toBeFalse();
})->with([
    ['<title>', 'Write a <title>.', 'Write a title.'],
    ['<a>', 'Add an <a>', 'Add a link'],
    ['<h1>', 'Give the h1 a color.', 'Give the title a color.'],
    ['.menu', 'Style .menu.', 'Style the menu.'],
    ['href="#about"', 'Link to #about', 'Link to about'],
]);

it('counts only tags and attributes in an HTML file', function (string $name, string $yes, string $no) {
    expect(WorkspaceChecks::isInCode($name, $yes, 'html'))->toBeTrue()
        ->and(WorkspaceChecks::isInCode($name, $no, 'html'))->toBeFalse();
})->with([
    ['<a>', '<li><a href="#">', "<p>It's a color, right</p>"],
    ['.logo', "<a class='brand logo'>", '<p>My logo</p>'],
    ['.logo', '<a class=logo>', '<a class="logo-font" id="logo">'],
    ['#about', '<section id="about">', '<a href="#about">'],
    ['href="#about"', '<a href="#about">', '<section id="about">'],
]);
