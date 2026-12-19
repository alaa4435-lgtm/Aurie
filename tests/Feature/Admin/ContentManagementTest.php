<?php

use App\ActivityAction;
use App\Http\Requests\Admin\StageResourceRequest;
use App\Models\Stage;
use App\Models\StageGuide;
use App\Models\StageResource;
use App\Models\User;
use Database\Seeders\StageGuideSeeder;
use Database\Seeders\StageSeeder;
use Database\Seeders\TemplateSeeder;

beforeEach(function () {
    $this->withoutVite();
    $this->admin = User::factory()->admin()->create();
});

/**
 * A valid guide form, as the textarea sends it (one item per line).
 *
 * @return array<string, mixed>
 */
function guideForm(array $overrides = []): array
{
    return [
        'objective_en' => 'Build the page header.',
        'objective_ar' => 'ابنِ رأس الصفحة.',
        'concepts_en' => "The header element\n\n  Links  \n",
        'concepts_ar' => "عنصر الرأس\nالروابط",
        'requirements_en' => 'A logo',
        'requirements_ar' => 'شعار',
        'estimated_minutes' => 20,
        ...$overrides,
    ];
}

it('lists every guide stage by template', function () {
    $this->seed([TemplateSeeder::class, StageSeeder::class, StageGuideSeeder::class]);

    $response = $this->actingAs($this->admin)->get(route('admin.content.index'))->assertOk()
        ->assertSee(__('admin.content.stage_zero'))
        ->assertSee(__('catalog.templates.portfolio.name'));

    Stage::guides()->get()->each(fn (Stage $stage) => $response->assertSee(route('admin.content.edit', $stage), false));
});

it('shows the stage titles in the current language', function () {
    $this->seed([TemplateSeeder::class, StageSeeder::class, StageGuideSeeder::class]);
    $navbar = Stage::guides()->where('slug', 'navbar-guide')->firstOrFail();

    $this->actingAs($this->admin)->withSession(['locale' => 'ar']);
    app()->setLocale('ar');

    $this->get(route('admin.content.index'))->assertOk()
        ->assertSee(__('catalog.stages.navbar'))
        ->assertDontSee($navbar->title);

    $this->get(route('admin.content.edit', $navbar))->assertOk()
        ->assertSee('<title>'.__('catalog.stages.navbar').' | ', false);
});

it('opens the edit page of a guide with its text in both languages', function () {
    $stage = adminGuideStage('Header guide');
    StageGuide::factory()->for($stage)->create(['objective_en' => 'Learn headers', 'objective_ar' => 'تعلّم الرؤوس', 'concepts_en' => ['One', 'Two']]);
    StageResource::factory()->for($stage)->create(['title_en' => 'MDN header']);

    $this->actingAs($this->admin)->get(route('admin.content.edit', $stage))
        ->assertOk()
        ->assertSee('Learn headers')
        ->assertSee('تعلّم الرؤوس')
        ->assertSee("One\nTwo")
        ->assertSee('MDN header')
        ->assertSee('<dialog id="delete-resource-', false);
});

it('has no content page for a build stage', function () {
    $stage = adminGuideStage();
    $stage->update(['kind' => Stage::KIND_BUILD]);

    $this->actingAs($this->admin)->get(route('admin.content.edit', $stage))->assertNotFound();
});

it('saves the guide text, one list item per line, and keeps the lessons', function () {
    $stage = adminGuideStage();
    $guide = StageGuide::factory()->for($stage)->create(['lessons' => [['title_en' => 'Kept']]]);

    $this->actingAs($this->admin)
        ->put(route('admin.content.guide.update', $stage), guideForm())
        ->assertRedirect(route('admin.content.edit', $stage))
        ->assertSessionHas('status', __('admin.content.guide_saved'));

    $guide->refresh();
    expect($guide->objective_ar)->toBe('ابنِ رأس الصفحة.')
        ->and($guide->concepts_en)->toBe(['The header element', 'Links'])
        ->and($guide->concepts_ar)->toBe(['عنصر الرأس', 'الروابط'])
        ->and($guide->estimated_minutes)->toBe(20)
        ->and($guide->lessons)->toBe([['title_en' => 'Kept']]);

    $this->assertDatabaseHas('activity_logs', ['user_id' => $this->admin->id, 'action' => ActivityAction::GuideUpdated->value]);
});

it('creates the guide when the stage has none', function () {
    $stage = adminGuideStage();

    $this->actingAs($this->admin)->put(route('admin.content.guide.update', $stage), guideForm())->assertRedirect();

    expect($stage->guide()->first()?->requirements_en)->toBe(['A logo']);
});

it('validates the guide in both languages', function () {
    $stage = adminGuideStage();

    $this->actingAs($this->admin)
        ->from(route('admin.content.edit', $stage))
        ->put(route('admin.content.guide.update', $stage), guideForm(['objective_ar' => '', 'concepts_en' => "\n \n", 'estimated_minutes' => 0]))
        ->assertRedirect(route('admin.content.edit', $stage))
        ->assertSessionHasErrors(['objective_ar', 'concepts_en', 'estimated_minutes']);

    $this->actingAs($this->admin)
        ->withSession(['locale' => 'ar'])
        ->put(route('admin.content.guide.update', $stage), guideForm(['objective_ar' => '']))
        ->assertSessionHasErrors(['objective_ar' => trans('validation.required', ['attribute' => __('admin.fields.objective_ar', [], 'ar')], 'ar')]);
});

it('adds, edits and deletes a resource, and logs each change', function () {
    $stage = adminGuideStage();
    $form = ['title_en' => 'MDN: header', 'title_ar' => 'MDN: الرأس', 'url' => 'https://developer.mozilla.org/', 'type' => 'docs', 'sort_order' => ''];

    $this->actingAs($this->admin)->post(route('admin.content.resources.store', $stage), $form)
        ->assertRedirect(route('admin.content.edit', $stage));

    $resource = $stage->resources()->sole();
    expect($resource->type)->toBe('docs')->and($resource->sort_order)->toBe(0);

    $this->actingAs($this->admin)->put(route('admin.content.resources.update', [$stage, $resource]), [...$form, 'title_en' => 'MDN header', 'sort_order' => 3])
        ->assertRedirect(route('admin.content.edit', $stage));
    expect($resource->fresh()->title_en)->toBe('MDN header')->and($resource->fresh()->sort_order)->toBe(3);

    $this->actingAs($this->admin)->delete(route('admin.content.resources.destroy', [$stage, $resource]))
        ->assertRedirect(route('admin.content.edit', $stage));
    $this->assertModelMissing($resource);

    foreach ([ActivityAction::ResourceAdded, ActivityAction::ResourceUpdated, ActivityAction::ResourceDeleted] as $action) {
        $this->assertDatabaseHas('activity_logs', ['user_id' => $this->admin->id, 'action' => $action->value]);
    }
});

it('validates a resource into its own form', function () {
    $stage = adminGuideStage();
    $resource = StageResource::factory()->for($stage)->create();

    $this->actingAs($this->admin)
        ->put(route('admin.content.resources.update', [$stage, $resource]), ['title_en' => '', 'title_ar' => 'x', 'url' => 'javascript:alert(1)', 'type' => 'podcast'])
        ->assertSessionHasErrorsIn(StageResourceRequest::errorBagFor($resource->id), ['title_en', 'url', 'type']);

    $this->actingAs($this->admin)
        ->post(route('admin.content.resources.store', $stage), [])
        ->assertSessionHasErrorsIn(StageResourceRequest::errorBagFor(null), ['title_en', 'title_ar', 'url', 'type']);
});

it('only edits a resource through its own stage', function () {
    $resource = StageResource::factory()->for(adminGuideStage('First'))->create();
    $other = adminGuideStage('Second');

    $this->actingAs($this->admin)->delete(route('admin.content.resources.destroy', [$other, $resource]))->assertNotFound();
    $this->assertModelExists($resource);
});
