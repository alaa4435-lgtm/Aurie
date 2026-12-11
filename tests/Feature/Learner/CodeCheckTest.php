<?php

use App\Models\Stage;
use App\Models\Template;
use App\Models\User;
use App\Services\ProjectGeneratorService;
use Database\Seeders\StageBuildSeeder;
use Database\Seeders\StageGuideSeeder;
use Database\Seeders\StageSeeder;
use Database\Seeders\TemplateSeeder;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;

beforeEach(function () {
    $this->withoutVite();
    $this->seed([TemplateSeeder::class, StageSeeder::class, StageGuideSeeder::class, StageBuildSeeder::class]);

    $this->learner = User::factory()->create(['email_verified_at' => now()]);
    $this->learner->forceFill(['role' => 'learner', 'status' => 'active'])->save();

    $this->project = app(ProjectGeneratorService::class)
        ->generate($this->learner, Template::where('slug', 'portfolio')->firstOrFail(), 'My Site');
});

function guideHtml(string $locale = 'en'): string
{
    return test()->actingAs(test()->learner)
        ->withSession(['locale' => $locale])
        ->get(route('stage-guide.show', [test()->project, Stage::where('slug', 'intro-web-dev-guide')->first()]))
        ->assertSuccessful()
        ->getContent();
}

it('has every mistake message in english and arabic', function () {
    $english = require lang_path('en/code_check.php');
    $arabic = require lang_path('ar/code_check.php');

    expect(array_keys($arabic))->toEqual(array_keys($english));

    // the placeholders the script fills in are the same in both languages
    foreach ($english as $key => $text) {
        preg_match_all('/:[a-z]+/', $text, $en);
        preg_match_all('/:[a-z]+/', $arabic[$key], $ar);
        expect(array_values(array_unique($ar[0])))->toEqualCanonicalizing(array_values(array_unique($en[0])), $key);
    }
});

it('gives the checker its texts in the page language on the guide', function (string $locale) {
    $html = guideHtml($locale);

    $texts = json_decode(trim(Str::betweenFirst($html, 'window.CODE_CHECK_TEXT = ', ";\n")), true);

    expect($texts)->toBe(trans('code_check', [], $locale))
        ->and($html)->toContain('/js/code-check.js?v=')
        ->and(strpos($html, 'window.CODE_CHECK_TEXT'))->toBeLessThan(strpos($html, '/js/code-check.js'));
})->with(['en', 'ar']);

it('puts a compact goal card over two matching panels: the editor with Run and Reset under it, the result with the status', function () {
    $html = guideHtml();
    $practice = Str::betweenFirst($html, 'id="lesson-1-editor"', 'data-result-footer');
    $header = Str::betweenFirst($practice, 'data-editor-toolbar>', '</div>');
    $footer = Str::betweenFirst($practice, 'data-editor-footer>', 'data-result-panel');
    $result = Str::betweenFirst($practice, 'data-result-panel', 'data-fit-box');
    $card = Str::betweenFirst($html, 'data-challenge-card>', 'id="lesson-1-editor"');

    // the editor header: the file name only; Run (primary) and Reset (text) and the run message in a footer under the code
    expect($header)->toContain('data-file-name')
        ->not->toContain('data-run')
        ->not->toContain('data-reset')
        ->not->toContain('data-try-status')
        ->and(strpos($practice, '<textarea'))->toBeLessThan(strpos($practice, 'data-editor-footer'))
        ->and(strpos($footer, 'data-run'))->toBeLessThan(strpos($footer, 'data-reset'))
        ->and(strpos($footer, 'data-reset'))->toBeLessThan(strpos($footer, 'data-run-status'))
        ->and($footer)->toContain('bg-[#502D55]')
        // the result header: "Result" and the challenge status on the end side
        ->and($result)->toContain('>'.__('stages.result').'</span>')
        ->toContain('data-try-status')
        ->toContain('ms-auto inline-flex shrink-0 items-center self-center')
        // the editor header is the editor's own dark colour (like a code block); the result header is a result
        // window's ivory strip with its three dots; both h-10, lined up on one grid side by side
        ->and(Str::betweenFirst($practice, 'data-editor-panel>', 'data-editor-toolbar'))->toContain('h-10 min-w-0 items-center gap-2 border-b border-white/10 bg-[#2A1630]')
        ->and($result)->toContain('flex h-10 min-w-0 items-center gap-1.5 border-b border-[#ECE4DC] bg-[#F8F4E9] px-3')
        ->and(substr_count($result, 'h-2.5 w-2.5 shrink-0 rounded-full'))->toBe(3)
        ->and(substr_count($practice, 'min-h-12'))->toBe(2)
        ->and(substr_count($practice, 'min-[900px]:grid-rows-subgrid'))->toBe(2)
        ->and(substr_count($practice, 'bg-[#F8F4E9]'))->toBe(1)
        ->and($practice)
        ->not->toContain('data-try-hint')
        ->not->toContain(__('stages.code'))
        // the goal card: the same star, the task, the hint as a pill on its end side, the hint panel under it
        ->and($card)->toContain('<polygon points="12 2 15 8.5 22 9.3 17 14 18.2 21 12 17.8 5.8 21 7 14 2 9.3 9 8.5 12 2"/>')
        ->toContain('data-challenge-text')
        ->toContain('data-hint-toggle aria-expanded="false" aria-controls="lesson-1-hint"')
        ->toContain('rounded-full')
        ->toContain('id="lesson-1-hint"')
        // no big "Your turn" title any more: a small label that still takes the focus
        ->and($html)->not->toContain('data-slide-heading class="mt-2 focus:outline-none font-serif text-[1.75rem] leading-tight text-[#2B1730] sm:text-[2rem]">'.__('stages.parts.practice'));
});

it('teaches one way to find an element: the javascript lesson uses querySelector like the workspace', function () {
    $lessons = Stage::where('slug', 'intro-web-dev-guide')->firstOrFail()->guide->lessons;
    $code = collect(Arr::wrap($lessons))->pluck('code')->filter()->implode("\n");

    expect($code)->toContain("document.querySelector('h1')")
        ->not->toContain('getElementById');
});

it('names files instead of tabs in the workspace texts', function (string $locale) {
    app()->setLocale($locale);

    expect(__('workspace.tab_locked'))->not->toContain('tab')->not->toContain('تبويب')
        ->and(__('workspace.reset_tab'))->not->toContain('tab')->not->toContain('تبويب');
})->with(['en', 'ar']);
