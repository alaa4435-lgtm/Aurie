<?php

use App\ActivityAction;
use App\Models\ActivityLog;
use App\Models\Deployment;
use App\Models\User;
use Database\Seeders\StageBuildSeeder;
use Database\Seeders\StageGuideSeeder;
use Database\Seeders\StageSeeder;
use Database\Seeders\TemplateSeeder;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route as RouteFacade;

/**
 * Phase 9 edge cases: empty accounts, deleting a published project, suspended accounts, and N+1 guards.
 * (Mentor failures: AiMentorTest; mail server down: MailFailureTest.)
 */
beforeEach(function () {
    $this->withoutVite();
    $this->seed([TemplateSeeder::class, StageSeeder::class, StageGuideSeeder::class, StageBuildSeeder::class]);
});

/**
 * Queries run by one GET request.
 */
function queriesFor(string $url): int
{
    DB::flushQueryLog();
    DB::enableQueryLog();
    test()->get($url)->assertOk();
    $queries = count(DB::getQueryLog());
    DB::disableQueryLog();

    return $queries;
}

// ───────────────────────── A learner with no projects ─────────────────────────

it('shows calm empty states to a learner with no projects', function () {
    $learner = User::factory()->create(['profile_public' => true]);
    $this->actingAs($learner);

    $this->get(route('learner.dashboard'))->assertOk()->assertSee(route('projects.create'));
    $this->get(route('projects.index'))->assertOk()
        ->assertSee(__('project.empty_title'))->assertSee(__('project.empty_cta'));

    $this->get(route('profile.show', $learner->username))->assertOk();
    $this->get(route('profile.show', $learner->username).'?tab=projects')->assertOk()->assertSee(__('profile.page.projects_empty'));
    $this->get(route('profile.show', $learner->username).'?tab=certificates')->assertOk()->assertSee(__('profile.page.certificates_empty'));
    $this->get(route('profile.show', $learner->username).'?tab=sites')->assertOk()->assertSee(__('profile.page.sites_empty'));
});

// ───────────────────────── Deleting a published project ─────────────────────────

it('takes the website offline when its learner deletes a published project, and logs it', function () {
    $learner = workspaceLearner();
    $project = workspaceProject($learner);
    $deployment = Deployment::factory()->create(['project_id' => $project->id]);
    $this->get('/site/'.$deployment->slug)->assertOk();

    $this->actingAs($learner)->delete(route('projects.destroy', $project))->assertRedirect(route('projects.index'));

    $this->get('/site/'.$deployment->slug)->assertNotFound();
    expect(Deployment::query()->whereKey($deployment->id)->exists())->toBeFalse()
        ->and(ActivityLog::query()->where('user_id', $learner->id)->where('action', ActivityAction::ProjectDeleted->value)->count())->toBe(1);
});

// ───────────────────────── Suspended accounts ─────────────────────────

it('keeps a suspended account out of every learner, profile and admin page', function (string $role) {
    $user = User::factory()->create(['role' => $role, 'status' => 'suspended']);

    // Every signed-in GET page without a parameter (dashboard, projects, profile, admin, ...)
    $urls = collect(RouteFacade::getRoutes()->getRoutes())
        ->filter(fn (Route $route) => in_array('GET', $route->methods(), true)
            && in_array('active', $route->gatherMiddleware(), true)
            && $route->parameterNames() === [])
        ->map(fn (Route $route) => url($route->uri()))
        ->values();

    expect($urls)->toContain(route('profile.edit'), route('learner.dashboard'), route('projects.index'), route('admin.dashboard'));

    foreach ($urls as $url) {
        $this->actingAs($user)->get($url)->assertForbidden();
    }

    // Their own profile page is hidden too, even public
    $user->forceFill(['profile_public' => true])->save();
    $this->actingAs($user)->get(route('profile.show', $user->username))->assertNotFound();
})->with(['learner', 'admin']);

it('keeps a suspended learner out of their own project pages', function () {
    $learner = workspaceLearner();
    $project = workspaceProject($learner);
    $learner->forceFill(['status' => 'suspended'])->save();

    $this->actingAs($learner)->get(route('projects.show', $project))->assertForbidden();
    $this->actingAs($learner)->delete(route('projects.destroy', $project))->assertForbidden();
    expect($project->fresh())->not->toBeNull();
});

// ───────────────────────── N+1 guards ─────────────────────────

it('runs the same number of queries on the dashboard and projects list whatever the learner has (no N+1)', function (string $page) {
    $learner = workspaceLearner();
    $first = workspaceProject($learner);
    Deployment::factory()->create(['project_id' => $first->id]);
    $this->actingAs($learner);

    $before = queriesFor(route($page));

    foreach (range(1, 4) as $n) {
        $project = workspaceProject($learner, $n % 2 ? 'landing-page' : 'portfolio');
        Deployment::factory()->create(['project_id' => $project->id]);
    }

    expect(queriesFor(route($page)))->toBe($before);
})->with(['learner.dashboard', 'projects.index']);
