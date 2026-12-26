<?php

use App\ActivityAction;
use App\Models\ActivityLog;
use App\Models\User;

/**
 * Admin actions on an account record that account as the subject (2026-12-23): user_id = the admin.
 */
beforeEach(function () {
    $this->admin = User::factory()->admin()->create(['name' => 'Mona Admin']);
    $this->learner = User::factory()->create(['name' => 'Sara Haddad', 'email' => 'sara@example.com']);
});

it('records the suspended account as the subject', function () {
    $this->actingAs($this->admin)->patch(route('admin.users.suspend', $this->learner))->assertRedirect();

    $log = ActivityLog::where('action', ActivityAction::UserSuspended->value)->sole();
    expect($log->user_id)->toBe($this->admin->id)
        ->and($log->subject_user_id)->toBe($this->learner->id)
        ->and($log->description)->toBe('sara@example.com')
        ->and($log->subjectUser->is($this->learner))->toBeTrue();
});

it('records the reactivated account as the subject', function () {
    $this->learner->forceFill(['status' => 'suspended'])->save();

    $this->actingAs($this->admin)->patch(route('admin.users.reactivate', $this->learner))->assertRedirect();

    $log = ActivityLog::where('action', ActivityAction::UserReactivated->value)->sole();
    expect($log->user_id)->toBe($this->admin->id)
        ->and($log->subject_user_id)->toBe($this->learner->id);
});

it('records the deleted account as the subject; the link clears with the account, the email stays', function () {
    $written = null;
    ActivityLog::created(function (ActivityLog $log) use (&$written) {
        $written = $log->subject_user_id;
    });

    $this->actingAs($this->admin)->delete(route('admin.users.destroy', $this->learner), ['confirm_email' => $this->learner->email])->assertRedirect();

    $log = ActivityLog::where('action', ActivityAction::UserDeleted->value)->sole();
    expect($written)->toBe($this->learner->id)
        ->and($log->user_id)->toBe($this->admin->id)
        ->and($log->subject_user_id)->toBeNull()
        ->and($log->description)->toBe('sara@example.com')
        ->and(User::find($this->learner->id))->toBeNull();
});

it('shows who the action was on, linked to their page, in the activity log', function () {
    $this->actingAs($this->admin)->patch(route('admin.users.suspend', $this->learner));

    $this->actingAs($this->admin)->get(route('admin.activity.index'))->assertOk()
        ->assertSee('href="'.route('admin.users.show', $this->learner).'"', false)
        ->assertSee('data-log-subject><bdi>Sara Haddad</bdi></a>', false);
});

it('filters the log by the affected user, also after the account was deleted', function () {
    $other = User::factory()->create(['name' => 'Omar Ali', 'email' => 'omar@example.com']);
    $gone = User::factory()->create(['name' => 'Gone Person', 'email' => 'gone@example.com']);

    $this->actingAs($this->admin)->patch(route('admin.users.suspend', $this->learner));
    $this->actingAs($this->admin)->patch(route('admin.users.suspend', $other));
    $this->actingAs($this->admin)->delete(route('admin.users.destroy', $gone), ['confirm_email' => $gone->email]);

    $sara = $this->actingAs($this->admin)->get(route('admin.activity.index', ['subject' => 'Sara']))->assertOk()->getContent();
    $byEmail = $this->actingAs($this->admin)->get(route('admin.activity.index', ['subject' => 'omar@example']))->getContent();
    $deleted = $this->actingAs($this->admin)->get(route('admin.activity.index', ['subject' => 'gone@example.com']))->getContent();

    expect(substr_count($sara, 'data-log-row="user_suspended"'))->toBe(1)
        ->and($sara)->toContain('Sara Haddad')->not->toContain('Omar Ali')
        ->and($byEmail)->toContain('Omar Ali')->not->toContain('Sara Haddad')
        ->and($deleted)->toContain('data-log-row="user_deleted"')->toContain('gone@example.com')->not->toContain('data-log-row="user_suspended"')
        ->and($sara)->toContain('id="subject" name="subject" type="search" value="Sara"');
});

it('lists admin actions about an account on that account page', function () {
    $this->actingAs($this->admin)->patch(route('admin.users.suspend', $this->learner));

    $this->actingAs($this->admin)->get(route('admin.users.show', $this->learner))->assertOk()
        ->assertSee('data-by-admin', false);
});

it('rejects a too long subject filter', function () {
    $this->actingAs($this->admin)->get(route('admin.activity.index', ['subject' => str_repeat('a', 101)]))
        ->assertRedirect(route('admin.activity.index'));
});
