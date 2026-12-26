<?php

use App\Models\Certificate;
use App\Models\StageProgress;
use App\Models\User;
use App\Services\ProjectProgressService;
use Database\Seeders\StageBuildSeeder;
use Database\Seeders\StageGuideSeeder;
use Database\Seeders\StageSeeder;
use Database\Seeders\TemplateSeeder;
use Illuminate\Foundation\Vite;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

beforeEach(function () {
    $this->withoutVite();
    $this->seed([TemplateSeeder::class, StageSeeder::class, StageGuideSeeder::class, StageBuildSeeder::class]);

    $this->learner = workspaceLearner();
    $this->learner->update(['name' => 'Alex Smith']);
    $this->project = workspaceProjectAtStageZeroBuild($this->learner);
    $this->build = workspaceStep($this->project, 'intro-web-dev-build');
});

/**
 * A project whose every step is completed except the last build (portfolio footer), which is open with passing code.
 */
function projectAtLastBuild(User $learner): array
{
    $project = workspaceProject($learner);
    $project->stageProgress()->update(['status' => StageProgress::STATUS_COMPLETED, 'completed_at' => now()]);
    $footer = workspaceStep($project, 'footer-build');
    $footer->update([...partPassingCode('portfolio', 'footer'), 'status' => StageProgress::STATUS_IN_PROGRESS, 'completed_at' => null]);

    return [$project, $footer];
}

/** The dialog's markup, between its overlay and its style block. */
function dialogHtml(string $html): string
{
    return Str::between($html, 'data-stage-completed>', '<style>');
}

// ───────────────────────── Issuing ─────────────────────────

it('issues a certificate when the last step of a stage (its build) is completed', function () {
    expect(Certificate::count())->toBe(0);

    finishStep($this->build);

    $certificate = Certificate::sole();

    expect($certificate->user_id)->toBe($this->learner->id)
        ->and($certificate->stage_id)->toBe($this->build->stage_id)
        ->and($certificate->project_id)->toBe($this->project->id)
        ->and($certificate->code)->toMatch('/^AUR-'.now()->year.'-\d{5}$/')
        ->and($certificate->issued_at)->not->toBeNull();
});

it('does not issue a certificate for a guide step', function () {
    $project = workspaceProject($this->learner);
    finishStep(workspaceStep($project, 'intro-web-dev-guide'));

    expect(Certificate::count())->toBe(0);
});

it('issues once: completing the same stage again keeps the first certificate and its date', function () {
    Carbon::setTestNow('2026-12-01 10:00:00');
    finishStep($this->build);
    $first = Certificate::sole();

    // Stage 0 is shared by every project: finishing it again in a second project
    Carbon::setTestNow('2027-02-01 10:00:00');
    $second = workspaceProjectAtStageZeroBuild($this->learner);
    finishStep(workspaceStep($second, 'intro-web-dev-build'));

    expect(Certificate::count())->toBe(1)
        ->and(Certificate::sole()->code)->toBe($first->code)
        ->and(Certificate::sole()->issued_at->toDateString())->toBe('2026-12-01')
        ->and(app(ProjectProgressService::class)->issueCertificate($this->build->fresh())->is($first))->toBeTrue();

    Carbon::setTestNow();
});

it('gives every certificate a unique code', function () {
    $codes = collect(range(1, 30))->map(fn () => Certificate::factory()->create(['user_id' => User::factory()])->code);

    expect($codes->unique())->toHaveCount(30)
        ->and($codes->every(fn (string $code) => preg_match('/^AUR-\d{4}-\d{5}$/', $code) === 1))->toBeTrue();
});

// ───────────────────────── Stage complete dialog ─────────────────────────

it('shows the stage complete dialog with the certificate and links to the next stage', function () {
    $this->build->update(stageZeroPassingCode());
    $navbarGuide = workspaceStep($this->project, 'navbar-guide');

    $html = $this->actingAs($this->learner)
        ->followingRedirects()
        ->post(route('stage-progress.complete', $this->build))
        ->assertOk()
        ->getContent();
    $dialog = dialogHtml($html);
    $certificate = Certificate::sole();

    expect($dialog)->toContain(__('certificate.dialog_title'))
        ->toContain(e(__('certificate.dialog_text', ['stage' => __('catalog.stages.intro-web-dev')])))
        ->toContain(__('certificate.label'))
        ->toContain(__('certificate.certifies'))
        ->toContain('Alex Smith')
        ->toContain(__('certificate.completed_stage'))
        ->toContain(e($this->project->title))
        ->toContain($certificate->code)
        ->toContain(e(__('certificate.issued_on', ['date' => $certificate->issuedOn()])))
        ->toContain(route('stage-guide.show', [$this->project, $navbarGuide->stage]))
        ->toContain(__('certificate.next_stage'))
        ->toContain(__('certificate.all_stages'))
        ->toContain(e(route('certificates.show', ['certificate' => $certificate, 'print' => 1])))
        ->and(substr_count($dialog, 'data-stage-completed-primary'))->toBe(1)
        ->and(Str::between($dialog, 'data-stage-completed-next', '</a>'))->toContain(__('certificate.next_stage'))
        ->and($dialog)->not->toContain('→')
        ->not->toContain('!');

    // A normal visit has no dialog
    $this->actingAs($this->learner)->get(route('projects.show', $this->project))
        ->assertDontSee('data-stage-completed', false);
});

it('hides "Next stage" on the last stage and makes "All stages" the primary', function () {
    [$project, $footer] = projectAtLastBuild($this->learner);

    $this->actingAs($this->learner)->post(route('stage-progress.complete', $footer))
        ->assertRedirect(route('projects.complete', $project))
        ->assertSessionHas('stage-completed', $footer->id);

    $html = $this->actingAs($this->learner)->withSession(['stage-completed' => $footer->id])
        ->get(route('projects.complete', $project))
        ->assertOk()
        ->getContent();
    $dialog = dialogHtml($html);

    expect($dialog)->toContain(e(__('certificate.dialog_text', ['stage' => __('catalog.stages.footer')])))
        ->not->toContain('data-stage-completed-next')
        ->not->toContain(__('certificate.next_stage'))
        ->and(Str::between($dialog, 'data-stage-completed-primary', '</a>'))->toContain(__('certificate.all_stages'))
        ->and($dialog)->toContain(route('projects.show', $project));
});

it('traps focus, closes with Esc and focuses the primary button first, without alpine', function () {
    $this->build->update(stageZeroPassingCode());

    $html = $this->actingAs($this->learner)
        ->followingRedirects()
        ->post(route('stage-progress.complete', $this->build))
        ->getContent();
    $script = substr($html, strpos($html, 'data-stage-completed>'));

    expect($script)->toContain("event.key === 'Escape'")
        ->toContain("event.key === 'Tab'")
        ->toContain('last.focus()')
        ->toContain('first.focus()')
        ->toContain("card.querySelector('[data-stage-completed-primary]')?.focus()")
        ->toContain('overlay.remove()')
        ->toContain('aria-modal="true"')
        ->and($html)->not->toContain('x-data');
});

it('uses brand colours only in the dialog and the certificate', function () {
    $files = [
        resource_path('views/components/roadmap/stage-completed.blade.php'),
        resource_path('views/components/certificate/card.blade.php'),
        resource_path('views/learner/certificates/show.blade.php'),
    ];

    foreach ($files as $file) {
        $content = file_get_contents($file);

        preg_match_all('/#[0-9A-Fa-f]{6}\b/', $content, $matches);

        // Palette + the darker plum used for hover
        expect(collect($matches[0])->map(fn ($hex) => strtoupper($hex))->unique()->diff([
            '#502D55', '#935073', '#F6DBC0', '#F8F4E9', '#2B1730', '#6E5B70', '#ECE4DC', '#3D2143',
        ])->values()->all())->toBe([], $file)
            ->and($content)->not->toContain('green-')
            ->not->toContain('slate-')
            ->not->toContain('gray-')
            ->not->toContain('gradient');
    }
});

// ───────────────────────── Certificate page ─────────────────────────

it('opens the certificate page for its owner, in english and arabic', function (string $locale) {
    finishStep($this->build);
    $certificate = Certificate::sole();
    $this->withVite(); // the logo font is a Vite file

    $this->actingAs($this->learner)->withSession(['locale' => $locale])
        ->get(route('certificates.show', $certificate))
        ->assertOk()
        ->assertSee(__('certificate.page_title', [], $locale))
        ->assertSee(__('certificate.print', [], $locale))
        ->assertSee(__('certificate.certifies', [], $locale))
        ->assertSee('Alex Smith')
        ->assertSee(__('catalog.stages.intro-web-dev', [], $locale))
        ->assertSee($certificate->code)
        ->assertSee("style=\"font-family: 'Pacifico', cursive;\" aria-hidden=\"true\" data-certificate-logo>Aurie</p>", false)
        ->assertSee('<link rel="stylesheet" href="'.app(Vite::class)->asset('resources/fonts/logo.css').'"', false)
        ->assertSee('window.print()', false)
        ->assertSee('size: A4 landscape', false)
        ->assertSee('print-color-adjust: exact', false)
        ->assertSee('<title>'.e(__('catalog.stages.intro-web-dev', [], $locale)).' | '.e(__('certificate.page_title', [], $locale)).' · Aurie</title>', false);

    expect(file_get_contents(resource_path('fonts/logo.css')))->toContain("font-family: 'Pacifico'");
})->with(['en', 'ar']);

it('lets only the owner open a certificate', function () {
    finishStep($this->build);
    $certificate = Certificate::sole();

    $this->actingAs(workspaceLearner())
        ->get(route('certificates.show', $certificate))
        ->assertForbidden();

    auth()->logout();

    $this->get(route('certificates.show', $certificate))
        ->assertRedirect(route('login'));
});

it('links to the certificate from a completed stage on the roadmap', function () {
    finishStep($this->build);
    $certificate = Certificate::sole();

    $this->actingAs($this->learner)->get(route('projects.show', $this->project))
        ->assertOk()
        ->assertSee('data-roadmap-certificate', false)
        ->assertSee(route('certificates.show', $certificate));
});

it('has every certificate text in both languages', function () {
    foreach (array_keys(trans('certificate', [], 'en')) as $key) {
        expect(trans("certificate.{$key}", [], 'ar'))->not->toBe("certificate.{$key}")
            ->and(trans("certificate.{$key}", [], 'ar'))->not->toBe(trans("certificate.{$key}", [], 'en'));
    }

    expect(array_keys(trans('certificate', [], 'ar')))->toEqual(array_keys(trans('certificate', [], 'en')));
});

it('keeps the system texts free of please, successfully and exclamation marks', function () {
    $text = implode(' ', trans('certificate', [], 'en'));

    expect(Str::lower($text))->not->toContain('please')
        ->not->toContain('successfully')
        ->and($text)->not->toContain('!');
});
