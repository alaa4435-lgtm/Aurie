<?php

use App\Models\Stage;
use App\Models\StageBuild;
use App\Models\Template;
use App\Models\User;
use App\Services\ProjectGeneratorService;
use App\Services\StageBuildVerifier;
use Database\Seeders\StageBuildSeeder;
use Database\Seeders\StageGuideSeeder;
use Database\Seeders\StageSeeder;
use Database\Seeders\TemplateSeeder;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;

/**
 * Batch 1 of the usability report (2026-12-12): what the checkers say and when a file counts as passed.
 * B1 empty practice, C1 space after <, C2/C3 wrong file, C4 no pass with a mistake line,
 * C5 Reset re-checks, C6 Complete says why it waits, C9 small letters, C10 misspelled tag.
 */
beforeEach(function () {
    $this->withoutVite();
    $this->seed([TemplateSeeder::class, StageSeeder::class, StageGuideSeeder::class, StageBuildSeeder::class]);
});

/**
 * Runs public/js/code-check.js in Node (the same file the browser runs).
 *
 * @param  list<array{fn: string, args: list<mixed>}>  $calls
 * @return list<mixed>
 */
function runCodeCheck(array $calls, string $dir = 'ltr'): array
{
    if (! Process::run(['node', '--version'])->successful()) {
        test()->markTestSkipped('Node is not installed.');
    }

    $result = Process::input(json_encode(['dir' => $dir, 'calls' => $calls]))
        ->run(['node', base_path('tests/Feature/Learner/code-check-runner.cjs')]);

    expect($result->successful())->toBeTrue($result->errorOutput());

    return json_decode($result->output(), true);
}

/** The message a learner reads for a problem, in the page language (left-to-right isolates removed). */
function problemText(array $problem, string $locale = 'en'): string
{
    [$text] = runCodeCheck([['fn' => 'describe', 'args' => [$problem, trans('code_check', [], $locale)]]], $locale === 'ar' ? 'rtl' : 'ltr');

    return str_replace(["\u{2066}", "\u{2069}"], '', $text);
}

function usabilityBuild(string $template, string $part): StageBuild
{
    return Stage::query()
        ->where('template_id', Template::where('slug', $template)->value('id'))
        ->where('slug', "{$part}-build")
        ->firstOrFail()
        ->buildSpec;
}

/** The workspace script with plain new lines (the checkout may use Windows line endings). */
function workspaceScript(): string
{
    return str_replace("\r\n", "\n", file_get_contents(public_path('js/workspace/main.js')));
}

function stageZeroBuild(): StageBuild
{
    return Stage::where('slug', 'intro-web-dev-build')->firstOrFail()->buildSpec;
}

/**
 * @param  array{html?: string|null, css?: string|null, js?: string|null}  $code
 * @return array<string, mixed>
 */
function verifyCode(StageBuild $build, array $code): array
{
    return app(StageBuildVerifier::class)->verify($build, $code);
}

// ───────────────────────── B1: an empty practice is never a try ─────────────────────────

it('treats a box with only spaces or comments as empty', function (string $language, string $code, bool $blank) {
    [$result] = runCodeCheck([['fn' => 'isBlank', 'args' => [$language, $code]]]);

    expect($result)->toBe($blank);
})->with([
    'empty html' => ['html', '', true],
    'spaces and new lines' => ['html', "  \n\t \n", true],
    'only an html comment' => ['html', "<!-- write here -->\n", true],
    'html with a tag' => ['html', '<h1>Hi</h1>', false],
    'only css comments' => ['css', "/* 1. the color */\n\n/* 2. the size */", true],
    'a css rule' => ['css', 'h1 { color: purple; }', false],
    'only js comments' => ['js', "// find the h1\n/* then change it */", true],
    'js with a link in a string' => ['js', "const page = 'https://example.com';", false],
    'javascript language name' => ['javascript', '   ', true],
]);

it('says "write something first" for an empty practice box, before it ever counts a try', function (string $locale) {
    $learner = User::factory()->create(['email_verified_at' => now()]);
    $learner->forceFill(['role' => 'learner', 'status' => 'active'])->save();
    $project = app(ProjectGeneratorService::class)->generate($learner, Template::where('slug', 'portfolio')->firstOrFail(), 'My Site');

    $html = $this->actingAs($learner)->withSession(['locale' => $locale])
        ->get(route('stage-guide.show', [$project, Stage::where('slug', 'intro-web-dev-guide')->first()]))
        ->assertSuccessful()
        ->getContent();

    // every practice box carries the message
    expect(substr_count($html, 'data-empty="'.e(__('stages.write_first', [], $locale)).'"'))
        ->toBe(substr_count($html, 'data-unchanged="'))
        ->toBeGreaterThan(0);

    // the run: an empty box stops before the try is recorded and before any "Nice!"
    $run = Str::betweenFirst($html, 'const run = () => {', "editor.querySelector('[data-run]')");
    expect(strpos($run, 'CodeCheck.isBlank(language, code)'))->toBeLessThan(strpos($run, 'recordTry(lesson)'))
        ->and(strpos($run, "say('empty')"))->toBeLessThan(strpos($run, 'recordTry(lesson)'))
        ->and(strpos($run, "say('empty')"))->toBeLessThan(strpos($run, "say('success')"));
})->with(['en', 'ar']);

it('has the empty-box message in simple english and arabic', function () {
    expect(__('stages.write_first', [], 'en'))->toBe('Write something first, then press Run.')
        ->and(__('stages.write_first', [], 'ar'))->toBe('اكتب شيئاً أولاً، ثم اضغط تشغيل.');
});

// ───────────────────────── C1: a space after < ─────────────────────────

it('says to remove the space after <, never that the < is missing', function () {
    [$problems, $closing] = runCodeCheck([
        ['fn' => 'checkHtml', 'args' => ["< section class=\"hero\">\n  <h1>Hi</h1>\n</section>"]],
        ['fn' => 'checkHtml', 'args' => ['<p>Hi< /p>']],
    ]);

    expect(array_column($problems, 'key'))->toBe(['html_space_after_lt'])
        ->and($problems[0])->toMatchArray(['line' => 1, 'params' => ['tag' => 'section']])
        ->and(array_column($closing, 'key'))->not->toContain('html_missing_lt')
        ->toContain('html_space_after_lt');

    expect(problemText($problems[0]))->toBe('Line 1: remove the space after <. Write <section> with no space.')
        ->and(problemText($problems[0], 'ar'))->toBe('السطر 1: احذف المسافة في < section>. اكتب <section> بلا مسافة.');
});

it('still finds a tag written without its <', function () {
    [$problems] = runCodeCheck([['fn' => 'checkHtml', 'args' => ['h1>Sami</h1>']]]);

    expect(array_column($problems, 'key'))->toBe(['html_missing_lt']);
});

// ───────────────────────── C10: a misspelled tag ─────────────────────────

it('asks "did you mean" for a misspelled tag, once per word', function (string $code, string $word, string $suggestion) {
    [$problems] = runCodeCheck([['fn' => 'checkHtml', 'args' => [$code]]]);
    $suggestions = array_values(array_filter($problems, fn (array $problem): bool => $problem['key'] === 'html_unknown_tag_suggest'));

    expect($suggestions)->toHaveCount(1)
        ->and($suggestions[0]['params'])->toBe(['word' => $word, 'suggestion' => $suggestion]);
})->with([
    'swapped letters' => ["<sectoin class=\"hero\">\n  <h1>Hi</h1>\n</sectoin>", 'sectoin', 'section'],
    'short tag' => ['<titel>My page</titel>', 'titel', 'title'],
    'one letter missing' => ['<foter><p>Bye</p></foter>', 'foter', 'footer'],
]);

it('words the misspelled tag message simply in english and arabic', function () {
    $problem = ['line' => 1, 'key' => 'html_unknown_tag_suggest', 'params' => ['word' => 'sectoin', 'suggestion' => 'section']];

    expect(problemText($problem))->toBe('Line 1: <sectoin> is not an HTML tag. Did you mean <section>?')
        ->and(problemText($problem, 'ar'))->toBe('السطر 1: الوسم <sectoin> غير موجود في HTML. هل تقصد <section>؟');
});

it('never calls a real tag misspelled: every tag the lessons and workspaces use', function () {
    $sources = file_get_contents(database_path('seeders/StageGuideSeeder.php')).file_get_contents(database_path('seeders/StageBuildSeeder.php'));
    preg_match_all('/<([a-z][a-z0-9]*)[\s>]/', $sources, $found);
    $tags = array_values(array_unique($found[1]));

    $results = runCodeCheck(array_map(fn (string $tag): array => ['fn' => 'checkHtml', 'args' => ["<{$tag}></{$tag}>"]], $tags));

    foreach ($results as $index => $problems) {
        expect(array_column($problems, 'key'))->not->toContain('html_unknown_tag_suggest', $tags[$index]);
    }
});

// ───────────────────────── C4: never "done" while a mistake line shows ─────────────────────────

it('leaves the passing code of every workspace without a mistake line, so it can still pass', function () {
    $codes = [stageZeroPassingCode()];
    foreach (['navbar', 'hero', 'about', 'projects', 'contact', 'footer'] as $part) {
        $codes[] = partPassingCode('portfolio', $part);
    }
    foreach (['header', 'hero', 'features', 'cta', 'footer'] as $part) {
        $codes[] = partPassingCode('landing-page', $part);
    }

    $calls = [];
    foreach ($codes as $code) {
        $calls[] = ['fn' => 'checkHtml', 'args' => [$code['html_code']]];
        $calls[] = ['fn' => 'checkCss', 'args' => [$code['css_code']]];
    }

    foreach (runCodeCheck($calls) as $index => $problems) {
        expect($problems)->toBe([], $calls[$index]['args'][0]);
    }
});

it('finds the unclosed last tag that the server alone would let pass', function () {
    $code = partPassingCode('landing-page', 'footer');
    $broken = str_replace('</footer>', '', $code['html_code']);

    // the server's HTML parser closes it by itself ...
    expect(verifyCode(usabilityBuild('landing-page', 'footer'), ['html' => $broken, 'css' => '', 'js' => ''])['tabs']['html']['passed'])->toBeTrue();

    // ... but the learner sees a mistake line, and that holds the file back
    [$problems] = runCodeCheck([['fn' => 'checkHtml', 'args' => [$broken]]]);
    expect(array_column($problems, 'key'))->toContain('html_not_closed');
});

it('holds a file back in the workspace while a mistake line shows', function () {
    $script = workspaceScript();

    $tabPassed = Str::betweenFirst($script, 'function tabPassed(tab) {', "\n}");
    $renderBar = Str::betweenFirst($script, 'function renderBar() {', "\n}\n");
    $renderProblems = Str::betweenFirst($script, 'function renderProblems() {', "\n}\n");

    expect($tabPassed)->toContain('state.result?.tabs?.[tab]?.passed')
        ->toContain('problemsOf(tab).length === 0')
        // Next and Complete follow the same rule
        ->and($renderBar)->toContain('const passedHere = tabPassed(state.active);')
        ->toContain('const allPassed = allTabsPassed();')
        ->and(Str::betweenFirst($script, 'function allTabsPassed() {', "\n}"))->toContain('tabs.every(tabPassed)')
        // a new or fixed mistake line updates the files, the list and the button at once
        ->and($renderProblems)->toContain('renderTabs();')->toContain('renderBar();');
});

// ───────────────────────── C2 / C3: code in the wrong file ─────────────────────────

it('says which file the code belongs in, first, and keeps the file from passing', function (string $tab, array $code, string $english, string $arabic) {
    $build = stageZeroBuild();

    $result = verifyCode($build, $code);
    expect($result['tabs'][$tab]['passed'])->toBeFalse()
        ->and($result['tabs'][$tab]['notice']['message'])->toBe($english)
        ->and(app(StageBuildVerifier::class)->failingMessages($result))->toContain($english);

    app()->setLocale('ar');
    expect(verifyCode($build, $code)['tabs'][$tab]['notice']['message'])->toBe($arabic);
})->with([
    'css in index.html' => ['html', ['html' => "h1 {\n  color: purple;\n}", 'css' => '', 'js' => ''],
        'This looks like CSS. It goes in `style.css`.', 'يبدو أن هذا كود CSS. مكانه في الملف `style.css`.'],
    'javascript in index.html' => ['html', ['html' => "const title = document.querySelector('h1');", 'css' => '', 'js' => ''],
        'This looks like JavaScript. It goes in `script.js`.', 'يبدو أن هذا كود JavaScript. مكانه في الملف `script.js`.'],
    'html in style.css' => ['css', ['html' => '<h1>Hi</h1>', 'css' => '<h1>Hello</h1><p>Welcome.</p>', 'js' => ''],
        'This looks like HTML. It goes in `index.html`.', 'يبدو أن هذا كود HTML. مكانه في الملف `index.html`.'],
    'javascript in style.css' => ['css', ['html' => '<h1>Hi</h1>', 'css' => "document.querySelector('h1').textContent = 'Hi';", 'js' => ''],
        'This looks like JavaScript. It goes in `script.js`.', 'يبدو أن هذا كود JavaScript. مكانه في الملف `script.js`.'],
    'html in script.js' => ['js', ['html' => '<h1>Hi</h1>', 'css' => 'h1 { color: red; }', 'js' => '<h1>Hello</h1>'],
        'This looks like HTML. It goes in `index.html`.', 'يبدو أن هذا كود HTML. مكانه في الملف `index.html`.'],
    'css in script.js' => ['js', ['html' => '<h1>Hi</h1>', 'css' => 'h1 { color: red; }', 'js' => "h1 {\n  color: purple;\n}"],
        'This looks like CSS. It goes in `style.css`.', 'يبدو أن هذا كود CSS. مكانه في الملف `style.css`.'],
]);

it('says the step has no script.js when javascript is pasted into a step without one', function () {
    $result = verifyCode(usabilityBuild('portfolio', 'navbar'), ['html' => "const year = document.querySelector('#year');", 'css' => '']);

    expect($result['tabs']['html']['notice']['message'])->toBe('This looks like JavaScript. This step has no `script.js` file.');
});

it('leaves a file alone when it holds its own code', function (string $tab, array $code) {
    expect(verifyCode(stageZeroBuild(), $code)['tabs'][$tab]['notice'])->toBeNull();
})->with([
    'html with a style and a script inside' => ['html', ['html' => "<style>h1 { color: red; }</style>\n<h1>Hi</h1>\n<script>document.title = 'x';</script>", 'css' => '', 'js' => '']],
    'plain words in index.html' => ['html', ['html' => 'Hello, my name is Sara: I like {fun} things', 'css' => '', 'js' => '']],
    'css with a colour code' => ['css', ['html' => '', 'css' => 'h1 { color: #502D55; }', 'js' => '']],
    'javascript that writes html in quotes' => ['js', ['html' => '', 'css' => '', 'js' => "document.querySelector('h1').innerHTML = '<em>Hi</em>';"]],
    'empty files' => ['html', ['html' => '', 'css' => '', 'js' => '']],
]);

it('shows the wrong-file message first in the to-do list and in the bar', function () {
    $script = workspaceScript();
    $renderChecks = Str::betweenFirst($script, 'function renderChecks(animate = true) {', "\n}\n");
    $renderBar = Str::betweenFirst($script, 'function renderBar() {', "\n}\n");

    expect(strpos($renderChecks, '.notice'))->toBeLessThan(strpos($renderChecks, 'problemsOf(state.active)[0]'))
        ->and(strpos($renderChecks, 'problemsOf(state.active)[0]'))->toBeLessThan(strpos($renderChecks, 'checks.forEach'))
        // 2026-12-23: the order lives in todo-chip.js (the to-do chip); renderBar passes the notice to it
        ->and($renderBar)->toContain('const chip = chipState({ checks, notice, problem:')
        ->and(file_get_contents(public_path('js/workspace/todo-chip.js')))->toContain('const next = notice ?? checks.find((check) => !check.passed) ?? problem ?? null;');
});

// ───────────────────────── C9: small letters ─────────────────────────

it('says "use small letters" when the right name is written in capitals', function (string $template, string $part, string $tab, string $from, string $to, string $word) {
    $code = partPassingCode($template, $part);
    $code = ['html' => $code['html_code'], 'css' => $code['css_code'], 'js' => $code['js_code']];
    $code[$tab] = str_replace($from, $to, $code[$tab]);

    $result = verifyCode(usabilityBuild($template, $part), $code);
    $messages = collect($result['tabs'][$tab]['checks'])->reject(fn (array $check): bool => $check['passed'])->pluck('message');

    expect($result['tabs'][$tab]['passed'])->toBeFalse()
        ->and($messages)->toContain("Use small letters: `{$word}`");

    app()->setLocale('ar');
    $arabic = collect(verifyCode(usabilityBuild($template, $part), $code)['tabs'][$tab]['checks'])->pluck('message');
    expect($arabic)->toContain("اكتب بحروف صغيرة: `{$word}`");
})->with([
    'class in html' => ['portfolio', 'navbar', 'html', 'class="logo"', 'class="LOGO"', 'logo'],
    'class in a css selector' => ['landing-page', 'features', 'css', '.features {', '.FEATURES {', 'features'],
    'id in javascript' => ['landing-page', 'footer', 'js', "'#year'", "'#YEAR'", 'year'],
]);

it('keeps the normal to-do message when nothing is in capitals', function () {
    $code = partPassingCode('portfolio', 'navbar');
    $html = str_replace('class="logo"', 'class="brand"', $code['html_code']);

    $messages = collect(verifyCode(usabilityBuild('portfolio', 'navbar'), ['html' => $html, 'css' => ''])['tabs']['html']['checks'])->pluck('message');

    expect($messages->implode(' '))->not->toContain('small letters');
});

// ───────────────────────── C5: Reset re-checks at once ─────────────────────────

it('clears the ticks and checks again right after "Start this file again"', function () {
    $script = workspaceScript();
    $reset = Str::betweenFirst($script, "\$('[data-reset-tab]').addEventListener('click', () => {", "\n});");

    expect($reset)->toContain('passed: false, notice: null, checks: old.checks.map((check) => ({ ...check, passed: false }))')
        ->toContain('state.result.all_passed = false;')
        ->toContain('findProblems();')
        ->and(trim(Str::afterLast($reset, "\n")))->toBe('verify();');
});

// ───────────────────────── C6: Complete says why it waits ─────────────────────────

it('turns Complete on when saving and checking are done, and says "Saving your work…" meanwhile', function () {
    $script = workspaceScript();
    $renderBar = Str::betweenFirst($script, 'function renderBar() {', "\n}\n");
    $save = Str::betweenFirst($script, 'function save(isRetry = false) {', "\n}\n");
    $verify = Str::betweenFirst($script, 'function verify() {', "\n}\n");
    $onChange = Str::betweenFirst($script, 'function onCodeChange(tab, value) {', "\n}\n");

    expect(Str::betweenFirst($script, 'function isWaiting() {', "\n}"))
        ->toContain('saveTimer !== null || pendingSave !== null || verifyTimer !== null || verifying > 0')
        ->and($renderBar)->toContain('completeButton.disabled = !allPassed || waiting || saveBroken;')
        ->toContain('waiting ? labels.savingWork : labels.complete')
        // both answers re-draw the button, so it never stays grey without a reason
        ->and($save)->toContain('renderBar();')
        ->and($verify)->toContain('verifying--;')->toContain('renderBar();')
        // a failed save tries once more by itself; the second failure is shown
        ->and($save)->toContain('if (!isRetry) {')
        ->toContain('setTimeout(() => save(true)')
        ->toContain('saveError.textContent = labels.saveFailed;')
        // a change no longer switches Complete off without a word
        ->and($onChange)->not->toContain('completeButton.disabled = true');
});

it('gives the workspace the waiting text in english and arabic', function (string $locale, string $text) {
    $learner = workspaceLearner();
    $project = workspaceProjectAtStageZeroBuild($learner);
    $progress = workspaceStep($project, 'intro-web-dev-build');

    $html = $this->actingAs($learner)->withSession(['locale' => $locale])
        ->get(route('workspace.show', [$project, $progress->stage]))
        ->assertSuccessful()
        ->getContent();
    $config = json_decode(Str::betweenFirst($html, '<script type="application/json" id="workspace-config">', '</script>'), true);

    expect($config['labels']['savingWork'])->toBe($text)
        ->and($config['labels']['complete'])->toBe(__('workspace.complete', [], $locale))
        ->and($html)->toContain('<span data-complete-text>'.__('workspace.complete', [], $locale).'</span>');
})->with([
    ['en', 'Saving your work…'],
    ['ar', 'جارٍ حفظ عملك…'],
]);

it('reads a ; { or } inside quotes or url() as part of the value, and still finds a real mistake after it', function () {
    $font = 'https://fonts.googleapis.com/css2?family=Fraunces:wght@500;600&family=Inter:wght@400;500&display=swap';
    $results = runCodeCheck([
        ['fn' => 'checkCss', 'args' => ["@import url('{$font}');\nh1 { color: red; }"]],
        ['fn' => 'checkCss', 'args' => ["@import url(\"{$font}\");"]],
        ['fn' => 'checkCss', 'args' => ["@import url({$font});\nh1 { color: red; }"]],
        ['fn' => 'checkCss', 'args' => ["@import '{$font}';"]],
        ['fn' => 'checkCss', 'args' => ['.quote::before { content: "}{;"; }']],
        ['fn' => 'checkHtml', 'args' => ["<head><link href=\"{$font}\" rel=\"stylesheet\"></head>"]],
        ['fn' => 'checkCss', 'args' => ["@import url('{$font}');\ncolor: red;"]],
        ['fn' => 'checkCss', 'args' => ["@import url('{$font}');\nh1 { color: red;"]],
    ]);

    expect(array_slice($results, 0, 6))->each->toBe([])
        ->and(array_column($results[6], 'key'))->toBe(['css_missing_braces'])
        ->and($results[6][0]['line'])->toBe(2)
        ->and(array_column($results[7], 'key'))->toBe(['css_not_closed']);
});
