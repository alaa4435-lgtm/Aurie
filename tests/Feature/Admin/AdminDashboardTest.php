<?php

use App\Models\ActivityLog;
use App\Models\AiMessage;
use App\Models\ContactMessage;
use App\Models\Deployment;
use App\Models\Project;
use App\Models\Setting;
use App\Models\Stage;
use App\Models\StageProgress;
use App\Models\Template;
use App\Models\User;
use App\Services\AdminStatsService;
use App\Services\DeletedStatsService;
use Database\Seeders\StageSeeder;
use Database\Seeders\TemplateSeeder;
use Illuminate\Support\Str;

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
        ->assertSee('<title>'.__('admin.dashboard.title').' | '.__('admin.title').' · Aurie</title>', false);
});

it('hides the chart tables inside a wrapper, so they do not push the page below the footer', function () {
    $this->actingAs(User::factory()->admin()->create())
        ->get(route('admin.dashboard'))
        ->assertOk()
        ->assertSee('<div class="sr-only">', false)
        ->assertDontSee('<table class="sr-only"', false);
});

it('shows six cards with the right numbers', function () {
    $this->seed([TemplateSeeder::class, StageSeeder::class]);
    User::factory()->count(3)->create();
    User::factory()->suspended()->create();
    $admin = User::factory()->admin()->create();
    $learner = User::query()->where('role', 'learner')->first();
    $stages = Stage::query()->builds()->where('is_global', false)->take(2)->get();

    foreach (['completed', 'in_progress'] as $index => $status) {
        $project = Project::query()->forceCreate([
            'user_id' => $learner->id,
            'template_id' => Template::query()->value('id'),
            'title' => 'Site '.$index,
            'status' => $status,
        ]);
        // One part finished today, one long before the chart's 14 days
        StageProgress::query()->forceCreate([
            'project_id' => $project->id,
            'stage_id' => $stages[$index]->id,
            'status' => StageProgress::STATUS_COMPLETED,
            'completed_at' => $index === 0 ? now() : now()->subDays(40),
        ]);
    }

    $html = $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk()->getContent();
    preg_match_all('/data-stat>\s*<dt[^>]*>(.*?)<\/dt>\s*<dd[^>]*>(.*?)<\/dd>\s*<dd[^>]*>(.*?)<\/dd>/s', $html, $cards, PREG_SET_ORDER);

    expect(array_map(fn (array $card): array => array_slice($card, 1), $cards))->toBe([
        ['Learners', '4', '3 active · 1 suspended'],
        ['Projects', '2', '1 completed'],
        ['Stages completed', '2', '1 in the last 14 days'],
        ['Websites deployed', '0', 'of 1 completed project'],
        ['Inactive learners', '0', 'No activity for 7 days or more'],
        ['AI mentor requests today', '0', 'Learners who asked: 0'],
    ]);
});

it('draws 14 days in each chart, with a summary and a hidden table', function () {
    User::factory()->count(2)->create(['created_at' => now()]);

    $html = $this->actingAs(User::factory()->admin()->create())
        ->get(route('admin.dashboard'))->assertOk()->getContent();
    $charts = array_slice(explode('<figure', $html), 1);

    expect($charts)->toHaveCount(2);

    foreach ($charts as $chart) {
        expect(substr_count($chart, ' data-day '))->toBe(14)
            ->and(substr_count($chart, '<tr><td>'))->toBe(14)
            ->and(substr_count($chart, 'data-grid-line'))->toBe(3)
            ->and(substr_count($chart, 'data-bar'))->toBe(14)
            ->and($chart)->not->toContain('<path');
    }

    expect($charts[0])->toContain('Sign-ups, last 14 days: 2 in total. The busiest day is '.today()->translatedFormat('j F').', with 2.')
        ->and($charts[1])->toContain('Completed stages, last 14 days: none.');
});

it('keeps learners out of the overview', function () {
    $this->actingAs(User::factory()->create())->get(route('admin.dashboard'))->assertForbidden();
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

it('shows the admin chip next to the logo in both languages', function (string $locale, string $text) {
    $this->withoutVite();

    $this->actingAs(User::factory()->admin()->create())->withSession(['locale' => $locale])->get(route('admin.dashboard'))
        ->assertOk()
        ->assertSee('data-area-chip>'.$text.'</span>', false);
})->with([['en', 'Admin'], ['ar', 'المشرف']]);

it('shows all six sections at once on a phone, with the current one marked', function (string $locale, string $route) {
    $this->withoutVite();
    $html = $this->actingAs(User::factory()->admin()->create())->withSession(['locale' => $locale])->get(route($route))->assertOk()->getContent();
    $nav = Str::between($html, '<aside', '</aside>');

    expect(substr_count($nav, '<a href='))->toBe(6)
        ->and(substr_count($nav, 'aria-current="page"'))->toBe(1)
        ->and($nav)->toContain('grid-cols-3')->not->toContain('overflow-x-auto')
        ->toMatch('/<a href="'.preg_quote(route($route), '/').'"\s+aria-current="page"/');
})->with(['en', 'ar'])->with(['admin.dashboard', 'admin.users.index', 'admin.activity.index', 'admin.content.index', 'admin.messages.index', 'admin.settings.edit']);

it('counts active learners without activity for 7 days or more', function () {
    $this->freezeTime();
    $old = ['created_at' => now()->subDays(30)];
    $active = fn (User $user, int $days) => ActivityLog::create(['user_id' => $user->id, 'action' => 'user_login'])->forceFill(['created_at' => now()->subDays($days)])->save();

    $active(User::factory()->create($old), 7);
    $active(User::factory()->create($old), 6);
    User::factory()->create($old);
    User::factory()->create(['created_at' => now()->subDays(3)]);
    User::factory()->suspended()->create($old);
    User::factory()->admin()->create($old);

    // A failed login by somebody else is not activity of the account
    $quiet = User::factory()->create($old);
    ActivityLog::create(['user_id' => null, 'subject_user_id' => $quiet->id, 'action' => 'user_login_failed']);

    expect(app(AdminStatsService::class)->inactiveLearners())->toBe(3);
});

it('counts the requests to the AI mentor since midnight', function () {
    $this->travelTo('2026-12-21 09:00:00');
    $this->seed([TemplateSeeder::class, StageSeeder::class]);
    $learner = User::factory()->create();
    $place = ['project_id' => adminProject($learner)->id, 'stage_id' => Stage::query()->value('id')];
    AiMessage::factory()->for($learner)->count(2)->create($place);
    AiMessage::factory()->failed()->create($place);
    AiMessage::factory()->for($learner)->create([...$place, 'created_at' => '2026-12-20 23:59:59']);

    expect(app(AdminStatsService::class)->aiRequestsToday())->toBe(['requests' => 3, 'learners' => 2]);
});

it('draws each day as a bar as high as its real number', function () {
    User::factory()->count(4)->create(['created_at' => now()]);
    User::factory()->create(['created_at' => now()->subDay()]);

    $html = $this->actingAs(User::factory()->admin()->create())->get(route('admin.dashboard'))->getContent();
    preg_match_all('/style="height: ([\d.]+)%" data-bar/', explode('<figure', $html)[1], $bars);

    expect(array_map(floatval(...), $bars[1]))->toBe([...array_fill(0, 12, 0.0), 25.0, 100.0]);
});

/**
 * A learner who signed up 3 days ago and finished one stage 2 days ago and one yesterday.
 */
function learnerWithHistory(): User
{
    $learner = User::factory()->create(['created_at' => now()->subDays(3)]);
    $project = adminProject($learner);

    foreach (Stage::query()->builds()->where('template_id', $project->template_id)->take(2)->get() as $index => $stage) {
        StageProgress::query()->forceCreate(['project_id' => $project->id, 'stage_id' => $stage->id, 'status' => StageProgress::STATUS_COMPLETED, 'completed_at' => now()->subDays(2 - $index)]);
    }

    return $learner;
}

/**
 * @return array{0: list<int>, 1: list<int>}
 */
function chartTotals(): array
{
    $stats = app(AdminStatsService::class);

    return [array_column($stats->signupsPerDay(14), 'total'), array_column($stats->completedStagesPerDay(14), 'total')];
}

it('keeps the charts of the past when an account or a project is deleted', function (Closure $delete) {
    $this->seed([TemplateSeeder::class, StageSeeder::class]);
    learnerWithHistory();
    $learner = learnerWithHistory();
    $before = chartTotals();
    expect($before[0][10])->toBe(2)->and($before[1][11])->toBe(2)->and($before[1][12])->toBe(2);

    $delete->call($this, $learner);

    expect(chartTotals())->toBe($before)
        // The cards count what exists now
        ->and(app(AdminStatsService::class)->totals()['stages_completed'])->toBe(2)
        ->and(app(AdminStatsService::class)->recentStages(14))->toBe(2);
})->with([
    'by an admin' => [function (User $learner) {
        $this->actingAs(User::factory()->admin()->create())->delete(route('admin.users.destroy', $learner), ['confirm_email' => $learner->email]);
        $this->assertModelMissing($learner);
    }],
    'by the learner' => [function (User $learner) {
        $this->actingAs($learner)->delete(route('profile.destroy'), ['password' => 'password']);
        $this->assertModelMissing($learner);
    }],
    'only the project' => [function (User $learner) {
        $project = $learner->projects()->sole();
        $this->actingAs($learner)->delete(route('projects.destroy', $project));
        $this->assertModelMissing($project);
    }],
]);

it('keeps numbers only, nothing about the deleted person', function () {
    $this->seed([TemplateSeeder::class, StageSeeder::class]);
    $learner = learnerWithHistory();
    app(DeletedStatsService::class)->rememberUser($learner);
    app(DeletedStatsService::class)->rememberUser($learner);

    expect(json_decode(Setting::query()->findOrFail(DeletedStatsService::KEY)->value, true))->toBe([
        'signups' => [now()->subDays(3)->toDateString() => 2],
        'stages' => [now()->subDays(2)->toDateString() => 2, now()->subDay()->toDateString() => 2],
    ]);
});
