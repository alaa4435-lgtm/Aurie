{{--
    One text of a lesson in the "Lessons" tab: its label, its code (steps and notes) and its box in both languages.
    A step can also be moved, deleted and have its code edited (public/js/admin/lesson-steps.js); a step the admin
    added can be placed anywhere in the lesson's code. A note the admin added has a title and a text, no code.
    $lesson, $block: ContentManagementController::lessonRows(). With the keys __LESSON__ and __KEY__ it is the template
    of a new step or note (is_note).
--}}
@php
    $ring = 'focus:outline-none focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#502D55]';
    $iconButton = 'inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-md text-[#6E5B70] transition-colors disabled:pointer-events-none disabled:opacity-40 '.$ring;
    $blockLabel = 'text-[11px] font-semibold uppercase tracking-[0.08em] text-[#502D55] rtl:text-[13px] rtl:tracking-normal';
    $isStep = $block['type'] === 'step';
    $isAdded = \App\Support\GuideLessonSteps::isAdded($block['block']) || $block['block'] === '__KEY__';
    // Every text of a lesson the admin added is the admin's own: no original to go back to
    $isOwn = $isAdded || ($lesson['is_added'] ?? false);
    // Its hint may stay empty
    $isOptionalText = ($lesson['is_added'] ?? false) && $block['type'] === 'logic';
    $isNote = $block['is_note'] ?? false;
    $isNew = ($block['is_new'] ?? false) || $block['block'] === '__KEY__';
    $stepLabel = $isNote ? __('admin.content.lessons.note_label') : __('admin.content.lessons.types.step', ['number' => $block['number']]);
    $name = "lesson_texts[{$lesson['key']}][{$block['block']}][{$block['field']}]";
    $id = "text-{$lesson['key']}-{$block['block']}-{$block['field']}";
    $codeError = $isStep && ! $isNote ? $errors->first("lesson_steps.{$lesson['key']}.{$block['block']}") : '';
    // On the English page the left-to-right mark keeps the dots at the end of the words inside the right-to-left box
    $writeArabic = __('admin.content.lessons.write_arabic').(app()->getLocale() === 'ar' ? '' : "\u{200E}");
@endphp

<div data-text-block="{{ $block['type'] }}" @if ($isStep) data-step="{{ $block['block'] }}" @endif @if ($isNote) data-note-block @endif>
    <div data-block-body>
        <div class="mb-2 flex items-center gap-2">
            {{-- What the text is; on the end side: back to the default, and the "Edited" chip --}}
            @foreach ($block['texts'] as $locale => $text)
                <div class="flex min-h-[22px] min-w-0 flex-1 flex-wrap items-center gap-x-3 gap-y-1" data-locale="{{ $locale }}">
                    <label for="{{ $id }}-{{ $locale }}" class="{{ $blockLabel }}" data-block-label><span @if ($isStep && ! $isNote) data-step-label @endif>{{ $isStep ? $stepLabel : __('admin.content.lessons.types.'.$block['type'], ['number' => $block['number']]) }}</span>@if ($isStep && ! $isNote)<span class="font-normal normal-case tracking-normal text-[#6E5B70]"> · {{ __('admin.content.lessons.explanation') }}</span>@endif</label>
                    <span class="ms-auto flex items-center gap-3">
                        @if ($isOwn)
                            {{-- Until it is saved --}}
                            @if ($isNew)
                                <x-admin.badge tone="green">{{ __('admin.content.lessons.new') }}</x-admin.badge>
                            @endif
                        @else
                            <button type="button" data-reset-text="{{ $id }}-{{ $locale }}" @class(['text-xs font-semibold text-[#502D55] transition-colors hover:text-[#935073] focus-visible:rounded', $ring, 'hidden' => ! $text['is_edited']])>
                                {{ __('admin.content.lessons.reset') }}
                            </button>
                            <x-admin.badge tone="peach" :class="$text['is_edited'] ? '' : 'hidden'" data-edited-badge="{{ $id }}-{{ $locale }}">{{ __('admin.content.lessons.edited') }}</x-admin.badge>
                        @endif
                    </span>
                </div>
            @endforeach

            @if ($isStep)
                <div class="flex shrink-0 items-center">
                    @foreach (['-1' => ['move_up', '18 15 12 9 6 15'], '1' => ['move_down', '6 9 12 15 18 9']] as $direction => [$label, $points])
                        <button type="button" data-move-step="{{ $direction }}" title="{{ __('admin.content.'.$label) }}" class="{{ $iconButton }} hover:bg-[#F8F4E9] hover:text-[#502D55]">
                            <span class="sr-only">{{ __('admin.content.'.$label) }}: <span @unless ($isNote) data-step-label @endunless>{{ $stepLabel }}</span></span>
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="{{ $points }}"/></svg>
                        </button>
                    @endforeach
                    @php
                        $deleteLabel = __('admin.content.lessons.'.($isNote ? 'delete_note' : 'delete_step'));
                    @endphp
                    <button type="button" data-delete-step title="{{ $deleteLabel }}" class="{{ $iconButton }} hover:bg-[#FEE2E2] hover:text-[#B91C1C]">
                        <span class="sr-only">{{ $deleteLabel }}: <span @unless ($isNote) data-step-label @endunless>{{ $stepLabel }}</span></span>
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/><path d="M10 11v6"/><path d="M14 11v6"/><path d="M9 6V4a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2"/></svg>
                    </button>
                </div>
            @endif
        </div>

        {{-- What the text explains: the lines this step adds, or the line of a note --}}
        @if ($isStep && ! $isNote)
            <div @class(['mb-2 overflow-hidden rounded-lg bg-[#2A1630] text-left', 'ring-2 ring-[#B91C1C]' => $codeError]) dir="ltr" data-block-code="">
                <div class="flex min-h-[32px] flex-wrap items-center gap-x-3 gap-y-1 border-b border-white/10 px-4 py-1">
                    <span class="font-mono text-xs font-semibold text-[#F8F4E9]" data-step-file>{{ $lesson['file'] }}</span>
                    @if ($isAdded)
                        <label class="ms-auto flex min-w-0 items-center gap-2 text-xs text-[#F6DBC0]">
                            <span class="shrink-0">{{ __('admin.content.lessons.place') }}</span>
                            <select data-step-place class="h-7 w-64 min-w-0 rounded-md border border-white/20 bg-[#502D55] py-0 pe-7 ps-2 font-mono text-xs text-[#F8F4E9] focus-visible:outline focus-visible:outline-2 focus-visible:outline-[#F6DBC0]"></select>
                        </label>
                    @endif
                </div>
                <div>
                    <textarea rows="1" spellcheck="false" autocapitalize="off" autocomplete="off" dir="ltr" data-step-code data-auto-height aria-label="{{ __('admin.content.lessons.step_code') }}"
                              class="code-font code-input block w-full resize-none overflow-hidden border-0 bg-[#2A1630] px-4 py-3 text-left text-[#F3ECE4]"
                              @if ($codeError) aria-invalid="true" aria-describedby="{{ $id }}-code-error" @endif>{{ "\n".$block['code'] }}</textarea>
                </div>
            </div>
            @if ($codeError)
                <p id="{{ $id }}-code-error" class="mb-2 text-xs font-medium text-[#B91C1C]">{{ $codeError }}</p>
            @endif
        @elseif ($block['code'] !== '')
            <x-admin.locked-code class="mb-2" :file="$lesson['file']" :language="$lesson['language']" :code="$block['code']" data-block-code="" />
        @endif

        @foreach ($block['texts'] as $locale => $text)
            @php
                $field = "{$id}-{$locale}";
                $error = $errors->first("lesson_texts.{$lesson['key']}.{$block['block']}.{$block['field']}.{$locale}") ?: null;
                $isArabic = $locale === 'ar';
                $describedBy = trim(($isArabic ? $id.'-reference ' : '').($error ? $field.'-error' : ''));
                $placeholder = $isArabic ? $writeArabic : ($isOwn ? __('admin.content.lessons.write_english') : null);
            @endphp
            <div data-locale="{{ $locale }}">
                @if ($isNote)
                    {{-- A note's title, then its text --}}
                    @php
                        $title = $block['titles'][$locale];
                        $titleName = "lesson_texts[{$lesson['key']}][{$block['block']}][title][{$locale}]";
                        $titleError = $errors->first("lesson_texts.{$lesson['key']}.{$block['block']}.title.{$locale}") ?: null;
                        $titlePlaceholder = __('admin.content.lessons.write_title_'.($isArabic ? 'arabic' : 'english'));
                    @endphp
                    <label for="{{ $field }}-title" class="mb-1 block text-xs font-medium text-[#6E5B70]">{{ __('admin.content.lessons.note_title') }}</label>
                    <x-admin.input :id="$field.'-title'" :name="$titleName" :lang="$locale" :dir="$isArabic ? 'rtl' : 'ltr'" required maxlength="200"
                                   :placeholder="$titlePlaceholder" class="placeholder:!text-[#6E5B70] placeholder-shown:border-[#935073]" :data-note-title="$locale"
                                   :data-saved="$title['saved']" :data-default="$title['default']" :value="$title['value']"
                                   :aria-describedby="$titleError ? $field.'-title-error' : null" :invalid="(bool) $titleError" />
                    @if ($titleError)
                        <p id="{{ $field }}-title-error" class="mt-1.5 text-xs font-medium text-[#B91C1C]">{{ $titleError }}</p>
                    @endif
                    <p class="mb-1 mt-3 text-xs font-medium text-[#6E5B70]" aria-hidden="true">{{ __('admin.content.lessons.note_text') }}</p>
                @endif
                @if ($isArabic)
                    <div id="{{ $id }}-reference" dir="ltr" lang="en" class="mb-2 flex items-start gap-2.5 rounded-lg border border-dashed border-[#B9A5BA] px-3 py-2 text-left text-sm leading-6 text-[#6E5B70]" data-reference>
                        <span class="mt-1 shrink-0 rounded bg-[#EFE7F1] px-1.5 py-0.5 text-[10px] font-semibold leading-none text-[#502D55]">EN</span>
                        <p class="min-w-0 whitespace-pre-line break-words" data-reference-of="{{ $id }}-en">{{ $block['texts']['en']['value'] }}</p>
                    </div>
                @endif
                <x-admin.textarea :id="$field" :name="$name.'['.$locale.']'" :lang="$locale" :dir="$isArabic ? 'rtl' : 'ltr'" rows="2" :required="! $isOptionalText" maxlength="2000" :data-optional-text="$isOptionalText"
                                  :placeholder="$placeholder"
                                  :class="'block resize-none overflow-hidden'.($placeholder ? ' placeholder:!text-[#6E5B70]'.($isOptionalText ? '' : ' placeholder-shown:border-[#935073]') : '')" data-auto-height :data-saved="$text['saved']" :data-default="$text['default']"
                                  :data-title-of="$block['type'] === 'title' ? $lesson['key'].'-'.$locale : null"
                                  :aria-describedby="$describedBy ?: null" :invalid="(bool) $error">{{ $text['value'] }}</x-admin.textarea>
                @if ($error)
                    <p id="{{ $field }}-error" class="mt-1.5 text-xs font-medium text-[#B91C1C]">{{ $error }}</p>
                @endif
            </div>
        @endforeach
    </div>

    @if ($isStep)
        <div class="hidden items-center justify-between gap-3 rounded-lg border border-dashed border-[#B9A5BA] px-4 py-2 text-sm text-[#6E5B70]" data-step-deleted>
            <p>{{ __('admin.content.lessons.'.($isNote ? 'note_deleted' : 'step_deleted')) }}</p>
            <button type="button" data-undo-step class="inline-flex h-8 items-center rounded-lg border border-[#ECE4DC] bg-white px-3 text-[13px] font-semibold text-[#502D55] transition-colors hover:bg-[#F8F4E9] {{ $ring }}">{{ __('admin.content.undo') }}</button>
        </div>
    @endif
</div>
