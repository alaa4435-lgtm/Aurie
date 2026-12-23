<?php

use App\Models\ActivityLog;
use App\Models\AiMessage;
use App\Models\Project;
use App\Models\User;
use Database\Seeders\StageBuildSeeder;
use Database\Seeders\StageGuideSeeder;
use Database\Seeders\StageSeeder;
use Database\Seeders\TemplateSeeder;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;

/**
 * aurie:benchmark (Phase 9): measures the main pages with the fake AI mentor, sends nothing, leaves no data.
 */
beforeEach(function () {
    $this->withoutVite();
    $this->seed([TemplateSeeder::class, StageSeeder::class, StageGuideSeeder::class, StageBuildSeeder::class]);
});

it('measures every main page under its target with the fake mentor, and leaves the database as it was', function () {
    app()->detectEnvironment(fn () => 'local');
    Mail::fake();
    $users = User::query()->count();

    $this->artisan('aurie:benchmark', ['--runs' => 1])
        ->expectsOutputToContain('Workspace')
        ->expectsOutputToContain('AI mentor hint (fake AI)')
        ->expectsOutputToContain('Real AI requests sent: 0')
        ->doesntExpectOutputToContain('answered')
        ->assertSuccessful();

    Http::assertNothingSent();
    Mail::assertNothingSent();
    expect(User::query()->count())->toBe($users)
        ->and(Project::query()->count())->toBe(0)
        ->and(AiMessage::query()->count())->toBe(0)
        ->and(config('ai.fake'))->toBeTrue();
});

it('only runs on a local machine', function () {
    $this->artisan('aurie:benchmark', ['--runs' => 1])->assertFailed();
    expect(User::query()->count())->toBe(0);
});

it('creates load-test learners with an open workspace, and deletes only those accounts', function () {
    Mail::fake();
    $other = User::factory()->create(['email' => 'real.person@example.com']);
    $file = 'storage/framework/testing/load-users-'.uniqid().'.json';

    $this->artisan('aurie:load-users', ['--count' => 2, '--file' => $file])->assertSuccessful();

    $accounts = json_decode(file_get_contents(base_path($file)), true);
    $learner = User::query()->where('email', 'load-001@loadtest.aurie.test')->firstOrFail();
    expect($accounts['users'])->toHaveCount(2)
        ->and($accounts['password'])->toHaveLength(20)
        ->and($learner->hasVerifiedEmail())->toBeTrue()
        ->and($learner->projects()->count())->toBe(1);

    $this->actingAs($learner)->get($accounts['users'][0]['workspace'])->assertOk();
    $this->actingAs($learner)->get($accounts['users'][0]['guide'])->assertOk();

    // Refuses to run twice, then deletes only @loadtest.aurie.test accounts and the accounts file
    $this->artisan('aurie:load-users', ['--count' => 2, '--file' => $file])->assertFailed();
    $this->artisan('aurie:load-users', ['--delete' => true, '--file' => $file])->assertSuccessful();

    expect(User::query()->where('email', 'like', '%@loadtest.aurie.test')->count())->toBe(0)
        ->and(ActivityLog::query()->whereNull('user_id')->count())->toBe(0)
        ->and(Project::query()->count())->toBe(0)
        ->and($other->fresh())->not->toBeNull()
        ->and(file_exists(base_path($file)))->toBeFalse();
    Mail::assertNothingSent();
    Http::assertNothingSent();
});
