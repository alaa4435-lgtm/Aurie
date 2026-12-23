<?php

use App\ActivityAction;
use App\Models\ActivityLog;
use App\Models\LearnerPicture;
use App\Models\User;
use App\Support\PictureSettings;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/**
 * Admin side of the learner pictures (2026-12-23): Settings card, the learner page, the overview, the log.
 */
beforeEach(function () {
    Storage::fake('local');
    $this->admin = User::factory()->admin()->create(['name' => 'Mona Admin']);
    $this->learner = User::factory()->create(['email' => 'sara@example.com']);
});

// ───────────────────────── Settings ─────────────────────────

it('shows the Pictures card with its switch, numbers and the allowed types', function () {
    $html = $this->actingAs($this->admin)->get(route('admin.settings.edit'))->assertOk()->getContent();

    expect($html)->toContain('data-picture-settings')
        ->toMatch('/id="pictures_enabled"[^>]*\\bchecked\\b/')
        ->toMatch('/name="pictures_max_mb"[^>]*min="1"[^>]*max="20"/')
        ->toMatch('/name="pictures_max_count"[^>]*min="1"[^>]*max="50"/')
        ->toMatch('/name="pictures_max_mb"[^>]*value="10"/')
        ->toContain('dir="ltr">WebP</li>')
        ->toContain(__('admin.settings.pictures_save'));
});

it('saves the picture settings and logs the change', function () {
    $this->actingAs($this->admin)->put(route('admin.settings.pictures'), [
        'pictures_enabled' => '0', 'pictures_max_mb' => 5, 'pictures_max_count' => 20,
    ])->assertRedirect(route('admin.settings.edit'));

    $log = ActivityLog::where('action', ActivityAction::PictureSettingsUpdated->value)->sole();

    expect(PictureSettings::enabled())->toBeFalse()
        ->and(PictureSettings::maxMb())->toBe(5)
        ->and(PictureSettings::maxCount())->toBe(20)
        ->and($log->user_id)->toBe($this->admin->id)
        ->and($log->description)->toBe('uploads: on → off; size: 10 → 5 MB; per learner: 15 → 20');
});

it('does not log when nothing changed', function () {
    $this->actingAs($this->admin)->put(route('admin.settings.pictures'), [
        'pictures_enabled' => '1', 'pictures_max_mb' => 10, 'pictures_max_count' => 15,
    ]);

    expect(ActivityLog::where('action', ActivityAction::PictureSettingsUpdated->value)->count())->toBe(0);
});

it('validates the numbers', function (array $values, string $field) {
    $this->actingAs($this->admin)->put(route('admin.settings.pictures'), [
        'pictures_enabled' => '1', 'pictures_max_mb' => 10, 'pictures_max_count' => 15, ...$values,
    ])->assertSessionHasErrors($field);
})->with([
    'size 0' => [['pictures_max_mb' => 0], 'pictures_max_mb'],
    'size 21' => [['pictures_max_mb' => 21], 'pictures_max_mb'],
    'count 0' => [['pictures_max_count' => 0], 'pictures_max_count'],
    'count 51' => [['pictures_max_count' => 51], 'pictures_max_count'],
    'not a number' => [['pictures_max_mb' => 'big'], 'pictures_max_mb'],
]);

it('keeps the settings and the picture tools for admins only', function () {
    $this->actingAs($this->learner)->put(route('admin.settings.pictures'), ['pictures_enabled' => '0', 'pictures_max_mb' => 1, 'pictures_max_count' => 1])->assertForbidden();
    $this->actingAs($this->learner)->post(route('admin.users.pictures.store', $this->learner), ['picture' => UploadedFile::fake()->image('a.jpg')])->assertForbidden();

    expect(PictureSettings::maxMb())->toBe(10)->and(LearnerPicture::count())->toBe(0);
});

// ───────────────────────── The learner page ─────────────────────────

it('shows the learner pictures with usage, delete buttons and an add tile', function () {
    LearnerPicture::factory()->for($this->learner)->create(['name' => 'sunset.jpg', 'size' => 1_100_000]);
    LearnerPicture::factory()->for($this->learner)->create(['name' => 'beach.jpg', 'size' => 1_100_000]);

    $html = $this->actingAs($this->admin)->get(route('admin.users.show', $this->learner))->assertOk()->getContent();

    expect($html)->toContain('data-user-pictures')
        ->toContain('data-pictures-usage>2 of 15 · 2.1 MB</p>')
        ->toContain('data-admin-picture="sunset.jpg"')
        ->toContain('aria-label="'.__('pictures.admin.delete', ['name' => 'sunset.jpg']).'"')
        ->toContain('id="picture-view-')
        ->toContain('action="'.route('admin.users.pictures.store', $this->learner).'"');
});

it('lets an admin add a picture to a learner account with the same checks, and logs it', function () {
    $this->actingAs($this->admin)->post(route('admin.users.pictures.store', $this->learner), ['picture' => UploadedFile::fake()->image('Team Photo.png', 2400, 1200)])
        ->assertRedirect()->assertSessionHas('toast', 'Added as team-photo.png');

    $picture = LearnerPicture::sole();
    $log = ActivityLog::where('action', ActivityAction::PictureAdded->value)->sole();

    expect($picture->user_id)->toBe($this->learner->id)
        ->and($picture->width)->toBe(1920)
        ->and($log->user_id)->toBe($this->admin->id)
        ->and($log->description)->toBe('team-photo.png · sara@example.com');

    // same checks: a fake picture is refused
    $this->actingAs($this->admin)->post(route('admin.users.pictures.store', $this->learner), ['picture' => UploadedFile::fake()->createWithContent('x.png', 'nope')])
        ->assertSessionHasErrors('picture');
    expect(LearnerPicture::count())->toBe(1);
});

it('lets an admin delete a learner picture, and logs it with their name', function () {
    $picture = LearnerPicture::factory()->for($this->learner)->create(['name' => 'old.jpg']);

    $this->actingAs($this->admin)->delete(route('admin.users.pictures.destroy', [$this->learner, $picture]))->assertRedirect();

    $log = ActivityLog::where('action', ActivityAction::PictureDeleted->value)->with('user')->sole();
    expect(LearnerPicture::count())->toBe(0)
        ->and($log->user->name)->toBe('Mona Admin')
        ->and($log->description)->toBe('old.jpg · sara@example.com');
});

it('refuses to delete a picture through another learner', function () {
    $picture = LearnerPicture::factory()->for($this->learner)->create();
    $other = User::factory()->create();

    $this->actingAs($this->admin)->delete(route('admin.users.pictures.destroy', [$other, $picture]))->assertNotFound();
    expect(LearnerPicture::count())->toBe(1);
});

it('does not log a learner own uploads', function () {
    $this->actingAs($this->learner)->postJson(route('pictures.store'), ['picture' => UploadedFile::fake()->image('a.jpg')])->assertCreated();

    expect(ActivityLog::whereIn('action', [ActivityAction::PictureAdded->value, ActivityAction::PictureDeleted->value])->count())->toBe(0);
});

// ───────────────────────── Overview and the log ─────────────────────────

it('shows the pictures and the storage used under the overview cards', function () {
    LearnerPicture::factory()->count(3)->create(['size' => 1_048_576]);

    $html = $this->actingAs($this->admin)->get(route('admin.dashboard'))->assertOk()->getContent();

    expect($html)->toContain('data-stats-pictures>Pictures: 3 · Storage used: 3 MB</p>');
});

it('writes picture events as sentences in the activity log, in both languages', function () {
    $this->actingAs($this->admin)->post(route('admin.users.pictures.store', $this->learner), ['picture' => UploadedFile::fake()->image('a.jpg')]);

    $this->actingAs($this->admin)->get(route('admin.activity.index'))->assertOk()
        ->assertSee('added a picture to a learner account')
        ->assertSee('a.jpg · sara@example.com');

    foreach (['picture_settings_updated', 'picture_added', 'picture_deleted'] as $key) {
        expect(__("activity.sentences.{$key}", [], 'ar'))->not->toBe("activity.sentences.{$key}")
            ->and(__("activity.actions.{$key}", [], 'ar'))->not->toBe("activity.actions.{$key}");
    }
});
