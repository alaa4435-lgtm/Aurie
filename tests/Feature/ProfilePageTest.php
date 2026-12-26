<?php

use App\ActivityAction;
use App\Models\ActivityLog;
use App\Models\Certificate;
use App\Models\Deployment;
use App\Models\Stage;
use App\Models\User;
use App\Services\ActivityLogService;
use App\Services\ProfileStatsService;
use App\Support\Username;
use Database\Seeders\StageBuildSeeder;
use Database\Seeders\StageGuideSeeder;
use Database\Seeders\StageSeeder;
use Database\Seeders\TemplateSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;

/**
 * The learner profile, /u/{username} (2026-12-23): header, stats, rings, tabs, public/private, cover, pins.
 */
function profileLearner(array $attributes = []): User
{
    return User::factory()->create(['name' => 'Sara Haddad', 'email' => 'sara@example.com', 'bio' => 'I build small websites.', 'profile_public' => true, ...$attributes]);
}

/**
 * Certificates for different build stages of the seeded templates (one certificate per stage).
 *
 * @return list<Certificate>
 */
function profileCertificates(User $user, int $count): array
{
    $taken = Certificate::query()->where('user_id', $user->id)->pluck('stage_id');

    return Stage::builds()->whereNotIn('id', $taken)->take($count)->get()
        ->map(fn (Stage $stage) => Certificate::factory()->for($user)->create(['stage_id' => $stage->id]))
        ->all();
}

function seedProfileContent(): void
{
    test()->seed([TemplateSeeder::class, StageSeeder::class, StageGuideSeeder::class, StageBuildSeeder::class]);
}

// ───────────────────────── Who sees it ─────────────────────────

it('shows the owner their profile with the edit, share and menu controls, and no cover button', function () {
    $sara = profileLearner();

    $this->actingAs($sara)->get('/u/'.$sara->username)->assertOk()
        ->assertSee('Sara Haddad')
        ->assertSee('@'.$sara->username)
        ->assertSee(__('profile.page.joined', ['date' => $sara->created_at->translatedFormat('F Y')]))
        ->assertSee('I build small websites.')
        ->assertSee('data-profile-edit', false)
        ->assertSee('href="'.route('profile.edit').'"', false)
        ->assertSee('data-copy-link', false)
        ->assertDontSee('Change cover')
        ->assertSee('data-profile-menu', false)
        ->assertSee('data-profile-stats', false);
});

it('shows a public profile to visitors without the owner controls or the email', function () {
    $sara = profileLearner();
    $omar = User::factory()->create();

    foreach ([null, $omar] as $viewer) {
        $request = $viewer ? $this->actingAs($viewer) : $this;
        $request->get('/u/'.$sara->username)->assertOk()
            ->assertSee('Sara Haddad')
            ->assertSee('data-copy-link', false)
            ->assertDontSee('data-profile-edit', false)
            ->assertDontSee('data-profile-menu', false)
            ->assertDontSee('sara@example.com');
    }
});

it('hides a private profile from everyone but its owner (404)', function () {
    $sara = profileLearner(['profile_public' => false]);

    $this->get('/u/'.$sara->username)->assertNotFound();
    $this->actingAs(User::factory()->create())->get('/u/'.$sara->username)->assertNotFound();
    $this->actingAs($sara)->get('/u/'.$sara->username)->assertOk()->assertSee('data-private-note', false);
});

it('makes new profiles private by default', function () {
    $user = User::factory()->create();

    expect($user->fresh()->profile_public)->toBeFalse();
    $this->get('/u/'.$user->username)->assertNotFound();
});

it('does not show the profile of a suspended account or of an admin', function () {
    $suspended = profileLearner(['email' => 'gone@example.com']);
    $suspended->forceFill(['status' => 'suspended'])->save();
    $admin = User::factory()->admin()->create(['profile_public' => true]);

    $this->get('/u/'.$suspended->username)->assertNotFound();
    $this->get('/u/'.$admin->username)->assertNotFound();
    $this->get('/u/nobody_here')->assertNotFound();
});

it('links to the profile from the learner menu, and to Edit profile only from the profile page', function () {
    $sara = profileLearner();

    $menu = Str::betweenFirst($this->actingAs($sara)->get(route('profile.edit'))->assertOk()->getContent(), '<details', '</details>');
    expect($menu)->toContain('href="'.$sara->profileUrl().'" class="block rounded-xl px-3 py-2 hover:bg-[#F8F4E9]" data-menu-profile>'.__('nav.profile').'</a>')
        ->not->toContain(__('nav.edit_profile'))
        ->not->toContain('href="'.route('profile.edit').'"');

    // Admins have no profile page: their menu keeps Edit profile
    $admin = User::factory()->admin()->create();
    $adminMenu = Str::betweenFirst($this->actingAs($admin)->get(route('profile.edit'))->getContent(), '<details', '</details>');
    expect($adminMenu)->toContain('href="'.route('profile.edit').'"')->not->toContain('data-menu-profile');
});

it('makes the profile public or private from the menu, and logs it', function () {
    $sara = profileLearner(['profile_public' => false]);

    $this->actingAs($sara)->patch(route('profile.visibility'), ['public' => 1])->assertRedirect($sara->profileUrl());
    expect($sara->fresh()->profile_public)->toBeTrue();
    $this->get('/u/'.$sara->username)->assertOk();

    $this->actingAs($sara)->patch(route('profile.visibility'), ['public' => 0]);
    expect($sara->fresh()->profile_public)->toBeFalse()
        ->and(ActivityLog::where('action', ActivityAction::ProfileUpdated->value)->pluck('description')->all())->toBe(['profile public', 'profile private']);
});

// ───────────────────────── Username and bio ─────────────────────────

it('gives every new account a username from its name, else its email', function () {
    $first = User::factory()->create(['name' => 'Sara Haddad']);
    $second = User::factory()->create(['name' => 'Sara Haddad']);
    $arabic = User::factory()->create(['name' => 'سارة حداد']);
    $symbols = User::factory()->create(['name' => '★ ★', 'email' => 'sara.h99@example.com']);

    expect($first->username)->toBe('sara_haddad')
        ->and($second->username)->toBe('sara_haddad_2')
        ->and($arabic->username)->toBe('sar_hdad')
        ->and($symbols->username)->toBe('sara_h99')
        ->and(Username::base('Ö Élan-Smith!'))->toBe('o_elan_smith')
        ->and(Username::base('أ'))->toBe('');
});

it('saves a lowercase username and a bio from Edit profile, and logs which fields changed', function () {
    $sara = profileLearner();

    $this->actingAs($sara)->patch(route('profile.update'), [
        'name' => 'Sara Haddad', 'email' => 'sara@example.com', 'username' => ' Sara_H ', 'bio' => 'Learning HTML and CSS.',
    ])->assertSessionHasNoErrors();

    expect($sara->fresh()->username)->toBe('sara_h')
        ->and($sara->fresh()->bio)->toBe('Learning HTML and CSS.')
        ->and(ActivityLog::where('action', ActivityAction::ProfileUpdated->value)->value('description'))->toBe('username, bio');
});

it('refuses bad usernames and long bios', function (array $input, string $field, string $message) {
    User::factory()->create(['username' => 'taken_name']);
    $sara = profileLearner();

    $this->actingAs($sara)->patch(route('profile.update'), ['name' => 'Sara', 'email' => 'sara@example.com', ...$input])
        ->assertSessionHasErrors([$field => __($message)]);
})->with([
    'too short' => [['username' => 'ab'], 'username', 'profile.errors.username_format'],
    'too long' => [['username' => str_repeat('a', 31)], 'username', 'profile.errors.username_format'],
    'space' => [['username' => 'sara haddad'], 'username', 'profile.errors.username_format'],
    'hyphen' => [['username' => 'sara-h'], 'username', 'profile.errors.username_format'],
    'arabic' => [['username' => 'سارة'], 'username', 'profile.errors.username_format'],
    'empty' => [['username' => ''], 'username', 'profile.errors.username_required'],
    'taken' => [['username' => 'Taken_Name'], 'username', 'profile.errors.username_taken'],
    'bio over 160' => [['bio' => str_repeat('a', 161)], 'bio', 'profile.errors.bio_max'],
]);

it('shows the username and bio fields on Edit profile', function () {
    $sara = profileLearner();

    $this->actingAs($sara)->get(route('profile.edit'))->assertOk()
        ->assertSee('id="username" name="username"', false)
        ->assertSee('value="'.$sara->username.'"', false)
        ->assertSee('id="bio" name="bio"', false)
        ->assertSee('maxlength="160"', false);
});

// ───────────────────────── Cover ─────────────────────────

/**
 * Saves Edit profile with a cover (or other fields).
 */
function saveProfile(User $user, array $input = []): TestResponse
{
    return test()->actingAs($user)->patch(route('profile.update'), ['name' => $user->name, 'email' => $user->email, ...$input]);
}

it('changes the cover from Edit profile: public disk, old file deleted', function () {
    Storage::fake('public');
    $sara = profileLearner();

    saveProfile($sara, ['cover' => UploadedFile::fake()->image('first.jpg', 1600, 400)])
        ->assertRedirect(route('profile.edit'))->assertSessionHasNoErrors();
    $first = $sara->fresh()->cover;
    Storage::disk('public')->assertExists($first);

    saveProfile($sara, ['cover' => UploadedFile::fake()->image('second.webp', 1600, 400)]);
    $second = $sara->fresh()->cover;

    Storage::disk('public')->assertMissing($first);
    Storage::disk('public')->assertExists($second);
    expect($second)->toStartWith('covers/')
        ->and(ActivityLog::where('action', ActivityAction::ProfileUpdated->value)->where('description', 'cover')->count())->toBe(2);
    $this->get('/u/'.$sara->username)->assertSee(asset('storage/'.$second), false);
});

it('refuses a cover that is not a picture or is over 5 MB', function (UploadedFile $file, string $message) {
    Storage::fake('public');
    $sara = profileLearner();

    saveProfile($sara, ['cover' => $file])
        ->assertSessionHasErrors(['cover' => __($message)]);
    expect($sara->fresh()->cover)->toBeNull();
})->with([
    'pdf' => [fn () => UploadedFile::fake()->create('cv.pdf', 100, 'application/pdf'), 'profile.page.errors.cover_type'],
    'gif' => [fn () => UploadedFile::fake()->image('a.gif'), 'profile.page.errors.cover_type'],
    'too big' => [fn () => UploadedFile::fake()->image('big.jpg')->size(5121), 'profile.page.errors.cover_max'],
]);

it('removes the cover from Edit profile, and shows the cover field there', function () {
    Storage::fake('public');
    $sara = profileLearner();
    saveProfile($sara, ['cover' => UploadedFile::fake()->image('c.jpg')]);
    $cover = $sara->fresh()->cover;

    $this->actingAs($sara)->get(route('profile.edit'))->assertOk()
        ->assertSee('id="cover" name="cover" type="file"', false)
        ->assertSee(__('profile.page.change_cover'))
        ->assertSee('name="remove_cover"', false)
        ->assertSee(asset('storage/'.$cover), false);

    saveProfile($sara, ['remove_cover' => 1]);

    Storage::disk('public')->assertMissing($cover);
    expect($sara->fresh()->cover)->toBeNull();
});

it('needs a signed-in account to change the visibility', function () {
    $this->patch(route('profile.visibility'), ['public' => 1])->assertRedirect(route('login'));
});

it('deletes the cover file with the account', function () {
    Storage::fake('public');
    $sara = profileLearner(['password' => 'secret-pass-1']);
    saveProfile($sara, ['cover' => UploadedFile::fake()->image('c.jpg')]);
    $cover = $sara->fresh()->cover;

    $this->actingAs($sara)->delete(route('profile.destroy'), ['password' => 'secret-pass-1']);

    Storage::disk('public')->assertMissing($cover);
});

// ───────────────────────── Certificates and pins ─────────────────────────

it('pins up to 4 certificates and shows them on the Overview', function () {
    seedProfileContent();
    $sara = profileLearner();
    $certificates = profileCertificates($sara, 5);

    foreach (array_slice($certificates, 0, 4) as $certificate) {
        $this->actingAs($sara)->patch(route('certificates.pin', $certificate))->assertSessionHasNoErrors();
    }
    $this->actingAs($sara)->patch(route('certificates.pin', $certificates[4]))
        ->assertSessionHasErrors(['pin' => __('profile.page.errors.pin_limit', ['max' => 4])]);

    expect(Certificate::where('pinned', true)->count())->toBe(4)
        ->and($certificates[4]->fresh()->pinned)->toBeFalse();

    $overview = $this->actingAs($sara)->get('/u/'.$sara->username)->getContent();
    expect(substr_count($overview, 'data-profile-certificate='))->toBe(4)
        ->and($overview)->not->toContain('data-profile-certificate="'.$certificates[4]->code.'"');

    // Unpin frees a place
    $this->actingAs($sara)->patch(route('certificates.pin', $certificates[0]));
    $this->actingAs($sara)->patch(route('certificates.pin', $certificates[4]))->assertSessionHasNoErrors();
    expect($certificates[4]->fresh()->pinned)->toBeTrue()->and($certificates[0]->fresh()->pinned)->toBeFalse();
});

it('lets only the owner pin a certificate', function () {
    seedProfileContent();
    $sara = profileLearner();
    [$certificate] = profileCertificates($sara, 1);

    $this->actingAs(User::factory()->create())->patch(route('certificates.pin', $certificate))->assertForbidden();
    expect($certificate->fresh()->pinned)->toBeFalse();
});

it('lists every certificate in the Certificates tab: linked for the owner, plain for visitors', function () {
    seedProfileContent();
    $sara = profileLearner();
    $certificates = profileCertificates($sara, 3);

    $own = $this->actingAs($sara)->get('/u/'.$sara->username.'?tab=certificates')->assertOk()->getContent();
    expect(substr_count($own, 'data-profile-certificate='))->toBe(3)
        ->and($own)->toContain('href="'.route('certificates.show', $certificates[0]).'"')
        ->toContain('data-pin-toggle="pin"');

    auth()->logout();
    $visitor = $this->get('/u/'.$sara->username.'?tab=certificates')->assertOk()->getContent();
    expect(substr_count($visitor, 'data-profile-certificate='))->toBe(3)
        ->and($visitor)->not->toContain(route('certificates.show', $certificates[0]))
        ->not->toContain('data-pin-toggle');
});

// ───────────────────────── Projects, sites, rings ─────────────────────────

it('shows projects with their badges, live sites with their links, and one ring per template', function () {
    seedProfileContent();
    $sara = profileLearner();
    $portfolio = workspaceProject($sara);
    $landing = workspaceProject($sara, 'landing-page');
    $landing->forceFill(['status' => 'completed'])->save();
    $deployment = Deployment::factory()->create(['project_id' => $landing->id, 'slug' => 'sara-landing']);

    $projects = $this->actingAs($sara)->get('/u/'.$sara->username.'?tab=projects')->getContent();
    expect(substr_count($projects, 'data-profile-project>'))->toBe(2)
        ->and($projects)->toContain('data-badge="in_progress"')->toContain('data-badge="completed"')->toContain('data-badge="live"')
        ->toContain('href="'.route('projects.show', $portfolio).'"');

    $sites = $this->get('/u/'.$sara->username.'?tab=sites')->getContent();
    expect($sites)->toContain('href="'.$deployment->url().'"');

    expect($projects)->toContain('data-ring="portfolio"')->toContain('data-ring="landing-page"')
        ->and(app(ProfileStatsService::class)->stats($sara)['sites'])->toBe(1);

    // Visitors see the projects without links to the owner-only project page
    auth()->logout();
    expect($this->get('/u/'.$sara->username.'?tab=projects')->getContent())->not->toContain(route('projects.show', $portfolio));
});

it('counts stages completed and fills the ring from finished parts', function () {
    seedProfileContent();
    $sara = profileLearner();
    $project = workspaceProject($sara);
    foreach (['intro-web-dev-guide', 'intro-web-dev-build', 'navbar-guide', 'navbar-build'] as $slug) {
        finishStep(workspaceStep($project, $slug));
    }

    $stats = app(ProfileStatsService::class);
    $ring = $stats->rings($sara)[0];

    expect($stats->stats($sara)['stages'])->toBe(1)
        ->and($ring)->toMatchArray(['slug' => 'portfolio', 'done' => 1, 'total' => 6, 'percent' => 17]);
});

// ───────────────────────── Streak and heatmap ─────────────────────────

it('counts the day streak and the active days of the year from learning activity only', function () {
    $sara = profileLearner();
    $log = app(ActivityLogService::class);
    $at = fn (string $date) => $this->travelTo(Carbon::parse($date.' 10:00'));

    foreach (['2026-03-01', '2026-03-01', '2026-03-02', '2026-03-04', '2026-03-05', '2026-03-06'] as $date) {
        $at($date);
        $log->log(ActivityAction::StageCompleted, $sara, 'A stage');
    }
    $at('2025-12-31');
    $log->log(ActivityAction::ProjectCreated, $sara, 'Last year');
    // Not learning: signing in and editing the profile
    $at('2026-03-03');
    $log->log(ActivityAction::UserLogin, $sara);
    $log->log(ActivityAction::ProfileUpdated, $sara, 'bio');

    $stats = app(ProfileStatsService::class);

    $at('2026-03-06');
    $days = $stats->activeDays($sara);
    expect($stats->streak($days))->toBe(3);

    $at('2026-03-07');
    expect($stats->streak($days))->toBe(3);

    $at('2026-03-08');
    expect($stats->streak($days))->toBe(0);

    $heatmap = $stats->heatmap($days, 2026);
    $cells = collect($heatmap['weeks'])->flatten(1)->filter()->keyBy('date');

    expect($heatmap['active_days'])->toBe(5)
        ->and($cells)->toHaveCount(365)
        ->and($cells['2026-03-01'])->toMatchArray(['count' => 2, 'level' => 2])
        ->and($cells['2026-03-02'])->toMatchArray(['count' => 1, 'level' => 1])
        ->and($cells['2026-03-03']['count'])->toBe(0)
        ->and($heatmap['weeks'][0][0])->toBeNull()
        ->and($heatmap['months'])->toHaveCount(12);
});

it('draws the heatmap with a tooltip per day and the number of active days', function () {
    $sara = profileLearner();
    $this->travelTo(Carbon::parse('2026-06-10 09:00'));
    app(ActivityLogService::class)->log(ActivityAction::ProjectPublished, $sara, 'Site');

    $html = $this->actingAs($sara)->get('/u/'.$sara->username)->getContent();

    expect($html)->toContain('data-active-days="1"')
        ->toContain(trans_choice('profile.page.active_days', 1, ['count' => 1]))
        ->toContain('data-day="2026-06-10" data-level="1"')
        ->toContain('data-tip="'.e(trans_choice('profile.page.day_tooltip', 1, ['count' => 1, 'date' => '10 June 2026'])).'"')
        ->and(substr_count($html, 'data-day="'))->toBe(365);
});

// ───────────────────────── Queries and languages ─────────────────────────

it('writes every day of the calendar exactly as before, in both languages', function (string $locale, int $year) {
    app()->setLocale($locale);
    $counts = [0, 1, 2, 3, 10, 11, 100];
    $days = collect(range(0, 365))
        ->map(fn (int $offset): Carbon => Carbon::create($year, 1, 1)->addDays($offset))
        ->filter(fn (Carbon $day): bool => $day->year === $year)
        ->mapWithKeys(fn (Carbon $day, int $offset): array => [$day->toDateString() => $counts[$offset % count($counts)]]);

    $service = app(ProfileStatsService::class);
    $labels = $service->dayLabels($service->heatmap($days, $year), $locale);

    $expected = $days->map(fn (int $count, string $date): string => trans_choice('profile.page.day_tooltip', $count, [
        'count' => $count,
        'date' => Carbon::parse($date)->locale($locale)->translatedFormat('j F Y'),
    ]))->all();

    expect($labels)->toBe($expected)->toHaveCount(Carbon::create($year, 1, 1)->daysInYear);
})->with(['en', 'ar'])->with([2024, 2026]);

it('runs the same number of queries whatever the learner has (no N+1)', function (string $tab) {
    seedProfileContent();
    $sara = profileLearner();
    $first = workspaceProject($sara);
    // Two certificates to start with: Stage 0 (no template) and a template stage, so every eager load runs once
    foreach (profileCertificates($sara, 2) as $certificate) {
        $certificate->forceFill(['pinned' => true, 'pinned_at' => now(), 'project_id' => $first->id])->save();
    }
    Deployment::factory()->create(['project_id' => $first->id]);

    $count = function () use ($sara, $tab): int {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->get('/u/'.$sara->username.'?tab='.$tab)->assertOk();
        $queries = count(DB::getQueryLog());
        DB::disableQueryLog();

        return $queries;
    };

    $before = $count();

    foreach (range(1, 3) as $n) {
        $project = workspaceProject($sara, $n % 2 ? 'landing-page' : 'portfolio');
        Deployment::factory()->create(['project_id' => $project->id]);
    }
    foreach (profileCertificates($sara, 2) as $certificate) {
        $certificate->forceFill(['pinned' => true, 'pinned_at' => now(), 'project_id' => $first->id])->save();
    }

    expect($count())->toBe($before);
})->with(['overview', 'certificates', 'projects', 'sites']);

it('shows the profile in arabic, right to left, with every text translated', function () {
    $sara = profileLearner();

    $this->actingAs($sara)->withSession(['locale' => 'ar'])->get('/u/'.$sara->username)->assertOk()
        ->assertSee('dir="rtl"', false)
        ->assertSee(__('profile.page.tabs.overview', [], 'ar'))
        ->assertSee(__('profile.page.activity_title', [], 'ar'));

    $flatten = fn (array $texts) => collect(Arr::dot($texts))->keys()->sort()->values()->all();
    expect($flatten(trans('profile.page', [], 'ar')))->toBe($flatten(trans('profile.page', [], 'en')));
});

it('shows the bio and username hints as placeholders, with no line under either field', function () {
    $sara = profileLearner();

    $this->actingAs($sara)->get(route('profile.edit'))->assertOk()
        ->assertSee('placeholder="'.__('profile.bio_hint').'"', false)
        ->assertDontSee('id="bio-hint"', false)
        ->assertDontSee('Your profile address')
        ->assertSee('placeholder="'.__('profile.username_hint').'"', false)
        ->assertDontSee('id="username-hint"', false);
});

it('types Latin fields left to right but keeps their text at the start edge in Arabic', function () {
    $sara = profileLearner();
    $html = $this->actingAs($sara)->get(route('profile.edit'))->assertOk()->getContent();

    foreach (['username', 'email', 'update_password_current_password', 'update_password_password', 'update_password_password_confirmation', 'delete_password'] as $id) {
        expect($html)->toMatch('/<input id="'.$id.'"[^>]*dir="ltr"[^>]*class="[^"]*rtl:text-end/');
    }

    // The Bio box is a block, so the gap after it matches the other fields; each line keeps its own direction
    expect($html)->toMatch('/<textarea id="bio" name="bio" rows="2"[^>]*class="[^"]* block resize-none \[unicode-bidi:plaintext\]/')
        ->and($html)->not->toMatch('/<input id="name"[^>]*dir="ltr"/');
});
