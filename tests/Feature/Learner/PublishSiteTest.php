<?php

use App\ActivityAction;
use App\Http\Controllers\SiteController;
use App\Models\ActivityLog;
use App\Models\Deployment;
use App\Models\Project;
use App\Models\StageProgress;
use App\Models\Template;
use App\Models\User;
use App\Services\ProjectGeneratorService;
use App\Services\SiteAssembler;
use App\Services\SitePublisher;
use App\Support\PracticeForm;
use Database\Seeders\StageBuildSeeder;
use Database\Seeders\StageGuideSeeder;
use Database\Seeders\StageSeeder;
use Database\Seeders\TemplateSeeder;
use Dom\HTMLDocument;

beforeEach(function () {
    $this->seed([TemplateSeeder::class, StageSeeder::class, StageGuideSeeder::class, StageBuildSeeder::class]);
    $this->learner = User::factory()->create();
});

/** A finished project whose saved code passes every check. */
function finishedProject(User $learner, string $template = 'portfolio', string $title = 'Lina Site'): Project
{
    $project = app(ProjectGeneratorService::class)->generate($learner, Template::where('slug', $template)->firstOrFail(), $title);

    foreach ($project->stageProgress()->with('stage')->get() as $step) {
        $isPart = $step->stage->isBuild() && $step->stage->template_id !== null;
        $step->update(['status' => StageProgress::STATUS_COMPLETED, 'completed_at' => now(), ...($isPart ? partPassingCode($template, $step->stage->partSlug()) : [])]);
    }
    $project->update(['status' => 'completed']);

    return $project;
}

function heroStep(Project $project): StageProgress
{
    return $project->stageProgress()->whereHas('stage', fn ($stage) => $stage->where('slug', 'hero-build'))->firstOrFail();
}

it('publishes a finished website at a public address', function (string $template) {
    $project = finishedProject($this->learner, $template);

    $this->actingAs($this->learner)->post(route('projects.publish', $project))
        ->assertRedirect(route('projects.complete', $project))->assertSessionHas('published');

    $deployment = $project->deployment()->firstOrFail();
    expect($deployment->slug)->toBe('lina-site')
        ->and($deployment->html)->toBe(app(SiteAssembler::class)->site($project))
        ->and(ActivityLog::where('action', ActivityAction::ProjectPublished->value)->where('user_id', $this->learner->id)->exists())->toBeTrue();

    // Nobody is logged in
    auth()->logout();
    $this->get('/site/lina-site')->assertOk()->assertContent(app(SiteAssembler::class)->withPracticeForms(app(SiteAssembler::class)->withLogoFont($deployment->html)));
})->with(['portfolio', 'landing-page']);

it('always sends the published website with the sandbox and noindex headers', function (bool $loggedIn) {
    $deployment = Deployment::factory()->create();

    if ($loggedIn) {
        $this->actingAs($this->learner);
    }

    $this->get($deployment->url())->assertOk()
        ->assertHeader('Content-Security-Policy', 'sandbox allow-scripts allow-popups allow-popups-to-escape-sandbox')
        ->assertHeader('X-Robots-Tag', 'noindex');
})->with(['visitor' => false, 'logged in' => true]);

it('answers 404 for an unknown address and for a suspended learner', function () {
    $deployment = Deployment::factory()->create();
    $deployment->project->user->forceFill(['status' => 'suspended'])->save();

    $this->get('/site/nothing-here')->assertNotFound();
    $this->get($deployment->url())->assertNotFound();
});

it('keeps edits private until the learner publishes again, at the same address', function () {
    $project = finishedProject($this->learner);
    $this->actingAs($this->learner)->post(route('projects.publish', $project));

    $hero = heroStep($project);
    $hero->update(['html_code' => str_replace('Lina Ahmed', 'Lina the Great', $hero->html_code)]);
    $project->update(['title' => 'A new name']);

    $this->get('/site/lina-site')->assertSee('Lina Ahmed')->assertDontSee('Lina the Great');

    $this->post(route('projects.publish', $project));

    $this->get('/site/lina-site')->assertOk()->assertSee('Lina the Great');
    expect(Deployment::count())->toBe(1);
});

it('gives every website its own address', function (string $title, array $slugs) {
    foreach ($slugs as $slug) {
        $learner = User::factory()->create();
        $project = finishedProject($learner, title: $title);

        // The page shows the same address before publishing
        $this->actingAs($learner)->get(route('projects.complete', $project))->assertSee('/site/'.$slug.'</p>', false);
        $this->post(route('projects.publish', $project));
        expect($project->deployment->slug)->toBe($slug);
    }
})->with([
    'same name' => ['My Site', ['my-site', 'my-site-2', 'my-site-3']],
    'a name without letters' => ['★★★', ['portfolio']],
]);

it('does not publish an unfinished project or one with something to fix', function () {
    $project = finishedProject($this->learner);
    $hero = heroStep($project);

    $hero->update(['html_code' => '<p>No hero here</p>']);
    $this->actingAs($this->learner)->post(route('projects.publish', $project))->assertSessionMissing('published');
    $this->get(route('projects.complete', $project))
        ->assertSee(__('project.complete.fix_stage', ['stage' => __('catalog.stages.hero')]))
        ->assertSee(route('workspace.show', [$project, $hero->stage]));

    $hero->update(['status' => StageProgress::STATUS_IN_PROGRESS]);
    $this->post(route('projects.publish', $project))->assertRedirect(route('projects.show', $project));

    expect(Deployment::count())->toBe(0);
});

it('lets only the owner publish', function () {
    $project = finishedProject($this->learner);

    $this->post(route('projects.publish', $project))->assertRedirect(route('login'));
    $this->actingAs(User::factory()->create())->post(route('projects.publish', $project))->assertForbidden();

    expect(Deployment::count())->toBe(0);
});

it('keeps one page: deploying only switches the live parts on', function (string $locale) {
    $project = finishedProject($this->learner);
    $get = fn () => $this->actingAs($this->learner)->withSession(['locale' => $locale])->get(route('projects.complete', $project))->assertOk()
        ->assertSee(__('project.complete.title', [], $locale))
        ->assertSee(__('project.complete.well_done', ['name' => Str::before($this->learner->name, ' ')], $locale))
        ->assertSee(__('project.complete.dashboard', [], $locale))
        ->assertSee(__('project.complete.full_screen', [], $locale))
        ->assertDontSee('<iframe', false)
        ->assertDontSee('name="_method" value="DELETE"', false)
        ->assertDontSee('project.complete.');
    $visible = function ($response): array {
        $page = HTMLDocument::createFromString($response->getContent(), LIBXML_NOERROR);

        return collect(['[data-live-badge]', '[data-copy-link]', '[data-site-open]', '[data-publish]', '[data-full-screen]', '[data-toast]'])
            ->filter(fn (string $selector): bool => $page->querySelector($selector)->closest('.hidden') === null)->values()->all();
    };
    $liveParts = ['[data-live-badge]', '[data-copy-link]', '[data-site-open]', '[data-full-screen]'];

    expect($visible($get()))->toBe(['[data-publish]', '[data-full-screen]']);

    // Without JavaScript the page comes back once with the toast
    $this->post(route('projects.publish', $project));
    expect($visible($get()->assertSee(__('project.complete.toast', [], $locale))))->toBe([...$liveParts, '[data-toast]'])
        ->and($visible($get()->assertSee('href="'.route('site.show', 'lina-site').'"', false)))->toBe($liveParts);

    $this->delete(route('projects.unpublish', $project));
    expect($visible($get()))->toBe(['[data-publish]', '[data-full-screen]']);
})->with(['en', 'ar']);

it('answers the page in the background without a redirect', function () {
    $project = finishedProject($this->learner);
    $hero = heroStep($project);
    $code = $hero->html_code;
    $live = ['live' => true, 'url' => route('site.show', 'lina-site')];
    $this->actingAs($this->learner);

    $this->postJson(route('projects.publish', $project))->assertOk()->assertExactJson($live)->assertSessionMissing('published');
    $this->postJson(route('projects.publish', $project))->assertOk()->assertExactJson($live);
    $this->deleteJson(route('projects.unpublish', $project))->assertOk()->assertExactJson(['live' => false, 'url' => $live['url']]);
    $this->get('/site/lina-site')->assertNotFound();

    $hero->update(['html_code' => '<p>No hero here</p>']);
    $this->postJson(route('projects.publish', $project))->assertUnprocessable()->assertExactJson(['fix' => [
        'message' => __('project.complete.fix_stage', ['stage' => __('catalog.stages.hero')]),
        'url' => route('workspace.show', [$project, $hero->stage]),
    ]]);

    $hero->update(['html_code' => $code, 'status' => StageProgress::STATUS_IN_PROGRESS]);
    $this->postJson(route('projects.publish', $project))->assertConflict()->assertExactJson(['redirect' => route('projects.show', $project)]);
    $this->get('/site/lina-site')->assertNotFound();
});

it('stops sharing, and keeps the address for the next time', function () {
    $project = finishedProject($this->learner);
    $this->actingAs($this->learner)->post(route('projects.publish', $project));

    $this->actingAs(User::factory()->create())->delete(route('projects.unpublish', $project))->assertForbidden();
    $this->get('/site/lina-site')->assertOk();

    $this->actingAs($this->learner)->delete(route('projects.unpublish', $project))->assertRedirect(route('projects.complete', $project));
    $this->get('/site/lina-site')->assertNotFound();
    $this->get(route('projects.complete', $project))->assertSee(__('project.complete.title'))->assertSee('/site/lina-site');
    expect(ActivityLog::where('action', ActivityAction::ProjectUnpublished->value)->count())->toBe(1);

    // Another learner with the same project name gets another address
    $other = finishedProject(User::factory()->create());
    $this->actingAs($other->user)->post(route('projects.publish', $other));
    expect($other->deployment->slug)->toBe('lina-site-2');

    $this->actingAs($this->learner)->post(route('projects.publish', $project));
    $this->get('/site/lina-site')->assertOk();
});

it('takes the published website away with its project', function () {
    $deployment = Deployment::factory()->create();
    $deployment->project->delete();

    $this->get('/site/'.$deployment->slug)->assertNotFound();
});

// ───────────────────────── Changed after publishing ─────────────────────────

it('offers "Update my website" only while visitors see an older version', function (string $locale) {
    $project = finishedProject($this->learner);
    $this->actingAs($this->learner)->post(route('projects.publish', $project));
    $state = function () use ($project, $locale): array {
        $html = $this->withSession(['locale' => $locale])->get(route('projects.complete', $project))->assertOk()
            ->assertSee(__('project.complete.update', [], $locale))->assertDontSee('project.complete.')->getContent();
        $page = HTMLDocument::createFromString($html, LIBXML_NOERROR);

        return collect(['[data-publish]', '[data-update]', '[data-stale-note]', '[data-site-open="older"]', '[data-live-badge]', '[data-copy-link]'])
            ->filter(fn (string $selector): bool => $page->querySelector($selector)->closest('.hidden') === null)->values()->all();
    };
    $live = ['[data-live-badge]', '[data-copy-link]'];
    $stale = ['[data-publish]', '[data-update]', '[data-stale-note]', '[data-site-open="older"]', ...$live];

    expect($state())->toBe($live);

    $hero = heroStep($project);
    $code = $hero->html_code;
    $hero->update(['html_code' => str_replace('Lina Ahmed', 'Lina the Great', $code)]);
    expect($state())->toBe($stale);

    // Changed back: visitors already see this version
    $hero->update(['html_code' => $code]);
    expect($state())->toBe($live);

    $hero->update(['html_code' => str_replace('Lina Ahmed', 'Lina the Great', $code)]);
    $this->postJson(route('projects.publish', $project))->assertOk();
    expect($state())->toBe($live);
    $this->get('/site/lina-site')->assertSee('Lina the Great');
})->with(['en', 'ar']);

it('keeps the older version online when the changed code has something to fix', function () {
    $project = finishedProject($this->learner);
    $this->actingAs($this->learner)->post(route('projects.publish', $project));
    heroStep($project)->update(['html_code' => '<p>No hero here</p>']);

    $this->postJson(route('projects.publish', $project))->assertUnprocessable();
    $this->get('/site/lina-site')->assertSee('Lina Ahmed')->assertDontSee('No hero here');
});

it('does not call a website older only because Aurie adds its logo font now', function () {
    $project = finishedProject($this->learner);
    $this->actingAs($this->learner)->post(route('projects.publish', $project));
    $deployment = $project->deployment()->firstOrFail();
    $deployment->update(['html' => app(SiteAssembler::class)->withoutLogoFont($deployment->html)]);

    expect($deployment->html)->not->toContain('data-aurie-logo-font')
        ->and(app(SitePublisher::class)->hasUnpublishedChanges($project->fresh()))->toBeFalse();
});

// ───────────────────────── Links and forms of a published website ─────────────────────────

it('lets links open in a new tab, but never forms, the Aurie origin or the whole window', function () {
    expect(explode(' ', SiteController::HEADERS['Content-Security-Policy']))
        ->toBe(['sandbox', 'allow-scripts', 'allow-popups', 'allow-popups-to-escape-sandbox']);
});

it('makes the send button answer on every page that shows the website, without saving it in the copy', function () {
    $project = finishedProject($this->learner);
    $this->actingAs($this->learner)->post(route('projects.publish', $project));
    $contact = $project->stageProgress()->whereHas('stage', fn ($stage) => $stage->where('slug', 'contact-build'))->firstOrFail();

    $pages = [
        $this->get('/site/lina-site')->getContent(),
        $this->get(route('projects.site', $project))->getContent(),
        app(SiteAssembler::class)->previewPage($project, $contact->stage),
    ];

    foreach ($pages as $page) {
        expect(substr_count($page, 'data-aurie-practice-form'))->toBe(1)
            ->and($page)->toContain(__('messages.practice_form', [], 'en'))->toContain(__('messages.practice_form', [], 'ar'));
    }
    expect($project->deployment->html)->not->toContain('data-aurie-practice-form')
        ->and(PracticeForm::script())->not->toContain("\n");
});
