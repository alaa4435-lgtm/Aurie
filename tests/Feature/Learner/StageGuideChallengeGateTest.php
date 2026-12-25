<?php

use App\Models\Stage;
use App\Models\StageProgress;
use App\Models\Template;
use App\Models\User;
use App\Services\ProjectGeneratorService;
use App\Services\ProjectProgressService;
use Database\Seeders\StageBuildSeeder;
use Database\Seeders\StageGuideSeeder;
use Database\Seeders\StageSeeder;
use Database\Seeders\TemplateSeeder;

beforeEach(function () {
    $this->withoutVite();
    $this->seed([TemplateSeeder::class, StageSeeder::class, StageGuideSeeder::class, StageBuildSeeder::class]);

    $this->learner = User::factory()->create(['email_verified_at' => now()]);
    $this->learner->forceFill(['role' => 'learner', 'status' => 'active'])->save();

    $this->project = app(ProjectGeneratorService::class)
        ->generate($this->learner, Template::where('slug', 'portfolio')->firstOrFail(), 'My Site');

    $this->guideStage = Stage::where('slug', 'intro-web-dev-guide')->firstOrFail();
    $this->guide = $this->project->stageProgress()->where('stage_id', $this->guideStage->id)->firstOrFail();
    $this->guideUrl = route('stage-guide.show', [$this->project, $this->guideStage]);
});

function gateService(): ProjectProgressService
{
    return app(ProjectProgressService::class);
}

// ───────────────────────── Which challenges count ─────────────────────────

it('requires a try for every stage 0 lesson that has a result', function () {
    $lessons = $this->guideStage->guide->lessons;
    $expected = array_keys(array_filter($lessons, fn (array $lesson) => $lesson['preview'] && ! ($lesson['optional'] ?? false)));

    expect(gateService()->requiredTries($this->guide))->toBe($expected)
        ->and($expected)->toHaveCount(7)
        ->and($expected)->toBe(range(0, 6)) // every stage 0 lesson has a result and a challenge
        ->and($lessons[7]['optional'] ?? false)->toBeTrue(); // the 8th, the language of the site, is optional
});

it('requires no tries for guides without lessons or for build steps', function () {
    $aboutGuide = $this->project->stageProgress()
        ->whereHas('stage', fn ($query) => $query->where('slug', 'about-guide'))->first();
    makeClassicGuide($aboutGuide->stage);
    $build = $this->project->stageProgress()
        ->whereHas('stage', fn ($query) => $query->where('slug', 'intro-web-dev-build'))->first();

    expect(gateService()->requiredTries($aboutGuide))->toBe([])
        ->and(gateService()->requiredTries($build))->toBe([]);
});

// ───────────────────────── Recording a try ─────────────────────────

it('records a try and returns the challenges still missing', function () {
    $this->actingAs($this->learner)
        ->postJson(route('stage-progress.tries', $this->guide), ['lesson' => 2])
        ->assertSuccessful()
        ->assertJsonPath('tried', [2])
        ->assertJsonCount(6, 'missing');

    $this->actingAs($this->learner)
        ->postJson(route('stage-progress.tries', $this->guide), ['lesson' => 2])
        ->assertJsonPath('tried', [2]);

    expect($this->guide->fresh()->triedLessons())->toBe([2]);
});

it('rejects a try for a lesson without a challenge or out of range', function (mixed $lesson) {
    $this->actingAs($this->learner)
        ->postJson(route('stage-progress.tries', $this->guide), ['lesson' => $lesson])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('lesson');

    expect($this->guide->fresh()->triedLessons())->toBe([]);
})->with([
    'just past the last lesson' => 7,
    'out of range' => 42,
    'missing' => null,
]);

it('does not let another learner record a try', function () {
    $other = User::factory()->create(['email_verified_at' => now()]);
    $other->forceFill(['role' => 'learner', 'status' => 'active'])->save();

    $this->actingAs($other)
        ->postJson(route('stage-progress.tries', $this->guide), ['lesson' => 0])
        ->assertForbidden();

    expect($this->guide->fresh()->triedLessons())->toBe([]);
});

it('does not record tries on a locked guide', function () {
    $navbarGuide = $this->project->stageProgress()
        ->whereHas('stage', fn ($query) => $query->where('slug', 'navbar-guide'))->first();

    $this->actingAs($this->learner)
        ->postJson(route('stage-progress.tries', $navbarGuide), ['lesson' => 0])
        ->assertForbidden();
});

// ───────────────────────── The workspace gate ─────────────────────────

it('continues to the workspace when challenges were skipped', function () {
    gateService()->recordTry($this->guide, 0);
    gateService()->recordTry($this->guide->fresh(), 1);

    $build = $this->project->stageProgress()
        ->whereHas('stage', fn ($query) => $query->where('slug', 'intro-web-dev-build'))->with('stage')->first();

    $this->actingAs($this->learner)
        ->post(route('stage-progress.complete', $this->guide))
        ->assertRedirect(route('workspace.show', [$this->project, $build->stage]))
        ->assertSessionMissing('guide-error');

    expect($this->guide->fresh()->status)->toBe('completed')
        ->and($build->fresh()->status)->toBe('in_progress');
});

it('continues to the workspace when no challenge was tried at all', function () {
    $this->actingAs($this->learner)
        ->post(route('stage-progress.complete', $this->guide))
        ->assertRedirectContains('/workspace');

    expect($this->guide->fresh()->status)->toBe('completed');
});

it('continues to the workspace once every challenge is tried', function () {
    tryEveryChallenge($this->guide);

    $build = $this->project->stageProgress()
        ->whereHas('stage', fn ($query) => $query->where('slug', 'intro-web-dev-build'))->with('stage')->first();

    $this->actingAs($this->learner)
        ->post(route('stage-progress.complete', $this->guide))
        ->assertRedirect(route('workspace.show', [$this->project, $build->stage]));

    $build->refresh();

    expect($this->guide->fresh()->status)->toBe('completed')
        ->and($build->status)->toBe('in_progress');
});

it('shows the gate progress and the untried challenges on the page', function () {
    gateService()->recordTry($this->guide, 0);

    $html = $this->actingAs($this->learner)->get($this->guideUrl)->assertSuccessful()->getContent();

    expect($html)
        ->toContain('id="workspace"')
        ->toContain('data-gate data-missing="6"')
        ->toContain(__('stages.guide_page.gate_progress', ['done' => 1, 'total' => 7]))
        ->toContain('aria-valuenow="1"')
        ->toContain('data-tried="1" data-try-url="'.route('stage-progress.tries', $this->guide).'"')
        ->toContain('data-tried="0"')
        ->toContain(__('stages.challenge_done'))
        ->toContain(__('stages.challenge_todo'))
        ->toContain('data-gate-submit')
        ->toContain(__('stages.continue_to_workspace'));
});

it('lets the workspace button submit with untried challenges', function () {
    $gate = gateHtml($this->actingAs($this->learner)->get($this->guideUrl)->getContent());

    expect($gate)->toContain('data-gate-submit')
        ->not->toContain('data-gate-message')
        ->not->toContain('data-missing-template');
});

// ───────────────────────── Page layout ─────────────────────────

it('opens with an intro instead of the concepts list', function () {
    $this->actingAs($this->learner)->get($this->guideUrl)
        ->assertSee('Understand what HTML, CSS and JavaScript do, and build your first web page.')
        ->assertSee(__('stages.focus.start_text', ['lessons' => trans_choice('stages.guide_page.lesson_count', 7), 'minutes' => 30]))
        ->assertDontSee('A web page is a file. The browser (Chrome, Edge, Firefox) reads that file and shows it to you.')
        ->assertDontSee('id="learn-heading"', false);
});

it('shows only this stage on the website blueprint', function () {
    $service = gateService();

    foreach ($service->orderedSteps($this->project)->take(3) as $step) {
        finishStep($step);
    }

    // Now on the navbar guide (portfolio stage 1)
    $navbarStage = Stage::where('slug', 'navbar-guide')->where('template_id', $this->project->template_id)->first();

    $html = $this->actingAs($this->learner)
        ->get(route('stage-guide.show', [$this->project, $navbarStage]))
        ->assertSuccessful()
        ->getContent();

    expect($html)
        ->toContain('data-block="navbar" data-state="current"')
        ->toContain('data-block="hero" data-state="todo"')
        ->toContain('data-block="footer" data-state="todo"')
        ->toContain(__('stages.guide_page.this_stage').':')
        ->and(substr_count($html, 'data-block="'))->toBe(6);
});

it('shows stage 0 as a single first page on the blueprint', function () {
    $this->actingAs($this->learner)->get($this->guideUrl)
        ->assertSee('data-block="intro-web-dev" data-state="current"', false)
        ->assertSee(__('stages.guide_page.stage_zero_site'));
});

it('lists the lessons in a side rail with ticks for tried challenges', function () {
    gateService()->recordTry($this->guide, 0);

    $html = $this->actingAs($this->learner)->get($this->guideUrl)->getContent();

    // 7 lessons and the optional language lesson, which has no tick: it is never required
    expect(preg_match_all('/data-rail-item="\d+"/', $html))->toBe(8)
        ->and(substr_count($html, '<svg data-rail-tick'))->toBe(7)
        ->and($html)->toContain('href="#lesson-1" data-rail-item="0"');
});

it('moves the roadmap button from the guide to the workspace after the guide', function () {
    $this->actingAs($this->learner)->get(route('projects.show', $this->project))
        ->assertSee('href="'.$this->guideUrl.'"', false)
        ->assertDontSee(__('stages.continue_to_workspace'));

    tryEveryChallenge($this->guide);
    gateService()->completeStage($this->guide->fresh());

    $this->actingAs($this->learner)->get(route('projects.show', $this->project))
        ->assertSuccessful()
        ->assertSee(__('stages.continue_to_workspace'))
        ->assertDontSee('href="'.$this->guideUrl.'"', false);
});

// ───────────────────────── A quiet "Ready to build" screen ─────────────────────────

/** The gate section of the guide page. */
function gateHtml(string $html): string
{
    $start = strpos($html, '<section id="workspace"');

    return substr($html, $start, strpos($html, '</section>', $start) - $start);
}

it('shows the bar and the count only while challenges are missing', function () {
    gateService()->recordTry($this->guide, 0);

    $gate = gateHtml($this->actingAs($this->learner)->get($this->guideUrl)->getContent());

    expect($gate)->toContain('<div class="mt-4" data-gate-pending>')
        ->toContain('role="progressbar"')
        ->not->toContain('Try every challenge in this guide')
        ->toContain('text-[#6E5B70] hidden" data-gate-ready>');
});

it('swaps the bar for one ready line once every challenge is tried', function () {
    foreach (gateService()->requiredTries($this->guide) as $lesson) {
        gateService()->recordTry($this->guide, $lesson);
    }

    $gate = gateHtml($this->actingAs($this->learner)->get($this->guideUrl)->getContent());

    expect($gate)->toContain('<div class="mt-4 hidden" data-gate-pending>')
        ->toContain('text-[#6E5B70]" data-gate-ready>'.__('stages.guide_page.gate_ready').'</p>')
        ->toContain('data-gate-submit');
});

it('keeps the finished screen to a title, one line and one button, in brand colours', function (string $locale) {
    foreach (gateService()->requiredTries($this->guide) as $lesson) {
        gateService()->recordTry($this->guide, $lesson);
    }
    $this->actingAs($this->learner)->post(route('stage-progress.complete', $this->guide));

    $html = $this->actingAs($this->learner)->withSession(['locale' => $locale])->get($this->guideUrl)->assertSuccessful()->getContent();
    $gate = gateHtml($html);

    expect($gate)->toContain(e(__('stages.guide_page.unlocked', [], $locale)))
        ->toContain(e(__('stages.continue_to_workspace', [], $locale)))
        ->toContain(e(__('stages.guide_page.back_to_roadmap', [], $locale)))
        // no big icon, no progress bar, no "try every challenge" text, no green check
        ->not->toContain('m15 12-8.4 8.4')
        ->not->toContain('role="progressbar"')
        ->not->toContain('Try every challenge in this guide')
        ->and($html)->not->toContain('emerald');
})->with(['en', 'ar']);

it('updates the gate on the page when the last challenge is tried', function () {
    $script = file_get_contents(resource_path('views/learner/stage-guide/partials/script.blade.php'));

    expect($script)->toContain("gate.querySelector('[data-gate-pending]')?.classList.toggle('hidden', missing.length === 0);")
        ->toContain("gate.querySelector('[data-gate-ready]')?.classList.toggle('hidden', missing.length > 0);");
});

it('lays out the last screen like the brief: heading, checklist, a sketch of the result, the workspace button in the bottom bar', function (string $locale) {
    $html = $this->actingAs($this->learner)->withSession(['locale' => $locale])->get($this->guideUrl)->assertSuccessful()->getContent();
    $gate = gateHtml($html);
    $requirements = __('stages.checklist.intro-web-dev', [], $locale);

    expect($gate)->toContain(e(__('stages.guide_page.gate_title', [], $locale)))
        ->toContain(e(__('stages.guide_page.gate_heading_intro', [], $locale)))
        ->toContain('data-gate-checklist')
        ->toContain('data-result-sketch=')
        ->toContain(e(__('stages.guide_page.gate_result_label', [], $locale)))
        ->and(substr_count($gate, 'rounded-full border-2 border-[#935073]'))->toBe(count($requirements))
        ->and($html)->toContain('data-finish-actions')
        ->and(substr_count($html, 'data-gate-submit'))->toBe(2)
        ->and(substr_count($html, e(__('stages.guide_page.back_to_roadmap', [], $locale))))->toBeGreaterThanOrEqual(1);
})->with(['en', 'ar']);

it('shows a soft mauve "Start building" button in the bottom bar of the last screen', function (string $locale) {
    $html = $this->actingAs($this->learner)->withSession(['locale' => $locale])->get($this->guideUrl)->assertSuccessful()->getContent();
    $start = strpos($html, 'data-finish-actions');
    $bar = substr($html, $start, strpos($html, '</nav>', $start) - $start);

    expect($bar)->toContain(e(__('stages.focus.start_building', [], $locale)))
        ->toContain('bg-[#935073]/20 text-[#502D55] hover:bg-[#935073]/30')
        ->not->toContain(e(__('stages.continue_to_workspace', [], $locale)))
        ->not->toContain(e(__('stages.guide_page.back_to_roadmap', [], $locale)))
        ->and(gateHtml($html))->toContain(e(__('stages.continue_to_workspace', [], $locale)));
})->with(['en', 'ar']);

it('gives the big bottom bar button the same soft mauve look', function () {
    $html = $this->actingAs($this->learner)->get($this->guideUrl)->assertSuccessful()->getContent();
    $slides = file_get_contents(public_path('js/guide/slides.js'));

    expect($html)->toMatch('/data-next[^>]*class="next-button[^"]*border-transparent bg-\[#935073\]\/20[^"]*text-\[#502D55\][^"]*hover:bg-\[#935073\]\/30/')
        ->and($slides)->toContain("nextButton.classList.toggle('bg-[#935073]/20', !label.quiet);")
        ->not->toContain("'bg-[#502D55]'")
        ->not->toContain("'text-white'");
});

it('shows three short checklist lines on the last screen, the navbar ones as in the owner mockup', function () {
    foreach (['en', 'ar'] as $locale) {
        foreach (['intro-web-dev', 'navbar', 'hero', 'about', 'projects', 'contact', 'footer', 'header', 'features', 'cta'] as $part) {
            expect(trans("stages.checklist.{$part}", [], $locale))->toBeArray()->toHaveCount(3);
        }
    }

    expect(__('stages.checklist.navbar', [], 'en'))->toBe(['Create a list of links in `index.html`', 'Put the logo and links in one row', 'Add a background color and a hover color'])
        ->and(__('stages.checklist.navbar', [], 'ar'))->toBe(['أنشئ قائمة روابط في `index.html`', 'ضع الشعار والروابط في صف واحد', 'أضف لون خلفية ولوناً عند المرور']);

    $gate = gateHtml($this->actingAs($this->learner)->get($this->guideUrl)->getContent());

    expect($gate)->toContain('class="lesson-title mt-2 font-serif')
        ->toContain('lg:min-h-[calc(100dvh-12rem)]')
        ->toContain('>index.html</code>')
        ->not->toContain(e($this->guideStage->guide->requirements_en[0]));
});

it('gives every part its own last-screen title, written like the navbar one', function () {
    foreach (['en', 'ar'] as $locale) {
        foreach (['navbar', 'hero', 'about', 'projects', 'contact', 'footer', 'header', 'features', 'cta'] as $part) {
            expect(trans("stages.gate_headings.{$part}", [], $locale))->toBeString()->not->toBe("stages.gate_headings.{$part}");
        }
    }

    expect(__('stages.gate_headings.contact', [], 'en'))->toBe('Build the contact section')
        ->and(__('stages.gate_headings.navbar', [], 'ar'))->toBe('ابنِ شريط التنقل')
        ->and(file_get_contents(resource_path('views/learner/stage-guide/partials/gate.blade.php')))->toContain("'stages.gate_headings.'.\$part['slug']");
});

it('gives each hero its own checklist: only the portfolio one asks for a hover color', function (string $template, string $key, string $locale) {
    $project = app(ProjectGeneratorService::class)
        ->generate($this->learner, Template::where('slug', $template)->firstOrFail(), 'Hero site');

    // Open the hero guide without walking through the earlier stages
    $step = $project->stageProgress()->whereHas('stage', fn ($query) => $query->where('slug', 'hero-guide'))->firstOrFail();
    $step->update(['status' => StageProgress::STATUS_IN_PROGRESS]);

    $html = $this->actingAs($this->learner)->withSession(['locale' => $locale])
        ->get(route('stage-guide.show', [$project, $step->stage]))->assertSuccessful()->getContent();
    $hoverLine = __('stages.checklist.hero', [], $locale)[2];

    expect(__("stages.checklist.{$key}", [], $locale))->toBeArray()->toHaveCount(3)
        ->and(gateHtml($html))->toContain(__("stages.checklist.{$key}", [], $locale)[2])
        ->and(str_contains(gateHtml($html), $hoverLine))->toBe($template === 'portfolio');
})->with([
    ['portfolio', 'hero'],
    ['landing-page', 'landing-page-hero'],
])->with(['en', 'ar']);
