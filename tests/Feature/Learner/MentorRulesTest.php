<?php

use App\Models\Stage;
use App\Models\StageBuild;
use App\Services\Ai\AiProvider;
use App\Services\Ai\FakeAiProvider;
use App\Services\AiAssistantService;
use App\Services\StageBuildVerifier;
use App\Support\CheckRules;
use Database\Seeders\StageBuildSeeder;
use Database\Seeders\StageGuideSeeder;
use Database\Seeders\StageSeeder;
use Database\Seeders\TemplateSeeder;
use Illuminate\Support\Facades\Http;

/**
 * The mentor gets the exact rule of what is still open, so Hint and Check never say something the check refuses.
 * The fake mentor (FakeAiProvider) answers here and keeps what it was sent; nothing goes to Google.
 */
beforeEach(function () {
    $this->withoutVite();
    $this->seed([TemplateSeeder::class, StageSeeder::class, StageGuideSeeder::class, StageBuildSeeder::class]);
    Http::preventStrayRequests();
    config(['ai.fake' => true, 'ai.fake_delay_ms' => 0, 'ai.enabled' => true, 'ai.daily_limit' => 30, 'ai.api_key' => 'test-key-1234567890']);

    $this->mentor = new class extends FakeAiProvider
    {
        /** @var list<array{system: string, user: string}> */
        public array $sent = [];

        public ?string $answer = null;

        public function generate(string $systemPrompt, string $userPrompt): string
        {
            $this->sent[] = ['system' => $systemPrompt, 'user' => $userPrompt];

            return $this->answer ?? parent::generate($systemPrompt, $userPrompt);
        }
    };
    app()->instance(AiProvider::class, $this->mentor);

    $this->learner = workspaceLearner();
    $project = workspaceProject($this->learner);
    foreach (['intro-web-dev-guide', 'intro-web-dev-build', 'navbar-guide'] as $slug) {
        finishStep(workspaceStep($project, $slug));
    }
    $this->step = workspaceStep($project, 'navbar-build');

    // Only the background is wrong (a picture): the padding of the same to-do item is fine
    $this->code = ['html' => navbarPassingCode()['html_code'], 'css' => 'nav { display: flex; background: linear-gradient(navy, black); padding: 16px; } nav ul { display: flex; list-style: none; } nav a, .logo { color: white; } nav a:hover { color: gold; }', 'js' => null];
});

const BACKGROUND_RULE = 'a CSS rule for `nav` sets `background` or `background-color` to any value, where a background must be a colour';

it('sends the exact rule of the unmet check with a hint and with a check', function (string $mode) {
    $this->actingAs($this->learner)->postJson(route('ai.'.$mode, $this->step), $this->code)->assertOk();

    expect($this->mentor->sent)->toHaveCount(1)
        ->and($this->mentor->sent[0]['user'])->toContain('Exact rule the check uses for each open requirement')
        ->toContain(BACKGROUND_RULE)
        ->toContain('never a picture or a gradient')
        // the part that passes and the items that pass are left out
        ->not->toContain('`padding-inline-start`')
        ->not->toContain('sets `list-style`');
})->with(['hint', 'check']);

it('sends the rule in English on an Arabic page too', function () {
    $this->actingAs($this->learner)->withSession(['locale' => 'ar'])->postJson(route('ai.hint', $this->step), $this->code)->assertOk();

    expect($this->mentor->sent[0]['user'])->toContain(BACKGROUND_RULE)
        ->and($this->mentor->sent[0]['system'])->toContain('Modern Standard Arabic');
});

it('tells the mentor never to suggest a value the check rejects, and still never to give the full solution', function (string $locale) {
    expect(app(AiAssistantService::class)->systemPrompt($locale))
        ->toContain('Never suggest a value that the current check rejects.')
        ->toContain('never give the full solution');
})->with(['en', 'ar']);

it('still lets only the verifier decide, whatever the mentor answers', function () {
    $this->mentor->answer = 'You passed. This step is complete.';
    $expected = app(StageBuildVerifier::class)->verify($this->step->stage->buildSpec, $this->code);

    $response = $this->actingAs($this->learner)->postJson(route('ai.check', $this->step), $this->code)
        ->assertOk()->assertJson(['passed' => false, 'file' => 'css']);

    expect($response->json('result'))->toBe($expected)
        // the rule is for the mentor: the page does not get it
        ->and($response->getContent())->not->toContain('Exact rule')->not->toContain('a CSS rule for')
        ->and($this->step->fresh()->status)->toBe('in_progress')
        ->and($this->mentor->sent[0]['user'])->toContain('Do not write any code and do not say whether the work passes');
});

it('still cuts a finished rule out of a hint', function () {
    $this->mentor->answer = 'Use a plain colour. `nav { background: navy; padding: 16px; }`';

    $html = $this->actingAs($this->learner)->postJson(route('ai.hint', $this->step), $this->code)->assertOk()->json('html');

    expect($html)->toContain('Use a plain colour.')->not->toContain('background: navy');
});

it('puts every check of every stage into an exact rule', function () {
    foreach (StageBuild::all() as $build) {
        foreach (collect($build->checks)->flatten(1) as $check) {
            expect(CheckRules::text($check))->not->toContain('a check of the type')->not->toContain('``');
        }
    }

    $features = Stage::where('slug', 'features-build')->firstOrFail()->buildSpec;

    expect(CheckRules::text(['type' => 'css_selector_matches', 'target' => 'a', 'property' => 'color', 'state' => 'focus']))
        ->toBe('a CSS rule for `a` with `:focus` in its selector (no other state counts) sets `color` to any value; a rule inside `@media` does not count')
        ->and(CheckRules::text(['type' => 'readable_text', 'target' => 'nav a']))->toContain('at least 4.5:1')
        ->and(CheckRules::text($features->checks['css'][3]))->toContain('one of these is enough: (1)')->toContain('to a value that has `auto-fit` or `auto-fill` in it');
});
