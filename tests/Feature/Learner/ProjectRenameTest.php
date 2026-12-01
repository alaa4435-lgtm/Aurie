<?php

use Database\Seeders\StageSeeder;
use Database\Seeders\TemplateSeeder;

/**
 * A rename validation message ("title.required" is one key with a dot, so read it from the array).
 */
function renameMessage(string $rule, ?string $locale = null): string
{
    return trans('requests.update_project', [], $locale)[$rule] ?? '';
}

beforeEach(function () {
    $this->withoutVite();
    $this->seed([TemplateSeeder::class, StageSeeder::class]);

    $this->learner = workspaceLearner();
    $this->project = workspaceProject($this->learner);
});

// ───────────────────────── Saving ─────────────────────────

it('lets the owner rename a project and returns to the same page', function () {
    $this->actingAs($this->learner)
        ->from(route('projects.index'))
        ->patch(route('projects.update', $this->project), ['title' => '  My Shiny Portfolio  '])
        ->assertRedirect(route('projects.index'))
        ->assertSessionHasNoErrors();

    expect($this->project->fresh()->title)->toBe('My Shiny Portfolio');
});

it('returns the project as json for json callers', function () {
    $this->actingAs($this->learner)
        ->patchJson(route('projects.update', $this->project), ['title' => 'Renamed'])
        ->assertOk()
        ->assertJsonPath('data.title', 'Renamed');
});

it('does not let another learner rename the project', function () {
    $this->actingAs(workspaceLearner())
        ->patch(route('projects.update', $this->project), ['title' => 'Stolen'])
        ->assertForbidden();

    expect($this->project->fresh()->title)->not->toBe('Stolen');
});

it('sends guests to log in', function () {
    $this->patch(route('projects.update', $this->project), ['title' => 'Guest'])
        ->assertRedirect(route('login'));
});

it('refuses an empty or too long name and keeps the old one', function (string $title, string $messageKey) {
    $old = $this->project->title;

    $this->actingAs($this->learner)
        ->from(route('projects.index'))
        ->patch(route('projects.update', $this->project), ['title' => $title, 'project_id' => $this->project->id])
        ->assertRedirect(route('projects.index'))
        ->assertSessionHasErrorsIn('renameProject', ['title' => renameMessage($messageKey)]);

    expect($this->project->fresh()->title)->toBe($old);
})->with([
    'empty' => ['   ', 'title.required'],
    'too long' => [str_repeat('a', 256), 'title.max'],
]);

// ───────────────────────── The pencil ─────────────────────────

it('shows the name with a pencil and a hidden rename form on the projects page, dashboard and roadmap', function (string $page) {
    $url = match ($page) {
        'projects' => route('projects.index'),
        'dashboard' => $this->learner->dashboardUrl(),
        'roadmap' => route('projects.show', $this->project),
    };

    $html = $this->actingAs($this->learner)->get($url)->assertOk()->getContent();

    expect($html)->toContain('data-title-editor')
        ->toContain('aria-label="'.e(__('project.rename').': '.$this->project->title).'"')
        ->toContain('action="'.route('projects.update', $this->project).'"')
        ->toContain('name="_method" value="PATCH"')
        // closed by default with the hidden CLASS (the attribute would lose to Tailwind's `flex`)
        ->toMatch('/class="relative z-10 min-w-0 flex-wrap items-center gap-1\.5 hidden" data-title-form/')
        ->toMatch('/class="min-w-0 items-center gap-1 flex" data-title-view/')
        ->toContain('class="relative z-10 hidden h-8 w-8')
        ->not->toMatch('/<(?:form|div)[^>]*data-title-(?:form|view)[^>]*\shidden(?:[\s>=])/')
        ->toContain(__('project.rename_save'))
        ->toContain(__('project.rename_cancel'));
})->with(['projects', 'dashboard', 'roadmap']);

it('reopens the editor with the error after a failed rename, only for that project', function () {
    $other = workspaceProject($this->learner, 'landing-page');

    $html = $this->actingAs($this->learner)
        ->from(route('projects.index'))
        ->followingRedirects()
        ->patch(route('projects.update', $this->project), ['title' => '', 'project_id' => $this->project->id])
        ->getContent();

    expect($html)->toContain('id="project-title-'.$this->project->id.'-error"')
        ->toContain(renameMessage('title.required'))
        ->toContain('aria-invalid="true" aria-describedby="project-title-'.$this->project->id.'-error"')
        ->not->toContain('id="project-title-'.$other->id.'-error"');
});

it('escapes the project name', function () {
    $this->project->update(['title' => '<script>alert(1)</script>']);

    $this->actingAs($this->learner)->get(route('projects.index'))
        ->assertDontSee('<script>alert(1)</script>', false)
        ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false);
});

it('has the rename text in both languages', function () {
    foreach (['project.rename', 'project.rename_save', 'project.rename_cancel'] as $key) {
        expect(trans($key, [], 'en'))->not->toBe($key)
            ->and(trans($key, [], 'ar'))->not->toBe($key)
            ->and(trans($key, [], 'ar'))->not->toBe(trans($key, [], 'en'));
    }

    foreach (['title.required', 'title.string', 'title.max'] as $rule) {
        expect(renameMessage($rule, 'en'))->not->toBeEmpty()
            ->and(renameMessage($rule, 'ar'))->not->toBeEmpty()
            ->and(renameMessage($rule, 'ar'))->not->toBe(renameMessage($rule, 'en'));
    }
});
