{{--
    One guide lesson, as two screens for the focus player (public/js/guide/slides.js shows one at a time):
      learn     the idea in one sentence, the code with what the browser shows, and a short note per line
      practice  your turn: the challenge, its editor + live result; "How it works" is a hint you open
    Result iframes use sandbox="allow-scripts" only (never allow-same-origin), so lesson code cannot reach the app.
    A lesson with a result also has a challenge; running changed code is recorded via $tryUrl.
--}}
@props(['lesson', 'number', 'guide', 'count' => null, 'tried' => false, 'tryUrl' => null])

@php
    $text = fn (string $field) => \App\Models\StageGuide::lessonText($lesson, $field);
    $id = 'lesson-'.$number;
    $title = $text('title');
    $hasPreview = (bool) ($lesson['preview'] ?? true);
    $isCompare = $hasPreview && (bool) ($lesson['compare'] ?? false);
    $document = $guide->lessonDocument($lesson);
    // The editor holds only the lesson's own code; the result adds the preview lines when it is drawn
    $editorCode = \App\Models\StageGuide::editorCode($lesson);
    $language = $lesson['language'] ?? 'html';
    $explain = $text('explain') ?? [];
    $logic = $text('logic');
    $try = $text('try');
    $lessonOf = $count ? __('stages.lesson_of', ['current' => $number, 'total' => $count]) : __('stages.lesson_number', ['number' => $number]);
    $eyebrow = $lessonOf.' · '.$title;
    $heading = 'focus:outline-none font-serif text-[1.75rem] leading-tight text-[#2B1730] sm:text-[2rem]';
@endphp

<section id="{{ $id }}" aria-labelledby="{{ $id }}-title" data-lesson
    data-lesson-index="{{ $number - 1 }}"
    @if ($hasPreview) data-requires-try data-tried="{{ $tried ? '1' : '0' }}" data-try-url="{{ $tryUrl }}" @endif>

    {{-- 1. Learn: the idea, the code, what it shows, what each line does --}}
    <div class="lesson-part" data-part="learn" data-part-title="{{ __('stages.parts.learn') }}">
        <p class="text-sm font-semibold text-[#935073]">{{ $lessonOf }}</p>
        <h2 id="{{ $id }}-title" tabindex="-1" data-slide-heading class="lesson-title mt-2 font-serif text-[2rem] leading-[1.15] text-[#2B1730] focus:outline-none sm:text-[2.5rem]">{{ $title }}</h2>
        <p class="lesson-lead mt-3 max-w-[60ch] text-lg leading-[1.75] text-[#4A3A4D]">{{ \App\Support\GuideText::format($text('intro')) }}</p>

        <div @class(['mt-6 grid items-start gap-6', 'lg:grid-cols-2' => $hasPreview])>
            <div>
                <p class="mb-2 text-sm font-semibold text-[#502D55]">{{ __('stages.code') }}</p>
                <x-guide.code-block :code="$lesson['code']" :language="$lesson['language']" />

                @if ($explain !== [])
                    <ul class="mt-4 space-y-2" data-notes>
                        @foreach ($explain as $row)
                            <li class="flex flex-wrap items-baseline gap-x-2 gap-y-1 text-[16px] leading-7 text-[#2B1730]" data-note>
                                <code dir="ltr" class="max-w-full break-all rounded-md bg-[#2A1630] px-2 py-0.5 text-left font-mono text-[13px] text-[#F6DBC0]">{{ $row['code'] }}</code>
                                <span>{{ \App\Support\GuideText::format($row['text']) }}</span>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>

            @if ($hasPreview)
                <div>
                    <p class="mb-2 text-sm font-semibold text-[#502D55]">{{ __('stages.result') }}</p>
                    @if ($isCompare)
                        <div class="grid gap-3">
                            <x-guide.browser :label="__('stages.before')" :srcdoc="$guide->lessonDocument($lesson, withStyle: false)" lazy
                                height="h-32" sandbox="allow-scripts" data-preview />
                            <x-guide.browser :label="__('stages.after')" :srcdoc="$document" lazy
                                height="h-32" sandbox="allow-scripts" data-preview data-result />
                        </div>
                    @else
                        <x-guide.browser :label="__('stages.result')" :srcdoc="$document" lazy
                            sandbox="allow-scripts" data-preview data-result />
                    @endif
                </div>
            @endif
        </div>
    </div>

    {{-- 2. Your turn: the challenge, always open --}}
    @if (filled($logic) || filled($try))
        <div class="lesson-part" data-part="practice" data-part-title="{{ __('stages.parts.practice') }}">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div class="min-w-0">
                    <p class="text-sm font-semibold text-[#935073]">{{ $eyebrow }}</p>
                    <h3 tabindex="-1" data-slide-heading class="mt-2 {{ $heading }}">{{ __('stages.parts.practice') }}</h3>
                </div>
                @if ($try && $hasPreview)
                    <span data-try-status
                        @class([
                            'mt-1 inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-xs font-semibold',
                            'bg-emerald-50 text-emerald-700' => $tried,
                            'bg-white text-[#6E5B70] ring-1 ring-[#ECE4DC]' => ! $tried,
                        ])>
                        <span @class(['h-1.5 w-1.5 rounded-full', 'bg-emerald-500' => $tried, 'bg-[#935073]' => ! $tried]) aria-hidden="true"></span>
                        <span data-try-status-text data-done-label="{{ __('stages.challenge_done') }}">{{ $tried ? __('stages.challenge_done') : __('stages.challenge_todo') }}</span>
                    </span>
                @endif
            </div>

            @if ($try)
                <div class="mt-5" data-challenge>
                    <p class="flex max-w-[70ch] gap-3 rounded-2xl bg-[#F8F4E9] p-4 text-[17px] leading-7 text-[#2B1730] sm:p-5">
                        <svg class="mt-1 h-5 w-5 shrink-0 text-[#935073]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polygon points="12 2 15 8.5 22 9.3 17 14 18.2 21 12 17.8 5.8 21 7 14 2 9.3 9 8.5 12 2"/></svg>
                        <span><span class="sr-only">{{ __('stages.challenge') }}: </span>{{ \App\Support\GuideText::format($try) }}</span>
                    </p>

                    @if ($logic)
                        <details class="hint mt-3 max-w-[70ch] rounded-2xl border border-[#F6DBC0] bg-[#F6DBC0]/30">
                            <summary class="flex min-h-[44px] cursor-pointer list-none items-center gap-2 px-4 text-sm font-semibold text-[#502D55] transition-colors hover:text-[#935073]">
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 18h6"/><path d="M10 22h4"/><path d="M12 2a7 7 0 0 0-4 12.7c.6.5 1 1.3 1 2.3h6c0-1 .4-1.8 1-2.3A7 7 0 0 0 12 2z"/></svg>
                                {{ __('stages.focus.need_hint') }}
                                <span class="sr-only">({{ __('stages.how_it_works') }})</span>
                            </summary>
                            <p class="px-4 pb-4 leading-7 text-[#2B1730]">{{ \App\Support\GuideText::format($logic) }}</p>
                        </details>
                    @endif

                    @if ($hasPreview)
                        <div id="{{ $id }}-editor" class="mt-5" data-editor
                            data-language="{{ $language }}"
                            data-preview-base="{{ '<meta charset="utf-8">'.\App\Models\StageGuide::PREVIEW_BASE_STYLE }}"
                            @if ($template = $guide->previewTemplate($lesson)) data-preview-template="{{ $template }}" data-preview-code="{{ \App\Models\StageGuide::PREVIEW_CODE }}" @endif>
                            <div class="grid gap-4 lg:grid-cols-2">
                                <div class="flex flex-col">
                                    <label for="{{ $id }}-code" class="mb-2 flex items-center gap-2 text-sm font-semibold text-[#502D55]">
                                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4z"/></svg>
                                        {{ __('stages.try_it_yourself') }}
                                    </label>
                                    {{-- A plain text box: what you see is exactly where the cursor and the selection are --}}
                                    <textarea id="{{ $id }}-code" dir="ltr" rows="14" spellcheck="false" autocapitalize="off" autocomplete="off" data-try-code data-language="{{ $language }}" aria-describedby="{{ $id }}-try-hint"
                                        class="code-font code-input block min-h-[20rem] w-full flex-1 resize-none rounded-xl border-0 bg-[#2A1630] p-4 text-left text-[#F3ECE4] ring-1 ring-[#2A1630] focus:outline-none focus:ring-2 focus:ring-[#935073]">{{ $editorCode }}</textarea>
                                </div>
                                <div class="flex flex-col">
                                    <p class="mb-2 text-sm font-semibold text-[#502D55]">{{ __('stages.result') }}</p>
                                    <x-guide.browser :label="__('stages.result')" :srcdoc="$document" height="h-[20rem]" lazy
                                        sandbox="allow-scripts" data-live />
                                </div>
                            </div>

                            <div class="mt-4 flex flex-wrap items-center gap-3">
                                <button type="button" data-run
                                    class="inline-flex min-h-[48px] items-center gap-2 rounded-lg bg-[#935073] px-6 text-base font-semibold text-white hover:bg-[#7D4262] focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#935073]">
                                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M8 5v14l11-7z"/></svg>
                                    {{ __('stages.run') }}
                                </button>
                                <button type="button" data-reset
                                    class="inline-flex min-h-[48px] items-center rounded-lg px-4 text-sm font-semibold text-[#502D55] transition-colors hover:text-[#935073]">
                                    {{ __('stages.reset') }}
                                </button>
                                <p id="{{ $id }}-try-hint" class="text-sm text-[#6E5B70]" data-try-hint>{{ __('stages.focus.try_hint') }}</p>
                                <p class="hidden items-center gap-2 rounded-full px-4 py-2 text-sm font-semibold" role="status" aria-live="polite" data-run-status
                                    data-message="{{ __('stages.focus.try_success') }}"
                                    data-unchanged="{{ __('stages.change_first') }}"></p>
                            </div>
                        </div>
                    @endif
                </div>
            @endif
        </div>
    @endif
</section>
