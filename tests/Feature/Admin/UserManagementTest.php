<?php

use App\ActivityAction;
use App\Models\ActivityLog;
use App\Models\User;
use Database\Seeders\TemplateSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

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
        ->delete(route('admin.users.destroy', $learner))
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
