<?php

use App\Models\Deployment;
use App\Models\Stage;
use App\Models\StageBuild;
use App\Models\Template;
use App\Services\ProjectGeneratorService;
use App\Services\SiteAssembler;
use App\Services\StageBuildVerifier;
use App\Support\GuideLessonSteps;
use App\Support\GuideLessonTexts;
use App\Support\GuideSolutions;
use App\Support\GuideTryGoals;
use App\Support\SiteLanguage;
use Database\Seeders\StageBuildSeeder;
use Database\Seeders\StageGuideSeeder;
use Database\Seeders\StageSeeder;
use Database\Seeders\TemplateSeeder;
use Dom\Element;
use Dom\HTMLDocument;
use Dom\Node;
use Dom\Text;

/**
 * PART G: a learner may build the whole website in Arabic. Every check passes with Arabic text, Arabic attribute
 * values, Arabic picture names and Arabic class names; the page keeps its language and direction.
 */
beforeEach(function () {
    $this->withoutVite();
    $this->seed([TemplateSeeder::class, StageSeeder::class, StageGuideSeeder::class, StageBuildSeeder::class]);
});

function arabicBuild(string $template, string $part): StageBuild
{
    $query = Stage::query()->where('slug', $part === 'stage-0' ? 'intro-web-dev-build' : "{$part}-build");

    return ($part === 'stage-0' ? $query->whereNull('template_id') : $query->where('template_id', Template::where('slug', $template)->value('id')))
        ->firstOrFail()->buildSpec;
}

/**
 * @return array{html_code: string, css_code: string, js_code: string}
 */
function arabicSolution(string $template, string $part): array
{
    $code = $part === 'stage-0' ? GuideSolutions::stageZero() : GuideSolutions::for($template, $part);

    return ['html_code' => $code['html_code'], 'css_code' => $code['css_code'], 'js_code' => $code['js_code'] ?? ''];
}

/**
 * The same HTML as an Arabic learner writes it: every text in Arabic, alt / title / placeholder / aria-label in
 * Arabic, pictures with Arabic file names. Tags, classes and ids stay as they are.
 */
function arabicHtml(string $html): string
{
    $whole = preg_match('/<html\b/i', $html) === 1;
    $document = HTMLDocument::createFromString($whole ? $html : '<!DOCTYPE html><html><head></head><body>'.$html, LIBXML_NOERROR, 'UTF-8');
    $walk = function (Node $node) use (&$walk): void {
        foreach (iterator_to_array($node->childNodes) as $child) {
            if ($child instanceof Text && trim($child->textContent) !== '' && ! in_array(strtolower($child->parentNode->nodeName), ['style', 'script'], true)) {
                // the year in the footer stays a number; © stays
                $child->textContent = preg_replace('/[A-Za-z][A-Za-z\' .,!?-]*/', 'نص عربي ', $child->textContent);
            } elseif ($child instanceof Element) {
                foreach (['alt', 'title', 'placeholder', 'aria-label'] as $name) {
                    if ($child->hasAttribute($name)) {
                        $child->setAttribute($name, 'وصف عربي');
                    }
                }
                if ($child->hasAttribute('src') && preg_match('/^[a-z0-9-]+\.(jpg|png|webp)$/', $child->getAttribute('src'))) {
                    $child->setAttribute('src', 'صورتي.jpg');
                }
                $walk($child);
            }
        }
    };
    $walk($document);

    return $whole ? $document->saveHtml() : $document->body->innerHTML;
}

dataset('every workspace', function () {
    yield 'stage 0' => ['', 'stage-0'];
    foreach (GuideSolutions::parts() as $template => $parts) {
        foreach ($parts as $part) {
            yield "{$template} {$part}" => [$template, $part];
        }
    }
});

function arabicVerify(string $template, string $part, array $code): array
{
    $result = app(StageBuildVerifier::class)->verify(arabicBuild($template, $part), ['html' => $code['html_code'], 'css' => $code['css_code'], 'js' => $code['js_code']]);

    return [$result['all_passed'], collect($result['tabs'])->flatMap(fn (array $tab) => $tab['checks'])->reject(fn (array $check) => $check['passed'])->pluck('message')->implode("\n")];
}

it('passes every check with Arabic text, Arabic attribute values and Arabic picture names', function (string $template, string $part) {
    $code = arabicSolution($template, $part);
    $code['html_code'] = arabicHtml($code['html_code']);
    $code['css_code'] = str_replace(['sunset.jpg', 'starter-dusk.jpg'], 'صورتي.jpg', $code['css_code']);

    expect($code['html_code'])->toContain('نص عربي');
    [$passed, $failed] = arabicVerify($template, $part, $code);

    expect($passed)->toBeTrue($failed);
})->with('every workspace');

it('passes every check when the learner adds classes and ids with Arabic names of their own', function (string $template, string $part) {
    $code = arabicSolution($template, $part);
    // an extra Arabic class on the first element with a class (or the first tag), and a rule for it
    $code['html_code'] = preg_replace('/class="([^"]+)"/', 'class="$1 مميز"', $code['html_code'], 1, $count);
    if ($count === 0) {
        $code['html_code'] = preg_replace('/<(h1|nav|section|footer|header)\b/', '<$1 class="مميز"', $code['html_code'], 1);
    }
    $code['css_code'] .= "\n.مميز { letter-spacing: 1px; }\n#قسم-عربي { margin: 0; }";
    [$passed, $failed] = arabicVerify($template, $part, $code);

    expect($code['html_code'])->toContain('مميز')
        ->and($passed)->toBeTrue($failed);
})->with('every workspace');

it('gives an Arabic class or id the same weight as an English one when rules compete', function () {
    $specificity = fn (string $selector) => (fn () => $this->specificity($selector))->call(app(StageBuildVerifier::class));

    expect($specificity('.بطاقة'))->toBe($specificity('.card'))
        ->and($specificity('#عن'))->toBe($specificity('#about'))
        ->and($specificity('section.بطاقة h3'))->toBe($specificity('section.card h3'))
        ->and($specificity('.بطاقة'))->toBeGreaterThan($specificity('article'));
});

it('reads Arabic class names the learner wrote, for the small-letters hint and the names list', function () {
    $verifier = app(StageBuildVerifier::class);
    $names = fn (string $tab, string $source) => (fn () => $this->namesWritten($tab, $source))->call($verifier);

    expect($names('css', ".بطاقة h3 { color: red; }\n#عن { margin: 0; }"))->toBe(['بطاقة', 'عن'])
        ->and($names('js', "document.querySelector('.بطاقة');"))->toContain('بطاقة')
        ->and($names('html', '<div class="بطاقة كبيرة" id="عن"></div>'))->toBe(['بطاقة', 'كبيرة', 'عن']);
});

it('keeps the class and id names the lessons teach: the checks look for them', function () {
    // A site may be in Arabic, but class="logo", id="about" … stay: the navbar links and the checks use them
    $build = arabicBuild('portfolio', 'navbar');
    $code = arabicSolution('portfolio', 'navbar');
    $code['html_code'] = str_replace('class="logo"', 'class="شعار"', $code['html_code']);
    $code['css_code'] = str_replace('.logo', '.شعار', $code['css_code']);
    [$passed, $failed] = arabicVerify('portfolio', 'navbar', $code);

    expect($passed)->toBeFalse()->and($failed)->toContain('class="logo"');
});

// ───────────────────────── The website's language ─────────────────────────

it('lets the new-project dialog choose English or Arabic, English by default', function () {
    $learner = workspaceLearner();
    $template = Template::where('slug', 'portfolio')->firstOrFail();

    $this->actingAs($learner)->post(route('projects.store'), ['template_id' => $template->id, 'title' => 'موقعي', 'site_language' => 'ar'])->assertRedirect();
    $this->actingAs($learner)->post(route('projects.store'), ['template_id' => $template->id, 'title' => 'My site'])->assertRedirect();
    $this->actingAs($learner)->post(route('projects.store'), ['template_id' => $template->id, 'title' => 'Site', 'site_language' => 'fr'])
        ->assertSessionHasErrors(['site_language' => trans('requests.store_project')['site_language.in']]);

    expect($learner->projects()->pluck('site_language', 'title')->all())->toBe(['موقعي' => 'ar', 'My site' => 'en']);

    // a fresh dialog (no earlier answer in the session) has English chosen
    $page = $this->flushSession()->actingAs($learner)->get(route('projects.create'))->assertOk()->getContent();
    expect($page)->toMatch('/name="site_language" value="en" class="peer sr-only"\s+checked/')
        ->not->toMatch('/name="site_language" value="ar" class="peer sr-only"\s+checked/')
        ->toContain(e(__('project.site_language_ar')))
        // the chosen language is filled plum with ivory text, the other is an outline; both keep a focus outline
        ->toContain('peer-checked:bg-[#502D55]')
        ->toContain('peer-checked:text-[#F8F4E9]')
        ->toContain('border-[#9C8A9E] bg-white')
        ->toContain('peer-focus-visible:outline-2');
});

it('writes the project language on the Stage 0 starter page, without changing the stored starter', function (string $language, string $tag) {
    $learner = workspaceLearner();
    $project = app(ProjectGeneratorService::class)->generate($learner, Template::where('slug', 'portfolio')->firstOrFail(), 'Site', $language);
    finishStep(workspaceStep($project, 'intro-web-dev-guide'));
    $step = workspaceStep($project, 'intro-web-dev-build');
    $build = $step->stage->buildSpec;

    expect($build->codeFor($step)['html'])->toContain($tag)
        ->and($build->starter_html)->toContain("<html>\n")
        ->and($build->starterFor('html'))->not->toContain('lang=');

    // the workspace starts with it, and Reset brings it back
    $html = $this->actingAs($learner)->get(route('workspace.show', [$project, $step->stage]))->assertOk()->getContent();
    preg_match('/data-config="([^"]*)"|<script[^>]*data-workspace-config[^>]*>(.*?)<\/script>/s', $html, $config);
    expect(str_replace(['\\u0022', '\\u003C', '\\u003E', '\\/', '\\"', '&quot;', '&lt;', '&gt;'], ['"', '<', '>', '/', '"', '"', '<', '>'], $html))->toContain($tag);
})->with([
    'arabic' => ['ar', '<html lang="ar" dir="rtl">'],
    'english' => ['en', '<html lang="en">'],
]);

it('builds the website with the language of the Stage 0 page, else the project language, and keeps an Arabic title', function () {
    $assembler = app(SiteAssembler::class);
    $learner = workspaceLearner();
    $template = Template::where('slug', 'portfolio')->firstOrFail();

    $arabic = app(ProjectGeneratorService::class)->generate($learner, $template, 'موقع سارة', 'ar');
    expect($assembler->site($arabic))->toContain('<html lang="ar" dir="rtl">')->toContain('<meta charset="utf-8">')->toContain('<title>موقع سارة</title>');

    // an English project whose Stage 0 page says Arabic becomes an Arabic website
    $english = app(ProjectGeneratorService::class)->generate($learner, $template, 'Site');
    expect($assembler->site($english))->toContain('<html lang="en">');
    workspaceStep($english, 'intro-web-dev-build')->update(['html_code' => "<!DOCTYPE html>\n<html dir=\"rtl\" lang=\"ar\">\n<head><title>ص</title></head><body><h1>مرحبا</h1><p>نص</p></body></html>"]);
    expect($assembler->site($english->fresh()))->toContain('<html lang="ar" dir="rtl">');

    // the workspace preview of a part uses it too
    expect($assembler->previewPage($english->fresh(), workspaceStep($english, 'hero-build')->stage))->toContain('<html lang="ar" dir="rtl">');
});

it('reads only a plain lang and dir from the learner\'s <html> tag', function (string $html, ?array $expected) {
    expect(SiteLanguage::fromPage($html))->toBe($expected);
})->with([
    'arabic' => ['<html lang="ar" dir="rtl">', ['lang' => 'ar', 'dir' => 'rtl']],
    'arabic without dir' => ['<html lang="ar">', ['lang' => 'ar', 'dir' => 'rtl']],
    'english' => ["<HTML LANG='en'>", ['lang' => 'en', 'dir' => 'ltr']],
    'region' => ['<html lang="ar-LY" dir="rtl">', ['lang' => 'ar-ly', 'dir' => 'rtl']],
    'no lang' => ['<html dir="rtl">', null],
    'no html tag' => ['<h1>مرحبا</h1>', null],
    'in a comment' => ['<!-- <html lang="ar"> --><html lang="en">', ['lang' => 'en', 'dir' => 'ltr']],
    'not a language' => ['<html lang="x onload=alert(1)">', null],
    'odd dir' => ['<html lang="en" dir="sideways">', ['lang' => 'en', 'dir' => 'ltr']],
]);

it('sends a published Arabic website as UTF-8 with its own language and direction', function () {
    $learner = workspaceLearner();
    $project = app(ProjectGeneratorService::class)->generate($learner, Template::where('slug', 'portfolio')->firstOrFail(), 'موقعي', 'ar');
    $deployment = Deployment::create([
        'project_id' => $project->id,
        'slug' => 'arabic-site',
        'html' => app(SiteAssembler::class)->site($project),
        'published_at' => now(),
    ]);

    $response = $this->get(route('site.show', $deployment->slug))->assertOk();

    expect($response->headers->get('Content-Type'))->toBe('text/html; charset=UTF-8')
        ->and($response->getContent())->toContain('<html lang="ar" dir="rtl">')->toContain('<title>موقعي</title>');
});

// ───────────────────────── Stage 0: the language step ─────────────────────────

it('ends the Stage 0 guide with an optional lesson about the language of the site', function () {
    $guide = Stage::where('slug', 'intro-web-dev-guide')->whereNull('template_id')->firstOrFail()->guide;
    $lesson = collect($guide->lessons)->last();

    expect(GuideLessonTexts::key($lesson))->toBe('the-language-of-your-site')
        ->and($lesson['optional'] ?? false)->toBeTrue()
        ->and($lesson['code'])->toContain('<html lang="ar" dir="rtl">')
        ->and($lesson['intro_en'])->toContain('lang="en"')->toContain('one language')
        ->and(count($lesson['explain_en']))->toBeGreaterThanOrEqual(4)->toBeLessThanOrEqual(7)
        ->and(GuideTryGoals::for($guide, $lesson))->not->toBeEmpty()
        // the lesson result keeps the page's own direction
        ->and($guide->lessonDocument($lesson))->toContain('dir="rtl"');

    $build = arabicBuild('', 'stage-0');
    expect($build->extrasFor('html', 'en')[0] ?? '')->toContain('<html lang="ar" dir="rtl">')
        ->and($build->extrasFor('html', 'ar')[0] ?? '')->toContain('لكل موقع لغة واحدة');
});

it('accepts space written with the logical sides that right-to-left pages use', function (string $template, string $part, string $from, string $to) {
    $code = arabicSolution($template, $part);
    expect(substr_count($code['css_code'], $from))->toBe(1);
    $code['css_code'] = str_replace($from, $to, $code['css_code']);
    [$passed, $failed] = arabicVerify($template, $part, $code);

    expect($passed)->toBeTrue($failed);
})->with([
    'navbar padding' => ['portfolio', 'navbar', 'padding: 16px 32px;', 'padding-block: 16px; padding-inline-start: 32px; padding-inline-end: 32px;'],
    'landing hero padding' => ['landing-page', 'hero', 'padding: 48px 20px;', 'padding-block: 48px; padding-inline-start: 20px; padding-inline-end: 20px;'],
]);

it('makes the Stage 0 language lesson and the logical sides live once, keeping what the admin changed', function () {
    $guide = Stage::where('slug', 'intro-web-dev-guide')->whereNull('template_id')->firstOrFail()->guide;
    $guide->update(['lessons' => collect($guide->lessons)->reject(fn (array $lesson) => ($lesson['key'] ?? '') === 'the-language-of-your-site')->values()->all()]);
    arabicBuild('', 'stage-0')->update(['extras' => null]);
    $hero = arabicBuild('landing-page', 'hero');
    $hero->update(['checks' => ['html' => [], 'css' => [['type' => 'css_selector_matches', 'target' => '.hero', 'property' => 'color', 'message_en' => 'Admin', 'message_ar' => 'Admin']]]]);
    $count = count($guide->fresh()->lessons);

    ob_start();
    (require database_path('migrations/2026_12_25_102000_make_arabic_websites_live.php'))->up();
    $output = ob_get_clean();

    expect($guide->fresh()->lessons)->toHaveCount($count + 1)
        ->and(arabicBuild('', 'stage-0')->extras['html'][0]['en'])->toContain('lang="ar"')
        ->and(json_encode(arabicBuild('portfolio', 'navbar')->checks))->toContain('padding-inline-start')
        ->and($hero->fresh()->checks['css'][0]['message_en'])->toBe('Admin')
        ->and($output)->toContain('landing-page/hero-build checks');
});

it('splits Arabic code into its real lines (the letter م holds the byte that \\R alone takes for a new line)', function () {
    $lesson = ['code' => "<h1>مرحباً</h1>\n<p>نص مهم</p>", 'steps' => [['lines' => [1, 2], 'mark' => null, 'text_en' => 'a', 'text_ar' => 'ب']]];

    expect(array_column(GuideLessonSteps::structure($lesson)['lines'], 1))->toBe(['<h1>مرحباً</h1>', '<p>نص مهم</p>']);
});
