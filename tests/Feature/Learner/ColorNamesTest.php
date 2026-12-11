<?php

use App\Models\Stage;
use App\Models\StageBuild;
use App\Models\StageGuide;
use Database\Seeders\StageBuildSeeder;
use Database\Seeders\StageGuideSeeder;
use Database\Seeders\StageSeeder;
use Database\Seeders\TemplateSeeder;

beforeEach(function () {
    $this->seed([TemplateSeeder::class, StageSeeder::class, StageGuideSeeder::class, StageBuildSeeder::class]);
});

/** A hex colour such as #502d55 or #ccc (links like href="#about" are not colours). */
const HEX_COLOR = '/(?<![&\w])#(?:[0-9a-f]{6}|[0-9a-f]{3})\b/i';

it('teaches colors by name in every guide lesson, never as hex codes', function () {
    $guides = StageGuide::query()->whereNotNull('lessons')->get();

    expect($guides)->not->toBeEmpty();

    foreach ($guides as $guide) {
        foreach ($guide->lessons as $lesson) {
            // code, preview lines, notes, steps and challenges, in both languages
            expect(json_encode($lesson, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES))->not->toMatch(HEX_COLOR);
        }
    }
});

it('uses color names in every workspace hint and to-do message', function () {
    $builds = StageBuild::all();

    expect($builds)->not->toBeEmpty();

    foreach ($builds as $build) {
        expect($build->starter_html.$build->starter_css.$build->starter_js)->not->toMatch(HEX_COLOR)
            ->and(json_encode($build->checks, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES))->not->toMatch(HEX_COLOR)
            ->and(json_encode($build->instructions('en')).json_encode($build->instructions('ar'), JSON_UNESCAPED_UNICODE))->not->toMatch(HEX_COLOR);
    }
});

it('names the color in the stage 0 lesson and offers names to try', function () {
    $lesson = collect(Stage::where('slug', 'intro-web-dev-guide')->firstOrFail()->guide->lessons)
        ->first(fn (array $lesson): bool => $lesson['language'] === 'css');

    expect($lesson['code'])->toContain('color: purple;')
        ->and($lesson['try_en'])->toBe('Change purple to red, then to blue.')
        ->and(collect($lesson['explain_en'])->firstWhere('code', 'purple')['text'])->toContain('color names');
});
