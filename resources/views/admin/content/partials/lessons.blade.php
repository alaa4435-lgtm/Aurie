{{--
    The "Lessons" tab of the stage editor: the lesson list on the side, the chosen lesson's blocks in page order.
    Texts are sent as lesson_texts[lesson][block][field][locale], a lesson's code and steps as one JSON field,
    lesson_steps[lesson] (public/js/admin/lesson-steps.js). The full code is read only: it follows the steps.
    $lessons: ContentManagementController::lessonRows(). The script (public/js/admin/stage-editor.js) picks the lesson
    and keeps the dots, the "Edited" chips and the English reference in step with the boxes.
--}}
@php
    $ring = 'focus:outline-none focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#502D55]';
    $dot = 'h-2 w-2 shrink-0 rounded-full';
    $blockLabel = 'text-[11px] font-semibold uppercase tracking-[0.08em] text-[#502D55] rtl:text-[13px] rtl:tracking-normal';
    $quietButton = 'inline-flex h-8 shrink-0 items-center gap-1.5 rounded-lg border border-[#ECE4DC] bg-white px-3 text-[13px] font-semibold text-[#502D55] transition-colors hover:bg-[#F8F4E9] '.$ring;
@endphp

<div class="grid grid-cols-[minmax(0,1fr)] lg:grid-cols-[15rem_minmax(0,1fr)]">
    {{-- Lesson list --}}
    <nav aria-label="{{ __('admin.content.lessons.list') }}" class="border-b border-[#ECE4DC] p-3 lg:border-b-0 lg:border-e">
        <ol class="flex gap-1 overflow-x-auto lg:flex-col lg:overflow-visible">
            @foreach ($lessons as $index => $lesson)
                <li class="relative shrink-0">
                    <button type="button" data-show-lesson="{{ $lesson['key'] }}" aria-current="false" aria-controls="lesson-panel-{{ $lesson['key'] }}"
                            class="flex min-h-[44px] w-full items-start gap-3 rounded-lg px-3 py-2.5 text-start text-sm text-[#6E5B70] transition-colors hover:bg-[#F8F4E9] hover:text-[#502D55] aria-[current=true]:bg-[#F8F4E9] aria-[current=true]:font-semibold aria-[current=true]:text-[#502D55] lg:w-full {{ $ring }}">
                        <span class="mt-px inline-flex h-5 min-w-5 shrink-0 items-center justify-center rounded-md bg-[#ECE4DC] px-1 text-[11px] font-bold text-[#502D55]" aria-hidden="true">{{ $index + 1 }}</span>
                        <span class="max-w-[14rem] flex-1 lg:max-w-none">
                            <span class="sr-only">{{ __('admin.content.lessons.lesson', ['number' => $index + 1]) }}: </span>
                            @foreach ($lesson['titles'] as $locale => $title)
                                <span data-locale="{{ $locale }}"><bdi dir="{{ $locale === 'ar' ? 'rtl' : 'ltr' }}" data-lesson-title="{{ $lesson['key'] }}-{{ $locale }}">{{ $title }}</bdi></span>
                            @endforeach
                        </span>
                        @foreach ($lesson['states'] as $locale => $state)
                            <span class="mt-1.5 flex w-2 shrink-0" data-locale="{{ $locale }}">
                                <span class="{{ $dot }} data-[state=none]:hidden data-[state=edited]:bg-[#166534] data-[state=missing]:bg-[#935073]" data-lesson-dot="{{ $lesson['key'] }}-{{ $locale }}" data-state="{{ $state }}"><span class="sr-only">{{ $state === 'none' ? '' : __('admin.content.lessons.legend.'.$state) }}</span></span>
                            </span>
                        @endforeach
                        {{-- The full code is written by hand (Unlocked): a mauve ring, in both languages --}}
                        <span @class(['mt-1.5 h-2 w-2 shrink-0 rounded-full border-2 border-[#935073]', 'hidden' => ! ($lesson['is_manual'] ?? false)]) title="{{ __('admin.content.lessons.legend.manual') }}" data-manual-dot="{{ $lesson['key'] }}"><span class="sr-only">{{ __('admin.content.lessons.legend.manual') }}</span></span>
                    </button>
                </li>
            @endforeach
        </ol>

        <p class="mt-3 flex flex-wrap items-center gap-x-4 gap-y-1 px-3 text-xs text-[#6E5B70]" data-lesson-legend>
            @foreach (['edited' => 'bg-[#166534]', 'missing' => 'bg-[#935073]', 'manual' => 'border-2 border-[#935073]'] as $state => $colour)
                <span class="inline-flex items-center gap-1.5"><span class="{{ $dot }} {{ $colour }}" aria-hidden="true"></span><span data-legend="{{ $state }}">{{ __('admin.content.lessons.legend.'.$state) }}</span></span>
            @endforeach
        </p>
    </nav>

    {{-- The chosen lesson --}}
    <div class="min-w-0">
        @foreach ($lessons as $index => $lesson)
            <section id="lesson-panel-{{ $lesson['key'] }}" @class(['flex-col gap-7 px-5 py-6 sm:px-6', 'flex' => $loop->first, 'hidden' => ! $loop->first]) data-lesson-panel="{{ $lesson['key'] }}"
                     aria-label="{{ __('admin.content.lessons.lesson', ['number' => $index + 1]) }}">
                @php
                    // The full code sits where the guide shows it: after the steps, or before the line notes
                    $lastOfType = collect($lesson['blocks'])->where('type', 'intro')->keys()->last() ?? 1;
                @endphp

                {{-- Lesson header: its name, and the learner's page in a new tab --}}
                <header class="flex flex-wrap items-start justify-between gap-x-4 gap-y-3">
                    <div class="min-w-0 flex-1 basis-60">
                        <p class="text-xs text-[#6E5B70]">{{ __('admin.content.lessons.lesson', ['number' => $index + 1]) }}</p>
                        @foreach ($lesson['titles'] as $locale => $title)
                            <h2 class="font-serif text-xl leading-7 text-[#2B1730]" data-locale="{{ $locale }}"><bdi dir="{{ $locale === 'ar' ? 'rtl' : 'ltr' }}" data-lesson-title="{{ $lesson['key'] }}-{{ $locale }}">{{ $title }}</bdi></h2>
                        @endforeach
                    </div>
                    <div class="flex flex-wrap items-center gap-x-3 gap-y-1.5">
                        <p id="preview-note-{{ $lesson['key'] }}" class="hidden text-xs text-[#6E5B70]" data-preview-note>{{ __('admin.content.lessons.save_first') }}</p>
                        @foreach (\App\Support\GuideLessonTexts::LOCALES as $locale)
                            <a href="{{ route('admin.content.preview', ['stage' => $stage, 'lang' => $locale]) }}#lesson-{{ $index + 1 }}" target="_blank" rel="noopener" data-locale="{{ $locale }}" data-preview-link aria-describedby="preview-note-{{ $lesson['key'] }}"
                               class="inline-flex h-8 items-center gap-1.5 rounded-lg border border-[#ECE4DC] bg-white px-3 text-[13px] font-semibold text-[#502D55] transition-colors hover:bg-[#F8F4E9] {{ $ring }}">
                                <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                                {{ __('admin.content.lessons.preview') }}
                                <span class="sr-only">({{ __('admin.content.lessons.new_tab') }})</span>
                            </a>
                        @endforeach
                    </div>
                </header>

                @foreach ($lesson['blocks'] as $blockIndex => $block)
                    @if ($lesson['steps'] && $block['type'] === 'step')
                        {{-- All steps at once: the script moves, adds and deletes them inside this list --}}
                        @continue($block['number'] !== 1)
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
                                <div class="flex flex-col gap-7" data-step-list>
                                    @foreach (array_filter($lesson['blocks'], fn (array $item): bool => $item['type'] === 'step') as $step)
                                        @include('admin.content.partials.lesson-block', ['block' => $step])
                                    @endforeach
                                </div>
                                <div class="mt-4 flex flex-wrap items-center gap-2">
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
                            </div>
                        </div>
                    @else
                        @include('admin.content.partials.lesson-block')
                    @endif

                    {{-- The lesson's code, locked: it follows the steps --}}
                    @if ($lesson['has_steps'] && $block['type'] === 'step')
                        @include('admin.content.partials.full-code')
                    @elseif (! $lesson['has_steps'] && $blockIndex === $lastOfType)
                        <div>
                            <p class="mb-2 {{ $blockLabel }}">{{ __('admin.content.lessons.full_code') }}</p>
                            <x-admin.locked-code :file="$lesson['file']" :language="$lesson['language']" :code="$lesson['code']" data-locked-code="" />
                            <p class="mt-2 text-xs text-[#6E5B70]">{{ __('admin.content.lessons.code_note') }}</p>
                        </div>
                    @endif
                @endforeach

                {{-- The page a CSS or JavaScript lesson's code runs in (guide_lesson_previews) --}}
                @if ($lesson['preview'])
                    <div>
                        <div class="mb-2 flex items-center gap-2">
                            <label for="lesson-preview-{{ $lesson['key'] }}" class="{{ $blockLabel }}">{{ __('admin.content.lessons.preview_label') }}</label>
                            @if ($lesson['preview']['is_saved'])
                                <span class="rounded bg-[#F6DBC0] px-1.5 py-0.5 text-[10px] font-bold uppercase tracking-wider text-[#502D55]">{{ __('admin.content.lessons.preview_saved') }}</span>
                            @endif
                        </div>
                        <div class="overflow-hidden rounded-lg bg-[#2A1630] text-left" dir="ltr">
                            <textarea id="lesson-preview-{{ $lesson['key'] }}" name="lesson_preview[{{ $lesson['key'] }}]" rows="4" spellcheck="false" autocapitalize="off" autocomplete="off" dir="ltr" wrap="off" data-preview-editor data-auto-height aria-describedby="lesson-preview-{{ $lesson['key'] }}-note"
                                      class="code-font code-input block w-full resize-none overflow-x-auto overflow-y-hidden !whitespace-pre !break-normal border-0 bg-[#2A1630] px-4 py-3 text-left text-[#F3ECE4]">{{ "\n".$lesson['preview']['value'] }}</textarea>
                        </div>
                        <p id="lesson-preview-{{ $lesson['key'] }}-note" class="mt-2 text-xs text-[#6E5B70]">{{ __('admin.content.lessons.preview_note') }}</p>
                    </div>
                @endif
            </section>
        @endforeach
    </div>
</div>
