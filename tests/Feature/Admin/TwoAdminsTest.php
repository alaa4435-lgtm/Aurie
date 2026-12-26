<?php

use App\ActivityAction;
use App\Models\ActivityLog;
use App\Models\Stage;
use App\Models\StageProgress;
use App\Models\StageResource;
use App\Models\User;
use App\Support\StageEditorVersion;
use Database\Seeders\StageBuildSeeder;
use Database\Seeders\StageGuideSeeder;
use Database\Seeders\StageSeeder;
use Database\Seeders\TemplateSeeder;
use Illuminate\Support\Facades\DB;

/**
 * Two administrators in the same stage editor: the second save is not silently written over the first one.
 */
beforeEach(function () {
    $this->withoutVite();
    $this->seed([TemplateSeeder::class, StageSeeder::class, StageGuideSeeder::class, StageBuildSeeder::class]);
    [$this->ada, $this->ben] = User::factory()->admin()->count(2)->create();
    $this->stage = Stage::query()->where('slug', 'navbar-guide')->firstOrFail();
    $guide = $this->stage->guide;
    $this->form = [
        ...$guide->only(['objective_en', 'objective_ar', 'estimated_minutes']),
        ...collect(['concepts_en', 'concepts_ar', 'requirements_en', 'requirements_ar'])->mapWithKeys(fn (string $field) => [$field => implode("\n", $guide->{$field})])->all(),
    ];
});

/**
 * The version the editor page carries.
 */
function openedVersion(string $html): string
{
    preg_match('/name="loaded_version" value="([a-f0-9]{40})"/', $html, $match);

    return $match[1];
}

it('keeps the first save, shows a warning with the second text, and saves it when asked again', function () {
    $edit = route('admin.content.edit', $this->stage);
    $save = route('admin.content.guide.update', $this->stage);
    $opened = openedVersion($this->actingAs($this->ben)->get($edit)->assertDontSee('data-stage-changed', false)->getContent());

    $this->actingAs($this->ada)->put($save, [...$this->form, 'loaded_version' => $opened, 'objective_en' => 'Text of Ada'])->assertSessionHas('toast');
    $this->actingAs($this->ben)->put($save, [...$this->form, 'loaded_version' => $opened, 'objective_en' => 'Text of Ben'])->assertRedirect($edit);

    expect($this->stage->guide()->first()->objective_en)->toBe('Text of Ada')
        ->and(ActivityLog::query()->where('action', ActivityAction::GuideUpdated->value)->pluck('user_id')->all())->toBe([$this->ada->id]);

    $html = $this->get($edit)->assertOk()->assertSee('data-stage-changed', false)->assertSee(__('admin.content.changed_title'))
        ->assertSee('Text of Ben')->assertSee($this->form['concepts_en'])->assertSee('data-saved="Text of Ada"', false)->getContent();

    // Saving once more is a decision
    $this->put($save, [...$this->form, 'loaded_version' => openedVersion($html), 'objective_en' => 'Text of Ben'])->assertSessionHas('toast');
    expect($this->stage->guide()->first()->objective_en)->toBe('Text of Ben');
    $this->get($edit)->assertDontSee('data-stage-changed', false);
});

it('notices a change in every part of the editor', function (Closure $change) {
    $opened = StageEditorVersion::of($this->stage);
    $change->call($this);

    expect(StageEditorVersion::of($this->stage))->not->toBe($opened);

    $this->actingAs($this->ben)->put(route('admin.content.guide.update', $this->stage), [...$this->form, 'loaded_version' => $opened, 'objective_en' => 'Text of Ben'])
        ->assertSessionHas('stage_changed');
    expect($this->stage->guide()->first()->objective_en)->not->toBe('Text of Ben');
})->with([
    'the guide' => [fn () => $this->stage->guide->update(['concepts_en' => ['One']])],
    'the workspace' => [fn () => $this->stage->build->buildSpec->update(['starter_css' => 'a {}'])],
    'the resources' => [fn () => StageResource::factory()->create(['stage_id' => $this->stage->id])],
    'a lesson text' => [fn () => DB::table('guide_text_overrides')->insert(['stage_id' => $this->stage->id, 'lesson_key' => 'x', 'block_key' => 'lesson', 'field' => 'title', 'locale' => 'en', 'text' => 'New', 'created_at' => now(), 'updated_at' => now()])],
]);

it('does not warn for another stage, a save sent twice, or a form without a version', function () {
    $save = route('admin.content.guide.update', $this->stage);
    $opened = StageEditorVersion::of($this->stage);
    Stage::query()->where('slug', 'about-guide')->firstOrFail()->guide->update(['objective_en' => 'Elsewhere']);
    $form = [...$this->form, 'loaded_version' => $opened, 'objective_en' => 'Text of Ben'];

    $this->actingAs($this->ben)->put($save, $form)->assertSessionHas('toast')->assertSessionMissing('stage_changed');
    $this->put($save, $form)->assertSessionMissing('stage_changed');
    $this->put($save, [...$this->form, 'objective_en' => 'No version'])->assertSessionMissing('stage_changed');

    expect($this->stage->guide()->first()->objective_en)->toBe('No version');
});

it('still compares with the first version after a field error', function () {
    $edit = route('admin.content.edit', $this->stage);
    $opened = StageEditorVersion::of($this->stage);
    $this->stage->guide->update(['objective_en' => 'Text of Ada']);

    $this->actingAs($this->ben)->from($edit)->put(route('admin.content.guide.update', $this->stage), [...$this->form, 'loaded_version' => $opened, 'objective_ar' => '']);

    expect(openedVersion($this->get($edit)->getContent()))->toBe($opened);
});

it('shows the new text to learners right after a save', function () {
    $learner = User::factory()->create();
    $project = adminProject($learner, ['template_id' => $this->stage->template_id]);
    $progress = fn (string $status) => ['project_id' => $project->id, 'stage_id' => $this->stage->id, 'status' => $status];
    StageProgress::create($progress(StageProgress::STATUS_IN_PROGRESS));
    $page = route('stage-guide.show', [$project, $this->stage]);

    $this->actingAs($learner)->get($page)->assertOk()->assertDontSee('Shown at once.');
    $this->actingAs($this->ada)->put(route('admin.content.guide.update', $this->stage), [...$this->form, 'objective_en' => 'Shown at once.'])->assertSessionHas('toast');
    $this->actingAs($learner)->get($page)->assertOk()->assertSee('Shown at once.');
});
