<?php

namespace App\Http\Controllers\Admin;

use App\ActivityAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StageResourceRequest;
use App\Http\Requests\Admin\UpdateStageGuideRequest;
use App\Models\GuideTextOverride;
use App\Models\Project;
use App\Models\Stage;
use App\Models\StageGuide;
use App\Models\StageProgress;
use App\Models\StageResource;
use App\Models\Template;
use App\Services\ActivityLogService;
use App\Services\ProjectProgressService;
use App\Services\StageContentService;
use App\Support\GuideLessonTexts;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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

        $stage->load(['template:id,name,slug', 'guide', 'resources' => fn ($query) => $query->orderBy('sort_order')->orderBy('id')]);

        return view('admin.content.edit', ['stage' => $stage, 'resourceRows' => $this->editorRows($stage), 'lessons' => $this->lessonRows($stage)]);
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

        $this->content->save($stage, $request->guideData(), $request->resourceRows(), $request->deletedResourceIds(), $request->user(), $request->lessonTexts());

        return to_route('admin.content.edit', $stage)->with('toast', __('admin.saved'));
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
     * The guide's lessons for the "Lessons" tab: each block in page order with its code (read only),
     * the seeder's text, the saved text and the box's text (unsaved after a failed save) in both languages.
     *
     * @return list<array{key: string, file: string, language: string, code: string, has_steps: bool, titles: array<string, string>, states: array<string, string>, blocks: list<array<string, mixed>>}>
     */
    private function lessonRows(Stage $stage): array
    {
        $guide = $stage->guide;

        if (! $guide?->hasLessons()) {
            return [];
        }

        $overrides = GuideTextOverride::query()->where('stage_id', $stage->id)->get()
            ->mapWithKeys(fn (GuideTextOverride $override): array => [GuideLessonTexts::id($override->lesson_key, $override->block_key, $override->field, $override->locale) => $override->text]);

        return array_map(function (array $lesson) use ($overrides): array {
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
            $blocks = array_map(fn (array $block): array => [
                ...$block,
                'code' => match ($block['type']) {
                    'step' => $this->stepCode($lesson, $block['number'] - 1),
                    'note' => $lesson['explain_en'][$block['number'] - 1]['code'],
                    default => '',
                },
                'texts' => collect(GuideLessonTexts::LOCALES)->mapWithKeys(fn (string $locale): array => [$locale => $text($block['block'], $block['field'], $locale)])->all(),
            ], GuideLessonTexts::blocks($lesson));

            return [
                'key' => GuideLessonTexts::key($lesson),
                'file' => ['css' => 'style.css', 'javascript' => 'script.js'][$language] ?? 'index.html',
                'language' => $language,
                'code' => StageGuide::editorCode($lesson),
                'has_steps' => ($lesson['steps'] ?? []) !== [],
                'titles' => collect(GuideLessonTexts::LOCALES)->mapWithKeys(fn (string $locale): array => [$locale => $text('lesson', 'title', $locale)['saved']])->all(),
                'states' => $this->lessonStates($blocks),
                'blocks' => $blocks,
            ];
        }, $guide->lessons);
    }

    /**
     * The lines a step adds, without empty lines and without the indentation they all share.
     *
     * @param  array<string, mixed>  $lesson
     */
    private function stepCode(array $lesson, int $step): string
    {
        $code = preg_split('/\R/', (string) $lesson['code']);
        $lines = collect($lesson['steps'][$step]['lines'])
            ->map(fn (int $number): string => rtrim($code[$number - 1]))
            ->filter(fn (string $line): bool => $line !== '');
        $indent = $lines->min(fn (string $line): int => strspn($line, " \t")) ?? 0;

        return $lines->map(fn (string $line): string => substr($line, $indent))->implode("\n");
    }

    /**
     * The dot of a lesson per language: "missing" when a text of that language is empty,
     * else "edited" when the lesson has an edited text in either language, else "none".
     *
     * @param  list<array<string, mixed>>  $blocks
     * @return array<string, string>
     */
    private function lessonStates(array $blocks): array
    {
        $texts = collect($blocks)->pluck('texts');
        $isEdited = $texts->flatten(1)->contains('is_edited', true);

        return collect(GuideLessonTexts::LOCALES)->mapWithKeys(fn (string $locale): array => [$locale => match (true) {
            $texts->pluck($locale)->contains(fn (array $text): bool => trim($text['value']) === '') => 'missing',
            $isEdited => 'edited',
            default => 'none',
        }])->all();
    }
}
