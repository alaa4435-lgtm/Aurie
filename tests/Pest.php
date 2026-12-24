<?php

use App\Models\Project;
use App\Models\Stage;
use App\Models\StageBuild;
use App\Models\StageProgress;
use App\Models\Template;
use App\Models\User;
use App\Services\ProjectGeneratorService;
use App\Services\ProjectProgressService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "pest()" function to bind a different classes or traits.
|
*/

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
|
| When you're writing tests, you often need to check that values meet certain conditions. The
| "expect()" function gives you access to a set of "expectations" methods that you can use
| to assert different things. Of course, you may extend the Expectation API at any time.
|
*/

expect()->extend('toBeOne', function () {
    return $this->toBe(1);
});

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
|
| While Pest is very powerful out-of-the-box, you may have some testing code specific to your
| project that you don't want to repeat in every file. Here you can also expose helpers as
| global functions to help you to reduce the number of lines of code in your test files.
|
*/

/**
 * Run every "Try it yourself" challenge of a guide step, so the guide can be completed.
 */
function tryEveryChallenge(StageProgress $progress): void
{
    $service = app(ProjectProgressService::class);

    foreach ($service->requiredTries($progress->fresh()) as $lesson) {
        $service->recordTry($progress->fresh(), $lesson);
    }
}

/**
 * Code that passes every Stage 0 workspace check (StageBuildSeeder).
 *
 * @return array{html_code: string, css_code: string, js_code: string}
 */
function stageZeroPassingCode(): array
{
    return [
        'html_code' => '<!DOCTYPE html><html><head><title>My page</title></head><body><h1>Hello</h1><p>Welcome.</p></body></html>',
        'css_code' => 'h1 { color: #502D55; }',
        'js_code' => "document.querySelector('h1').textContent = 'Hi!';",
    ];
}

/**
 * A learner's own navbar (their name, their words, their colours) that passes the portfolio Navbar checks.
 *
 * @return array{html_code: string, css_code: string, js_code: null}
 */
function navbarPassingCode(): array
{
    return [
        'html_code' => <<<'HTML'
            <nav>
              <span class="logo">Lina</span>
              <ul>
                <li><a href="#about">Me</a></li>
                <li><a href="#projects">Work</a></li>
                <li><a href="#contact">Say hi</a></li>
              </ul>
            </nav>
            HTML,
        'css_code' => <<<'CSS'
            nav { display: flex; justify-content: space-between; background-color: #1e3a5f; padding-inline: 24px; }
            nav ul { display: flex; gap: 12px; list-style-type: none; }
            nav a { color: white; }
            .logo { color: white; }
            nav a:hover { color: gold; }
            CSS,
        'js_code' => null,
    ];
}

/**
 * A hero written the learner's own way (their name, words and colours) that passes every hero check.
 *
 * @return array{html_code: string, css_code: string, js_code: null}
 */
function heroPassingCode(): array
{
    return [
        'html_code' => <<<'HTML'
            <section class="hero">
              <h1>Lina Ahmed</h1>
              <p>I make small games for the web.</p>
              <a class="btn" href="#projects">My games</a>
            </section>
            HTML,
        'css_code' => <<<'CSS'
            .hero { text-align: center; padding-block: 64px; background: peachpuff; }
            .hero h1 { font-size: 3rem; }
            .btn { background-color: teal; color: white; padding: 10px 24px; border-radius: 8px; }
            .btn:hover { background-color: darkslategray; }
            CSS,
        'js_code' => null,
    ];
}

/**
 * An about section written the learner's own way (their words, skills and colours) that passes every about check.
 *
 * @return array{html_code: string, css_code: string, js_code: null}
 */
function aboutPassingCode(): array
{
    return [
        'html_code' => <<<'HTML'
            <section id="about">
              <h2>Who I am</h2>
              <p>I study computer science and I like drawing.</p>
              <ul class="skills">
                <li>Drawing</li>
                <li>HTML</li>
                <li>CSS</li>
                <li>Teamwork</li>
              </ul>
            </section>
            HTML,
        'css_code' => <<<'CSS'
            #about .skills { display: flex; flex-wrap: wrap; gap: 10px; padding: 0; }
            .skills li { list-style-type: none; background-color: lavender; padding-inline: 14px; border-radius: 6px; }
            CSS,
        'js_code' => null,
    ];
}

/**
 * Code a learner could write for each template part (their own words, colours and way of writing CSS)
 * that passes every check of that part's workspace: template slug => part slug => code.
 *
 * @return array{html_code: string, css_code: string, js_code: string|null}
 */
function partPassingCode(string $template, string $part): array
{
    $year = "const year = document.querySelector('#year');\nyear.textContent = new Date().getFullYear();";

    $codes = [
        'portfolio' => [
            'navbar' => fn () => navbarPassingCode(),
            'hero' => fn () => heroPassingCode(),
            'about' => fn () => aboutPassingCode(),
            'projects' => fn () => [
                'html_code' => <<<'HTML'
                    <section id="projects">
                      <h2>Things I made</h2>
                      <div class="grid">
                        <article class="card"><h3>Quiz game</h3><p>Ten questions about space.</p><a href="https://example.com/quiz">Play it</a></article>
                        <article class="card"><h3>Drawing app</h3><p>Draw with your mouse.</p><a href="https://example.com/draw">Try it</a></article>
                        <article class="card"><h3>Shop page</h3><p>A page for my aunt's bakery.</p><a href="https://example.com/shop">See it</a></article>
                      </div>
                    </section>
                    HTML,
                'css_code' => <<<'CSS'
                    .grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(200px, 1fr)); gap: 20px; }
                    #projects .card { border: 2px solid lavender; border-radius: 10px; padding-block: 12px; }
                    .card:hover { box-shadow: 0 4px 12px gray; }
                    CSS,
                'js_code' => null,
            ],
            'contact' => fn () => [
                'html_code' => <<<'HTML'
                    <section id="contact">
                      <h2>Say hello</h2>
                      <form>
                        <label for="who">Your name</label>
                        <input id="who" required>
                        <label for="mail">Your email</label>
                        <input id="mail" type="email" required>
                        <label for="msg">Your message</label>
                        <textarea id="msg" required></textarea>
                        <button>Send it</button>
                      </form>
                    </section>
                    HTML,
                'css_code' => <<<'CSS'
                    #contact form { display: grid; gap: 12px; }
                    input, textarea { padding: 10px; border-radius: 4px; }
                    textarea:focus, input:focus { border-color: teal; }
                    #contact button { background-color: teal; color: white; }
                    #contact button:hover { background-color: darkslategray; }
                    CSS,
                'js_code' => null,
            ],
            'footer' => fn () => [
                'html_code' => <<<'HTML'
                    <footer>
                      <a href="https://github.com/lina" target="_blank">My code</a>
                      <a href="https://www.behance.net/lina" target="_blank">My drawings</a>
                      <p>&copy; <span id="year"></span> Lina</p>
                    </footer>
                    HTML,
                'css_code' => <<<'CSS'
                    footer { background-color: #2a1630; padding: 32px 16px; text-align: center; color: ivory; }
                    footer a { color: gold; }
                    CSS,
                'js_code' => $year,
            ],
        ],
        'landing-page' => [
            'header' => fn () => [
                'html_code' => <<<'HTML'
                    <header class="site-header">
                      <span class="brand">Pawly</span>
                      <nav>
                        <a href="#features">Why Pawly</a>
                        <a href="#signup" class="button">Join now</a>
                      </nav>
                    </header>
                    HTML,
                'css_code' => <<<'CSS'
                    .site-header { display: flex; justify-content: space-between; position: sticky; top: 0; background-color: ivory; }
                    .site-header nav { display: flex; gap: 12px; }
                    .button { background-color: teal; color: white; padding: 8px 16px; }
                    .button:hover { background-color: darkslategray; }
                    CSS,
                'js_code' => null,
            ],
            'hero' => fn () => [
                'html_code' => <<<'HTML'
                    <section class="hero">
                      <h1>Never forget a walk again</h1>
                      <p>Pawly tells you when your dog needs to go out.</p>
                      <a class="button" href="#signup">Join now</a>
                    </section>
                    HTML,
                'css_code' => <<<'CSS'
                    .hero { background-color: lavender; text-align: center; padding: 64px 16px; }
                    .hero h1 { font-size: 2.5rem; }
                    .hero p { max-width: 30ch; margin-inline: auto; }
                    CSS,
                'js_code' => null,
            ],
            'features' => fn () => [
                'html_code' => <<<'HTML'
                    <section id="features" class="features">
                      <h2>Why dog owners like it</h2>
                      <div class="feature"><h3>Walk alerts</h3><p>A message when it is time.</p></div>
                      <div class="feature"><h3>Vet notes</h3><p>Keep every visit in one place.</p></div>
                      <div class="feature"><h3>Family plan</h3><p>Share the walks at home.</p></div>
                    </section>
                    HTML,
                'css_code' => <<<'CSS'
                    .features { display: grid; grid-template-columns: 1fr; gap: 12px; }
                    .features h2 { grid-column: 1/-1; }
                    .feature { background-color: peachpuff; padding: 20px; border-radius: 8px; }
                    @media (min-width: 700px) {
                      .features { grid-template-columns: 1fr 1fr 1fr; }
                    }
                    CSS,
                'js_code' => null,
            ],
            'cta' => fn () => [
                'html_code' => <<<'HTML'
                    <section id="signup" class="cta">
                      <h2>Ready for happier walks?</h2>
                      <form>
                        <label for="mail">Email</label>
                        <input id="mail" type="email" required>
                        <button type="submit">Sign me up</button>
                      </form>
                    </section>
                    HTML,
                'css_code' => <<<'CSS'
                    .cta { background-color: #2a1630; color: ivory; text-align: center; padding: 48px 16px; }
                    .cta form { display: flex; justify-content: center; gap: 8px; }
                    .cta button { background-color: gold; }
                    .cta button:hover, .cta button:focus { background-color: white; }
                    CSS,
                'js_code' => null,
            ],
            'footer' => fn () => [
                'html_code' => <<<'HTML'
                    <footer class="site-footer">
                      <a href="#features">Why Pawly</a>
                      <a href="#signup">Join</a>
                      <a href="https://instagram.com/pawly" target="_blank">Instagram</a>
                      <p>&copy; <span id="year"></span> Pawly</p>
                    </footer>
                    HTML,
                'css_code' => <<<'CSS'
                    .site-footer { display: flex; flex-wrap: wrap; gap: 12px; background-color: #2a1630; padding: 24px; color: peachpuff; }
                    .site-footer a { color: ivory; }
                    .site-footer p { flex-basis: 100%; }
                    CSS,
                'js_code' => $year,
            ],
        ],
    ];

    return $codes[$template][$part]();
}

/**
 * Give every build step that has no workspace a simple one (one HTML tab, no checks),
 * so it can be completed. Build steps without a workspace can never be completed.
 */
function giveBuildStepsAWorkspace(): void
{
    Stage::builds()->whereDoesntHave('buildSpec')->get()
        ->each(fn (Stage $stage) => StageBuild::factory()->create(['stage_id' => $stage->id]));
}

/**
 * Complete a step the way a learner would: try every challenge of a guide,
 * and for a build step save code that passes its checks first.
 */
function finishStep(StageProgress $step): ?StageProgress
{
    tryEveryChallenge($step);

    if ($step->stage->slug === 'intro-web-dev-build') {
        $step->update(stageZeroPassingCode());
    }

    if ($step->stage->isBuild() && $step->stage->template_id !== null) {
        $step->update(partPassingCode($step->stage->template->slug, $step->stage->partSlug()));
    }

    return app(ProjectProgressService::class)->completeStage($step->fresh());
}

/**
 * Workspace tests: an active, verified learner.
 */
function workspaceLearner(): User
{
    $user = User::factory()->create(['email_verified_at' => now()]);
    $user->forceFill(['role' => 'learner', 'status' => 'active'])->save();

    return $user;
}

function workspaceProject(User $user, string $templateSlug = 'portfolio'): Project
{
    return app(ProjectGeneratorService::class)
        ->generate($user, Template::where('slug', $templateSlug)->firstOrFail(), 'My Site');
}

function workspaceStep(Project $project, string $slug): StageProgress
{
    return $project->stageProgress()
        ->whereHas('stage', fn ($query) => $query->where('slug', $slug))
        ->with('stage')
        ->firstOrFail();
}

/**
 * A project whose Stage 0 guide is finished, so the Stage 0 build is open.
 */
function workspaceProjectAtStageZeroBuild(User $user): Project
{
    $project = workspaceProject($user);
    finishStep(workspaceStep($project, 'intro-web-dev-guide'));

    return $project;
}

/**
 * Every seeded guide now has lessons: turn one back into a classic guide (concepts + examples, no lessons)
 * to test the page for guides without lessons.
 */
function makeClassicGuide(Stage $stage): void
{
    $stage->guide->update([
        'lessons' => null,
        'examples' => [['title_en' => 'An example', 'title_ar' => 'مثال', 'language' => 'html', 'code' => '<p>Hi</p>']],
    ]);
}

/**
 * Admin tests: a bare Stage 0 guide step (no template), for the content pages.
 */
function adminGuideStage(string $title = 'A guide'): Stage
{
    return Stage::query()->create([
        'template_id' => null,
        'is_global' => true,
        'title' => $title,
        'slug' => Str::slug($title).'-'.Str::random(6),
        'kind' => Stage::KIND_GUIDE,
        'order' => 1,
    ]);
}

/**
 * Admin tests: a project of $user on the first template (needs TemplateSeeder).
 *
 * @param  array<string, mixed>  $attributes
 */
function adminProject(User $user, array $attributes = []): Project
{
    return Project::create([
        'user_id' => $user->id,
        'template_id' => Template::query()->valueOrFail('id'),
        'title' => 'My Site',
        'status' => 'in_progress',
        ...$attributes,
    ]);
}

/**
 * A starter's style.css without its "Ready for you" rules (the body rule and the brand name font): what is left are
 * the hints the learner fills in.
 */
function learnerHints(string $css): string
{
    return (string) preg_replace('/\/\* Ready for you:[^*]*\*\/\s*[^{]+\{[^}]*\}\s*/', '', $css);
}
