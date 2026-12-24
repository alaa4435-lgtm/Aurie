<?php

use App\Models\Stage;
use App\Models\Template;
use App\Models\User;
use App\Services\ProjectGeneratorService;
use Database\Seeders\StageBuildSeeder;
use Database\Seeders\StageGuideSeeder;
use Database\Seeders\StageSeeder;
use Database\Seeders\TemplateSeeder;
use Dom\HTMLDocument;

/**
 * On Arabic pages, code inside Arabic sentences is shown left to right and isolated, so brackets, colons and
 * semicolons are never reordered.
 */
beforeEach(function () {
    $this->withoutVite();
    $this->seed([TemplateSeeder::class, StageSeeder::class, StageGuideSeeder::class, StageBuildSeeder::class]);
    $this->learner = User::factory()->create(['email_verified_at' => now()]);
    $this->learner->forceFill(['role' => 'learner', 'status' => 'active'])->save();
    $this->project = app(ProjectGeneratorService::class)->generate($this->learner, Template::where('slug', 'portfolio')->firstOrFail(), 'My Site');
});

it('shows the code in the arabic hero hint left to right and isolated', function () {
    $step = $this->project->stageProgress()->whereHas('stage', fn ($query) => $query->where('slug', 'hero-guide'))->firstOrFail();
    $step->update(['status' => 'in_progress']);

    $html = $this->actingAs($this->learner)->withSession(['locale' => 'ar'])
        ->get(route('stage-guide.show', [$this->project, $step->stage]))->assertSuccessful()->getContent();

    $document = HTMLDocument::createFromString($html, LIBXML_NOERROR);
    $hint = collect($document->querySelectorAll('[data-hint-panel]'))
        ->first(fn ($panel) => str_contains($panel->textContent, 'طبقة داكنة'));

    expect($document->documentElement->getAttribute('dir'))->toBe('rtl')
        ->and($hint)->not->toBeNull();

    $codes = collect($hint->querySelectorAll('code'))->mapWithKeys(fn ($code) => [$code->textContent => $code]);

    expect($codes->keys()->all())->toBe([
        'background-image: linear-gradient(rgba(0, 0, 0, 0.5), rgba(0, 0, 0, 0.5)), url("/images/guide/hero.svg");',
        'color: white',
    ]);

    $codes->each(fn ($code) => expect($code->getAttribute('dir'))->toBe('ltr')
        ->and($code->getAttribute('style'))->toContain('unicode-bidi: isolate'));
});

it('keeps every code chip and code block on an arabic guide page left to right', function () {
    $html = $this->actingAs($this->learner)->withSession(['locale' => 'ar'])
        ->get(route('stage-guide.show', [$this->project, Stage::where('slug', 'intro-web-dev-guide')->first()]))->assertSuccessful()->getContent();

    $document = HTMLDocument::createFromString($html, LIBXML_NOERROR);

    expect(collect($document->querySelectorAll('code, pre'))->reject(fn ($element) => $element->closest('[dir="ltr"]')))->toBeEmpty();
});
