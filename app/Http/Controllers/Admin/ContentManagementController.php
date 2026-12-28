<?php

namespace App\Http\Controllers\Admin;

use App\ActivityAction;
use App\Exceptions\StageChangedMeanwhile;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StageResourceRequest;
use App\Http\Requests\Admin\UpdateStageGuideRequest;
use App\Models\GuideLessonPreview;
use App\Models\GuideLessonStructure;
use App\Models\GuideTextOverride;
use App\Models\Project;
use App\Models\Stage;
use App\Models\StageBuild;
use App\Models\StageGuide;
use App\Models\StageProgress;
use App\Models\StageResource;
use App\Models\Template;
use App\Services\ActivityLogService;
use App\Services\ProjectProgressService;
use App\Services\StageCheckMatchService;
use App\Services\StageContentService;
use App\Support\AddedTodos;
use App\Support\GuideGateTexts;
use App\Support\GuideLessonPlan;
use App\Support\GuideLessonSteps;
use App\Support\GuideLessonTexts;
use App\Support\GuideText;
use App\Support\GuideTryGoals;
use App\Support\StageEditorVersion;
use App\Support\StageNames;
use App\Support\WorkspaceChecks;
use App\Support\WorkspaceSections;
use Database\Seeders\StageBuildSeeder;
use Database\Seeders\StageGuideSeeder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Stage guides and their learning resources (Phase 8). Only guide stages have this content.
 */
class ContentManagementController extends Controller
{
    public function __construct(private ActivityLogService $activity, private StageContentService $content) {}

    public function index(): View
    {
        $groups = Stage::query()
            ->guides()
            ->with(['template:id,name,slug', 'guide:id,stage_id,estimated_minutes'])
            ->withCount('resources')
            ->inRoadmapOrder()
            ->get()
            ->groupBy(fn (Stage $stage): int => $stage->template_id ?? 0)
            ->sortKeys();

        return view('admin.content.index', compact('groups'));
    }

    public function edit(Stage $stage): View
    {
        abort_unless($stage->isGuide(), 404);

        $stage->load(['template:id,name,slug', 'guide', 'resources' => fn ($query) => $query->orderBy('sort_order')->orderBy('id'), 'build.buildSpec']);

        $original = StageGuideSeeder::original($stage);

        return view('admin.content.edit', ['stage' => $stage, 'version' => StageEditorVersion::of($stage), 'originalGuide' => $stage->guide ? $original['guide'] ?? null : null, 'originalResources' => $this->originalResources($stage, $original['resources'] ?? null), 'resourceRows' => $this->editorRows($stage), 'lessons' => $this->lessonRows($stage), 'lessonPlan' => $this->lessonPlan($stage), 'gate' => $this->gateTexts($stage), 'stageName' => $this->stageName($stage), 'workspace' => $this->workspaceSections($stage)]);
    }

    /**
     * The name of the stage per language: the original, the saved one and the one to show (unsaved after a failed save);
     * and the projects it is used in, when they are more than one.
     *
     * @return array{names: array<string, array{original: string, saved: string, value: string}>, projects: list<string>}
     */
    private function stageName(Stage $stage): array
    {
        $part = $stage->partSlug();
        $names = [];

        foreach (StageNames::LOCALES as $locale) {
            $original = StageNames::original($part, $locale) ?? $stage->title;
            $saved = $stage->{'name_'.$locale} ?? $original;
            $names[$locale] = ['original' => $original, 'saved' => $saved, 'value' => session()->hasOldInput("stage_name_{$locale}") ? (string) old("stage_name_{$locale}") : $saved];
        }

        $projects = Stage::query()->guides()->whereNotNull('template_id')->where('slug', $stage->slug)->with('template:id,slug')->orderBy('template_id')->get()
            ->map(fn (Stage $same): string => __('catalog.templates.'.$same->template->slug.'.name'))->all();

        return ['names' => $names, 'projects' => count($projects) > 1 ? $projects : []];
    }

    /**
     * The last screen of the guide for the "Requirements" tab: the originals, the saved texts and the ones to show
     * (the unsaved ones after a failed save).
     *
     * @return array<string, array{title: array<string, string>, checklist: list<array<string, string>>}>|null
     */
    private function gateTexts(Stage $stage): ?array
    {
        if ($stage->guide === null) {
            return null;
        }

        $saved = GuideGateTexts::current($stage->guide);
        $lines = old('gate_checklist');

        return [
            'originals' => GuideGateTexts::originals($stage->guide),
            'saved' => $saved,
            'shown' => [
                'title' => collect($saved['title'])->map(fn (string $title, string $locale): string => session()->hasOldInput('gate_title_'.$locale) ? (string) old('gate_title_'.$locale) : $title)->all(),
                'checklist' => is_array($lines) && $lines !== []
                    ? array_map(fn (mixed $line): array => ['en' => (string) ($line['en'] ?? ''), 'ar' => (string) ($line['ar'] ?? '')], array_values($lines))
                    : $saved['checklist'],
            ],
        ];
    }

    /**
     * The guide as a learner sees it, with the saved texts, for the "Preview" button of the lessons tab.
     * The project and its steps exist in memory only: nothing is stored and nothing can be completed from here.
     */
    public function preview(Request $request, Stage $stage, ProjectProgressService $progress): View
    {
        abort_unless($stage->isGuide() && $stage->guide?->hasLessons(), 404);

        $locale = $request->query('lang');

        // This page only: the admin's own interface language stays as it is
        if (in_array($locale, GuideLessonTexts::LOCALES, true)) {
            app()->setLocale($locale);
        }

        $stage->load(['resources', 'build.buildSpec']);
        $template = $stage->template ?? Template::query()->orderBy('id')->firstOrFail();
        $steps = $template->projectStages()->map(fn (Stage $step): StageProgress => (new StageProgress([
            'stage_id' => $step->id,
            'status' => $step->is($stage) ? StageProgress::STATUS_IN_PROGRESS : StageProgress::STATUS_LOCKED,
        ]))->setRelation('stage', $step->is($stage) ? $stage : $step));
        $parts = $progress->groupIntoParts($steps);
        $current = $steps->firstWhere('stage_id', $stage->id);

        return view('learner.stage-guide.show', [
            'previewBackUrl' => route('admin.content.edit', $stage),
            'project' => (new Project)->setRelation('template', $template),
            'stage' => $stage,
            'guide' => GuideLessonTexts::applyTo($stage->guide),
            'progress' => $current,
            'part' => $parts->first(fn (array $part): bool => $part['guide']?->stage_id === $stage->id),
            'parts' => $parts,
            'partCount' => $parts->where('is_intro', false)->count(),
            'requiredTries' => $progress->requiredTries($current),
            'missingTries' => $progress->missingTries($current),
        ]);
    }

    /**
     * Saves the whole editor: the guide's text (the guide is created when the stage has none yet) and,
     * when they are sent, its resources in their new order.
     */
    public function updateGuide(UpdateStageGuideRequest $request, Stage $stage): RedirectResponse
    {
        abort_unless($stage->isGuide(), 404);

        try {
            $this->saveFrom($request, $stage, $request->validated('loaded_version'));
        } catch (StageChangedMeanwhile) {
            // The page opens again with this admin's text and the version saved now: saving once more is a decision.
            // The fields as they were typed: the form request has already split its lists into lines
            return to_route('admin.content.edit', $stage)->withInput(request()->except('loaded_version'))->with('stage_changed', true);
        }

        return to_route('admin.content.edit', $stage)->with('toast', __('admin.saved'));
    }

    /**
     * Asked by the editor just before "Save all" (stage-editor.js): the names the checks look for that this save would
     * remove, and the to-dos it makes required. Nothing is saved here.
     */
    public function checkGuide(UpdateStageGuideRequest $request, Stage $stage, StageCheckMatchService $matches): JsonResponse
    {
        abort_unless($stage->isGuide(), 404);

        try {
            ['lost' => $lost, 'required' => $required] = $matches->review($stage, fn () => $this->saveFrom($request, $stage));
        } catch (ValidationException $exception) {
            // Like the form's own errors: the save that follows shows them
            return response()->json(['errors' => $exception->errors()], 422);
        }

        if ($required !== null) {
            $required = [
                'confirmation' => $required['confirmation'],
                'learners' => __('admin.workspace.added.learners_now', ['count' => $required['learners']]),
                'todos' => array_map(fn (array $todo): array => [
                    'html' => (string) GuideText::format($todo['text']),
                    'untaught' => $todo['names'] === [] ? null : (string) GuideText::format(__('admin.workspace.added.untaught', ['names' => implode(' ', array_map(fn (string $name): string => '`'.$name.'`', $todo['names']))])),
                ], $required['todos']),
            ];
        }

        return response()->json([...($required === null ? [] : ['required' => $required]), 'lost' => array_map(fn (string $place): array => [
            'place' => __('admin.content.mismatch.'.$place),
            'names' => $lost[$place],
        ], array_keys($lost))]);
    }

    private function saveFrom(UpdateStageGuideRequest $request, Stage $stage, ?string $loadedVersion = null): void
    {
        $this->content->save($stage, $request->guideData(), $request->resourceRows(), $request->deletedResourceIds(), $request->user(), $request->lessonTexts(), $request->lessonSteps(), $request->lessonCodes(), $request->lessonPreviews(), $request->workspace(), $request->restoresResources(), $loadedVersion, $request->lessonPlan(), $request->gateTexts(), $request->stageNames());
    }

    public function storeResource(StageResourceRequest $request, Stage $stage): RedirectResponse
    {
        abort_unless($stage->isGuide(), 404);

        $resource = $stage->resources()->create($this->resourceData($request));
        $this->activity->log(ActivityAction::ResourceAdded, $request->user(), $stage->title.' · '.$resource->title_en);

        return to_route('admin.content.edit', $stage)->with('status', __('admin.content.resource_added'));
    }

    public function updateResource(StageResourceRequest $request, Stage $stage, StageResource $resource): RedirectResponse
    {
        $resource->update($this->resourceData($request));
        $this->activity->log(ActivityAction::ResourceUpdated, $request->user(), $stage->title.' · '.$resource->title_en);

        return to_route('admin.content.edit', $stage)->with('status', __('admin.content.resource_saved'));
    }

    public function destroyResource(Request $request, Stage $stage, StageResource $resource): RedirectResponse
    {
        $resource->delete();
        $this->activity->log(ActivityAction::ResourceDeleted, $request->user(), $stage->title.' · '.$resource->title_en);

        return to_route('admin.content.edit', $stage)->with('status', __('admin.content.resource_deleted'));
    }

    /**
     * @return array{title_en: string, title_ar: string, url: string, type: string, sort_order: int}
     */
    private function resourceData(StageResourceRequest $request): array
    {
        return [...$request->validated(), 'sort_order' => (int) ($request->validated('sort_order') ?? 0)];
    }

    /**
     * The rows of the resource list. After a failed save they are the admin's unsaved rows, in their order,
     * then the saved resources the form did not hold (marked as deleted there, or added meanwhile).
     *
     * @return list<array{key: string, saved: StageResource|null, values: array<string, mixed>, deleted: bool}>
     */
    private function editorRows(Stage $stage): array
    {
        $saved = $stage->resources->keyBy('id');
        $deletedIds = array_map('intval', (array) old('deleted_resources', []));
        $rows = [];

        foreach ((array) old('resources', []) as $key => $values) {
            $rows[] = ['key' => (string) $key, 'saved' => $saved->pull((int) ($values['id'] ?? 0)), 'values' => $values, 'deleted' => false];
        }

        foreach ($saved as $resource) {
            $rows[] = [
                'key' => (string) $resource->id,
                'saved' => $resource,
                'values' => $resource->only(['title_en', 'title_ar', 'url', 'type']),
                'deleted' => in_array($resource->id, $deletedIds, true),
            ];
        }

        return $rows;
    }

    /**
     * Whether the saved resources can go back to the original list; null when there is no original.
     *
     * @param  list<array<string, string>>|null  $original
     * @return array{is_edited: bool, is_restoring: bool, count: int}|null
     */
    private function originalResources(Stage $stage, ?array $original): ?array
    {
        if ($original === null) {
            return null;
        }

        $fields = ['title_en', 'title_ar', 'url', 'type'];
        $rows = fn (iterable $resources): array => collect($resources)->map(fn (mixed $resource): array => array_map(fn (string $field): string => $resource[$field], $fields))->values()->all();
        $isEdited = $rows($stage->resources) !== $rows($original);

        return ['is_edited' => $isEdited, 'is_restoring' => $isEdited && (bool) old('restore_resources'), 'count' => count($original)];
    }

    /**
     * The paired build step's workspace for the "Workspace" tab, section by section: its text boxes (the unsaved text
     * after a failed save), what its checks look for, and whether it can go back to the original.
     *
     * @return list<array<string, mixed>>
     */
    private function workspaceSections(Stage $stage): array
    {
        $build = $stage->build?->buildSpec;

        if ($build === null) {
            return [];
        }

        $original = StageBuildSeeder::original($stage->build);
        $restoring = (array) old('workspace.restore', []);
        $box = function (string $path, array $texts): array {
            return collect($texts)->map(fn (?string $saved, string $locale): array => [
                'field' => 'workspace.'.str_replace('{locale}', $locale, $path),
                'saved' => (string) $saved,
                'value' => (string) old('workspace.'.str_replace('{locale}', $locale, $path), $saved),
            ])->all();
        };

        return array_map(function (array $section) use ($build, $original, $restoring, $box): array {
            ['type' => $type, 'file' => $file, 'line' => $line] = $section;
            $checks = $type === 'step' && $file !== null ? ($build->checks[$file] ?? []) : [];

            return [
                ...$section,
                'file_name' => $file === null ? null : __('workspace.focus.files')[$file],
                'is_edited' => WorkspaceSections::isEdited($build, $original, $section),
                'is_restoring' => in_array($section['key'], $restoring, true),
                'instruction' => $type === 'step' && $line !== null
                    ? $box("instructions.{locale}.{$line}", ['en' => $build->instructions_en[$line], 'ar' => $build->instructions_ar[$line] ?? ''])
                    : null,
                'todos' => array_map(fn (array $check, int $index): array => [
                    'texts' => $box("checks.{$file}.{$index}.{locale}", ['en' => $check['message_en'] ?? '', 'ar' => $check['message_ar'] ?? '']),
                    'checks' => WorkspaceChecks::describe($check),
                    // "Still missing: #about." after the to-do of a links check
                    'missing' => isset($check['missing_en'])
                        ? $box("checks.{$file}.{$index}.missing_{locale}", ['en' => $check['missing_en'], 'ar' => $check['missing_ar'] ?? ''])
                        : null,
                ], $checks, array_keys($checks)),
                'names' => WorkspaceChecks::names($checks),
                'added' => $type === 'step' && $file !== null ? $this->addedTodos($build, $file, count($checks)) : null,
                'extras' => $type === 'extras'
                    ? array_map(fn (array $extra, int $index): array => $box("extras.{$file}.{$index}.{locale}", ['en' => $extra['en'] ?? '', 'ar' => $extra['ar'] ?? '']), $build->extras[$file], array_keys($build->extras[$file]))
                    : [],
                'code' => $type === 'starter' ? [
                    'saved' => (string) $build->{'starter_'.$file},
                    'value' => (string) old("workspace.starter.{$file}", $build->{'starter_'.$file}),
                ] : null,
            ];
        }, WorkspaceSections::of($build));
    }

    /**
     * The admin's own to-dos of one file: the saved ones, the ones to show (unsaved after a failed save), the checks a
     * new one can use and how many can be required.
     *
     * @return array{saved: list<array<string, mixed>>, items: list<array<string, mixed>>, types: list<string>, required_room: int}
     */
    private function addedTodos(StageBuild $build, string $file, int $originals): array
    {
        $saved = array_map(fn (array $todo): array => AddedTodos::clean($file, $todo), AddedTodos::of($build, $file));

        return [
            'saved' => $saved,
            'items' => AddedTodos::decode($file, old("workspace.added.{$file}")) ?? $saved,
            'types' => AddedTodos::typesFor($build, $file),
            'required_room' => max(0, AddedTodos::MAX_REQUIRED - $originals),
        ];
    }

    /**
     * The guide's lessons for the "Lessons" tab: their steps and code, and each block in page order with its code,
     * the seeder's text, the saved text and the box's text (unsaved after a failed save) in both languages.
     *
     * @return list<array{key: string, file: string, language: string, code: string, has_steps: bool, titles: array<string, string>, states: array<string, string>, steps: array<string, mixed>|null, blocks: list<array<string, mixed>>}>
     */
    private function lessonRows(Stage $stage): array
    {
        $guide = $stage->guide;

        if (! $guide?->hasLessons()) {
            return [];
        }

        $plan = $this->lessonPlan($stage);
        $overrides = GuideTextOverride::query()->where('stage_id', $stage->id)->get()
            ->mapWithKeys(fn (GuideTextOverride $override): array => [GuideLessonTexts::id($override->lesson_key, $override->block_key, $override->field, $override->locale) => $override->text]);

        $structures = GuideLessonStructure::query()->where('stage_id', $stage->id)->get()->keyBy('lesson_key');
        $previews = GuideLessonPreview::query()->where('stage_id', $stage->id)->pluck('preview_html', 'lesson_key');

        return array_map(function (array $lesson) use ($overrides, $structures, $previews, $guide, $plan): array {
            $isAddedLesson = GuideLessonPlan::isAdded(GuideLessonTexts::key($lesson));
            $steps = match (true) {
                $isAddedLesson => $this->addedStepsState($lesson),
                ($lesson['steps'] ?? []) !== [] => $this->stepsState($lesson, $structures->get(GuideLessonTexts::key($lesson))),
                default => null,
            };
            $goal = $isAddedLesson ? [] : GuideTryGoals::describe($guide, $lesson);
            $lesson = $steps['lesson'] ?? $lesson;
            $language = $lesson['language'] ?? 'html';
            $text = function (string $block, string $field, string $locale) use ($lesson, $overrides): array {
                $key = GuideLessonTexts::key($lesson);
                $default = GuideLessonTexts::read($lesson, $block, $field, $locale);
                $saved = $overrides->get(GuideLessonTexts::id($key, $block, $field, $locale), $default);
                $value = (string) old("lesson_texts.{$key}.{$block}.{$field}.{$locale}", $saved);

                return [
                    'default' => $default,
                    'saved' => $saved,
                    'value' => $value,
                    'is_edited' => GuideLessonTexts::normalize($value) !== GuideLessonTexts::normalize($default),
                ];
            };
            $savedKeys = $steps['saved_keys'] ?? [];
            $blocks = array_map(fn (array $block): array => [
                ...$block,
                'is_note' => $block['type'] === 'step' && GuideLessonSteps::isNote($block['block']),
                'is_new' => $block['type'] === 'step' && GuideLessonSteps::isAdded($block['block']) && ! in_array($block['block'], $savedKeys, true),
                'code' => match ($block['type']) {
                    'step' => $this->stepCode($lesson, $block['number'] - 1),
                    'note' => $lesson['explain_en'][$block['number'] - 1]['code'],
                    default => '',
                },
                'texts' => collect(GuideLessonTexts::LOCALES)->mapWithKeys(fn (string $locale): array => [$locale => $text($block['block'], $block['field'], $locale)])->all(),
                'titles' => GuideLessonSteps::isNote($block['block'])
                    ? collect(GuideLessonTexts::LOCALES)->mapWithKeys(fn (string $locale): array => [$locale => $text($block['block'], 'title', $locale)])->all()
                    : [],
            ], GuideLessonTexts::blocks($lesson));

            $key = GuideLessonTexts::key($lesson);
            $hasTry = ! in_array($key, $plan['shown']['no_try'], true);

            return [
                'key' => $key,
                'is_added' => $isAddedLesson,
                'is_new' => $isAddedLesson && ! in_array($key, $plan['saved']['order'], true),
                'is_optional' => (bool) ($lesson['optional'] ?? false),
                // Not among the lessons learners will see: hidden, or an added lesson that this save deletes
                'is_removed' => ! in_array($key, $plan['shown']['order'], true),
                'is_hidden' => in_array($key, $plan['saved']['hidden'], true),
                // Its place on the learner's page as it is now; the preview opens there
                'saved_number' => ($place = array_search($key, $plan['saved']['order'], true)) === false ? null : $place + 1,
                'original_index' => ($place = array_search($key, array_map(GuideLessonTexts::key(...), $guide->lessons), true)) === false ? null : $place,
                'has_try' => $hasTry,
                'goal' => $goal,
                'file' => ['css' => 'style.css', 'javascript' => 'script.js'][$language] ?? 'index.html',
                'language' => $language,
                // The full code as the learner's "The full code" screen shows it (lesson-steps.js rebuilds it the same way)
                'code' => (string) ($lesson['code'] ?? ''),
                'has_steps' => $steps !== null,
                'steps' => $steps,
                'titles' => collect(GuideLessonTexts::LOCALES)->mapWithKeys(fn (string $locale): array => [$locale => $text('lesson', 'title', $locale)['saved']])->all(),
                'states' => $this->lessonStates($this->countedBlocks($blocks, $hasTry, $isAddedLesson), ! $isAddedLesson, ($steps['is_edited'] ?? false) || ($steps['manual'] ?? '') !== ''),
                'is_manual' => ($steps['manual'] ?? '') !== '',
                'blocks' => $blocks,
                // The page a CSS or JavaScript lesson's code runs in (null: an HTML lesson, which is its own page)
                // An added lesson always has the box: its language can change
                'preview' => $isAddedLesson || (array_key_exists('preview_html', $lesson) && $language !== 'html' && ($lesson['preview'] ?? true)) ? [
                    'default' => (string) $lesson['preview_html'],
                    'value' => (string) old('lesson_preview.'.GuideLessonTexts::key($lesson), $previews->get(GuideLessonTexts::key($lesson), (string) $lesson['preview_html'])),
                    'is_saved' => $previews->has(GuideLessonTexts::key($lesson)),
                ] : null,
            ];
        }, $this->plannedLessons($guide, $plan));
    }

    /**
     * The guide's lessons in the editor's order: the ones learners see, then the hidden ones, then the added ones that
     * are not in the unsaved plan (this save deletes them).
     *
     * @param  array{shown: array<string, mixed>, saved: array<string, mixed>}  $plan
     * @return list<array<string, mixed>>
     */
    private function plannedLessons(StageGuide $guide, array $plan): array
    {
        $lessons = collect($guide->lessons)->keyBy(GuideLessonTexts::key(...))->all();
        $saved = array_column($guide->lesson_plan['added'] ?? [], null, 'key');

        foreach ($plan['shown']['added'] as ['key' => $key, 'language' => $language]) {
            $lessons[$key] = [...($saved[$key] ?? GuideLessonPlan::blank($key, $language)), 'language' => $language];
        }

        $lessons += $saved;
        $keys = array_unique([...$plan['shown']['order'], ...$plan['shown']['hidden'], ...array_keys($lessons)]);

        return array_values(array_map(fn (string $key): array => $lessons[$key], $keys));
    }

    /**
     * The plan the editor opens with (the unsaved one after a failed save) and the saved one.
     *
     * @return array{shown: array<string, mixed>, saved: array<string, mixed>}
     */
    private function lessonPlan(Stage $stage): array
    {
        $lessons = $stage->guide?->lessons ?? [];
        $saved = GuideLessonPlan::state($lessons, $stage->guide?->lesson_plan);
        $old = old('lesson_plan');

        return ['shown' => (is_string($old) ? GuideLessonPlan::decode($old, $lessons) : null) ?? $saved, 'saved' => $saved];
    }

    /**
     * The blocks a lesson's dot looks at: not "Your turn" when it is taken out, nor an added lesson's empty hint.
     *
     * @param  list<array<string, mixed>>  $blocks
     * @return list<array<string, mixed>>
     */
    private function countedBlocks(array $blocks, bool $hasTry, bool $isAdded): array
    {
        return array_values(array_filter($blocks, fn (array $block): bool => match ($block['type']) {
            'try' => $hasTry,
            'logic' => $hasTry && ! ($isAdded && collect($block['texts'])->every(fn (array $text): bool => blank($text['value']))),
            default => true,
        }));
    }

    /**
     * The steps the editor opens with: the unsaved ones after a failed save, else the saved ones, else the seeder's.
     *
     * @param  array<string, mixed>  $lesson  as the seeder wrote it
     * @return array{lesson: array<string, mixed>, value: string, shown: string, saved: string, original: string, is_saved: bool, is_edited: bool, saved_keys: list<string>, manual: string, manual_saved: string}
     */
    private function stepsState(array $lesson, ?GuideLessonStructure $saved): array
    {
        $original = GuideLessonSteps::structure($lesson);
        $savedStructure = $saved?->structure() ?? $original;
        $old = old('lesson_steps.'.GuideLessonTexts::key($lesson));
        $unsaved = is_string($old) ? GuideLessonSteps::decode($old, $lesson, $savedStructure['steps']) : null;
        $shown = $unsaved ?? $savedStructure;
        $isRestoring = $old === GuideLessonSteps::ORIGINAL;
        $manual = $isRestoring ? '' : $this->shownManualCode(GuideLessonTexts::key($lesson), (string) $saved?->manual_code);

        return [
            'lesson' => $shown === $original ? $lesson : GuideLessonSteps::build($lesson, $shown, $saved?->details() ?? []),
            'value' => $isRestoring ? GuideLessonSteps::ORIGINAL : GuideLessonSteps::encode($shown),
            'shown' => GuideLessonSteps::encode($shown),
            'saved' => GuideLessonSteps::encode($savedStructure),
            'original' => GuideLessonSteps::encode($original),
            'is_saved' => $saved !== null,
            'saved_keys' => $savedStructure['steps'],
            'is_edited' => ! $isRestoring && $shown !== $original,
            'manual' => $manual,
            'manual_saved' => (string) $saved?->manual_code,
        ];
    }

    /**
     * The full code written by hand: the unsaved one after a failed save, but only of a lesson that was in the form.
     * A hidden or removed lesson is not sent, so it keeps its saved code.
     */
    private function shownManualCode(string $key, string $saved): string
    {
        $wasSent = is_string(old('lesson_steps.'.$key)) || array_key_exists($key, (array) old('lesson_code', []));

        return $wasSent ? (string) old('lesson_code.'.$key) : $saved;
    }

    /**
     * The same for a lesson the admin added: its steps are its own, so there is no original to go back to.
     *
     * @param  array<string, mixed>  $lesson
     * @return array<string, mixed>
     */
    private function addedStepsState(array $lesson): array
    {
        $empty = ['steps' => [], 'lines' => []];
        $saved = $lesson['steps'] === [] ? $empty : GuideLessonSteps::structure($lesson);
        $key = GuideLessonTexts::key($lesson);
        $old = old('lesson_steps.'.$key);
        $shown = (is_string($old) ? GuideLessonSteps::decode($old, $lesson, $saved['steps']) : null) ?? $saved;
        $manual = (string) ($lesson['manual_code'] ?? '');

        return [
            'lesson' => $shown === $saved ? $lesson : GuideLessonSteps::build($lesson, $shown, []),
            'value' => GuideLessonSteps::encode($shown),
            'shown' => GuideLessonSteps::encode($shown),
            'saved' => GuideLessonSteps::encode($saved),
            'original' => '',
            'is_saved' => false,
            'saved_keys' => $saved['steps'],
            'is_edited' => false,
            'manual' => $this->shownManualCode($key, $manual),
            'manual_saved' => $manual,
        ];
    }

    /**
     * The lines a step adds, as they stand in the lesson's code.
     *
     * @param  array<string, mixed>  $lesson
     */
    private function stepCode(array $lesson, int $step): string
    {
        $code = preg_split('/\R/u', (string) $lesson['code']);

        return implode("\n", array_map(fn (int $number): string => $code[$number - 1], $lesson['steps'][$step]['lines']));
    }

    /**
     * The dot of a lesson per language: "missing" when a text of that language is empty,
     * else "edited" when the lesson has an edited text in either language or edited steps, else "none".
     * An added lesson has no original, so it is never "edited".
     *
     * @param  list<array<string, mixed>>  $blocks
     * @return array<string, string>
     */
    private function lessonStates(array $blocks, bool $canBeEdited, bool $areStepsEdited): array
    {
        // A note's title counts like a text: an empty one is missing too
        $texts = collect($blocks)->flatMap(fn (array $block): array => [$block['texts'], ...($block['titles'] !== [] ? [$block['titles']] : [])]);
        $isEdited = $canBeEdited && ($areStepsEdited || $texts->flatten(1)->contains('is_edited', true));

        return collect(GuideLessonTexts::LOCALES)->mapWithKeys(fn (string $locale): array => [$locale => match (true) {
            $texts->pluck($locale)->contains(fn (array $text): bool => trim($text['value']) === '') => 'missing',
            $isEdited => 'edited',
            default => 'none',
        }])->all();
    }
}
