<?php

use App\ActivityAction;
use App\Models\ActivityLog;
use App\Models\Template;
use App\Models\User;
use App\Services\ProjectGeneratorService;
use Database\Seeders\StageBuildSeeder;
use Database\Seeders\StageGuideSeeder;
use Database\Seeders\StageSeeder;
use Database\Seeders\TemplateSeeder;

beforeEach(function () {
    $this->withoutVite();
    $this->admin = User::factory()->admin()->create();
});

function logRow(User $user, ActivityAction $action, string $at, ?string $description = null): ActivityLog
{
    $log = ActivityLog::create(['user_id' => $user->id, 'action' => $action->value, 'description' => $description]);
    $log->forceFill(['created_at' => $at])->save();

    return $log;
}

it('lists activity newest first, with the action in the interface language', function () {
    $learner = User::factory()->create(['name' => 'Layla Haddad']);
    logRow($learner, ActivityAction::UserLogin, '2026-12-01 10:00:00');
    logRow($learner, ActivityAction::ProjectCreated, '2026-12-02 10:00:00', 'My Portfolio');

    $this->actingAs($this->admin)->get(route('admin.activity.index'))
        ->assertOk()
        ->assertSeeInOrder([ActivityAction::ProjectCreated->label(), ActivityAction::UserLogin->label()])
        ->assertSee('My Portfolio')
        ->assertSee('Layla Haddad');

    $this->actingAs($this->admin)->withSession(['locale' => 'ar'])->get(route('admin.activity.index'))
        ->assertSee(__('activity.actions.user_login', [], 'ar'));
});

it('filters by user, action and dates', function () {
    $layla = User::factory()->create(['name' => 'Layla Haddad', 'email' => 'layla@example.com']);
    $omar = User::factory()->create(['name' => 'Omar Saleh']);
    logRow($layla, ActivityAction::UserLogin, '2026-12-01 10:00:00', 'first-login');
    logRow($layla, ActivityAction::ProjectCreated, '2026-12-05 10:00:00', 'layla-project');
    logRow($omar, ActivityAction::UserLogin, '2026-12-03 10:00:00', 'omar-login');

    $this->actingAs($this->admin)->get(route('admin.activity.index', ['user' => 'layla@']))
        ->assertSee('first-login')->assertSee('layla-project')->assertDontSee('omar-login');

    $this->actingAs($this->admin)->get(route('admin.activity.index', ['action' => 'user_login']))
        ->assertSee('first-login')->assertSee('omar-login')->assertDontSee('layla-project');

    $this->actingAs($this->admin)->get(route('admin.activity.index', ['from' => '2026-12-02', 'to' => '2026-12-03']))
        ->assertSee('omar-login')->assertDontSee('first-login')->assertDontSee('layla-project');
});

it('rejects an unknown action or a backwards date range', function () {
    $this->actingAs($this->admin)->get(route('admin.activity.index', ['action' => 'hacked']))
        ->assertRedirect(route('admin.activity.index'))
        ->assertSessionHasErrors('action');

    $this->actingAs($this->admin)->get(route('admin.activity.index', ['from' => '2026-12-05', 'to' => '2026-12-01']))
        ->assertSessionHasErrors('to');
});

it('pages the log 25 rows at a time and keeps the filters', function () {
    $learner = User::factory()->create();
    foreach (range(1, 26) as $day) {
        logRow($learner, ActivityAction::UserLogin, '2026-11-'.str_pad((string) min($day, 30), 2, '0', STR_PAD_LEFT).' 10:00:00');
    }

    $this->actingAs($this->admin)->get(route('admin.activity.index', ['action' => 'user_login']))
        ->assertSee('action=user_login&amp;page=2', false);
});

it('shows rows of deleted users', function () {
    ActivityLog::create(['user_id' => null, 'action' => ActivityAction::UserLogout->value]);

    $this->actingAs($this->admin)->get(route('admin.activity.index'))
        ->assertSee(__('admin.deleted_user'));
});

it('logs a completed stage for the learner', function () {
    $this->seed([TemplateSeeder::class, StageSeeder::class, StageGuideSeeder::class, StageBuildSeeder::class]);
    $learner = workspaceLearner();
    $project = app(ProjectGeneratorService::class)->generate($learner, Template::where('slug', 'portfolio')->firstOrFail(), 'My Site');

    finishStep(workspaceStep($project, 'intro-web-dev-guide'));

    $log = ActivityLog::query()->where('action', ActivityAction::StageCompleted->value)->sole();
    expect($log->user_id)->toBe($learner->id)
        ->and($log->description)->toStartWith('My Site · ');
});

it('finds the admin rows about a learner when filtering by that learner', function () {
    $learner = User::factory()->create(['email' => 'layla@example.com']);
    $this->actingAs($this->admin)->patch(route('admin.users.suspend', $learner));

    $this->actingAs($this->admin)->get(route('admin.activity.index', ['user' => 'layla@example.com']))
        ->assertSee('data-log-row="user_suspended"', false);
});

it('shows older english descriptions as data only', function () {
    $learner = User::factory()->create();
    logRow($learner, ActivityAction::UserLogin, '2026-12-01 10:00:00', 'User successfully logged in.');
    logRow($learner, ActivityAction::ProjectPublished, '2026-12-02 10:00:00', 'Published project: Demo Portfolio');

    $this->actingAs($this->admin)->withSession(['locale' => 'ar'])->get(route('admin.activity.index'))
        ->assertSee('Demo Portfolio')
        ->assertDontSee('Published project:')
        ->assertDontSee('User successfully logged in.');
});

it('writes data-only descriptions for new rows', function () {
    $user = User::factory()->create(['password' => 'password123']);

    $this->post('/login', ['email' => $user->email, 'password' => 'password123']);

    expect(ActivityLog::query()->where('action', ActivityAction::UserLogin->value)->sole()->description)->toBeNull();
});
