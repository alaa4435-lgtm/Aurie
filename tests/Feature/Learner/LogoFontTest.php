<?php

use App\Http\Controllers\SiteController;
use App\Models\Deployment;
use App\Models\StageProgress;
use App\Services\SiteAssembler;
use App\Support\LogoFont;
use Database\Seeders\StageBuildSeeder;
use Database\Seeders\StageGuideSeeder;
use Database\Seeders\StageSeeder;
use Database\Seeders\TemplateSeeder;
use Illuminate\Support\Str;

/**
 * The learner's brand name (.logo in the Navbar, .brand in the Landing header) is written in the Aurie logo font
 * (Pacifico), embedded in the page so it works in the sandboxed preview and on the published site alike.
 */
beforeEach(function () {
    $this->seed([TemplateSeeder::class, StageSeeder::class, StageGuideSeeder::class, StageBuildSeeder::class]);
    $this->learner = workspaceLearner();
    $this->project = workspaceProjectAtStageZeroBuild($this->learner);
});

it('embeds the exact logo font file, latin only, with the sans-serif font for arabic names', function () {
    $style = LogoFont::style();

    expect($style)->toStartWith('<style data-aurie-logo-font>')
        ->toContain('src:url(data:font/woff2;base64,'.base64_encode(file_get_contents(resource_path('fonts/pacifico-latin.woff2'))).') format("woff2")')
        ->toContain('unicode-range:U+0000-00FF')
        ->toContain('.logo,.brand{font-family:"Pacifico",system-ui, "Segoe UI", Arial, sans-serif !important;text-decoration:none !important;}')
        ->toContain(':where(a.logo,a.brand){color:inherit;}')
        ->not->toContain('cursive')
        ->not->toContain('fonts.googleapis.com')
        ->and(file_exists(resource_path('fonts/OFL-Pacifico.txt')))->toBeTrue();
});

it('writes the brand name of an older deployment in the logo font, after the learner css so it always wins', function () {
    $deployment = Deployment::create([
        'project_id' => $this->project->id,
        'slug' => 'alaa-site',
        'html' => '<!DOCTYPE html><html><head><style>.logo { font-family: Arial; }</style></head><body><nav><a class="logo" href="#">alaa</a></nav></body></html>',
        'published_at' => now(),
    ]);

    $html = $this->get(route('site.show', $deployment->slug))->assertOk()->getContent();
    $head = Str::before($html, '</head>');

    expect($head)->toContain(LogoFont::style())
        ->and(strpos($head, LogoFont::MARKER))->toBeGreaterThan(strpos($head, 'font-family: Arial'))
        ->and($html)->toContain('<a class="logo" href="#">alaa</a>');
});

it('adds the logo font only once', function () {
    $assembler = app(SiteAssembler::class);
    $page = $assembler->withLogoFont($assembler->withLogoFont('<html><head></head><body></body></html>'));

    expect(substr_count($page, LogoFont::MARKER))->toBe(1);
});

it('puts the same logo font in the workspace preview and the whole site, after the learner css', function () {
    $project = workspaceProject($this->learner, 'landing-page');
    $steps = app(SiteAssembler::class)->siteSteps($project);
    $steps->first()->update(['status' => StageProgress::STATUS_COMPLETED, 'html_code' => '<header class="site-header"><a href="#" class="brand">Bloom</a></header>', 'css_code' => '.brand { color: purple; }']);

    $preview = (string) app(SiteAssembler::class)->previewPage($project, $steps->get(1)->stage);
    $site = app(SiteAssembler::class)->site($project->fresh());

    // The preview holds the part being typed (its CSS mark), the site the saved parts
    foreach ([[$preview, SiteAssembler::LIVE_PART['css']], [$site, '.brand { color: purple; }']] as [$page, $css]) {
        expect($page)->toContain($css)
            ->and(substr_count($page, LogoFont::MARKER))->toBe(1)
            ->and(strpos($page, LogoFont::MARKER))->toBeGreaterThan(strpos($page, $css))
            ->and(strpos($page, LogoFont::MARKER))->toBeLessThan(strpos($page, '</head>'));
    }
});

it('keeps learner pages sandboxed without the same-origin flag', function () {
    expect(file_get_contents(resource_path('views/learner/workspace/show.blade.php')))->toContain('<iframe sandbox="allow-scripts"')
        ->and(Str::contains(implode(' ', SiteController::HEADERS), 'allow-same-origin'))->toBeFalse()
        ->and(SiteController::HEADERS['Content-Security-Policy'])->toBe('sandbox allow-scripts allow-popups allow-popups-to-escape-sandbox');
});
