<?php

use App\Models\Deployment;
use App\Models\Stage;
use App\Models\StageGuide;
use App\Services\SiteAssembler;
use App\Support\LogoFont;
use Database\Seeders\StageBuildSeeder;
use Database\Seeders\StageGuideSeeder;
use Database\Seeders\StageSeeder;
use Database\Seeders\TemplateSeeder;
use Illuminate\Support\Facades\File;

/**
 * Aurie serves its own fonts (resources/fonts, built by Vite): no page of ours calls Google Fonts. A learner's own
 * website is not touched: its @import of Google Fonts stays, and it still gets the logo font.
 */
const GOOGLE_FONT_HOSTS = '/fonts\.(googleapis|gstatic)\.com/';

it('calls google fonts from no page, script or style of aurie', function () {
    $files = collect([app_path(), resource_path('views'), resource_path('css'), resource_path('fonts'), public_path('js'), public_path('css')])
        ->flatMap(fn (string $folder): array => File::allFiles($folder))
        ->filter(fn (SplFileInfo $file): bool => in_array($file->getExtension(), ['php', 'js', 'css'], true))
        ->filter(fn (SplFileInfo $file): bool => preg_match(GOOGLE_FONT_HOSTS, file_get_contents($file->getPathname())) === 1);

    expect($files->map->getFilename()->values()->all())->toBe([]);
});

it('has every font file it names, under an open licence, and builds every font stylesheet', function () {
    $styles = File::glob(resource_path('fonts/*.css'));
    $config = file_get_contents(base_path('vite.config.js'));
    $used = [];

    expect($styles)->toHaveCount(6);

    foreach ($styles as $style) {
        $css = file_get_contents($style);
        preg_match_all('/url\(\.\/([^)]+)\)/', $css, $matches);

        expect($config)->toContain("'resources/fonts/".basename($style)."'")
            ->and(count($matches[1]))->toBe(substr_count($css, '@font-face'))
            ->and(substr_count($css, 'font-display: swap'))->toBe(substr_count($css, '@font-face'));

        $used = [...$used, ...$matches[1]];
    }

    $files = array_map(basename(...), File::glob(resource_path('fonts/*.woff2')));
    $used = array_values(array_unique($used));
    sort($used);
    expect($used)->toBe($files);

    foreach (['Inter', 'Newsreader', 'Tajawal', 'JetBrains-Mono', 'Pacifico'] as $family) {
        expect(file_get_contents(resource_path("fonts/OFL-{$family}.txt")))->toContain('SIL OPEN FONT LICENSE Version 1.1');
    }
});

it('gives each kind of page the same families and weights as before', function (string $style, array $expected) {
    preg_match_all("/font-family: '([^']+)';\s+font-style: normal;\s+font-weight: (\d+)/", file_get_contents(resource_path("fonts/{$style}.css")), $matches, PREG_SET_ORDER);

    expect(collect($matches)->map(fn (array $face): string => "{$face[1]} {$face[2]}")->unique()->values()->all())->toBe($expected);
})->with([
    'learner, account and admin' => ['app', ['Inter 400', 'Inter 500', 'Inter 600', 'Inter 700', 'Newsreader 400', 'Newsreader 500', 'Newsreader 600', 'Tajawal 400', 'Tajawal 500', 'Tajawal 700']],
    'code' => ['mono', ['JetBrains Mono 400', 'JetBrains Mono 500']],
    'home' => ['welcome', ['Inter 400', 'Inter 500', 'Inter 600', 'Inter 700', 'Inter 800', 'Newsreader 500', 'Tajawal 400', 'Tajawal 500', 'Tajawal 700', 'Tajawal 800']],
    'legal, arabic' => ['legal-ar', ['Tajawal 400', 'Tajawal 500', 'Tajawal 700', 'Tajawal 800']],
    'legal, english' => ['legal-en', ['Inter 400', 'Inter 500', 'Inter 600', 'Inter 700', 'Inter 800']],
    'logo' => ['logo', ['Pacifico 400']],
]);

it('embeds the logo font in the stylesheet of the sandboxed guide results', function () {
    $css = file_get_contents(public_path('css/logo-font.css'));

    // A frame without allow-same-origin may not load a font file from our address: the font is inside the stylesheet
    expect($css)->toContain("font-family: 'Pacifico'")
        ->toContain('data:font/woff2;base64,'.base64_encode(file_get_contents(resource_path('fonts/pacifico-latin.woff2'))))
        ->not->toContain('url(.')
        ->and(StageGuide::PAGE_BASE_STYLE)->toStartWith('<link href="/css/logo-font.css');
});

it('leaves the google fonts of a learner website alone, and gives it the logo font', function () {
    $this->seed([TemplateSeeder::class, StageSeeder::class, StageGuideSeeder::class, StageBuildSeeder::class]);
    $learner = workspaceLearner();
    $project = workspaceProject($learner);
    $import = "@import url('https://fonts.googleapis.com/css2?family=Fraunces:wght@600&display=swap');";
    $stage = Stage::where('slug', 'hero-build')->firstOrFail();
    $project->stageProgress()->update(['status' => 'completed']);
    $project->stageProgress()->where('stage_id', $stage->id)->update([
        'html_code' => '<section class="hero"><h1>Hi</h1></section>',
        'css_code' => $import."\n.hero h1 { font-family: 'Fraunces', serif; }\n.hero p { font-family: 'Pacifico', cursive; }",
    ]);
    $site = app(SiteAssembler::class)->site($project->fresh());
    $deployment = Deployment::factory()->create(['project_id' => $project->id, 'html' => $site]);

    $html = $this->get(route('site.show', $deployment->slug))->assertOk()->getContent();

    expect($html)->toContain($import)->toContain(LogoFont::style())
        ->and($this->actingAs($learner)->get(route('workspace.show', [$project, $stage]))->assertOk()->getContent())
        ->toContain('fonts.googleapis.com/css2?family=Fraunces'); // the learner's own code, in the editor
});
