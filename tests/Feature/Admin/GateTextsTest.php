<?php

use App\Models\Stage;
use App\Models\User;
use App\Support\GuideGateTexts;
use App\Support\GuideText;
use App\Support\StageEditorVersion;
use Database\Seeders\StageBuildSeeder;
use Database\Seeders\StageGuideSeeder;
use Database\Seeders\StageSeeder;
use Database\Seeders\TemplateSeeder;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;

/**
 * The guide's last screen, edited in the "Requirements" tab: its title and its checklist (stage_guides.gate_texts).
 */
beforeEach(function () {
    $this->withoutVite();
    $this->seed([TemplateSeeder::class, StageSeeder::class, StageGuideSeeder::class, StageBuildSeeder::class]);
    $this->stage = Stage::query()->where('slug', 'navbar-guide')->firstOrFail();
    $this->actingAs(User::factory()->admin()->create());
});

/**
 * @param  array<string, mixed>  $change
 */
function saveGate(array $change = [], array $without = []): TestResponse
{
    $guide = test()->stage->guide()->firstOrFail();
    $original = GuideGateTexts::originals($guide);
    $form = [
        ...$guide->only(['objective_en', 'objective_ar', 'estimated_minutes']),
        ...collect(['concepts_en', 'concepts_ar', 'requirements_en', 'requirements_ar'])->mapWithKeys(fn (string $field): array => [$field => implode("\n", $guide->{$field})])->all(),
        'gate_title_en' => $original['title']['en'], 'gate_title_ar' => $original['title']['ar'], 'gate_checklist' => $original['checklist'],
        ...$change,
    ];

    return test()->from(route('admin.content.edit', test()->stage))->put(route('admin.content.guide.update', test()->stage), Arr::except($form, $without));
}

/**
 * @return array<string, mixed>|null
 */
function savedGate(): ?array
{
    return test()->stage->guide()->firstOrFail()->gate_texts;
}

function gateScreen(Stage $stage, string $locale): string
{
    return Str::before(Str::after(test()->get(route('admin.content.preview', ['stage' => $stage, 'lang' => $locale]))->assertOk()->getContent(), 'id="workspace-heading"'), '<figure');
}

it('starts from exactly the title and lines that learners see, in every guide and language', function () {
    foreach (Stage::query()->has('guide')->with(['guide', 'template'])->get() as $stage) {
        $originals = GuideGateTexts::originals($stage->guide);

        foreach (GuideGateTexts::LOCALES as $locale) {
            $screen = gateScreen($stage, $locale);
            expect($screen)->toContain(e($originals['title'][$locale]))->and(substr_count($screen, '<li '))->toBe(count($originals['checklist']));

            foreach ($originals['checklist'] as $line) {
                expect($screen)->toContain((string) GuideText::format($line[$locale]));
            }
        }
    }
});

it('shows learners the new title and lines, in their order and language, and restores the originals', function () {
    $lines = [['en' => 'Second <b> `index.html`', 'ar' => 'سطر أول'], ['en' => 'First', 'ar' => 'سطر ثانٍ']];
    saveGate(['gate_title_en' => 'My own title', 'gate_checklist' => ['100' => $lines[0], '3' => $lines[1]]])->assertSessionHasNoErrors()->assertSessionHas('toast');

    expect(savedGate())->toEqual(['title' => ['en' => 'My own title'], 'checklist' => $lines])
        ->and(gateScreen($this->stage, 'en'))->toContain('My own title')->toContain('&lt;b&gt;')->not->toContain('<b>')
        ->and(gateScreen($this->stage, 'ar'))->toContain('ابنِ شريط التنقل')->toContain('سطر ثانٍ');

    // The same save again changes nothing; the originals again: nothing is kept
    $version = StageEditorVersion::of($this->stage);
    saveGate(['gate_title_en' => 'My own title', 'gate_checklist' => $lines]);
    expect(StageEditorVersion::of($this->stage))->toBe($version);
    saveGate()->assertSessionHasNoErrors();
    expect(savedGate())->toBeNull()->and(gateScreen($this->stage, 'en'))->toContain('Build the navigation bar');
});

it('refuses an empty title or line, no lines and more than 6', function (array $change, array $without, string $error) {
    saveGate($change, $without)->assertSessionHasErrors($error);
    expect(savedGate())->toBeNull();
})->with([
    'no Arabic title' => [['gate_title_ar' => ' '], [], 'gate_title_ar'],
    'a line without Arabic' => [['gate_checklist' => [['en' => 'Only English', 'ar' => '']]], [], 'gate_checklist.0.ar'],
    'no lines' => [[], ['gate_checklist'], 'gate_checklist'],
    'seven lines' => [['gate_checklist' => array_fill(0, 7, ['en' => 'a', 'ar' => 'ب'])], [], 'gate_checklist'],
    'a title that is too long' => [['gate_title_en' => str_repeat('a', 121)], [], 'gate_title_en'],
]);

it('keeps the unsaved lines and title when the save fails', function () {
    $this->followingRedirects();
    $html = saveGate(['gate_title_en' => 'Unsaved title', 'gate_title_ar' => '', 'gate_checklist' => ['7' => ['en' => 'Unsaved line', 'ar' => '']]])->assertOk()->getContent();
    $panel = Str::before(Str::after($html, 'id="panel-requirements"'), '<template id="gate-line-template">');

    expect($panel)->toContain('Unsaved title')->toContain('Unsaved line')->toContain('id="gate-line-0-ar-error"')->toContain('id="gate_title_ar-error"')
        ->and(substr_count($panel, 'data-checklist-line>'))->toBe(1);
});

it('leaves an edited last screen as it is when a form sends no texts for it', function () {
    saveGate(['gate_title_en' => 'Kept'])->assertSessionHasNoErrors();
    saveGate([], ['gate_title_en', 'gate_title_ar', 'gate_checklist'])->assertSessionHasNoErrors();
    expect(savedGate())->toBe(['title' => ['en' => 'Kept']]);
});

it('says that learners do not see the old requirements and concepts', function (string $locale) {
    $html = $this->withSession(['locale' => $locale])->get(route('admin.content.edit', $this->stage))->assertOk()->getContent();
    expect(substr_count($html, __('admin.content.not_shown', [], $locale)))->toBe(4);
})->with(['en', 'ar']);

it('writes nothing for an untouched last screen, in every guide', function () {
    foreach (Stage::query()->has('guide')->with(['guide', 'template'])->get() as $stage) {
        $this->stage = $stage;
        saveGate()->assertSessionHasNoErrors();
        expect(savedGate())->toBeNull($stage->slug);
    }
});
