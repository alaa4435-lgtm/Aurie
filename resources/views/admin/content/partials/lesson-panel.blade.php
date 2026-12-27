{{--
    One lesson of the "Lessons" tab, in the order the learner meets it: title, introduction, steps, the full code, the
    result page, "Your turn" and its hint. $lesson: ContentManagementController::lessonRows(); with the key __LESSON__ it
    is the template of a new lesson. $number: its place among the lessons learners see (null: not one of them).
    $isOpen: shown when the page opens.
--}}
@php
    $ring = 'focus:outline-none focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#502D55]';
    $blockLabel = 'text-[11px] font-semibold uppercase tracking-[0.08em] text-[#502D55] rtl:text-[13px] rtl:tracking-normal';
    $quietButton = 'inline-flex h-8 shrink-0 items-center gap-1.5 rounded-lg border border-[#ECE4DC] bg-white px-3 text-[13px] font-semibold text-[#502D55] transition-colors hover:bg-[#F8F4E9] '.$ring;
    $isAddedLesson = $lesson['is_added'];
    [$tryBlocks, $bodyBlocks] = collect($lesson['blocks'])->partition(fn (array $block): bool => in_array($block['type'], ['try', 'logic'], true))->map(fn ($blocks) => $blocks->values()->all())->all();
@endphp

<section id="lesson-panel-{{ $lesson['key'] }}" @class(['flex-col gap-7 px-5 py-6 sm:px-6', 'flex' => $isOpen, 'hidden' => ! $isOpen]) data-lesson-panel="{{ $lesson['key'] }}" @if ($isAddedLesson) data-added-lesson @endif @if ($lesson['is_new']) data-new-lesson @endif
         aria-labelledby="lesson-heading-{{ $lesson['key'] }}">
    @php
        // The full code sits where the guide shows it: after the steps, or before the line notes
        $lastOfType = collect($lesson['blocks'])->where('type', 'intro')->keys()->last() ?? 1;
    @endphp

    {{-- Lesson header: its name, and the learner's page in a new tab --}}
    <header class="flex flex-wrap items-start justify-between gap-x-4 gap-y-3">
        <div id="lesson-heading-{{ $lesson['key'] }}" class="min-w-0 flex-1 basis-60">
            <p class="flex min-h-[20px] items-center gap-2 text-xs text-[#6E5B70]"><span data-lesson-place>{{ $number === null ? '' : __('admin.content.lessons.lesson', ['number' => $number]) }}</span>
                @if ($lesson['is_new'])
                    <x-admin.badge tone="green">{{ __('admin.content.lessons.new') }}</x-admin.badge>
                @endif
            </p>
            @foreach ($lesson['titles'] as $locale => $title)
                <h2 class="font-serif text-xl leading-7 text-[#2B1730]" data-locale="{{ $locale }}"><bdi dir="{{ $locale === 'ar' ? 'rtl' : 'ltr' }}" data-lesson-title="{{ $lesson['key'] }}-{{ $locale }}">{{ $title !== '' ? $title : __('admin.content.untitled') }}</bdi></h2>
            @endforeach
        </div>
        {{-- Nothing to preview until the lesson is saved and shown to learners --}}
        @if ($lesson['saved_number'] !== null)
        <div class="flex flex-wrap items-center gap-x-3 gap-y-1.5">
            <p id="preview-note-{{ $lesson['key'] }}" class="hidden text-xs text-[#6E5B70]" data-preview-note>{{ __('admin.content.lessons.save_first') }}</p>
            @foreach (\App\Support\GuideLessonTexts::LOCALES as $locale)
                <a href="{{ route('admin.content.preview', ['stage' => $stage, 'lang' => $locale]) }}#lesson-{{ $lesson['saved_number'] }}" target="_blank" rel="noopener" data-locale="{{ $locale }}" data-preview-link aria-describedby="preview-note-{{ $lesson['key'] }}"
                   class="inline-flex h-8 items-center gap-1.5 rounded-lg border border-[#ECE4DC] bg-white px-3 text-[13px] font-semibold text-[#502D55] transition-colors hover:bg-[#F8F4E9] {{ $ring }}">
                    <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                    {{ __('admin.content.lessons.preview') }}
                    <span class="sr-only">({{ __('admin.content.lessons.new_tab') }})</span>
                </a>
            @endforeach
        </div>
        @endif
    </header>

    {{-- Removed: an original lesson is hidden, an added one deleted, both on save only --}}
    <div @class(['flex-wrap items-center justify-between gap-3 rounded-lg border border-dashed border-[#B9A5BA] px-4 py-3 text-sm text-[#6E5B70]', 'flex' => $lesson['is_removed'], 'hidden' => ! $lesson['is_removed']]) data-lesson-removed>
        <p class="min-w-0 flex-1 basis-60 empty:hidden" data-removed-note>{{ $lesson['is_hidden'] ? '' : __('admin.content.lessons.'.($isAddedLesson ? 'deleted_note' : 'hidden_note')) }}</p>
        <button type="button" data-restore-lesson class="{{ $quietButton }}">{{ $lesson['is_hidden'] ? __('admin.content.lessons.restore_lesson') : __('admin.content.undo') }}</button>
    </div>

    {{-- Switched off while the lesson is removed: a disabled fieldset is not sent, so its saved texts stay as they are --}}
    <fieldset @class(['min-w-0 flex-col gap-7', 'flex' => ! $lesson['is_removed'], 'hidden' => $lesson['is_removed']]) data-lesson-fields @disabled($lesson['is_removed'])>

    @if ($isAddedLesson)
        @php($languageError = $errors->first('lesson_language.'.$lesson['key']))
        <div>
            <label for="lesson-language-{{ $lesson['key'] }}" class="mb-2 block {{ $blockLabel }}">{{ __('admin.content.lessons.code_language') }}</label>
            <select id="lesson-language-{{ $lesson['key'] }}" data-lesson-language class="min-h-[44px] w-48 rounded-lg border border-[#ECE4DC] bg-white px-3 text-sm text-[#2B1730]" @if ($languageError) aria-invalid="true" @endif>
                @foreach (['html' => 'HTML', 'css' => 'CSS', 'javascript' => 'JavaScript'] as $value => $label)
                    <option value="{{ $value }}" @selected($lesson['language'] === $value)>{{ $label }}</option>
                @endforeach
            </select>
            @if ($languageError)
                <p class="mt-1.5 text-xs font-medium text-[#B91C1C]">{{ $languageError }}</p>
            @endif
        </div>
    @endif

    @foreach ($bodyBlocks as $blockIndex => $block)
        @if ($lesson['steps'] && $block['type'] === 'step')
            {{-- All steps at once, below --}}
            @continue
        @else
            @include('admin.content.partials.lesson-block')
        @endif

        {{-- The lesson's code, locked: it follows the steps --}}
        @if (! $lesson['has_steps'] && $blockIndex === $lastOfType)
            <div>
                <p class="mb-2 {{ $blockLabel }}">{{ __('admin.content.lessons.full_code') }}</p>
                <x-admin.locked-code :file="$lesson['file']" :language="$lesson['language']" :code="$lesson['code']" data-locked-code="" />
                <p class="mt-2 text-xs text-[#6E5B70]">{{ __('admin.content.lessons.code_note') }}</p>
            </div>
        @endif
    @endforeach

    @if ($lesson['has_steps'])
        {{-- All steps at once: the script moves, adds and deletes them inside this list --}}
        @php($stepsError = $errors->first('lesson_steps.'.$lesson['key']))
        <div data-lesson-steps="{{ $lesson['key'] }}" data-language="{{ $lesson['language'] }}" data-file="{{ $lesson['file'] }}" data-state="{{ $lesson['steps']['shown'] }}">
            <input type="hidden" name="lesson_steps[{{ $lesson['key'] }}]" value="{{ $lesson['steps']['value'] }}" data-steps-input data-saved="{{ $lesson['steps']['saved'] }}" data-original="{{ $lesson['steps']['original'] }}">
            @if ($stepsError)
                <p class="mb-4 text-xs font-medium text-[#B91C1C]" data-row-error>{{ $stepsError }}</p>
            @endif

            <div class="hidden items-center justify-between gap-3 rounded-lg border border-dashed border-[#B9A5BA] px-4 py-3 text-sm text-[#6E5B70]" data-restore-note>
                <p>{{ __('admin.content.lessons.restore_note') }}</p>
                <button type="button" data-undo-restore class="{{ $quietButton }}">{{ __('admin.content.undo') }}</button>
            </div>

            <div data-steps-body>
                <div class="mb-4 flex flex-wrap items-center gap-2">
                    {{-- One "Add" button: a step with code or a note (a menu: Enter opens it, the arrows move, Escape closes) --}}
                    @php($menuItem = 'flex min-h-[40px] w-full items-center gap-2.5 rounded-md px-3 text-start text-sm font-medium text-[#2B1730] transition-colors hover:bg-[#F8F4E9] hover:text-[#502D55] focus:bg-[#F8F4E9] focus:text-[#502D55] focus:outline-none')
                    <div class="relative" data-add-menu>
                        <button type="button" id="add-{{ $lesson['key'] }}" data-add-toggle aria-haspopup="menu" aria-expanded="false" aria-controls="add-menu-{{ $lesson['key'] }}"
                                class="{{ $quietButton }} disabled:pointer-events-none disabled:opacity-40">
                            <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                            {{ __('admin.content.lessons.add') }}
                        </button>
                        <div id="add-menu-{{ $lesson['key'] }}" role="menu" aria-labelledby="add-{{ $lesson['key'] }}"
                             class="absolute start-0 top-full z-20 mt-1 hidden w-52 rounded-lg border border-[#ECE4DC] bg-white p-1 shadow-[0_8px_24px_rgba(43,23,48,0.12)]" data-add-list>
                            <button type="button" role="menuitem" tabindex="-1" data-add-step class="{{ $menuItem }}">
                                <svg class="h-4 w-4 shrink-0 text-[#935073]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="16 18 22 12 16 6"/><polyline points="8 6 2 12 8 18"/></svg>
                                {{ __('admin.content.lessons.add_step') }}
                            </button>
                            <button type="button" role="menuitem" tabindex="-1" data-add-note class="{{ $menuItem }}">
                                <svg class="h-4 w-4 shrink-0 text-[#935073]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="8" y1="13" x2="16" y2="13"/><line x1="8" y1="17" x2="13" y2="17"/></svg>
                                {{ __('admin.content.lessons.add_note') }}
                            </button>
                        </div>
                    </div>
                    @if ($lesson['steps']['is_saved'])
                        <button type="button" data-restore-steps class="ms-auto text-xs font-semibold text-[#502D55] transition-colors hover:text-[#935073] focus-visible:rounded {{ $ring }}">{{ __('admin.content.lessons.restore_steps') }}</button>
                    @endif
                </div>
                <div class="flex flex-col gap-7" data-step-list>
                    @foreach (array_filter($lesson['blocks'], fn (array $item): bool => $item['type'] === 'step') as $step)
                        @include('admin.content.partials.lesson-block', ['block' => $step])
                    @endforeach
                </div>
            </div>
        </div>

        {{-- The lesson's code, locked: it follows the steps --}}
        @include('admin.content.partials.full-code')
    @endif

    {{-- The page a CSS or JavaScript lesson's code runs in (guide_lesson_previews) --}}
    @if ($lesson['preview'])
        @php($previewError = $errors->first('lesson_preview.'.$lesson['key']))
        <div @class(['hidden' => $isAddedLesson && $lesson['language'] === 'html']) data-preview-section>
            <div class="mb-2 flex items-center gap-2">
                <label for="lesson-preview-{{ $lesson['key'] }}" class="{{ $blockLabel }}">{{ __('admin.content.lessons.preview_label') }}</label>
                @if ($lesson['preview']['is_saved'])
                    <span class="rounded bg-[#F6DBC0] px-1.5 py-0.5 text-[10px] font-bold uppercase tracking-wider text-[#502D55]">{{ __('admin.content.lessons.preview_saved') }}</span>
                @endif
            </div>
            <div class="overflow-hidden rounded-lg bg-[#2A1630] text-left" dir="ltr">
                <textarea id="lesson-preview-{{ $lesson['key'] }}" name="lesson_preview[{{ $lesson['key'] }}]" rows="4" spellcheck="false" autocapitalize="off" autocomplete="off" dir="ltr" wrap="off" data-preview-editor data-auto-height @if ($previewError) aria-invalid="true" @endif aria-describedby="lesson-preview-{{ $lesson['key'] }}-note"
                          class="code-font code-input block w-full resize-none overflow-x-auto overflow-y-hidden !whitespace-pre !break-normal border-0 bg-[#2A1630] px-4 py-3 text-left text-[#F3ECE4]">{{ "\n".$lesson['preview']['value'] }}</textarea>
            </div>
            @if ($previewError)
                <p class="mt-1.5 text-xs font-medium text-[#B91C1C]">{{ $previewError }}</p>
            @endif
            <p id="lesson-preview-{{ $lesson['key'] }}-note" @class(['mt-2 text-xs text-[#6E5B70]', 'sr-only' => $isAddedLesson])>{{ $isAddedLesson ? __('admin.content.lessons.preview_label') : __('admin.content.lessons.preview_note') }}</p>
        </div>
    @endif

    {{-- "Your turn": its text and hint; it can be taken out and put back --}}
    @if ($tryBlocks !== [])
        <div class="flex flex-col gap-7 border-t border-[#ECE4DC] pt-6" data-try-section>
            <div class="flex flex-wrap items-center gap-3">
                <button type="button" data-add-try @class([$quietButton, '!hidden' => $lesson['has_try']])>
                    <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                    {{ __('admin.content.lessons.add_try') }}
                </button>
                <button type="button" data-remove-try @class([$quietButton, '!hidden' => ! $lesson['has_try']])>{{ __('admin.content.lessons.remove_try') }}</button>
            </div>
            <fieldset @class(['min-w-0 flex-col gap-7', 'flex' => $lesson['has_try'], 'hidden' => ! $lesson['has_try']]) data-try-fields @disabled(! $lesson['has_try'])>
                {{-- What Run looks for: it stays the same whatever the text says --}}
                <div class="rounded-lg bg-[#F8F4E9] px-4 py-3 text-sm leading-6 text-[#2B1730]" data-try-goal>
                    @if ($lesson['goal'] !== [])
                        <p>{{ __('admin.content.lessons.try_goal_fixed') }}</p>
                        <ul class="mt-2 flex list-disc flex-col gap-1 ps-5 font-medium text-[#502D55]">
                            @foreach ($lesson['goal'] as $goal)
                                <li>{{ $goal }}</li>
                            @endforeach
                        </ul>
                    @else
                        <p>{{ __('admin.content.lessons.try_any_change') }}</p>
                    @endif
                </div>
                @foreach ($tryBlocks as $block)
                    @include('admin.content.partials.lesson-block')
                @endforeach
            </fieldset>
        </div>
    @endif
    </fieldset>
</section>
