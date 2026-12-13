<?php

use App\Console\Commands\DemoLearner;
use App\Models\Project;
use App\Models\StageProgress;
use App\Models\User;
use App\Services\ProjectProgressService;
use Database\Seeders\StageBuildSeeder;
use Database\Seeders\StageGuideSeeder;
use Database\Seeders\StageSeeder;
use Database\Seeders\TemplateSeeder;
use Illuminate\Support\Facades\Hash;

beforeEach(function () {
    $this->seed([TemplateSeeder::class, StageSeeder::class, StageGuideSeeder::class, StageBuildSeeder::class]);
    app()->detectEnvironment(fn () => 'local');
});

function demoProject(string $email, string $template): Project
{
    return User::where('email', $email)->firstOrFail()->projects()
        ->whereHas('template', fn ($query) => $query->where('slug', $template))->latest('id')->firstOrFail();
}

it('refuses to run outside the local environment', function () {
    app()->detectEnvironment(fn () => 'production');

    $this->artisan('demo:learner')->expectsOutputToContain('only runs when APP_ENV=local')->assertFailed();

    expect(User::where('email', DemoLearner::EMAIL)->exists())->toBeFalse();
});

it('solves every stage of both templates with the guide code and shows the password', function () {
    $this->artisan('demo:learner')->expectsOutputToContain('Password: '.DemoLearner::PASSWORD)->assertSuccessful();

    $demo = User::where('email', DemoLearner::EMAIL)->firstOrFail();
    expect(Hash::check(DemoLearner::PASSWORD, $demo->password))->toBeTrue()
        ->and($demo->email_verified_at)->not->toBeNull()
        ->and($demo->role)->toBe('learner')
        ->and($demo->status)->toBe('active')
        ->and($demo->projects()->count())->toBe(2);

    foreach (['portfolio', 'landing-page'] as $template) {
        $project = demoProject(DemoLearner::EMAIL, $template);
        $steps = $project->stageProgress()->with('stage')->get();

        expect($project->status)->toBe('completed')
            ->and($steps->where('status', '!=', StageProgress::STATUS_COMPLETED))->toHaveCount(0);

        // Every build step holds code; every guide step has all its challenges tried
        $steps->each(function (StageProgress $step) {
            if ($step->stage->isBuild()) {
                expect($step->html_code)->not->toBeEmpty($step->stage->slug);
            } else {
                expect(app(ProjectProgressService::class)->missingTries($step))->toBe([]);
            }
        });
    }

    // The roadmap shows 100%
    $this->actingAs($demo)->get(route('projects.show', demoProject(DemoLearner::EMAIL, 'portfolio')))->assertOk()->assertSee('<span data-parts-counter>6/6</span>', false);
});

it('gives the second account a portfolio finished up to the hero', function () {
    $this->artisan('demo:learner')->assertSuccessful();

    $project = demoProject(DemoLearner::SECOND_EMAIL, 'portfolio');
    $status = fn (string $slug) => $project->stageProgress()->whereHas('stage', fn ($query) => $query->where('slug', $slug))->value('status');

    expect($status('hero-build'))->toBe('completed')
        ->and($status('about-guide'))->toBe('in_progress')
        ->and($status('about-build'))->toBe('locked');
});

it('stops before the stage given with --stage', function (string $option, string $open, string $lastDone) {
    $this->artisan('demo:learner', ['--stage' => $option])->assertSuccessful();

    $project = demoProject(DemoLearner::EMAIL, explode(':', $option)[0]);
    $status = fn (string $slug) => $project->stageProgress()->whereHas('stage', fn ($query) => $query->where('slug', $slug))->value('status');

    expect($status($open))->toBe('in_progress')
        ->and($status($lastDone))->toBe('completed')
        ->and(demoProject(DemoLearner::EMAIL, explode(':', $option)[0] === 'portfolio' ? 'landing-page' : 'portfolio')->status)->toBe('completed');
})->with([
    'a part' => ['portfolio:about', 'about-guide', 'hero-build'],
    'a build step' => ['landing-page:cta-build', 'cta-build', 'cta-guide'],
]);

it('rejects an unknown stage', function () {
    $this->artisan('demo:learner', ['--stage' => 'portfolio:pricing'])->expectsOutputToContain('--stage must look like')->assertFailed();
});

it('resets the demo data when it runs again, and never touches other learners', function () {
    $other = User::factory()->create(['email' => 'someone@example.com']);
    $otherProject = workspaceProject($other);

    $this->artisan('demo:learner')->assertSuccessful();
    $firstIds = User::where('email', DemoLearner::EMAIL)->firstOrFail()->projects()->pluck('id');

    $this->artisan('demo:learner')->assertSuccessful();
    $demo = User::where('email', DemoLearner::EMAIL)->firstOrFail();

    expect(User::where('email', DemoLearner::EMAIL)->count())->toBe(1)
        ->and($demo->projects()->count())->toBe(2)
        ->and($demo->projects()->whereIn('id', $firstIds)->exists())->toBeFalse()
        ->and($other->fresh()->email)->toBe('someone@example.com')
        ->and($otherProject->fresh())->not->toBeNull()
        ->and($otherProject->stageProgress()->where('status', 'completed')->count())->toBe(0);
});

it('adds an empty project with --fresh and keeps the solved ones', function () {
    $this->artisan('demo:learner')->assertSuccessful();
    $this->artisan('demo:learner', ['--fresh' => true, '--template' => 'landing-page'])->assertSuccessful();

    $demo = User::where('email', DemoLearner::EMAIL)->firstOrFail();
    $fresh = demoProject(DemoLearner::EMAIL, 'landing-page');

    expect($demo->projects()->count())->toBe(3)
        ->and($fresh->stageProgress()->where('status', 'completed')->count())->toBe(0)
        ->and($demo->projects()->where('status', 'completed')->count())->toBe(2);
});
