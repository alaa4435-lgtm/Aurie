{{--
    The "Lessons" tab of the stage editor: the lesson list on the side, the chosen lesson's blocks in page order.
    Only the texts can change (lesson_texts[lesson][block][field][locale]); code is shown read only.
    $lessons: ContentManagementController::lessonRows(). The script (public/js/admin/stage-editor.js) picks the lesson
    and keeps the dots, the "Edited" chips and the English reference in step with the boxes.
--}}
@php
    $ring = 'focus:outline-none focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#502D55]';
    $dot = 'h-2 w-2 shrink-0 rounded-full';
    $blockLabel = 'text-[11px] font-semibold uppercase tracking-[0.08em] text-[#502D55] rtl:text-[13px] rtl:tracking-normal';
    // On the English page the left-to-right mark keeps the dots at the end of the words inside the right-to-left box
    $writeArabic = __('admin.content.lessons.write_arabic').(app()->getLocale() === 'ar' ? '' : "\u{200E}");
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
                    </button>
                </li>
            @endforeach
        </ol>

        <p class="mt-3 flex items-center gap-4 px-3 text-xs text-[#6E5B70]" data-lesson-legend>
            @foreach (['edited' => 'bg-[#166534]', 'missing' => 'bg-[#935073]'] as $state => $colour)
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
                    $codeAfter = $lesson['has_steps'] ? 'step' : 'intro';
                    $lastOfType = collect($lesson['blocks'])->where('type', $codeAfter)->keys()->last() ?? 1;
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
                    @php
                        $label = __('admin.content.lessons.types.'.$block['type'], ['number' => $block['number']]);
                        $name = "lesson_texts[{$lesson['key']}][{$block['block']}][{$block['field']}]";
                        $id = "text-{$lesson['key']}-{$block['block']}-{$block['field']}";
                    @endphp
                    <div data-text-block="{{ $block['type'] }}">
                        {{-- What the text is; on the end side: back to the default, and the "Edited" chip --}}
                        @foreach ($block['texts'] as $locale => $text)
                            <div class="mb-2 flex min-h-[22px] flex-wrap items-center gap-x-3 gap-y-1" data-locale="{{ $locale }}">
                                <label for="{{ $id }}-{{ $locale }}" class="{{ $blockLabel }}" data-block-label>{{ $label }}@if ($block['type'] === 'step')<span class="font-normal normal-case tracking-normal text-[#6E5B70]"> · {{ __('admin.content.lessons.explanation') }}</span>@endif</label>
                                <span class="ms-auto flex items-center gap-3">
                                    <button type="button" data-reset-text="{{ $id }}-{{ $locale }}" @class(['text-xs font-semibold text-[#502D55] transition-colors hover:text-[#935073] focus-visible:rounded', $ring, 'hidden' => ! $text['is_edited']])>
                                        {{ __('admin.content.lessons.reset') }}
                                    </button>
                                    <x-admin.badge tone="peach" :class="$text['is_edited'] ? '' : 'hidden'" data-edited-badge="{{ $id }}-{{ $locale }}">{{ __('admin.content.lessons.edited') }}</x-admin.badge>
                                </span>
                            </div>
                        @endforeach

                        {{-- What the text explains: the lines this step adds, or the line of this note --}}
                        @if ($block['code'] !== '')
                            <x-admin.locked-code class="mb-2" :file="$lesson['file']" :language="$lesson['language']" :code="$block['code']" data-block-code="" />
                        @endif

                        @foreach ($block['texts'] as $locale => $text)
                            @php
                                $field = "{$id}-{$locale}";
                                $error = $errors->first("lesson_texts.{$lesson['key']}.{$block['block']}.{$block['field']}.{$locale}") ?: null;
                                $isArabic = $locale === 'ar';
                                $describedBy = trim(($isArabic ? $id.'-reference ' : '').($error ? $field.'-error' : ''));
                            @endphp
                            <div data-locale="{{ $locale }}">
                                @if ($isArabic)
                                    <div id="{{ $id }}-reference" dir="ltr" lang="en" class="mb-2 flex items-start gap-2.5 rounded-lg border border-dashed border-[#B9A5BA] px-3 py-2 text-left text-sm leading-6 text-[#6E5B70]" data-reference>
                                        <span class="mt-1 shrink-0 rounded bg-[#EFE7F1] px-1.5 py-0.5 text-[10px] font-semibold leading-none text-[#502D55]">EN</span>
                                        <p class="min-w-0 whitespace-pre-line break-words" data-reference-of="{{ $id }}-en">{{ $block['texts']['en']['value'] }}</p>
                                    </div>
                                @endif
                                <x-admin.textarea :id="$field" :name="$name.'['.$locale.']'" :lang="$locale" :dir="$isArabic ? 'rtl' : 'ltr'" rows="2" required maxlength="2000"
                                                  :placeholder="$isArabic ? $writeArabic : null"
                                                  :class="'block resize-none overflow-hidden'.($isArabic ? ' placeholder:!text-[#6E5B70] placeholder-shown:border-[#935073]' : '')" data-auto-height :data-saved="$text['saved']" :data-default="$text['default']"
                                                  :data-title-of="$block['type'] === 'title' ? $lesson['key'].'-'.$locale : null"
                                                  :aria-describedby="$describedBy ?: null" :invalid="(bool) $error">{{ $text['value'] }}</x-admin.textarea>
                                @if ($error)
                                    <p id="{{ $field }}-error" class="mt-1.5 text-xs font-medium text-[#B91C1C]">{{ $error }}</p>
                                @endif
                            </div>
                        @endforeach
                    </div>

                    {{-- The lesson's code, locked --}}
                    @if ($blockIndex === $lastOfType)
                        <div>
                            <p class="mb-2 {{ $blockLabel }}">{{ __('admin.content.lessons.full_code') }}</p>
                            <x-admin.locked-code :file="$lesson['file']" :language="$lesson['language']" :code="$lesson['code']" data-locked-code="" />
                            <p class="mt-2 text-xs text-[#6E5B70]">{{ __('admin.content.lessons.code_note') }}</p>
                        </div>
                    @endif
                @endforeach
            </section>
        @endforeach
    </div>
</div>
