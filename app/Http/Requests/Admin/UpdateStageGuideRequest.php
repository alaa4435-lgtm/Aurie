<?php

namespace App\Http\Requests\Admin;

use App\Http\Requests\SaveStageCodeRequest;
use App\Models\GuideLessonStructure;
use App\Support\AddedTodos;
use App\Support\GuideGateTexts;
use App\Support\GuideLessonPlan;
use App\Support\GuideLessonSteps;
use App\Support\GuideLessonTexts;
use App\Support\StageNames;
use App\Support\WorkspaceSections;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Contracts\Validation\Validator as ValidatorContract;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * The stage editor: the editable text of a stage guide, in English and Arabic, and its resources.
 * Concepts and requirements come in as one item per line and are stored as lists.
 * Lesson texts come in as lesson_texts[lesson key][block key][field][locale] (App\Support\GuideLessonTexts);
 * the code and steps of a lesson as lesson_steps[lesson key] = JSON (App\Support\GuideLessonSteps), or "original";
 * its full code written by hand as lesson_code[lesson key] (empty = built from the steps).
 * Both are kept beside the guide: the lessons in the guide's own row are never changed here.
 * Which lessons the guide shows, their order and the admin's own lessons come in as lesson_plan = JSON
 * (App\Support\GuideLessonPlan); an added lesson's texts, steps, code and result page use the same fields as the others.
 * The name of the stage comes in as stage_name_en and stage_name_ar; an empty one is the original again.
 * The title and checklist of the guide's last screen come in as gate_title_en, gate_title_ar and gate_checklist[][en|ar]
 * (App\Support\GuideGateTexts), always together.
 * A resource is deleted only when its id is in "deleted_resources"; without "resources" they all stay as they are.
 * "restore_resources" puts the original list back instead.
 * The workspace of the paired build step comes in as workspace[instructions|checks|extras|starter] (texts and starter
 * code, never a check rule) and workspace[restore][] = the sections to put back (App\Support\WorkspaceSections).
 * workspace[added][file] is the JSON list of the to-dos the admin added to that file (App\Support\AddedTodos), and
 * workspace[confirmed] what the admin confirmed in the question before the save.
 * Examples and illustrations are not part of this form.
 */
class UpdateStageGuideRequest extends FormRequest
{
    /**
     * The fields typed as one item per line.
     */
    private const LIST_FIELDS = ['concepts_en', 'concepts_ar', 'requirements_en', 'requirements_ar'];

    /**
     * @var array<string, array{steps: list<string>, lines: list<array{0: string, 1: string}>}|null>
     */
    private array $lessonSteps = [];

    /**
     * @var array<string, string|null>
     */
    private array $lessonCodes = [];

    /**
     * @var array{state: array<string, mixed>, added: array<string, array<string, mixed>>}|null
     */
    private ?array $lessonPlan = null;

    /**
     * @var array<string, list<array<string, mixed>>>
     */
    private array $addedTodos = [];

    public function authorize(): bool
    {
        return (bool) $this->user()?->isAdmin();
    }

    protected function prepareForValidation(): void
    {
        $lists = [];

        // Not \R: without UTF-8 mode it also matches the second byte of the Arabic letter م and cuts it in two
        foreach (self::LIST_FIELDS as $field) {
            if (is_string($this->input($field))) {
                $lists[$field] = array_values(array_filter(
                    array_map('trim', preg_split('/\r\n|\r|\n/', $this->input($field))),
                    fn (string $line): bool => $line !== '',
                ));
            }
        }

        $this->merge($lists);
        $this->dropEmptyHints();
        $this->cleanGateTexts();

        if (is_array($this->input('resources'))) {
            $this->merge(['resources' => array_filter($this->input('resources'), fn (mixed $row): bool => ! $this->isUntouchedNewRow($row))]);
        }
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $rules = [
            'objective_en' => ['required', 'string', 'max:1000'],
            'objective_ar' => ['required', 'string', 'max:1000'],
            'estimated_minutes' => ['required', 'integer', 'min:1', 'max:240'],
        ];

        foreach (self::LIST_FIELDS as $field) {
            $rules[$field] = ['required', 'array', 'min:1', 'max:20'];
            $rules[$field.'.*'] = ['string', 'max:500'];
        }

        $rules['stage_name_en'] = $rules['stage_name_ar'] = ['sometimes', 'nullable', 'string', 'max:'.StageNames::MAX_LENGTH];
        $rules['gate_title_en'] = $rules['gate_title_ar'] = ['sometimes', 'required', 'string', 'max:'.GuideGateTexts::MAX_TITLE_LENGTH];
        $rules['gate_checklist'] = ['required_with:gate_title_en', 'array', 'min:1', 'max:'.GuideGateTexts::MAX_LINES];
        $rules['gate_checklist.*'] = ['array:en,ar'];
        $rules['gate_checklist.*.en'] = $rules['gate_checklist.*.ar'] = ['required', 'string', 'max:'.GuideGateTexts::MAX_LINE_LENGTH];
        $rules['resources'] = ['sometimes', 'array', 'max:100'];
        $rules['resources.*'] = ['array'];
        $rules['resources.*.id'] = [
            'nullable', 'integer', 'distinct',
            Rule::exists('stage_resources', 'id')->where('stage_id', $this->route('stage')->id),
        ];
        $rules['lesson_texts'] = ['sometimes', 'array'];
        $rules['lesson_texts.*.*.*.*'] = ['required', 'string', 'max:2000'];
        $rules['lesson_plan'] = ['sometimes', 'string', 'max:20000'];
        $rules['lesson_steps'] = ['sometimes', 'array'];
        $rules['lesson_steps.*'] = ['string'];
        $rules['lesson_code'] = ['sometimes', 'array'];
        $rules['lesson_code.*'] = ['nullable', 'string', 'max:'.GuideLessonSteps::MAX_MANUAL_CODE_LENGTH];
        $rules['lesson_preview'] = ['sometimes', 'array'];
        $rules['lesson_preview.*'] = ['nullable', 'string', 'max:'.GuideLessonSteps::MAX_MANUAL_CODE_LENGTH];
        $rules['workspace'] = ['sometimes', 'array:instructions,checks,extras,starter,restore,added,confirmed'];

        foreach (['instructions' => '*.*', 'checks' => '*.*.*', 'extras' => '*.*.*'] as $part => $texts) {
            $rules["workspace.{$part}"] = ['sometimes', 'array'];
            $rules["workspace.{$part}.{$texts}"] = ['required', 'string', 'max:2000'];
        }

        $rules['workspace.starter'] = ['sometimes', 'array:html,css,js'];
        $rules['workspace.starter.*'] = ['nullable', 'string'];
        $rules['workspace.restore'] = ['sometimes', 'array'];
        $rules['workspace.restore.*'] = ['string'];
        $rules['workspace.added'] = ['sometimes', 'array:html,css,js'];
        $rules['workspace.added.*'] = ['string', 'max:100000'];
        $rules['workspace.confirmed'] = ['sometimes', 'nullable', 'string', 'max:40'];
        $rules['loaded_version'] = ['sometimes', 'nullable', 'string', 'max:40'];
        $rules['restore_resources'] = ['sometimes', 'boolean'];
        $rules['deleted_resources'] = ['sometimes', 'array'];
        $rules['deleted_resources.*'] = ['integer'];

        foreach (StageResourceRequest::fieldRules() as $field => $fieldRules) {
            $rules['resources.*.'.$field] = $fieldRules;
        }

        return $rules;
    }

    /**
     * Reads the steps of every sent lesson, then the plan of the lessons and the workspace.
     *
     * @return list<callable(Validator): void>
     */
    public function after(): array
    {
        return [function (Validator $validator): void {
            $stage = $this->route('stage');
            $sent = array_filter((array) $this->input('lesson_steps', []), is_string(...));
            $saved = $sent === [] ? collect() : GuideLessonStructure::query()->where('stage_id', $stage->id)->get()->keyBy('lesson_key');

            $codes = (array) $this->input('lesson_code', []);

            foreach ($stage->guide?->lessons ?? [] as $lesson) {
                $key = GuideLessonTexts::key($lesson);

                if (($lesson['steps'] ?? []) !== [] && array_key_exists($key, $codes) && (is_string($codes[$key]) || $codes[$key] === null)) {
                    $this->lessonCodes[$key] = GuideLessonSteps::manualCode($codes[$key]);
                }

                if (! isset($sent[$key])) {
                    continue;
                }

                if ($sent[$key] === GuideLessonSteps::ORIGINAL) {
                    $this->lessonSteps[$key] = null;

                    continue;
                }

                $structure = GuideLessonSteps::decode($sent[$key], $lesson, $saved->get($key)?->structure()['steps'] ?? []);

                if ($structure === null) {
                    $validator->errors()->add("lesson_steps.{$key}", $this->brokenSteps());

                    continue;
                }

                $this->checkSteps($validator, $key, $structure);
                $this->lessonSteps[$key] = $structure;
            }
        }, $this->checkLessonPlan(...), $this->checkWorkspace(...)];
    }

    /**
     * Each step needs code, an added step its text and an added note its title and text, in both languages.
     *
     * @param  array{steps: list<string>, lines: list<array{0: string, 1: string}>}  $structure
     */
    private function checkSteps(Validator $validator, string $key, array $structure): void
    {
        foreach (GuideLessonSteps::stepsWithoutCode($structure) as $step) {
            $validator->errors()->add("lesson_steps.{$key}.{$step}", __('admin.content.lessons.step_code_required'));
        }

        foreach (array_filter($structure['steps'], GuideLessonSteps::isAdded(...)) as $step) {
            foreach (GuideLessonSteps::isNote($step) ? ['title', 'text'] : ['text'] as $name) {
                foreach (GuideLessonTexts::LOCALES as $locale) {
                    $field = "lesson_texts.{$key}.{$step}.{$name}.{$locale}";
                    $value = $this->input($field);

                    if ($validator->errors()->has($field)) {
                        continue;
                    }

                    if (blank($value)) {
                        $validator->errors()->add($field, __('admin.content.lessons.required'));
                    } elseif ($name === 'title' && mb_strlen((string) $value) > GuideLessonSteps::MAX_TITLE_LENGTH) {
                        $validator->errors()->add($field, __('admin.content.lessons.title_too_long', ['max' => GuideLessonSteps::MAX_TITLE_LENGTH]));
                    }
                }
            }
        }
    }

    /**
     * The lessons of the guide: 1 to 12 of them, and every lesson the admin added is complete. Its hint, and the page of
     * an HTML lesson, are optional; so is "Your turn" (no_try).
     */
    private function checkLessonPlan(Validator $validator): void
    {
        if (! is_string($this->input('lesson_plan'))) {
            return;
        }

        $guide = $this->route('stage')->guide;
        $state = GuideLessonPlan::decode($this->input('lesson_plan'), $guide?->lessons ?? []);

        if ($state === null) {
            $validator->errors()->add('lesson_plan', __('validation.json', ['attribute' => __('admin.content.tabs.lessons')]));

            return;
        }

        if (count($state['order']) < GuideLessonPlan::MIN_LESSONS || count($state['order']) > GuideLessonPlan::MAX_LESSONS) {
            $validator->errors()->add('lesson_plan', __('admin.content.lessons.lesson_count_limit', ['max' => GuideLessonPlan::MAX_LESSONS]));
        }

        $added = [];

        foreach ($state['added'] as ['key' => $key, 'language' => $language]) {
            if (! in_array($language, GuideLessonPlan::LANGUAGES, true)) {
                $validator->errors()->add("lesson_language.{$key}", __('validation.in', ['attribute' => __('admin.content.lessons.code_language')]));
            }

            foreach (in_array($key, $state['no_try'], true) ? ['title', 'intro'] : ['title', 'intro', 'try'] as $field) {
                foreach (GuideLessonTexts::LOCALES as $locale) {
                    $this->requireText($validator, "lesson_texts.{$key}.lesson.{$field}.{$locale}");
                }
            }

            if ($language !== 'html') {
                $this->requireText($validator, "lesson_preview.{$key}");
            }

            $json = $this->input("lesson_steps.{$key}");
            $sent = is_string($json) ? json_decode($json, true) : null;

            if (! is_array($sent) || ($sent['steps'] ?? []) === []) {
                $validator->errors()->add("lesson_steps.{$key}", __('admin.content.lessons.step_required'));

                continue;
            }

            $structure = GuideLessonSteps::decode($json, GuideLessonPlan::blank($key, $language));

            if ($structure === null) {
                $validator->errors()->add("lesson_steps.{$key}", $this->brokenSteps());

                continue;
            }

            $this->checkSteps($validator, $key, $structure);
            $texts = $this->input("lesson_texts.{$key}");
            $code = $this->input("lesson_code.{$key}");
            $preview = $this->input("lesson_preview.{$key}");

            // A field that is no text (only a made-up request has one) fails its own rule
            if ($validator->errors()->isEmpty()) {
                $added[$key] = GuideLessonPlan::lesson($key, $language, $structure, $texts, GuideLessonSteps::manualCode($code), (string) $preview);
            }
        }

        $this->lessonPlan = ['state' => $state, 'added' => $added];
    }

    private function requireText(Validator $validator, string $field): void
    {
        if (! $validator->errors()->has($field) && blank($this->input($field))) {
            $validator->errors()->add($field, __('admin.content.lessons.required'));
        }
    }

    private function brokenSteps(): string
    {
        return __('admin.content.lessons.steps_broken', ['steps' => GuideLessonSteps::MAX_STEPS, 'lines' => GuideLessonSteps::MAX_LINES, 'length' => GuideLessonSteps::MAX_LINE_LENGTH]);
    }

    /**
     * The name of the stage and each text of the last screen are one line; the checklist lines are numbered in the order they were sent.
     */
    private function cleanGateTexts(): void
    {
        $clean = fn (mixed $text): mixed => is_string($text) ? Str::squish($text) : $text;

        foreach (['stage_name_en', 'stage_name_ar', 'gate_title_en', 'gate_title_ar'] as $field) {
            if ($this->has($field)) {
                $this->merge([$field => $clean($this->input($field))]);
            }
        }

        if (is_array($this->input('gate_checklist'))) {
            $this->merge(['gate_checklist' => array_map(fn (mixed $line): mixed => is_array($line) ? array_map($clean, $line) : $line, array_values($this->input('gate_checklist')))]);
        }
    }

    /**
     * The hint of an added lesson is optional: empty in both languages, it is not sent at all.
     */
    private function dropEmptyHints(): void
    {
        $texts = $this->input('lesson_texts');

        if (! is_array($texts)) {
            return;
        }

        foreach ($texts as $key => $blocks) {
            $hint = $blocks['lesson']['logic'] ?? null;

            if (GuideLessonPlan::isAdded((string) $key) && is_array($hint) && array_filter($hint, filled(...)) === []) {
                unset($texts[$key]['lesson']['logic']);
            }
        }

        $this->merge(['lesson_texts' => $texts]);
    }

    /**
     * Starter code: at most 100 KB a file, in bytes. An instruction that names its file keeps the name: the learner's
     * workspace finds the open file's line by it.
     */
    private function checkWorkspace(Validator $validator): void
    {
        foreach ((array) $this->input('workspace.starter', []) as $file => $code) {
            if (is_string($code) && strlen(WorkspaceSections::text($code)) > SaveStageCodeRequest::MAX_KILOBYTES * 1024) {
                $validator->errors()->add("workspace.starter.{$file}", __('workspace.code_too_large', ['size' => SaveStageCodeRequest::MAX_KILOBYTES]));
            }
        }

        // Without :missing the learner would not read which links are missing
        foreach ((array) $this->input('workspace.checks', []) as $file => $checks) {
            foreach ((array) $checks as $index => $texts) {
                foreach (Arr::only((array) $texts, ['missing_en', 'missing_ar']) as $field => $text) {
                    if (is_string($text) && $text !== '' && ! str_contains($text, ':missing')) {
                        $validator->errors()->add("workspace.checks.{$file}.{$index}.{$field}", __('validation.regex', ['attribute' => ':missing']));
                    }
                }
            }
        }

        $build = $this->route('stage')->build?->buildSpec;

        foreach ((array) $this->input('workspace.added', []) as $file => $json) {
            $todos = $build !== null && in_array($file, $build->visibleTabs(), true) ? AddedTodos::decode($file, $json) : null;

            if ($todos === null) {
                $validator->errors()->add("workspace.added.{$file}", __('validation.array', ['attribute' => __('admin.workspace.todos')]));

                continue;
            }

            foreach ($todos as $index => $todo) {
                foreach (AddedTodos::errors($build, $file, $todo) as $field => $message) {
                    $validator->errors()->add("workspace.added.{$file}.{$index}.{$field}", $message);
                }
            }

            $this->addedTodos[$file] = $todos;
        }

        foreach ($build?->visibleTabs() ?? [] as $line => $file) {
            $name = __('workspace.focus.files')[$file];

            foreach (GuideLessonTexts::LOCALES as $locale) {
                $field = "workspace.instructions.{$locale}.{$line}";
                $text = $this->input($field);

                if (is_string($text) && $text !== '' && ! str_contains($text, $name) && str_contains($build->instructions($locale)[$line] ?? '', $name)) {
                    $validator->errors()->add($field, __('admin.workspace.keep_file_name', ['file' => $name]));
                }
            }
        }
    }

    /**
     * The question before a save (stage-editor.js) gets a plain "invalid": the save that follows shows the errors.
     */
    protected function failedValidation(ValidatorContract $validator): void
    {
        if ($this->routeIs('admin.content.guide.check')) {
            throw new HttpResponseException(response()->json(['errors' => $validator->errors()], 422));
        }

        parent::failedValidation($validator);
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        $names = [];

        foreach (['objective_en', 'objective_ar', 'estimated_minutes', ...self::LIST_FIELDS] as $field) {
            $names[$field] = __('admin.fields.'.$field);
        }

        $names['stage_name_en'] = $names['stage_name_ar'] = __('admin.content.stage_name');
        $names['gate_title_en'] = $names['gate_title_ar'] = __('admin.content.gate.title');
        $names['gate_checklist'] = $names['gate_checklist.*.en'] = $names['gate_checklist.*.ar'] = __('admin.content.gate.checklist');

        foreach (self::LIST_FIELDS as $field) {
            $names[$field.'.*'] = __('admin.fields.'.$field);
        }

        foreach (array_keys(StageResourceRequest::fieldRules()) as $field) {
            $names['resources.*.'.$field] = __('admin.fields.'.$field);
        }

        return $names;
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'gate_checklist.*.*.required' => __('admin.content.lessons.required'),
            'gate_checklist.required_with' => __('admin.content.lessons.required'),
            'resources.*.id.exists' => __('admin.content.resource_gone'),
            'lesson_texts.*.*.*.*.required' => __('admin.content.lessons.required'),
            ...collect(['instructions.*.*', 'checks.*.*.*', 'extras.*.*.*'])->flatMap(fn (string $field): array => [
                "workspace.{$field}.required" => __('admin.content.lessons.required'),
                "workspace.{$field}.max" => __('admin.content.lessons.too_long', ['max' => 2000]),
            ])->all(),
            'lesson_texts.*.*.*.*.max' => __('admin.content.lessons.too_long', ['max' => 2000]),
        ];
    }

    /**
     * The guide row's own fields; nothing else (the lessons JSON above all) can reach it from this form.
     *
     * @return array<string, mixed>
     */
    public function guideData(): array
    {
        return Arr::only($this->validated(), ['objective_en', 'objective_ar', 'estimated_minutes', ...self::LIST_FIELDS]);
    }

    /**
     * The lesson texts as sent: lesson key => block key => field => locale => text. Null when the form has none.
     *
     * @return array<string, array<string, array<string, array<string, string>>>>|null
     */
    public function lessonTexts(): ?array
    {
        return $this->has('lesson_texts') ? $this->validated('lesson_texts', []) : null;
    }

    /**
     * The structure of every lesson that was sent; null = back to the seeder's own steps.
     *
     * @return array<string, array{steps: list<string>, lines: list<array{0: string, 1: string}>}|null>
     */
    public function lessonSteps(): array
    {
        return $this->lessonSteps;
    }

    /**
     * The full code written by hand of every sent lesson; null = built from the steps.
     *
     * @return array<string, string|null>
     */
    public function lessonCodes(): array
    {
        return $this->lessonCodes;
    }

    /**
     * The names of the stage that were sent; null when the form has none.
     *
     * @return array<string, string|null>|null locale => name
     */
    public function stageNames(): ?array
    {
        $names = collect(StageNames::LOCALES)->filter(fn (string $locale): bool => $this->has("stage_name_{$locale}"))
            ->mapWithKeys(fn (string $locale): array => [$locale => $this->validated("stage_name_{$locale}")])->all();

        return $names === [] ? null : $names;
    }

    /**
     * The guide's last screen as sent; null when the form has none.
     *
     * @return array{title: array<string, string>, checklist: list<array<string, string>>}|null
     */
    public function gateTexts(): ?array
    {
        if (! $this->has(['gate_title_en', 'gate_title_ar', 'gate_checklist'])) {
            return null;
        }

        return [
            'title' => ['en' => $this->validated('gate_title_en'), 'ar' => $this->validated('gate_title_ar')],
            'checklist' => array_map(fn (array $line): array => ['en' => $line['en'], 'ar' => $line['ar']], $this->validated('gate_checklist')),
        ];
    }

    /**
     * The guide's lessons as arranged in the editor, with the admin's own ones; null when the form has none.
     *
     * @return array{state: array<string, mixed>, added: array<string, array<string, mixed>>}|null
     */
    public function lessonPlan(): ?array
    {
        return $this->lessonPlan;
    }

    /**
     * The preview HTML sent for each lesson (lesson key => HTML; empty = the lesson's own).
     *
     * @return array<string, string>
     */
    public function lessonPreviews(): array
    {
        return array_map(fn (?string $html): string => (string) $html, array_filter((array) $this->validated('lesson_preview', []), fn (mixed $html): bool => is_string($html) || $html === null));
    }

    /**
     * The workspace fields as sent; null when the form has none.
     *
     * @return array<string, mixed>|null
     */
    public function workspace(): ?array
    {
        return $this->has('workspace')
            ? [...$this->validated('workspace'), 'added' => $this->addedTodos, 'is_trial' => $this->routeIs('admin.content.guide.check')]
            : null;
    }

    /**
     * The resource rows in the order they were sent (validated() may order them differently).
     *
     * @return list<array<string, mixed>>|null
     */
    public function resourceRows(): ?array
    {
        if (! $this->has('resources')) {
            return null;
        }

        $validated = $this->validated('resources', []);

        return array_map(fn (int|string $key): array => $validated[$key], array_keys($this->input('resources')));
    }

    /**
     * @return list<int>
     */
    public function deletedResourceIds(): array
    {
        return array_map('intval', array_values($this->validated('deleted_resources', [])));
    }

    /**
     * "Restore original" was pressed on the resources tab.
     */
    public function restoresResources(): bool
    {
        return $this->boolean('restore_resources');
    }

    /**
     * "Add resource" was pressed but nothing was typed in the new row.
     */
    private function isUntouchedNewRow(mixed $row): bool
    {
        return is_array($row)
            && collect(Arr::only($row, ['id', 'title_en', 'title_ar', 'url']))->every(fn (mixed $value): bool => blank($value));
    }
}
