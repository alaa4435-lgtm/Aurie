<?php

use App\Support\GuideText;
use Database\Seeders\StageBuildSeeder;
use Database\Seeders\StageGuideSeeder;
use Database\Seeders\StageSeeder;
use Database\Seeders\TemplateSeeder;

beforeEach(function () {
    $this->withoutVite();
    $this->seed([TemplateSeeder::class, StageSeeder::class, StageGuideSeeder::class, StageBuildSeeder::class]);

    $this->learner = workspaceLearner();
    $this->project = workspaceProjectAtStageZeroBuild($this->learner);
    $this->build = workspaceStep($this->project, 'intro-web-dev-build');
});

function codePayload(): array
{
    $code = stageZeroPassingCode();

    return ['html' => $code['html_code'], 'css' => $code['css_code'], 'js' => $code['js_code']];
}

// ───────────────────────── Autosave ─────────────────────────

it('saves the three code fields exactly as typed', function () {
    $payload = ['html' => "  <h1>Hi</h1>\n", 'css' => '', 'js' => "// later\n"];

    $this->actingAs($this->learner)
        ->putJson(route('stage-progress.save', $this->build), $payload)
        ->assertOk()
        ->assertJsonStructure(['saved_at']);

    expect($this->build->fresh()->only(['html_code', 'css_code', 'js_code']))
        ->toBe(['html_code' => "  <h1>Hi</h1>\n", 'css_code' => '', 'js_code' => "// later\n"]);
});

it('keeps saving a completed build step', function () {
    $this->build->update(['status' => 'completed']);

    $this->actingAs($this->learner)
        ->putJson(route('stage-progress.save', $this->build), codePayload())
        ->assertOk();
});

it('rejects code over 100 KB', function (string $field) {
    $this->actingAs($this->learner)
        ->putJson(route('stage-progress.save', $this->build), [$field => str_repeat('a', 100 * 1024 + 1)])
        ->assertStatus(422)
        ->assertJsonPath("errors.{$field}.0", __('workspace.code_too_large', ['size' => 100]));

    expect($this->build->fresh()->{$field.'_code'})->toBeNull();
})->with(['html', 'css', 'js']);

it('refuses to save for another learner, a locked step, or a guest', function () {
    $this->actingAs(workspaceLearner())
        ->putJson(route('stage-progress.save', $this->build), codePayload())
        ->assertForbidden();

    $this->build->update(['status' => 'locked']);

    $this->actingAs($this->learner)
        ->putJson(route('stage-progress.save', $this->build), codePayload())
        ->assertForbidden();

    auth()->logout();

    $this->put(route('stage-progress.save', $this->build), codePayload())
        ->assertRedirect(route('login'));

    expect($this->build->fresh()->html_code)->toBeNull();
});

// ───────────────────────── Verify ─────────────────────────

it('verifies the code in the request and saves nothing', function () {
    $this->actingAs($this->learner)
        ->postJson(route('stage-progress.verify', $this->build), codePayload())
        ->assertOk()
        ->assertJsonPath('all_passed', true)
        ->assertJsonPath('tabs.html.passed', true)
        ->assertJsonPath('tabs.css.passed', true)
        ->assertJsonPath('tabs.js.passed', true)
        ->assertJsonCount(4, 'tabs.html.checks')
        ->assertJsonStructure(['tabs' => ['html' => ['passed', 'checks' => [['passed', 'message']]]], 'all_passed']);

    expect($this->build->fresh()->only(['html_code', 'css_code', 'js_code']))
        ->toBe(['html_code' => null, 'css_code' => null, 'js_code' => null]);
});

it('reports failed checks with their plain messages', function () {
    $this->actingAs($this->learner)
        ->postJson(route('stage-progress.verify', $this->build), ['html' => '', 'css' => '', 'js' => ''])
        ->assertOk()
        ->assertJsonPath('all_passed', false)
        ->assertJsonPath('tabs.html.passed', false)
        ->assertJsonPath('tabs.html.checks.0.passed', false)
        ->assertJsonPath('tabs.html.checks.0.message', 'Write a name for your page inside <title>.')
        ->assertJsonPath('tabs.html.checks.0.html', (string) GuideText::format('Write a name for your page inside <title>.'));
});

it('returns the check messages in arabic with their exact characters', function () {
    $this->actingAs($this->learner)
        ->withSession(['locale' => 'ar'])
        ->postJson(route('stage-progress.verify', $this->build), ['html' => '', 'css' => '', 'js' => ''])
        ->assertJsonPath('tabs.html.checks.1.message', 'صفحتك تحتاج عنواناً <h1> واحداً بالضبط.');

    // Logical character order: the sentence starts with ص (U+0635), not with its last letter
    expect(mb_substr('صفحتك تحتاج عنواناً <h1> واحداً بالضبط.', 0, 1))->toBe("\u{0635}");
});

it('refuses to verify for another learner, a locked step, or a guest', function () {
    $this->actingAs(workspaceLearner())
        ->postJson(route('stage-progress.verify', $this->build), codePayload())
        ->assertForbidden();

    $this->build->update(['status' => 'locked']);

    $this->actingAs($this->learner)
        ->postJson(route('stage-progress.verify', $this->build), codePayload())
        ->assertForbidden();

    auth()->logout();

    $this->post(route('stage-progress.verify', $this->build), codePayload())
        ->assertRedirect(route('login'));
});

it('rejects verify code over 100 KB with 422', function () {
    $this->actingAs($this->learner)
        ->postJson(route('stage-progress.verify', $this->build), ['js' => str_repeat('a', 100 * 1024 + 1)])
        ->assertStatus(422);
});

it('returns 404 when saving or verifying a guide step', function () {
    $guide = workspaceStep($this->project, 'intro-web-dev-guide');

    $this->actingAs($this->learner)->putJson(route('stage-progress.save', $guide), codePayload())->assertNotFound();
    $this->actingAs($this->learner)->postJson(route('stage-progress.verify', $guide), codePayload())->assertNotFound();
});
