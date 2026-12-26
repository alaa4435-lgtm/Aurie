<?php

use App\ActivityAction;
use App\Models\ActivityLog;
use App\Models\Template;
use App\Models\User;
use App\Services\ProfileStatsService;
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

it('lists activity newest first, as sentences in the interface language', function () {
    $learner = User::factory()->create(['name' => 'Layla Haddad']);
    logRow($learner, ActivityAction::UserLogin, '2026-12-01 10:00:00');
    logRow($learner, ActivityAction::ProjectCreated, '2026-12-02 10:00:00', 'My Portfolio');

    $this->actingAs($this->admin)->get(route('admin.activity.index'))
        ->assertOk()
        ->assertSeeTextInOrder(['Layla Haddad created a project · My Portfolio', 'Layla Haddad logged in']);

    $this->actingAs($this->admin)->withSession(['locale' => 'ar'])->get(route('admin.activity.index'))
        ->assertSeeText(__('activity.sentences.user_login', ['user' => 'Layla Haddad'], 'ar'));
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

it('logs one clear entry for the guide and one for the completed stage', function () {
    $this->seed([TemplateSeeder::class, StageSeeder::class, StageGuideSeeder::class, StageBuildSeeder::class]);
    $learner = workspaceLearner();
    $project = app(ProjectGeneratorService::class)->generate($learner, Template::where('slug', 'portfolio')->firstOrFail(), 'My Site');

    finishStep(workspaceStep($project, 'intro-web-dev-guide'));

    $guide = ActivityLog::query()->where('action', ActivityAction::GuideCompleted->value)->sole();
    expect($guide->user_id)->toBe($learner->id)
        ->and($guide->description)->toStartWith('My Site · ')
        ->and(ActivityLog::query()->where('action', ActivityAction::StageCompleted->value)->exists())->toBeFalse();

    finishStep(workspaceStep($project, 'intro-web-dev-build'));

    $stage = ActivityLog::query()->where('action', ActivityAction::StageCompleted->value)->sole();
    expect($stage->user_id)->toBe($learner->id)
        ->and($stage->description)->toStartWith('My Site · ')
        ->and(ActivityLog::query()->where('action', ActivityAction::GuideCompleted->value)->count())->toBe(1);
});

it('still counts a finished guide as a day of learning on the profile', function () {
    $learner = User::factory()->create();
    logRow($learner, ActivityAction::GuideCompleted, now()->subDay()->toDateTimeString(), 'My Site · Navbar');
    logRow($learner, ActivityAction::StageCompleted, now()->toDateTimeString(), 'My Site · Navbar');

    $stats = app(ProfileStatsService::class);

    expect($stats->activeDays($learner))->toHaveCount(2)
        ->and($stats->streak($stats->activeDays($learner)))->toBe(2);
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

it('has a sentence for every action in both languages', function (ActivityAction $action) {
    foreach (['en', 'ar'] as $locale) {
        $key = 'activity.sentences.'.$action->value;

        expect(Lang::hasForLocale($key, $locale))->toBeTrue()
            // A failed login belongs to nobody
            ->and(str_contains(__($key, [], $locale), ':user'))->toBe($action !== ActivityAction::UserLoginFailed)
            ->and(str_contains(__($key, [], $locale), ':target'))->toBe(in_array($action, ActivityAction::accountActions(), true));
    }

    $log = ActivityLog::create(['user_id' => $this->admin->id, 'action' => $action->value, 'description' => 'the-details']);

    $this->actingAs($this->admin)->get(route('admin.activity.index'))
        ->assertOk()
        ->assertSee('data-log-id="'.$log->id.'"', false)
        ->assertSeeText('the-details')
        ->assertSeeText(__('activity.sentences.'.$action->value, ['user' => $this->admin->name, 'target' => 'the-details']));
})->with(ActivityAction::cases());

it('shows the raw key of an action it does not know, escaped', function () {
    ActivityLog::create(['user_id' => $this->admin->id, 'action' => 'mystery_<b>key', 'description' => '<script>x</script>']);

    $this->actingAs($this->admin)->get(route('admin.activity.index'))
        ->assertOk()
        ->assertSee('mystery_&lt;b&gt;key', false)
        ->assertDontSee('<script>x</script>', false);
});

it('names the account an admin acted on, and falls back to its email once it is deleted', function () {
    User::factory()->create(['name' => 'Sami Saleh', 'email' => 'sami@example.com']);
    logRow($this->admin, ActivityAction::UserSuspended, '2026-12-01 10:00:00', 'sami@example.com');
    logRow($this->admin, ActivityAction::UserDeleted, '2026-12-01 11:00:00', 'gone@example.com');

    $this->actingAs($this->admin)->get(route('admin.activity.index'))
        ->assertSeeText($this->admin->name.' suspended Sami Saleh')
        ->assertSeeText($this->admin->name.' deleted the account gone@example.com');

    $this->actingAs($this->admin)->get(route('admin.activity.index', ['user' => 'Sami Sal']))
        ->assertSee('data-log-row="user_suspended"', false)
        ->assertDontSee('data-log-row="user_deleted"', false);
});

it('groups the rows by day', function () {
    $this->travelTo('2026-12-21 09:00:00');
    logRow($this->admin, ActivityAction::UserLogin, '2026-12-21 00:00:00');
    logRow($this->admin, ActivityAction::UserLogin, '2026-12-20 23:59:59');
    logRow($this->admin, ActivityAction::UserLogout, '2026-12-20 08:00:00');
    logRow($this->admin, ActivityAction::UserLogin, '2026-12-19 08:00:00');

    $response = $this->actingAs($this->admin)->get(route('admin.activity.index'))
        ->assertSeeTextInOrder(['Today', 'Yesterday', '19 Dec 2026']);

    $days = $response->viewData('days')->map->count()->all();
    expect($days)->toBe(['2026-12-21' => 1, '2026-12-20' => 2, '2026-12-19' => 1]);
});

it('filters by the quick chips', function (string $group, array $shown) {
    $all = [ActivityAction::UserLogin, ActivityAction::GuideUpdated, ActivityAction::UserSuspended, ActivityAction::ProjectCreated];
    foreach ($all as $action) {
        logRow($this->admin, $action, '2026-12-01 10:00:00', 'x');
    }

    $rows = $this->actingAs($this->admin)->get(route('admin.activity.index', ['group' => $group]))->assertOk()->viewData('logs');

    expect($rows->pluck('action')->all())->toBe($shown);
})->with([
    'sign-ins' => ['signins', ['user_login']],
    'content edits' => ['content', ['guide_updated']],
    'account changes' => ['accounts', ['user_suspended']],
    'projects' => ['projects', ['project_created']],
]);

it('filters by a date range that counts today', function () {
    $this->travelTo('2026-12-21 09:00:00');
    logRow($this->admin, ActivityAction::UserLogin, '2026-12-15 00:00:00', 'day-7');
    logRow($this->admin, ActivityAction::UserLogin, '2026-12-14 23:59:59', 'day-8');
    logRow($this->admin, ActivityAction::UserLogin, '2026-11-20 10:00:00', 'day-32');

    $this->actingAs($this->admin)->get(route('admin.activity.index', ['range' => '7']))
        ->assertSee('day-7')->assertDontSee('day-8')->assertDontSee('day-32');
    $this->actingAs($this->admin)->get(route('admin.activity.index', ['range' => '30']))
        ->assertSee('day-8')->assertDontSee('day-32');
    $this->actingAs($this->admin)->get(route('admin.activity.index', ['range' => 'custom', 'from' => '', 'to' => '2026-12-01']))
        ->assertOk()->assertSee('day-32')->assertDontSee('day-8');
    $this->actingAs($this->admin)->get(route('admin.activity.index', ['range' => 'forever']))
        ->assertRedirect(route('admin.activity.index'))->assertSessionHasErrors('range');
});

it('offers to clear the filters only when one is active', function () {
    logRow($this->admin, ActivityAction::UserLogin, '2026-12-01 10:00:00');

    $this->actingAs($this->admin)->get(route('admin.activity.index'))->assertDontSee('data-clear-filters', false);
    $this->actingAs($this->admin)->get(route('admin.activity.index', ['group' => 'signins']))->assertSee('data-clear-filters', false);
    $this->actingAs($this->admin)->get(route('admin.activity.index', ['user' => 'nobody']))
        ->assertSee(__('admin.activity.empty'))->assertSee('data-empty', false);
});

it('filters project, stage and website events', function (string $group, array $shown) {
    foreach ([ActivityAction::UserLogin, ActivityAction::ProjectCreated, ActivityAction::ProjectDeleted, ActivityAction::GuideCompleted, ActivityAction::StageCompleted, ActivityAction::ProjectPublished, ActivityAction::ProjectUnpublished] as $minute => $action) {
        logRow($this->admin, $action, "2026-12-01 10:0{$minute}:00", 'x');
    }

    $rows = $this->actingAs($this->admin)->get(route('admin.activity.index', ['group' => $group]))->assertOk()->viewData('logs');

    expect($rows->pluck('action')->all())->toBe($shown);
})->with([
    ['projects', ['project_deleted', 'project_created']],
    ['stages', ['stage_completed', 'guide_completed']],
    ['websites', ['project_unpublished', 'project_published']],
]);

it('has every quick filter in both languages', function () {
    foreach (['en', 'ar'] as $locale) {
        expect(array_keys(__('admin.activity.groups', [], $locale)))->toBe(array_keys(ActivityAction::groups()));
    }
});

it('shows stage titles in the interface language and leaves the project title alone', function () {
    $this->seed([TemplateSeeder::class, StageSeeder::class]);
    $learner = User::factory()->create();
    logRow($learner, ActivityAction::StageCompleted, '2026-12-01 10:00:00', 'Footer · Contact · Footer');
    logRow($this->admin, ActivityAction::ResourceAdded, '2026-12-01 11:00:00', 'Footer · Footer');
    logRow($learner, ActivityAction::ProjectCreated, '2026-12-01 12:00:00', 'Footer');
    $template = Template::where('slug', 'portfolio')->firstOrFail();
    logRow($this->admin, ActivityAction::WorkspaceUpdated, '2026-12-01 13:00:00', "Footer ({$template->name}) · Step 1");
    $footer = __('catalog.stages.footer', [], 'ar');

    $this->actingAs($this->admin)->withSession(['locale' => 'ar'])->get(route('admin.activity.index'))
        ->assertSeeInOrder(["<bdi>{$footer} (".__('catalog.templates.portfolio.name', [], 'ar').') · Step 1</bdi>', '<bdi>Footer</bdi>', "<bdi>{$footer} · Footer</bdi>", "<bdi>Footer · Contact · {$footer}</bdi>"], false);
    $this->withSession(['locale' => 'ar'])->get(route('admin.users.show', $learner))->assertSee("Footer · Contact · {$footer}");

    $this->withSession(['locale' => 'en'])->get(route('admin.activity.index'))->assertSee('<bdi>Footer · Contact · Footer</bdi>', false);
});

it('logs a failed login with the email only, for nobody', function () {
    $learner = User::factory()->create(['name' => 'Layla Haddad', 'email' => 'layla@example.com']);

    $this->post('/login', ['email' => 'layla@example.com', 'password' => 'my-secret-guess']);
    $this->post('/login', ['email' => 'nobody@example.com', 'password' => 'my-secret-guess']);

    $rows = ActivityLog::query()->orderBy('id')->get();
    expect($rows->pluck('action')->all())->toBe(['user_login_failed', 'user_login_failed'])
        ->and($rows->pluck('user_id')->all())->toBe([null, null])
        ->and($rows->pluck('subject_user_id')->all())->toBe([$learner->id, null])
        ->and($rows->pluck('description')->all())->toBe(['layla@example.com', 'nobody@example.com'])
        ->and($rows->toJson())->not->toContain('my-secret-guess');

    $this->actingAs($this->admin)->get(route('admin.activity.index', ['group' => 'signins']))
        ->assertSeeText('Failed login: Layla Haddad')
        ->assertSeeText('Failed login: nobody@example.com')
        ->assertDontSeeText(__('admin.deleted_user'));
    $this->get(route('admin.users.show', $learner))
        ->assertSeeText(__('activity.actions.user_login_failed'))
        ->assertDontSee('data-by-admin', false);
});

it('logs a suspended account that is refused at the login', function () {
    $learner = User::factory()->suspended()->create(['password' => 'right-password']);

    $this->post('/login', ['email' => $learner->email, 'password' => 'right-password']);

    $this->assertGuest();
    expect(ActivityLog::query()->sole())->action->toBe('user_login_failed')->subject_user_id->toBe($learner->id)
        ->and(ActivityLog::query()->sole()->toJson())->not->toContain('right-password');
});

it('reaches the oldest entries in one step', function () {
    foreach (range(1, 60) as $number) {
        logRow($this->admin, ActivityAction::UserLogin, now()->subDays($number)->toDateTimeString(), "row-{$number}-");
    }

    $this->actingAs($this->admin)->get(route('admin.activity.index', ['group' => 'signins']))
        ->assertSee('group=signins&amp;page=3', false)
        ->assertSee('data-oldest', false)
        ->assertDontSee('row-60-');
    $this->get(route('admin.activity.index', ['page' => 3]))
        ->assertSee('row-60-')
        ->assertDontSee('data-oldest', false)
        ->assertSee(__('admin.activity.previous'));

    // "Go to date": that day first, then everything before it
    $rows = $this->get(route('admin.activity.index', ['date' => now()->subDays(40)->toDateString()]))->assertOk()->viewData('logs');
    expect($rows->first()->description)->toBe('row-40-')->and($rows->total())->toBe(21);

    $this->get(route('admin.activity.index', ['date' => 'someday']))
        ->assertRedirect(route('admin.activity.index'))->assertSessionHasErrors('date');
});
