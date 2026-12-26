<?php

use App\ActivityAction;
use App\Models\ActivityLog;
use App\Models\User;
use App\Support\AiSettings;

beforeEach(function () {
    $this->withoutVite();
    config(['ai.enabled' => true, 'ai.daily_limit' => 30, 'ai.api_key' => 'secret-key-xyz']);
    $this->admin = User::factory()->admin()->create(['email_verified_at' => now()]);
});

it('shows the AI settings in the admin sidebar and page, without the key', function () {
    $html = $this->actingAs($this->admin)->get(route('admin.settings.edit'))
        ->assertOk()
        ->assertSee(__('admin.nav.settings'))
        ->assertSee(__('admin.settings.enabled'))
        ->assertSee(__('admin.settings.daily_limit'))
        ->assertSee('name="ai_daily_limit"', false)
        ->assertDontSee(__('admin.settings.no_key'))
        ->getContent();

    expect($html)->not->toContain('secret-key-xyz')
        ->toMatch('/<input[^>]*role="switch"[^>]*checked/');
});

it('warns when no API key is set', function () {
    config(['ai.api_key' => null]);

    $this->actingAs($this->admin)->get(route('admin.settings.edit'))->assertSee(__('admin.settings.no_key'));
});

it('saves the settings and logs every change', function () {
    $this->actingAs($this->admin)->put(route('admin.settings.update'), ['ai_enabled' => '0', 'ai_daily_limit' => '12'])
        ->assertRedirect(route('admin.settings.edit'))
        ->assertSessionHas('status', __('admin.settings.saved'));

    expect(AiSettings::enabled())->toBeFalse()
        ->and(AiSettings::dailyLimit())->toBe(12)
        ->and(ActivityLog::query()->sole())
        ->action->toBe(ActivityAction::SettingsUpdated->value)
        ->user_id->toBe($this->admin->id)
        ->description->toBe('AI assistant: on → off; daily limit: 30 → 12');

    // An empty limit = no limit
    $this->put(route('admin.settings.update'), ['ai_enabled' => '1', 'ai_daily_limit' => '']);
    expect(AiSettings::dailyLimit())->toBeNull()
        ->and(ActivityLog::query()->latest('id')->first()->description)->toBe('AI assistant: off → on; daily limit: 12 → no limit');
});

it('logs nothing when nothing changed', function () {
    $this->actingAs($this->admin)->put(route('admin.settings.update'), ['ai_enabled' => '1', 'ai_daily_limit' => '30'])->assertRedirect();

    expect(ActivityLog::query()->count())->toBe(0);
});

it('refuses a limit outside 1 to 1000', function (string $limit) {
    $this->actingAs($this->admin)->from(route('admin.settings.edit'))
        ->put(route('admin.settings.update'), ['ai_enabled' => '1', 'ai_daily_limit' => $limit])
        ->assertSessionHasErrors('ai_daily_limit');

    expect(AiSettings::dailyLimit())->toBe(30);
})->with(['0', '1001', 'many']);

it('shows the change in the activity log', function () {
    $this->actingAs($this->admin)->put(route('admin.settings.update'), ['ai_enabled' => '0', 'ai_daily_limit' => '30']);

    $this->get(route('admin.activity.index'))->assertOk()->assertSee('changed the settings');
});

it('keeps every English settings text short', function () {
    foreach (__('admin.settings', [], 'en') as $key => $text) {
        expect(mb_strlen($text))->toBeLessThanOrEqual(50, $key);
    }
});

it('shows a refused limit beside its field', function () {
    $this->actingAs($this->admin)->from(route('admin.settings.edit'))->followingRedirects()
        ->put(route('admin.settings.update'), ['ai_enabled' => '1', 'ai_daily_limit' => '1001'])
        ->assertSee('id="ai_daily_limit-error"', false)
        ->assertSee('aria-describedby="ai_daily_limit-help ai_daily_limit-error"', false);
});
