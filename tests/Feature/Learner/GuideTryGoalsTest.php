<?php

use App\Models\Stage;
use App\Models\StageGuide;
use App\Support\GuideLessonTexts;
use App\Support\GuideTryGoals;
use Database\Seeders\StageBuildSeeder;
use Database\Seeders\StageGuideSeeder;
use Database\Seeders\StageSeeder;
use Database\Seeders\TemplateSeeder;

/**
 * "Your turn" says Done only when the learner did what the challenge asks (the property and value it
 * names, their own words), not after any change: every challenge has a goal in GuideTryGoals.
 */
beforeEach(function () {
    $this->withoutVite();
    $this->seed([TemplateSeeder::class, StageSeeder::class, StageGuideSeeder::class, StageBuildSeeder::class]);
});

it('gives every "Your turn" challenge a goal', function () {
    $missing = StageGuide::query()->with('stage.template')->get()
        ->flatMap(fn (StageGuide $guide) => collect($guide->lessons ?? [])
            ->filter(fn (array $lesson) => (bool) ($lesson['preview'] ?? true))
            ->reject(fn (array $lesson) => GuideTryGoals::for($guide, $lesson) !== null)
            ->map(fn (array $lesson) => $guide->stage->slug.'/'.GuideLessonTexts::key($lesson)))
        ->values();

    expect($missing->all())->toBe([]);
});

it('has no goal left over for a lesson that no longer exists', function () {
    $keys = StageGuide::query()->with('stage.template')->get()
        ->flatMap(fn (StageGuide $guide) => collect($guide->lessons ?? [])
            ->map(fn (array $lesson) => ($guide->stage->template?->slug ?? 'shared').'/'.$guide->stage->slug.'/'.GuideLessonTexts::key($lesson)));

    expect(array_diff(array_keys(GuideTryGoals::all()), $keys->all()))->toBe([]);
});

it('checks the property and the value each css challenge names, not any change', function (string $key, string $selector, string $property, array $values) {
    $goal = collect(GuideTryGoals::all()[$key])->firstWhere('selector', $selector);

    expect($goal['type'])->toBe('css')
        ->and($goal['property'])->toBe($property)
        ->and($goal['values'])->toBe($values);
})->with([
    'stage 0: red or blue' => ['shared/intro-web-dev-guide/your-first-style-with-css', 'h1', 'color', ['red', 'blue']],
    'navbar: navy or teal' => ['portfolio/navbar-guide/color-and-space', 'nav', 'background-color', ['navy', 'teal']],
    'hero: 64px' => ['portfolio/hero-guide/center-and-size', '.hero h1', 'font-size', ['64px']],
    'features: two columns' => ['landing-page/features-guide/side-by-side', '.features', 'grid-template-columns', ['repeat(2, 1fr)']],
    'sign-up: indigo' => ['landing-page/cta-guide/a-dark-box', '.cta', 'background-color', ['indigo']],
]);

it('sends the goal with the lesson and writes its message in the page language', function (string $locale, string $text) {
    $user = workspaceLearner();
    $user->forceFill(['locale' => $locale])->save();
    $project = workspaceProject($user);
    $stage = Stage::where('slug', 'intro-web-dev-guide')->firstOrFail();

    $this->actingAs($user)->withSession(['locale' => $locale])
        ->get(route('stage-guide.show', [$project, $stage]))
        ->assertOk()
        ->assertSee('data-try-goal=', false)
        ->assertSee($text, false);
})->with([
    'en' => ['en', 'Not yet: in h1 { }, set color to red or blue.'],
    'ar' => ['ar', 'ليس بعد: داخل h1 { } اجعل color بالقيمة red أو blue.'],
]);
