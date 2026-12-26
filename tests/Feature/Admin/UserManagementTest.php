<?php

use App\ActivityAction;
use App\Models\ActivityLog;
use App\Models\Deployment;
use App\Models\Project;
use App\Models\Stage;
use App\Models\StageProgress;
use App\Models\User;
use Database\Seeders\StageSeeder;
use Database\Seeders\TemplateSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/**
 * Completes the first $count parts of the project (the steps its progress is counted in).
 */
function completeParts(Project $project, int $count): void
{
    $project->stageProgress()->countsAsPart()->orderBy('id')->limit($count)->get()
        ->each->update(['status' => StageProgress::STATUS_COMPLETED]);
}

beforeEach(function () {
    $this->withoutVite();
    $this->seed(TemplateSeeder::class);
    $this->admin = User::factory()->admin()->create();
});

it('lists users with search and filters', function () {
    User::factory()->create(['name' => 'Layla Haddad', 'email' => 'layla@example.com']);
    User::factory()->suspended()->create(['name' => 'Omar Suspended']);
    User::factory()->admin()->create(['name' => 'Second Admin']);

    $this->actingAs($this->admin)->get(route('admin.users.index'))
        ->assertOk()
        ->assertSee('Layla Haddad')->assertSee('Omar Suspended')->assertSee('Second Admin');

    $this->actingAs($this->admin)->get(route('admin.users.index', ['q' => 'layla@']))
        ->assertSee('Layla Haddad')->assertDontSee('Omar Suspended');

    $this->actingAs($this->admin)->get(route('admin.users.index', ['status' => 'suspended']))
        ->assertSee('Omar Suspended')->assertDontSee('Layla Haddad');

    $this->actingAs($this->admin)->get(route('admin.users.index', ['role' => 'admin']))
        ->assertSee('Second Admin')->assertDontSee('Layla Haddad');
});

it('treats a percent sign in the search as text', function () {
    User::factory()->create(['name' => 'Layla Haddad']);

    $this->actingAs($this->admin)->get(route('admin.users.index', ['q' => '%']))
        ->assertOk()
        ->assertDontSee('Layla Haddad');
});

it('sends a bad filter back to the plain list', function () {
    $this->actingAs($this->admin)->get(route('admin.users.index', ['role' => 'owner']))
        ->assertRedirect(route('admin.users.index'))
        ->assertSessionHasErrors('role');
});

it('keeps the filters on the page links', function () {
    User::factory()->count(16)->create();

    $this->actingAs($this->admin)->get(route('admin.users.index', ['role' => 'learner']))
        ->assertSee('role=learner&amp;page=2', false);
});

it('shows a user with their projects, activity and the actions an admin may take', function () {
    $learner = User::factory()->create(['name' => 'Layla Haddad']);
    $project = adminProject($learner, ['title' => 'Layla Portfolio']);
    ActivityLog::create(['user_id' => $learner->id, 'action' => ActivityAction::UserLogin->value]);

    $this->actingAs($this->admin)->get(route('admin.users.show', $learner))
        ->assertOk()
        ->assertSee('Layla Haddad')
        ->assertSee($project->title)
        ->assertSee(ActivityAction::UserLogin->label())
        ->assertSee('data-open-dialog="suspend-user"', false)
        ->assertSee('data-open-dialog="delete-user"', false)
        ->assertSee('<dialog id="suspend-user"', false)
        ->assertDontSee('data-open-dialog="reactivate-user"', false);
});

it('suspends a learner, logs it, and shuts them out', function () {
    $learner = User::factory()->create();

    $this->actingAs($this->admin)
        ->from(route('admin.users.show', $learner))
        ->patch(route('admin.users.suspend', $learner))
        ->assertRedirect(route('admin.users.show', $learner))
        ->assertSessionHas('status', __('admin.users.suspended', ['name' => $learner->name]));

    expect($learner->fresh()->isSuspended())->toBeTrue();
    $this->assertDatabaseHas('activity_logs', [
        'user_id' => $this->admin->id,
        'action' => ActivityAction::UserSuspended->value,
        'description' => $learner->email,
    ]);

    $this->actingAs($learner->fresh())->get(route('learner.dashboard'))->assertForbidden();
});

it('reactivates a suspended learner and logs it', function () {
    $learner = User::factory()->suspended()->create();

    $this->actingAs($this->admin)->patch(route('admin.users.reactivate', $learner))->assertRedirect();

    expect($learner->fresh()->isSuspended())->toBeFalse();
    $this->assertDatabaseHas('activity_logs', ['user_id' => $this->admin->id, 'action' => ActivityAction::UserReactivated->value]);
});

it('deletes a learner with their projects and avatar, keeps the log, and logs it', function () {
    Storage::fake('public');
    $learner = User::factory()->create(['avatar' => UploadedFile::fake()->image('me.png')->store('avatars', 'public')]);
    $project = adminProject($learner);
    $log = ActivityLog::create(['user_id' => $learner->id, 'action' => ActivityAction::UserLogin->value]);

    $this->actingAs($this->admin)
        ->delete(route('admin.users.destroy', $learner), ['confirm_email' => ' '.strtoupper($learner->email).' '])
        ->assertRedirect(route('admin.users.index'));

    $this->assertModelMissing($learner);
    $this->assertModelMissing($project);
    expect($log->fresh()->user_id)->toBeNull();
    Storage::disk('public')->assertMissing($learner->avatar);
    $this->assertDatabaseHas('activity_logs', [
        'user_id' => $this->admin->id,
        'action' => ActivityAction::UserDeleted->value,
        'description' => $learner->email,
    ]);
});

it('never lets an admin suspend or delete themselves', function () {
    $this->actingAs($this->admin)->patch(route('admin.users.suspend', $this->admin))->assertForbidden();
    $this->actingAs($this->admin)->delete(route('admin.users.destroy', $this->admin))->assertForbidden();

    expect($this->admin->fresh()->isSuspended())->toBeFalse();
});

it('never lets an admin suspend or delete another admin', function () {
    $other = User::factory()->admin()->create();

    $this->actingAs($this->admin)->patch(route('admin.users.suspend', $other))->assertForbidden();
    $this->actingAs($this->admin)->delete(route('admin.users.destroy', $other))->assertForbidden();

    $this->assertModelExists($other);
    expect($other->fresh()->isSuspended())->toBeFalse();
});

it('shows no action buttons on an admin account', function () {
    $other = User::factory()->admin()->create();

    $this->actingAs($this->admin)->get(route('admin.users.show', $other))
        ->assertOk()
        ->assertDontSee('data-open-dialog="', false)
        ->assertSee(__('admin.users.protected'));
});

it('does not suspend an account twice', function () {
    $learner = User::factory()->suspended()->create();

    $this->actingAs($this->admin)->patch(route('admin.users.suspend', $learner))->assertForbidden();
});

it('shows on a learner page when an admin suspended them', function () {
    $learner = User::factory()->create();

    $this->actingAs($this->admin)->patch(route('admin.users.suspend', $learner));

    $this->actingAs($this->admin)->get(route('admin.users.show', $learner))
        ->assertSee(ActivityAction::UserSuspended->label())
        ->assertSee(__('admin.users.by', ['name' => $this->admin->name]));
});

it('counts the parts of all the learner’s projects as progress', function () {
    $this->seed(StageSeeder::class);
    $learner = User::factory()->create();
    $portfolio = workspaceProject($learner, 'portfolio');
    $landing = workspaceProject($learner, 'landing-page');
    completeParts($portfolio, 3);
    completeParts($landing, 1);
    // A finished guide or Stage 0 step is not a part
    $portfolio->stageProgress()->whereHas('stage', fn ($stage) => $stage->guides())->update(['status' => StageProgress::STATUS_COMPLETED]);
    completeParts(workspaceProject(User::factory()->create()), 2);

    $total = $portfolio->stageProgress()->countsAsPart()->count() + $landing->stageProgress()->countsAsPart()->count();
    expect($total)->toBe(11);

    $this->actingAs($this->admin)->get(route('admin.users.index', ['q' => $learner->email]))
        ->assertSeeText('4 of 11 stages')
        ->assertSee('width: 36.4%', false);
});

it('shows no progress for admins and learners without projects', function () {
    User::factory()->create(['email' => 'new@example.com']);

    $this->actingAs($this->admin)->get(route('admin.users.index', ['role' => 'admin']))
        ->assertSee('—')->assertSee('data-admin-chip', false)->assertDontSeeText('stages');
    $this->actingAs($this->admin)->get(route('admin.users.index', ['q' => 'new@example.com']))
        ->assertSeeText(__('admin.users.no_projects'))->assertDontSee('data-admin-chip', false);
});

it('shows when a user was last active, from their latest log row', function () {
    $this->travelTo('2026-12-21 12:00:00');
    $learner = User::factory()->create(['email' => 'layla@example.com']);
    foreach (['2026-12-01 10:00:00', '2026-12-21 10:00:00'] as $at) {
        ActivityLog::create(['user_id' => $learner->id, 'action' => 'user_login'])->forceFill(['created_at' => $at])->save();
    }

    $this->actingAs($this->admin)->get(route('admin.users.index', ['q' => 'layla@']))
        ->assertSeeText('2h ago')
        ->assertSeeText('21 Dec 2026, 10:00:00');
});

it('sorts by name, progress, last active and joined, in both directions', function () {
    $this->seed(StageSeeder::class);
    $this->admin->forceFill(['created_at' => '2020-01-01'])->save();
    $make = function (string $name, string $joined, ?int $parts, ?string $active): void {
        $user = User::factory()->create(['name' => $name, 'created_at' => $joined]);
        if ($parts !== null) {
            completeParts(workspaceProject($user), $parts);
        }
        ActivityLog::query()->where('user_id', $user->id)->delete();
        if ($active) {
            ActivityLog::create(['user_id' => $user->id, 'action' => 'user_login'])->forceFill(['created_at' => $active])->save();
        }
    };
    $make('Amal', '2026-03-01', 1, '2026-12-01');
    $make('Badr', '2026-01-01', 4, null);
    $make('Celine', '2026-02-01', null, '2026-12-05');

    $order = fn (array $query): array => $this->actingAs($this->admin)
        ->get(route('admin.users.index', ['role' => 'learner', ...$query]))
        ->assertOk()->viewData('users')->pluck('name')->all();

    expect($order([]))->toBe(['Amal', 'Celine', 'Badr'])
        ->and($order(['sort' => 'joined', 'dir' => 'asc']))->toBe(['Badr', 'Celine', 'Amal'])
        ->and($order(['sort' => 'name']))->toBe(['Amal', 'Badr', 'Celine'])
        ->and($order(['sort' => 'name', 'dir' => 'desc']))->toBe(['Celine', 'Badr', 'Amal'])
        ->and($order(['sort' => 'progress']))->toBe(['Badr', 'Amal', 'Celine'])
        ->and($order(['sort' => 'progress', 'dir' => 'asc']))->toBe(['Amal', 'Badr', 'Celine'])
        ->and($order(['sort' => 'active']))->toBe(['Celine', 'Amal', 'Badr'])
        ->and($order(['sort' => 'active', 'dir' => 'asc']))->toBe(['Amal', 'Celine', 'Badr']);
});

it('keeps the filters and the order in the links', function () {
    $this->actingAs($this->admin)->get(route('admin.users.index', ['role' => 'admin', 'sort' => 'name', 'dir' => 'asc']))
        ->assertSee('aria-sort="ascending"', false)
        ->assertSee('role=admin&amp;sort=name&amp;dir=desc', false)
        ->assertSee('sort=name&amp;dir=asc&amp;role=learner', false);

    $this->actingAs($this->admin)->get(route('admin.users.index', ['sort' => 'password']))
        ->assertRedirect(route('admin.users.index'))->assertSessionHasErrors('sort');
});

it('offers in the row menu only what the admin may do', function () {
    $learner = User::factory()->create();
    $suspended = User::factory()->suspended()->create();

    $response = $this->actingAs($this->admin)->get(route('admin.users.index'));

    $response->assertSee('action="'.route('admin.users.suspend', $learner).'"', false)
        ->assertSee('action="'.route('admin.users.destroy', $learner).'"', false)
        ->assertDontSee('action="'.route('admin.users.reactivate', $learner).'"', false)
        ->assertSee('action="'.route('admin.users.reactivate', $suspended).'"', false)
        ->assertDontSee('action="'.route('admin.users.suspend', $suspended).'"', false)
        ->assertDontSee('action="'.route('admin.users.suspend', $this->admin).'"', false)
        ->assertDontSee('action="'.route('admin.users.destroy', $this->admin).'"', false);
});

it('shows the progress of each project and a link to its live website', function () {
    $this->seed(StageSeeder::class);
    $learner = User::factory()->create();
    $live = adminProject($learner, ['title' => 'Live Site']);
    $stopped = adminProject($learner, ['title' => 'Stopped Site']);
    $builds = Stage::query()->builds()->where('template_id', $live->template_id)->take(3)->get();
    foreach ($builds as $index => $stage) {
        StageProgress::create(['project_id' => $live->id, 'stage_id' => $stage->id, 'status' => $index === 0 ? StageProgress::STATUS_COMPLETED : StageProgress::STATUS_LOCKED]);
    }
    $deployment = Deployment::factory()->for($live)->create();
    $offline = Deployment::factory()->for($stopped)->create(['published_at' => null]);

    $this->actingAs($this->admin)->get(route('admin.users.show', $learner))->assertOk()
        ->assertSee('1 of 3 stages')
        ->assertSee('href="'.$deployment->url().'"', false)
        ->assertSee(__('admin.users.view_site'))
        ->assertDontSee($offline->url());

    // A suspended account's websites are offline
    $learner->forceFill(['status' => 'suspended'])->save();
    $this->get(route('admin.users.show', $learner))->assertOk()->assertDontSee('data-project-site', false)->assertSee(__('admin.users.deployed'));
});

it('deletes nothing until the email of the account is typed', function (?string $typed) {
    $learner = User::factory()->create(['email' => 'layla@example.com']);
    $page = route('admin.users.show', $learner);

    $this->actingAs($this->admin)->from($page)->delete(route('admin.users.destroy', $learner), ['confirm_email' => $typed])
        ->assertRedirect($page);

    $this->assertModelExists($learner);
    expect(ActivityLog::query()->where('action', ActivityAction::UserDeleted->value)->exists())->toBeFalse();

    // The question opens again with the reason, on both pages
    expect($this->get($page)->assertSee('id="delete-user-email-error"', false)->getContent())->toMatch('/data-confirm-dialog\s+data-open-now/');
    $this->delete(route('admin.users.destroy', $learner), ['confirm_email' => $typed]);
    $this->get(route('admin.users.index'))->assertSee('data-delete-refused', false);
    $this->assertModelExists($learner);
})->with([null, '', 'layla@example.co', 'Layla']);

it('asks for the email in both places a user can be deleted from', function () {
    $learner = User::factory()->create(['email' => 'layla@example.com']);

    foreach ([route('admin.users.index'), route('admin.users.show', $learner)] as $page) {
        expect($this->actingAs($this->admin)->get($page)->assertSee('data-confirm-email="layla@example.com"', false)->getContent())
            ->not->toMatch('/data-confirm-dialog\s+data-open-now/');
    }
});
