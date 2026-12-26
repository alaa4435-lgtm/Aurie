<?php

use App\ActivityAction;
use App\Http\Requests\Admin\StageResourceRequest;
use App\Models\ActivityLog;
use App\Models\Stage;
use App\Models\StageGuide;
use App\Models\StageResource;
use App\Models\User;
use Database\Seeders\StageGuideSeeder;
use Database\Seeders\StageSeeder;
use Database\Seeders\TemplateSeeder;
use Illuminate\Support\Arr;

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
        ->assertSee('data-ask-delete', false)
        ->assertDontSee('<dialog', false);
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
        ->assertSessionHas('toast', __('admin.saved'));

    $guide->refresh();
    expect($guide->objective_ar)->toBe('ابنِ رأس الصفحة.')
        ->and($guide->concepts_en)->toBe(['The header element', 'Links'])
        ->and($guide->concepts_ar)->toBe(['عنصر الرأس', 'الروابط'])
        ->and($guide->estimated_minutes)->toBe(20)
        ->and($guide->lessons)->toBe([['title_en' => 'Kept']]);

    $this->assertDatabaseHas('activity_logs', ['user_id' => $this->admin->id, 'action' => ActivityAction::GuideUpdated->value]);
});

it('keeps the arabic letter meem whole when it splits the lines', function () {
    $stage = adminGuideStage();

    $this->actingAs($this->admin)
        ->put(route('admin.content.guide.update', $stage), guideForm(['concepts_ar' => "قائمة\r\nعنصر مهم"]))
        ->assertSessionHasNoErrors()
        ->assertRedirect();

    expect($stage->guide()->first()->concepts_ar)->toBe(['قائمة', 'عنصر مهم']);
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

it('shows where the stage is: breadcrumb, project and stage number', function () {
    $stage = adminGuideStage();

    $this->actingAs($this->admin)->get(route('admin.content.edit', $stage))->assertOk()
        ->assertSee('aria-label="'.__('admin.content.breadcrumb').'"', false)
        ->assertSee('href="'.route('admin.content.index').'"', false)
        ->assertSee('aria-current="page">'.e($stage->localizedTitle()).'</span>', false)
        ->assertSee(__('admin.content.stage_number', ['number' => $stage->template ? intdiv($stage->order + 1, 2) : 0]))
        ->assertSee('title="العربية"', false)
        ->assertSee('data-save-all aria-keyshortcuts="Control+S Meta+S"', false)
        ->assertDontSee(__('admin.content.back'));
});

it('shows one form with the language switch, the section tabs and every field', function () {
    $stage = adminGuideStage();
    StageGuide::factory()->for($stage)->create();
    $resource = StageResource::factory()->for($stage)->create();

    $html = $this->actingAs($this->admin)->get(route('admin.content.edit', $stage))->assertOk()
        ->assertSee('data-language-switch', false)
        ->assertSee('data-empty-dot="ar"', false)
        ->assertSee('data-unsaved', false)
        ->assertSee(__('admin.save_all'))
        ->assertSee(__('admin.content.add_resource'))
        ->assertDontSee(__('admin.save'))
        ->assertDontSee('sort_order', false)
        ->getContent();

    foreach (['en', 'ar'] as $locale) {
        expect($html)->toContain('data-set-lang="'.$locale.'"');
    }

    // A guide without lessons has no Lessons tab (LessonTextsTest covers it), one without a workspace no Workspace tab
    expect($html)->not->toContain('data-set-section="lessons"');

    foreach (array_diff(array_keys(__('admin.content.tabs')), ['lessons', 'workspace']) as $section) {
        expect($html)->toContain('data-set-section="'.$section.'"')->toContain('id="panel-'.$section.'"');
    }

    // Only sections with something to edit have a tab, in this order
    expect(array_keys(__('admin.content.tabs')))->toBe(['objective', 'requirements', 'lessons', 'workspace', 'resources'])
        ->and($html)->not->toContain('data-panel="checks"');

    foreach (['objective', 'concepts', 'requirements'] as $field) {
        expect($html)->toMatch('/<textarea[^>]*name="'.$field.'_ar"[^>]*dir="rtl"/')
            ->toMatch('/<textarea[^>]*name="'.$field.'_en"[^>]*dir="ltr"/');
    }

    expect(substr_count($html, route('admin.content.guide.update', $stage)))->toBe(1)
        ->and($html)->toContain('name="resources['.$resource->id.'][title_ar]"')
        ->not->toContain(route('admin.content.resources.update', [$stage, $resource]));
});

/**
 * One row of the stage editor's resource list.
 *
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function resourceRow(?StageResource $resource = null, array $overrides = []): array
{
    return [
        'id' => $resource?->id,
        'title_en' => $resource->title_en ?? 'New resource',
        'title_ar' => $resource->title_ar ?? 'مصدر جديد',
        'url' => $resource->url ?? 'https://example.com/new',
        'type' => $resource->type ?? 'video',
        ...$overrides,
    ];
}

it('saves the guide, edits, additions, deletions and the new order together', function () {
    $stage = adminGuideStage('Header guide');
    StageGuide::factory()->for($stage)->create();
    [$first, $second, $third] = array_map(
        fn (int $place): StageResource => StageResource::factory()->for($stage)->create(['title_en' => "Resource {$place}", 'sort_order' => $place]),
        [1, 2, 3],
    );

    $this->actingAs($this->admin)->put(route('admin.content.guide.update', $stage), guideForm([
        'resources' => [
            'new-1' => resourceRow(),
            $third->id => resourceRow($third),
            $first->id => resourceRow($first, ['title_en' => 'Renamed', 'title_ar' => 'اسم جديد']),
        ],
        'deleted_resources' => [$second->id],
    ]))->assertSessionHasNoErrors()->assertRedirect(route('admin.content.edit', $stage));

    expect($stage->resources()->pluck('title_en')->all())->toBe(['New resource', 'Resource 3', 'Renamed'])
        ->and($stage->resources()->pluck('sort_order')->all())->toBe([1, 2, 3])
        ->and($first->fresh()->title_ar)->toBe('اسم جديد')
        ->and($stage->guide()->first()->objective_en)->toBe('Build the page header.');
    $this->assertModelMissing($second);

    $logged = ActivityLog::query()->orderBy('id')->get()->map(fn (ActivityLog $log): array => [$log->getRawOriginal('action'), $log->description])->all();
    expect($logged)->toBe([
        [ActivityAction::GuideUpdated->value, 'Header guide'],
        [ActivityAction::ResourceDeleted->value, 'Header guide · Resource 2'],
        [ActivityAction::ResourceAdded->value, 'Header guide · New resource'],
        [ActivityAction::ResourceUpdated->value, 'Header guide · Renamed'],
        [ActivityAction::ResourceUpdated->value, 'Header guide'],
    ]);
});

it('logs nothing when nothing changed', function () {
    $stage = adminGuideStage();
    $resource = StageResource::factory()->for($stage)->create();
    $form = guideForm(['resources' => [$resource->id => resourceRow($resource)]]);

    $this->actingAs($this->admin)->put(route('admin.content.guide.update', $stage), $form)->assertSessionHasNoErrors();
    $count = ActivityLog::query()->count();
    $this->put(route('admin.content.guide.update', $stage), $form)->assertSessionHas('toast');

    expect($count)->toBe(1)->and(ActivityLog::query()->count())->toBe($count);
});

it('leaves the resources alone when the form has none, and skips an untouched new row', function () {
    $stage = adminGuideStage();
    $resource = StageResource::factory()->for($stage)->create();

    $this->actingAs($this->admin)->put(route('admin.content.guide.update', $stage), guideForm())->assertSessionHasNoErrors();
    $this->assertModelExists($resource);

    $this->put(route('admin.content.guide.update', $stage), guideForm(['resources' => [
        'new-1' => ['id' => '', 'title_en' => '', 'title_ar' => '', 'url' => '', 'type' => 'article'],
    ]]))->assertSessionHasNoErrors();
    expect($stage->resources()->count())->toBe(1);
});

it('never touches a resource of another stage', function () {
    $stage = adminGuideStage('First');
    $other = StageResource::factory()->for(adminGuideStage('Second'))->create(['title_en' => 'Theirs']);

    $this->actingAs($this->admin)
        ->put(route('admin.content.guide.update', $stage), guideForm(['resources' => [$other->id => resourceRow($other, ['title_en' => 'Mine'])]]))
        ->assertSessionHasErrors("resources.{$other->id}.id");
    $this->put(route('admin.content.guide.update', $stage), guideForm(['deleted_resources' => [$other->id]]))->assertSessionHasNoErrors();

    expect($other->fresh()->title_en)->toBe('Theirs');
});

it('keeps every unsaved edit after a failed save and shows the error in its row', function () {
    $stage = adminGuideStage();
    StageGuide::factory()->for($stage)->create();
    $kept = StageResource::factory()->for($stage)->create(['title_en' => 'Kept', 'sort_order' => 1]);
    $deleted = StageResource::factory()->for($stage)->create(['title_en' => 'Gone', 'sort_order' => 2]);

    $html = $this->actingAs($this->admin)
        ->from(route('admin.content.edit', $stage))
        ->followingRedirects()
        ->put(route('admin.content.guide.update', $stage), guideForm([
            'concepts_en' => "Typed one\nTyped two",
            'resources' => ['new-1' => resourceRow(null, ['url' => 'javascript:alert(1)']), $kept->id => resourceRow($kept)],
            'deleted_resources' => [$deleted->id],
        ]))
        ->assertOk()
        ->assertSee("Typed one\nTyped two")
        ->assertSee('id="resource-new-1-url-error"', false)
        ->getContent();

    expect(strpos($html, 'data-resource-row="new-1"'))->toBeLessThan(strpos($html, 'data-resource-row="'.$kept->id.'"'))
        ->and($html)->toMatch('/data-resource-row="'.$deleted->id.'"[^>]*data-deleted/');
    $this->assertModelExists($deleted);
});

it('does not let a learner open or save the editor', function () {
    $stage = adminGuideStage();
    $resource = StageResource::factory()->for($stage)->create();

    $this->actingAs(User::factory()->create())->get(route('admin.content.edit', $stage))->assertForbidden();
    $this->put(route('admin.content.guide.update', $stage), guideForm(['deleted_resources' => [$resource->id]]))->assertForbidden();
    $this->assertModelExists($resource);
});

it('has the seeded text and resources as the original of every guide', function () {
    $this->seed([TemplateSeeder::class, StageSeeder::class, StageGuideSeeder::class]);

    foreach (Stage::guides()->with(['template', 'guide', 'resources' => fn ($query) => $query->orderBy('sort_order')])->get() as $stage) {
        $original = StageGuideSeeder::original($stage);

        foreach (['objective', 'concepts', 'requirements'] as $field) {
            foreach (['en', 'ar'] as $locale) {
                expect($original['guide']["{$field}_{$locale}"])->toBe($stage->guide->{"{$field}_{$locale}"});
            }
        }

        expect($stage->resources->map->only(['title_en', 'title_ar', 'url', 'type'])->all())->toEqual($original['resources']);

        // Nothing is edited yet: nothing to restore
        $html = $this->actingAs($this->admin)->get(route('admin.content.edit', $stage))->assertOk()->getContent();
        expect($html)->not->toContain('name="restore_resources"')
            ->and(preg_match_all('/data-edited-badge="(objective|concepts|requirements)_/', $html))->toBe(6)
            ->and(preg_match_all('/<span class="[^"]*\bhidden\b[^"]*" data-edited-badge="(objective|concepts|requirements)_/', $html))->toBe(6);
    }

    expect(StageGuideSeeder::original(Stage::builds()->firstOrFail()))->toBeNull()
        ->and(StageGuideSeeder::original(Stage::guides()->firstOrFail()->forceFill(['slug' => 'new-guide'])))->toBeNull();
});

it('offers the original of a text the admin changed', function () {
    $this->seed([TemplateSeeder::class, StageSeeder::class, StageGuideSeeder::class]);
    $stage = Stage::guides()->where('slug', 'navbar-guide')->firstOrFail();
    $original = $stage->guide->objective_en;
    $stage->guide->update(['objective_en' => 'Something else.']);

    $html = $this->actingAs($this->admin)->get(route('admin.content.edit', $stage))->assertOk()
        ->assertSee('data-default="'.e($original).'"', false)->getContent();

    expect($html)->toMatch('/<button type="button" data-reset-text="objective_en" class="(?![^"]*\bhidden\b)/')
        ->toMatch('/<button type="button" data-reset-text="objective_ar" class="[^"]*\bhidden\b/');
});

it('restores the original resources and only them', function () {
    $this->seed([TemplateSeeder::class, StageSeeder::class, StageGuideSeeder::class]);
    $stage = Stage::guides()->where('slug', 'navbar-guide')->firstOrFail();
    $saved = fn () => $stage->resources()->orderBy('sort_order')->get()->map->only(['id', 'title_en', 'title_ar', 'url', 'type', 'sort_order'])->all();
    $before = $saved();
    $kept = $stage->resources()->orderBy('sort_order')->first();
    $kept->update(['title_en' => 'Changed', 'sort_order' => 9]);
    $stage->resources()->whereKeyNot($kept->id)->first()->delete();
    $added = StageResource::factory()->create(['stage_id' => $stage->id, 'url' => 'https://example.com/added']);
    $elsewhere = StageResource::query()->where('stage_id', '!=', $stage->id)->count();

    $this->actingAs($this->admin)->get(route('admin.content.edit', $stage))->assertSee('name="restore_resources"', false);
    $this->put(route('admin.content.guide.update', $stage), guideForm(['restore_resources' => '1', 'resources' => ['x' => ['title_en' => 'Ignored', 'title_ar' => 'Ignored', 'url' => 'https://example.com/ignored', 'type' => 'article']]]))
        ->assertSessionHasNoErrors();

    expect(array_map(fn (array $row) => Arr::except($row, 'id'), $saved()))->toBe(array_map(fn (array $row) => Arr::except($row, 'id'), $before))
        ->and($saved()[0]['id'])->toBe($kept->id)
        ->and(StageResource::query()->where('stage_id', '!=', $stage->id)->count())->toBe($elsewhere)
        ->and($stage->guide()->first()->objective_en)->toBe('Build the page header.');
    $this->assertModelMissing($added);
});

it('leaves the resources alone when a stage has no original', function () {
    $this->seed([TemplateSeeder::class, StageSeeder::class]);
    $stage = tap(Stage::guides()->firstOrFail())->update(['slug' => 'new-guide']);
    $resource = StageResource::factory()->create(['stage_id' => $stage->id]);

    $this->actingAs($this->admin)->put(route('admin.content.guide.update', $stage), guideForm(['restore_resources' => '1']))->assertSessionHasNoErrors();

    $this->assertModelExists($resource);
});
