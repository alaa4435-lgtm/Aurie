<?php

use App\Models\Deployment;
use App\Services\SiteAssembler;
use Database\Seeders\StageBuildSeeder;
use Database\Seeders\StageGuideSeeder;
use Database\Seeders\StageSeeder;
use Database\Seeders\TemplateSeeder;
use Illuminate\Support\Str;

/**
 * The learner's .logo uses the Aurie logo font (Pacifico) on the deployed website only, never in the workspace preview.
 */
beforeEach(function () {
    $this->seed([TemplateSeeder::class, StageSeeder::class, StageGuideSeeder::class, StageBuildSeeder::class]);
    $this->learner = workspaceLearner();
    $this->project = workspaceProjectAtStageZeroBuild($this->learner);
});

it('writes the .logo of a deployed website in the logo font, after the learner css so it always wins', function () {
    $deployment = Deployment::create([
        'project_id' => $this->project->id,
        'slug' => 'alaa-site',
        'html' => '<!DOCTYPE html><html><head><style>.logo { font-family: Arial; }</style></head><body><nav><a class="logo" href="#">alaa</a></nav></body></html>',
        'published_at' => now(),
    ]);

    $html = $this->get(route('site.show', $deployment->slug))->assertOk()->getContent();
    $head = Str::before($html, '</head>');

    expect($head)->toContain('family=Pacifico')
        ->toContain("<style data-aurie-logo-font>.logo { font-family: 'Pacifico', cursive !important; }</style>")
        ->and(strpos($head, 'data-aurie-logo-font'))->toBeGreaterThan(strpos($head, 'font-family: Arial'))
        ->and($html)->toContain('<a class="logo" href="#">alaa</a>');
});

it('adds the logo font only once', function () {
    $assembler = app(SiteAssembler::class);
    $page = $assembler->withLogoFont($assembler->withLogoFont('<html><head></head><body></body></html>'));

    expect(substr_count($page, 'data-aurie-logo-font'))->toBe(1);
});

it('never puts the logo font in the workspace preview', function () {
    $this->withoutVite();
    $step = workspaceStep($this->project, 'intro-web-dev-build');

    $html = $this->actingAs($this->learner)->get(route('workspace.show', [$this->project, $step->stage]))->assertOk()->getContent();
    $previewPage = (string) app(SiteAssembler::class)->previewPage($this->project, $step->stage);

    expect($html)->not->toContain('data-aurie-logo-font')
        ->and($previewPage)->not->toContain('data-aurie-logo-font');
});
