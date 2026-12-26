<?php

use App\Models\Project;
use App\Models\Stage;
use App\Models\StageProgress;
use App\Models\User;
use App\Support\StageEditorVersion;
use Database\Seeders\StageBuildSeeder;
use Database\Seeders\StageGuideSeeder;
use Database\Seeders\StageSeeder;
use Database\Seeders\TemplateSeeder;

/**
 * What an administrator has not really saved never reaches a learner, what is saved reaches every learner at once, and
 * learners never see each other's pages.
 */
beforeEach(function () {
    $this->withoutVite();
    $this->seed([TemplateSeeder::class, StageSeeder::class, StageGuideSeeder::class, StageBuildSeeder::class]);
    $this->admin = User::factory()->admin()->create();
    $this->stage = Stage::query()->where('slug', 'hero-guide')->firstOrFail();
    $guide = $this->stage->guide;
    $this->form = [
        ...$guide->only(['objective_en', 'objective_ar', 'estimated_minutes']),
        ...collect(['concepts_en', 'concepts_ar', 'requirements_en', 'requirements_ar'])->mapWithKeys(fn (string $field) => [$field => implode("\n", $guide->{$field})])->all(),
        'objective_en' => 'Text nobody published',
    ];
});

/**
 * A project with every stage open.
 */
function openLearnerProject(User $learner): Project
{
    return tap(workspaceProject($learner), fn (Project $project) => $project->stageProgress()->update(['status' => StageProgress::STATUS_COMPLETED]));
}

it('never shows learners a text that was only checked, refused or in conflict', function () {
    $learner = workspaceLearner();
    $project = openLearnerProject($learner);
    $pages = [route('stage-guide.show', [$project, $this->stage]), route('workspace.show', [$project, $this->stage->build])];
    $update = route('admin.content.guide.update', $this->stage);
    $before = StageEditorVersion::of($this->stage);
    $workspace = ['instructions' => ['en' => ['In index.html: text nobody published']]];

    $this->actingAs($this->admin);
    $this->putJson(route('admin.content.guide.check', $this->stage), [...$this->form, 'workspace' => $workspace])->assertOk();
    $this->put($update, [...$this->form, 'workspace' => $workspace, 'objective_ar' => ''])->assertSessionHasErrors('objective_ar');
    $this->put($update, [...$this->form, 'workspace' => $workspace, 'loaded_version' => str_repeat('0', 40)])->assertSessionHas('stage_changed');

    expect(StageEditorVersion::of($this->stage))->toBe($before);

    foreach ($pages as $page) {
        $this->actingAs($learner)->get($page)->assertOk()->assertDontSee('ext nobody published');
    }
});

it('shows a saved text to every learner at once, and no learner the project of another', function () {
    [$first, $second] = [workspaceLearner(), workspaceLearner()];
    [$mine, $theirs] = [openLearnerProject($first), openLearnerProject($second)];
    $theirs->update(['title' => 'Private project of the second learner']);

    $this->actingAs($this->admin)->put(route('admin.content.guide.update', $this->stage), [...$this->form, 'objective_en' => 'Published just now'])->assertSessionHas('toast');

    foreach ([[$first, $mine], [$second, $theirs]] as [$learner, $project]) {
        $this->actingAs($learner)->get(route('stage-guide.show', [$project, $this->stage]))->assertOk()->assertSee('Published just now');
    }

    $this->actingAs($first)->get(route('learner.dashboard'))->assertOk()->assertDontSee('Private project of the second learner');

    foreach ([route('projects.show', $theirs), route('stage-guide.show', [$theirs, $this->stage]), route('workspace.show', [$theirs, $this->stage->build])] as $page) {
        $this->actingAs($first)->get($page)->assertForbidden();
    }
});
