<?php

use App\Console\Commands\DemoLearner;
use App\Models\Deployment;
use App\Models\Project;
use App\Models\Stage;
use App\Models\StageProgress;
use App\Models\Template;
use App\Models\User;
use App\Services\ProjectGeneratorService;
use App\Services\SiteAssembler;
use App\Support\GuideSolutions;
use Database\Seeders\StageBuildSeeder;
use Database\Seeders\StageGuideSeeder;
use Database\Seeders\StageSeeder;
use Database\Seeders\TemplateSeeder;
use Dom\HTMLDocument;
use Illuminate\Support\Facades\Process;

const SITE_PARTS = [
    'portfolio' => ['navbar', 'hero', 'about', 'projects', 'contact', 'footer'],
    'landing-page' => ['header', 'hero', 'features', 'cta', 'footer'],
];

beforeEach(function () {
    $this->seed([TemplateSeeder::class, StageSeeder::class, StageGuideSeeder::class, StageBuildSeeder::class]);
    $this->learner = User::factory()->create(['name' => 'Alex Smith']);
    $this->assembler = app(SiteAssembler::class);
});

/** A project with every step open and completed, its parts holding simple marked code. */
function siteProject(string $template, bool $withCode = true): Project
{
    $project = app(ProjectGeneratorService::class)->generate(test()->learner, Template::where('slug', $template)->firstOrFail(), 'My <site>');
    $project->stageProgress()->update(['status' => StageProgress::STATUS_COMPLETED, 'completed_at' => now()]);
    $project->update(['status' => 'completed']);

    foreach ($withCode ? SITE_PARTS[$template] : [] as $part) {
        sitePart($project, $part)->update([
            'html_code' => "<div>html-{$part}</div>", 'css_code' => ".css-{$part} { color: red; }", 'js_code' => "'js-{$part}';",
        ]);
    }

    return $project->fresh();
}

function sitePart(Project $project, string $part): StageProgress
{
    return $project->stageProgress()->whereHas('stage', fn ($stage) => $stage->where('slug', "{$part}-build")->whereNotNull('template_id'))->firstOrFail();
}

/** The positions of these texts in the page, which must all be there. */
function positionsOf(string $page, array $texts): array
{
    return array_map(function (string $text) use ($page): int {
        expect($page)->toContain($text);

        return strpos($page, $text);
    }, $texts);
}

/** The preview page as the browser builds it, with this code typed in the current part. */
function previewWith(?string $site, string $html, string $css, string $js = ''): string
{
    if (! Process::run(['node', '--version'])->successful()) {
        test()->markTestSkipped('Node is not installed.');
    }

    $url = 'file:///'.str_replace('\\', '/', public_path('js/workspace/preview.js'));
    $script = "import fs from 'node:fs'; import { buildDocument } from '{$url}'; const i = JSON.parse(fs.readFileSync(0, 'utf8')); process.stdout.write(buildDocument(i.html, i.css, i.js, 'n', { site: i.site }));";

    return Process::input(json_encode(compact('site', 'html', 'css', 'js')))
        ->run(['node', '--input-type=module', '-e', $script])->throw()->output();
}

it('joins the html, css and js of every part in stage order', function (string $template) {
    $page = $this->assembler->site(siteProject($template));

    foreach (['html', 'css', 'js'] as $kind) {
        $positions = positionsOf($page, array_map(fn (string $part) => "{$kind}-{$part}", SITE_PARTS[$template]));
        $sorted = $positions;
        sort($sorted);
        expect($positions)->toBe($sorted);
    }

    expect($page)->toContain('<title>My &lt;site&gt;</title>')
        ->toContain('<meta name="viewport" content="width=device-width, initial-scale=1">')
        ->and(substr_count($page, '<body>'))->toBe(1);
})->with(['portfolio', 'landing-page']);

it('skips a part with no saved code and never fails', function () {
    $project = siteProject('portfolio');
    sitePart($project, 'about')->update(['html_code' => null, 'css_code' => null, 'js_code' => null]);
    sitePart($project, 'projects')->update(['html_code' => '  ', 'css_code' => '', 'js_code' => null]);

    expect($this->assembler->site($project))->toContain('html-hero')->toContain('html-contact')
        ->not->toContain('about')->not->toContain('projects')
        ->and($this->assembler->parts($project))->toHaveCount(4)
        ->and($this->assembler->site(siteProject('landing-page', withCode: false)))->toContain('<body>');
});

it('leaves Stage 0 out of the website', function () {
    $project = siteProject('portfolio');
    $project->stageProgress()->whereHas('stage', fn ($stage) => $stage->where('slug', 'intro-web-dev-build'))->update(['html_code' => '<p>stage-zero</p>']);

    expect($this->assembler->site($project))->not->toContain('stage-zero')
        ->and($this->assembler->previewPage($project, Stage::where('slug', 'intro-web-dev-build')->firstOrFail()))->toBeNull();
});

it('keeps an unfinished part from swallowing the next one', function () {
    $project = siteProject('portfolio');
    sitePart($project, 'hero')->update([
        'html_code' => '<!DOCTYPE html><html><body><link rel="stylesheet" href="style.css"><div class="open"><p>Olá مرحبا</body></html><!-- not closed',
        'css_code' => '.hero { color: red; </style><b>out</b>',
    ]);
    $body = HTMLDocument::createFromString($this->assembler->site($project), LIBXML_NOERROR)->body;

    expect($body->querySelector('.open')->textContent)->toBe('Olá مرحبا')
        ->and($body->textContent)->toContain('html-about')
        ->and($body->querySelector('link, b'))->toBeNull();
});

it('shows only the current part in the preview, never the saved code of another part', function (string $template, string $part) {
    $project = siteProject($template);
    $site = $this->assembler->previewPage($project, sitePart($project, $part)->stage);
    $page = previewWith($site, '<section>live-html $& </section>', '.live-css { color: gold; }', "'live-js';");

    foreach (['html', 'css', 'js'] as $kind) {
        expect(substr_count($page, "live-{$kind}"))->toBe(1);

        foreach (SITE_PARTS[$template] as $saved) {
            expect($page)->not->toContain("{$kind}-{$saved}");
        }
    }

    $body = HTMLDocument::createFromString($page, LIBXML_NOERROR)->body;
    expect($body->firstElementChild->tagName)->toBe('SECTION')
        ->and($page)->toContain('live-html $& ')->not->toContain('window.scrollTo')
        // The whole website is still every part
        ->and($this->assembler->site($project))->toContain('html-'.SITE_PARTS[$template][0]);
})->with([
    ['portfolio', 'navbar'], ['portfolio', 'hero'], ['portfolio', 'footer'],
    ['landing-page', 'header'], ['landing-page', 'hero'], ['landing-page', 'footer'],
]);

it('starts the preview of a later part from the page rule of the first starter', function (string $template) {
    $project = siteProject($template);
    [$first, $second] = SITE_PARTS[$template];
    $rule = 'body { margin: 0; font-family: system-ui, "Segoe UI", Arial, sans-serif; }';

    // The first part has the rule in its own starter, so the learner sees what they change there
    expect(sitePart($project, $first)->stage->buildSpec->starter_css)->toContain($rule)
        ->and($this->assembler->previewPage($project, sitePart($project, $first)->stage))->not->toContain($rule);

    $page = $this->assembler->previewPage($project, sitePart($project, $second)->stage);
    expect(strpos($page, $rule))->toBeLessThan(strpos($page, SiteAssembler::LIVE_PART['css']));
})->with(['portfolio', 'landing-page']);

it('gives the workspace the page of the part, in a sandbox without the same origin', function (string $template) {
    $project = siteProject($template);
    $stage = sitePart($project, 'hero')->stage;
    $html = $this->actingAs($this->learner)->get(route('workspace.show', [$project, $stage]))->assertOk()->getContent();
    $config = json_decode(Str::betweenFirst($html, '<script type="application/json" id="workspace-config">', '</script>'), true);

    expect($config['previewPage'])->toBe($this->assembler->previewPage($project, $stage))
        ->and($html)->toContain('<iframe sandbox="allow-scripts"')->not->toContain('allow-same-origin')
        ->and(file_get_contents(public_path('js/workspace/main.js')))->toContain('createPreview(iframe, onPreviewErrors, config.previewPage)')
        ->and(file_get_contents(public_path('js/workspace/preview.js')))->not->toContain('allow-same-origin');
})->with(['portfolio', 'landing-page']);

it('joins the full projects of the demo account into one working page', function (string $template, array $selectors) {
    app()->detectEnvironment(fn () => 'local');
    $this->artisan('demo:learner')->assertSuccessful();
    $project = User::where('email', DemoLearner::EMAIL)->firstOrFail()->projects()
        ->whereHas('template', fn ($query) => $query->where('slug', $template))->firstOrFail();
    $document = HTMLDocument::createFromString($this->assembler->site($project));
    $sections = collect($document->body->children)->reject(fn ($element) => $element->tagName === 'SCRIPT')->values();

    expect($sections)->toHaveCount(count($selectors))
        ->and($document->querySelectorAll('style:not([data-aurie-logo-font])'))->toHaveCount(count($selectors))
        ->and($document->querySelectorAll('style[data-aurie-logo-font]'))->toHaveCount(1)
        ->and($document->querySelectorAll('body > script'))->toHaveCount(1)
        ->and($document->querySelector('body > script')->textContent)->toBe(GuideSolutions::for($template, 'footer')['js_code']);

    foreach ($selectors as $index => $selector) {
        expect($sections[$index]->matches($selector))->toBeTrue("part {$index} is {$selector}");
    }

    // Every link to a part of the page has its target, and no id is used twice
    $ids = array_map(fn ($element) => $element->id, iterator_to_array($document->querySelectorAll('[id]')));
    expect($ids)->toBe(array_unique($ids));
    foreach ($document->querySelectorAll('a[href^="#"]') as $link) {
        expect(in_array(ltrim($link->getAttribute('href'), '#'), ['', ...$ids], true))->toBeTrue($link->getAttribute('href'));
    }
})->with([
    ['portfolio', ['nav', 'section.hero', '#about', '#projects', '#contact', 'footer']],
    ['landing-page', ['header.site-header', 'section.hero', '#features', '#signup', 'footer.site-footer']],
]);

// ───────────────────────── "Your website is ready" page ─────────────────────────

it('keeps links to a part of the page inside the frame, and out of the plain website', function () {
    $project = siteProject('portfolio');

    expect($this->assembler->previewPage($project, sitePart($project, 'hero')->stage))->toContain('location.hash=a.getAttribute("href")')
        ->and($this->assembler->site($project))->not->toContain('location.hash');
});

it('opens "Your website is ready" after the last stage', function () {
    $project = siteProject('portfolio');
    $project->update(['status' => 'in_progress']);
    $footer = sitePart($project, 'footer');
    $footer->update([...partPassingCode('portfolio', 'footer'), 'status' => StageProgress::STATUS_IN_PROGRESS]);

    $this->actingAs($this->learner)->post(route('stage-progress.complete', $footer))
        ->assertRedirect(route('projects.complete', $project));

    expect($project->fresh()->status)->toBe('completed');
});

it('shows a drawing of a website with the real numbers, never the learner code', function (string $locale, string $template, int $stages) {
    $project = siteProject($template);
    $project->update(['title' => 'Bloom Plants']);

    // 3 lines of code in each stage
    $html = $this->actingAs($this->learner)->withSession(['locale' => $locale])
        ->get(route('projects.complete', $project))
        ->assertOk()
        ->assertSeeInOrder([
            __('project.complete.page_title', [], $locale),
            __('project.complete.title', [], $locale),
            __('project.complete.well_done', ['name' => 'Alex'], $locale),
            parse_url(config('app.url'), PHP_URL_HOST).'/site/bloom-plants',
            __('project.complete.full_screen', [], $locale),
            'data-site-skeleton',
            'data-site-stats',
            __('project.complete.publish', [], $locale),
            __('project.complete.dashboard', [], $locale),
        ])
        ->assertSee('href="'.route('projects.site', $project).'"', false)
        ->assertDontSee('html-hero')
        ->assertDontSee('project.complete.')
        ->getContent();

    $page = HTMLDocument::createFromString($html, LIBXML_NOERROR);
    $numbers = array_map(fn ($number) => trim($number->textContent), iterator_to_array($page->querySelectorAll('[data-site-stats] dd')));

    expect($page->querySelector('iframe'))->toBeNull()
        ->and($numbers)->toBe([(string) $stages, (string) ($stages * 3)])
        ->and(trim($page->querySelector('[data-site-skeleton]')->textContent))->toBe('')
        ->and($page->querySelectorAll('[data-skeleton-footer]'))->toHaveCount($template === 'landing-page' ? 1 : 0);
})->with(['en', 'ar'])->with([['portfolio', 6], ['landing-page', 5]]);

it('opens the real website full screen for its owner only, in a sandbox', function () {
    $project = siteProject('portfolio');
    $url = route('projects.site', $project);

    $this->get($url)->assertRedirect(route('login'));
    $this->actingAs(User::factory()->create())->get($url)->assertForbidden();

    $this->actingAs($this->learner)->get($url)->assertOk()
        ->assertContent($this->assembler->withPracticeForms($this->assembler->withLogoFont($this->assembler->site($project))))
        ->assertHeader('Content-Security-Policy', 'sandbox allow-scripts allow-popups allow-popups-to-escape-sandbox')
        ->assertHeader('X-Robots-Tag', 'noindex');

    sitePart($project, 'footer')->update(['status' => StageProgress::STATUS_IN_PROGRESS]);
    $this->get($url)->assertRedirect(route('projects.show', $project));
});

it('ends the roadmap with "Your website", locked until every stage is completed', function (string $locale) {
    $project = siteProject('portfolio');
    $roadmap = fn () => $this->actingAs($this->learner)->withSession(['locale' => $locale])->get(route('projects.show', $project))->assertOk();

    $html = $roadmap()->assertDontSee('project.complete.')->getContent();
    $page = HTMLDocument::createFromString($html, LIBXML_NOERROR);
    $step = $page->querySelector('ol > li:last-child');

    // Same card as a finished stage, and "View" is its only link
    expect($step->hasAttribute('data-website-step'))->toBeTrue()
        ->and($step->querySelector('h2')->textContent)->toBe(__('project.complete.step', [], $locale))
        ->and($step->querySelector('li > div')->className)->toContain('rounded-2xl')->toContain('bg-white/60')->not->toContain('hover')
        ->and($step->textContent)->toContain(trans_choice('project.complete.all_done', 6, [], $locale))
        ->and($step->querySelectorAll('a, button'))->toHaveCount(1)
        ->and($step->querySelector('a')->getAttribute('href'))->toBe(route('projects.complete', $project))
        ->and(trim($step->querySelector('a')->textContent))->toStartWith(__('project.complete.view', [], $locale))
        ->and($step->querySelector('a')->className)->not->toContain('after:')
        ->and(substr_count($html, route('projects.complete', $project)))->toBe(1);

    sitePart($project, 'footer')->update(['status' => StageProgress::STATUS_IN_PROGRESS]);

    $html = $roadmap()->assertDontSee('project.complete.')->assertDontSee(route('projects.complete', $project))->getContent();
    $locked = HTMLDocument::createFromString($html, LIBXML_NOERROR)->querySelector('ol > li:last-child');

    expect($locked->getAttribute('data-website-step'))->toBe('locked')
        ->and($locked->querySelector('h2')->textContent)->toBe(__('project.complete.step', [], $locale))
        ->and($locked->textContent)->toContain(__('project.complete.step_locked', [], $locale))
        ->and($locked->querySelector('li > div')->className)->toContain('bg-white/40')->toContain('opacity-70')
        ->and($locked->querySelectorAll('a, button, [data-website-badge]'))->toHaveCount(0);
})->with(['en', 'ar']);

it('says on the roadmap whether the website is ready or done', function (string $locale) {
    $project = siteProject('portfolio');
    $badge = fn (): string => HTMLDocument::createFromString(
        $this->actingAs($this->learner)->withSession(['locale' => $locale])->get(route('projects.show', $project))->getContent(), LIBXML_NOERROR
    )->querySelector('[data-website-badge]')->textContent;

    expect($badge())->toBe(__('project.complete.ready', [], $locale));

    $deployment = Deployment::factory()->create(['project_id' => $project->id]);
    expect($badge())->toBe(__('project.complete.done', [], $locale));

    $deployment->update(['published_at' => null]);
    expect($badge())->toBe(__('project.complete.ready', [], $locale));
})->with(['en', 'ar']);

it('keeps the finished page for the owner of a finished project', function () {
    $project = siteProject('portfolio');
    $url = route('projects.complete', $project);

    $this->actingAs(User::factory()->create())->get($url)->assertForbidden();

    sitePart($project, 'footer')->update(['status' => StageProgress::STATUS_IN_PROGRESS]);
    $this->actingAs($this->learner)->get($url)->assertRedirect(route('projects.show', $project));
});
