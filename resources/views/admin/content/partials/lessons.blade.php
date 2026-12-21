{{--
    The "Lessons" tab of the stage editor: the lesson list on the side, the chosen lesson's blocks in page order.
    Only the texts can change (lesson_texts[lesson][block][field][locale]); code is shown read only.
    $lessons: ContentManagementController::lessonRows(). The script (public/js/admin/stage-editor.js) picks the lesson.
--}}
@php
    $ring = 'focus:outline-none focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#502D55]';
    $codeChip = 'max-w-full break-all rounded-md bg-[#2A1630] px-2 py-0.5 text-left font-mono text-[13px] text-[#F6DBC0]';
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
                        <span class="max-w-[14rem] lg:max-w-none">
                            <span class="sr-only">{{ __('admin.content.lessons.lesson', ['number' => $index + 1]) }}: </span>
                            @foreach ($lesson['titles'] as $locale => $title)
                                <span data-locale="{{ $locale }}"><bdi dir="{{ $locale === 'ar' ? 'rtl' : 'ltr' }}" data-lesson-title="{{ $lesson['key'] }}-{{ $locale }}">{{ $title }}</bdi></span>
                            @endforeach
                        </span>
                    </button>
                </li>
            @endforeach
        </ol>
    </nav>

    {{-- The chosen lesson --}}
    <div class="min-w-0">
        @foreach ($lessons as $index => $lesson)
            <section id="lesson-panel-{{ $lesson['key'] }}" @class(['divide-y divide-[#ECE4DC]', 'hidden' => ! $loop->first]) data-lesson-panel="{{ $lesson['key'] }}"
                     aria-label="{{ __('admin.content.lessons.lesson', ['number' => $index + 1]) }}">
                @php
                    // The full code sits where the guide shows it: after the steps, or before the line notes
                    $codeAfter = $lesson['has_steps'] ? 'step' : 'intro';
                    $lastOfType = collect($lesson['blocks'])->where('type', $codeAfter)->keys()->last() ?? 1;
                @endphp

                @foreach ($lesson['blocks'] as $blockIndex => $block)
                    @php
                        $label = __('admin.content.lessons.types.'.$block['type'], ['number' => $block['number']]);
                        $name = "lesson_texts[{$lesson['key']}][{$block['block']}][{$block['field']}]";
                        $id = "text-{$lesson['key']}-{$block['block']}-{$block['field']}";
                    @endphp
                    <div class="px-5 py-5 sm:px-6" data-text-block>
                        @if ($block['code'] !== [])
                            <div class="mb-3 flex flex-wrap gap-1.5" dir="ltr">
                                @foreach ($block['code'] as $line)
                                    <code class="{{ $codeChip }}">{{ $line }}</code>
                                @endforeach
                            </div>
                        @endif

                        @foreach ($block['texts'] as $locale => $text)
                            @php
                                $field = "{$id}-{$locale}";
                                $errorKey = "lesson_texts.{$lesson['key']}.{$block['block']}.{$block['field']}.{$locale}";
                                $error = $errors->first($errorKey) ?: null;
                                $value = old($errorKey, $text['saved']);
                                $isEdited = \App\Support\GuideLessonTexts::normalize($value) !== \App\Support\GuideLessonTexts::normalize($text['default']);
                            @endphp
                            <div data-locale="{{ $locale }}">
                                <div class="mb-1.5 flex flex-wrap items-center gap-x-3 gap-y-1">
                                    <label for="{{ $field }}" class="text-sm font-medium text-[#2B1730]">{{ $label }}</label>
                                    <x-admin.badge tone="peach" :class="$isEdited ? '' : 'hidden'" data-edited-badge>{{ __('admin.content.lessons.edited') }}</x-admin.badge>
                                    <button type="button" data-reset-text="{{ $field }}" @class(['ms-auto text-sm font-semibold text-[#502D55] transition-colors hover:text-[#935073] focus-visible:rounded', $ring, 'hidden' => ! $isEdited])>
                                        {{ __('admin.content.lessons.reset') }}
                                    </button>
                                </div>
                                <x-admin.textarea :id="$field" :name="$name.'['.$locale.']'" :lang="$locale" :dir="$locale === 'ar' ? 'rtl' : 'ltr'" rows="{{ $block['type'] === 'title' ? 1 : 3 }}" required maxlength="2000"
                                                  class="resize-none overflow-hidden" data-auto-height :data-saved="$text['saved']" :data-default="$text['default']"
                                                  :data-title-of="$block['type'] === 'title' ? $lesson['key'].'-'.$locale : null"
                                                  :aria-describedby="$error ? $field.'-error' : null" :invalid="(bool) $error">{{ $value }}</x-admin.textarea>
                                @if ($error)
                                    <p id="{{ $field }}-error" class="mt-1.5 text-xs font-medium text-[#B91C1C]">{{ $error }}</p>
                                @endif
                            </div>
                        @endforeach
                    </div>

                    {{-- The lesson's code, locked --}}
                    @if ($blockIndex === $lastOfType)
                        <div class="px-5 py-5 sm:px-6">
                            <p class="mb-1.5 text-sm font-medium text-[#2B1730]">{{ __('admin.content.lessons.full_code') }}</p>
                            <div class="overflow-hidden rounded-lg bg-[#2A1630]" dir="ltr" data-locked-code>
                                <div class="flex h-10 items-center gap-2 border-b border-white/10 px-4">
                                    <svg class="h-3.5 w-3.5 shrink-0 text-[#F6DBC0]/70" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                                    <span class="font-mono text-xs font-semibold text-[#F8F4E9]">{{ $lesson['file'] }}</span>
                                    <span class="ms-auto text-xs text-[#F6DBC0]/80">{{ __('admin.content.lessons.locked') }}</span>
                                </div>
                                <pre class="overflow-x-auto p-4 font-mono text-[13px] leading-6 text-[#F3ECE4]"><code>{{ $lesson['code'] }}</code></pre>
                            </div>
                            <p class="mt-2 text-xs text-[#6E5B70]">{{ __('admin.content.lessons.code_note') }}</p>
                        </div>
                    @endif
                @endforeach
            </section>
        @endforeach
    </div>
</div>
