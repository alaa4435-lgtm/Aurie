<?php

use App\Models\ContactMessage;
use App\Models\Deployment;
use App\Models\User;
use App\Services\AdminStatsService;
use Database\Seeders\TemplateSeeder;

beforeEach(fn () => $this->withoutVite());

it('shows the overview inside the admin layout', function () {
    $this->actingAs(User::factory()->admin()->create())
        ->get(route('admin.dashboard'))
        ->assertOk()
        ->assertSee(__('admin.dashboard.title'))
        ->assertSee(__('admin.nav.users'))
        ->assertSee(__('admin.nav.activity'))
        ->assertSee(__('admin.nav.content'))
        ->assertSee(__('admin.nav.messages'))
        ->assertSee('data-chart', false)
        ->assertSee('<title>'.__('admin.dashboard.title').' | '.__('admin.title').'</title>', false);
});

it('hides the chart tables inside a wrapper, so they do not push the page below the footer', function () {
    $this->actingAs(User::factory()->admin()->create())
        ->get(route('admin.dashboard'))
        ->assertOk()
        ->assertSee('<div class="sr-only">', false)
        ->assertDontSee('<table class="sr-only"', false);
});

it('counts learners by status and leaves admins out', function () {
    User::factory()->count(3)->create();
    User::factory()->suspended()->create();
    User::factory()->admin()->create();

    expect(app(AdminStatsService::class)->totals())->toMatchArray([
        'learners' => 4,
        'active' => 3,
        'suspended' => 1,
    ]);
});

it('counts only deployments that are live', function () {
    $this->seed(TemplateSeeder::class);
    Deployment::factory()->create();
    Deployment::factory()->create(['published_at' => null]);

    expect(app(AdminStatsService::class)->totals()['deployments'])->toBe(1);
});

it('gives one sign-up count per day, with empty days as zero', function () {
    User::factory()->create(['created_at' => today()->subDays(2)->setTime(10, 0)]);
    User::factory()->count(2)->create(['created_at' => now()]);
    User::factory()->create(['created_at' => today()->subDays(40)]);

    $series = app(AdminStatsService::class)->signupsPerDay(14);

    expect($series)->toHaveCount(14)
        ->and($series[13]['date']->isToday())->toBeTrue()
        ->and($series[13]['total'])->toBe(2)
        ->and($series[11]['total'])->toBe(1)
        ->and($series[12]['total'])->toBe(0)
        ->and(collect($series)->sum('total'))->toBe(3);
});

it('shows the overview in arabic, right to left', function () {
    $this->actingAs(User::factory()->admin()->create())
        ->withSession(['locale' => 'ar'])
        ->get(route('admin.dashboard'))
        ->assertOk()
        ->assertSee('dir="rtl"', false)
        ->assertSee(__('admin.dashboard.title', [], 'ar'));
});

it('shows the number of unread messages in the side nav', function () {
    ContactMessage::factory()->count(2)->create();
    ContactMessage::factory()->read()->create();

    $this->actingAs(User::factory()->admin()->create())
        ->get(route('admin.dashboard'))
        ->assertSee(__('admin.nav.unread', ['count' => 2]));
});
