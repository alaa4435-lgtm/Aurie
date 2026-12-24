<?php

use App\Models\GuideTextOverride;
use App\Models\Stage;
use App\Models\StageBuild;
use App\Models\StageGuide;
use App\Models\Template;
use App\Services\StageBuildVerifier;
use App\Support\GuideLessonTexts;
use Database\Seeders\StageBuildSeeder;
use Database\Seeders\StageGuideSeeder;
use Database\Seeders\StageSeeder;
use Database\Seeders\TemplateSeeder;

beforeEach(function () {
    $this->seed([TemplateSeeder::class, StageSeeder::class, StageGuideSeeder::class, StageBuildSeeder::class]);

    $templateId = Template::where('slug', 'portfolio')->value('id');
    $this->guideStage = Stage::where('template_id', $templateId)->where('slug', 'footer-guide')->firstOrFail();
    $this->build = Stage::where('template_id', $templateId)->where('slug', 'footer-build')->firstOrFail()->buildSpec;
});

/** The portfolio footer data migration, loaded fresh (a migration file returns a new object). */
function footerLinkMigration(): object
{
    return require database_path('migrations/2026_12_24_164140_use_any_link_in_portfolio_footer_guide.php');
}

function footerHtml(string $first, string $second): string
{
    return '<footer><a href="'.$first.'" target="_blank">One</a><a href="'.$second.'" target="_blank">Two</a>'
        .'<p>&copy; <span id="year"></span> Lulu</p></footer>';
}

/**
 * @return list<bool>
 */
function footerHtmlResults(StageBuild $build, string $html): array
{
    return array_column(app(StageBuildVerifier::class)->verify($build, ['html' => $html, 'css' => '', 'js' => ''])['tabs']['html']['checks'], 'passed');
}

it('asks for any link in the footer guide, not your own GitHub', function () {
    $lesson = StageGuide::where('stage_id', $this->guideStage->id)->firstOrFail()->lessons[0];

    expect($lesson['try_en'])->toBe('Change the first link to any website you like, for example https://example.com.')
        ->and($lesson['try_en'].$lesson['steps'][1]['text_en'].$lesson['steps'][2]['text_en'])->not->toContain('your GitHub')
        ->and($lesson['try_ar'])->toContain('https://example.com');
});

it('asks for any link in the footer workspace', function () {
    $text = json_encode([$this->build->instructions('en'), $this->build->starterFor('html'), $this->build->checks], JSON_UNESCAPED_SLASHES);

    expect($text)->toContain('https://example.com')
        ->not->toContain('your profiles')
        ->not->toContain('github.com');
});

it('accepts any full web address in the footer links', function (string $first, string $second) {
    expect(footerHtmlResults($this->build, footerHtml($first, $second)))->each->toBeTrue();
})->with([
    'example.com' => ['https://example.com', 'https://example.org/page'],
    'http and https' => ['http://example.com', 'https://www.youtube.com/'],
    'a GitHub link still works' => ['https://github.com/lulu', 'https://example.com'],
]);

it('refuses footer links without a full web address', function (string $href) {
    $results = footerHtmlResults($this->build, footerHtml('https://example.com', $href));

    expect($results[1])->toBeFalse()
        ->and($results[2])->toBeFalse();
})->with(['www.example.com', 'http', '#about', 'example.com']);

it('writes the footer texts as guide text overrides for an existing guide, in English and Arabic', function () {
    // An existing database: the guide was seeded before the new texts
    $guide = StageGuide::where('stage_id', $this->guideStage->id)->firstOrFail();
    $lessons = $guide->lessons;
    $lessons[0]['try_en'] = 'Put your own GitHub address in the first link.';
    unset($lessons[0]['key']); // old rows have no lesson key: it falls back to the title
    $guide->update(['lessons' => $lessons]);

    footerLinkMigration()->up();

    expect(GuideTextOverride::where('stage_id', $this->guideStage->id)->count())->toBe(8);

    $shown = GuideLessonTexts::applyTo($guide->fresh())->lessons[0];

    expect($shown['try_en'])->toBe('Change the first link to any website you like, for example https://example.com.')
        ->and($shown['try_ar'])->toBe('غيّر الرابط الأول إلى أي موقع تحبه، مثل https://example.com.')
        ->and($shown['steps'][2]['text_en'])->toContain('You do not need your own GitHub');

    footerLinkMigration()->down();

    expect(GuideTextOverride::where('stage_id', $this->guideStage->id)->count())->toBe(0);
});

it('keeps an override the admin already wrote', function () {
    GuideTextOverride::create([
        'stage_id' => $this->guideStage->id, 'lesson_key' => 'your-profiles', 'block_key' => 'lesson',
        'field' => 'try', 'locale' => 'en', 'text' => 'My own words.',
    ]);

    footerLinkMigration()->up();

    expect(GuideTextOverride::where(['stage_id' => $this->guideStage->id, 'field' => 'try', 'locale' => 'en'])->value('text'))->toBe('My own words.');
});
