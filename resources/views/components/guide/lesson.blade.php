{{--
    One guide lesson. The title stays on top; the lesson itself is split into parts:
      intro     the idea: intro sentence + tag cards
      code      see it work: code + result (Before / After when compare is true)
      lines     step by step: the line-by-line rows, 5 per page
      practice  your turn: how it works, then the challenge with its editor + live result (always open)
    On the guide page public/js/guide/slides.js shows one part at a time (tabs under the title);
    without JavaScript every part is shown. Iframes carry data-srcdoc and load when their part is first shown.
    Result iframes use sandbox="allow-scripts" only (never allow-same-origin), so lesson code cannot reach the app.
    A lesson with a result also has a "Try it yourself" challenge; running it is recorded via $tryUrl.
--}}
@props(['lesson', 'number', 'guide', 'count' => null, 'tried' => false, 'tryUrl' => null])

@php
    $text = fn (string $field) => \App\Models\StageGuide::lessonText($lesson, $field);
    $id = 'lesson-'.$number;
    $title = $text('title');
    $hasPreview = (bool) ($lesson['preview'] ?? true);
    $isCompare = $hasPreview && (bool) ($lesson['compare'] ?? false);
    $document = $guide->lessonDocument($lesson);
    $explain = $text('explain') ?? [];
    $explainPages = array_chunk($explain, 5);
    $parts = array_keys(array_filter([
        'intro' => true,
        'code' => true,
        'lines' => $explain !== [],
        'practice' => filled($text('logic')) || filled($text('try')),
    ]));
@endphp

<section id="{{ $id }}" aria-labelledby="{{ $id }}-title" class="scroll-mt-24" data-lesson
    data-lesson-index="{{ $number - 1 }}"
    @if ($hasPreview) data-requires-try data-tried="{{ $tried ? '1' : '0' }}" data-try-url="{{ $tryUrl }}" @endif>

    {{-- Number and title: stay on top of every part --}}
    <header class="flex items-start gap-6">
        <span class="hidden select-none font-serif text-[5.5rem] font-medium leading-[0.78] tabular-nums text-[#502D55]/[0.12] sm:block" aria-hidden="true">{{ sprintf('%02d', $number) }}</span>
        <div class="min-w-0">
            <p class="text-sm font-medium text-[#935073]">
                {{ $count ? __('stages.lesson_of', ['current' => $number, 'total' => $count]) : __('stages.lesson_number', ['number' => $number]) }}
            </p>
            <h2 id="{{ $id }}-title" tabindex="-1" data-slide-heading class="lesson-title mt-2 font-serif text-[2rem] leading-[1.15] tracking-[-0.01em] text-[#2B1730] focus:outline-none sm:text-[2.5rem]">{{ $title }}</h2>
        </div>
    </header>

    {{-- Parts of this lesson (shown by slides.js) --}}
    <nav class="mt-8 border-b border-[#ECE4DC]" aria-label="{{ __('stages.lesson_parts') }}" data-player-chrome hidden>
        <ol class="-mb-px flex gap-6 overflow-x-auto">
            @foreach ($parts as $position => $part)
                <li class="shrink-0">
                    <button type="button" data-part-tab="{{ $part }}"
                        class="part-tab flex min-h-[44px] items-center gap-2 border-b-2 border-transparent pb-2.5 text-sm text-[#6E5B70] hover:text-[#502D55] focus-visible:outline focus-visible:outline-2 focus-visible:outline-[#935073]">
                        <span class="part-num flex h-5 w-5 items-center justify-center rounded-full bg-[#ECE4DC] text-[11px] font-semibold tabular-nums text-[#6E5B70]">{{ $position + 1 }}</span>
                        {{ __('stages.parts.'.$part) }}
                    </button>
                </li>
            @endforeach
        </ol>
    </nav>

    {{-- 1. The idea: intro + tag cards --}}
    <div class="lesson-part mt-8" data-part="intro" data-part-title="{{ __('stages.parts.intro') }}">
        <p class="lesson-lead max-w-[60ch] text-lg leading-[1.75] text-[#4A3A4D]">{{ \App\Support\GuideText::format($text('intro')) }}</p>

        @if (! empty($lesson['tags']))
            <div class="mt-8 grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                @foreach ($lesson['tags'] as $tag)
                    <x-guide.tag-card :tag="$tag" lazy />
                @endforeach
            </div>
        @endif
    </div>

    {{-- 2. See it work: the code and its result, in their own part --}}
    <div class="lesson-part mt-8" data-part="code" data-part-title="{{ __('stages.parts.code') }}">
        <div @class(['grid items-start gap-6', 'lg:grid-cols-2' => $hasPreview])>
            <div>
                <h3 class="mb-3 font-serif text-xl text-[#2B1730]">{{ __('stages.code') }}</h3>
                <x-guide.code-block :code="$lesson['code']" :language="$lesson['language']" />
            </div>

            @if ($hasPreview)
                <div>
                    <h3 class="mb-3 font-serif text-xl text-[#2B1730]">{{ __('stages.result') }}</h3>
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

    {{-- 3. Step by step: the line-by-line rows, 5 per page --}}
    @foreach ($explainPages as $page => $rows)
        <div class="lesson-part mt-10" data-part="lines" data-part-title="{{ __('stages.parts.lines') }}">
            <h3 class="flex items-baseline gap-3 font-serif text-xl text-[#2B1730]">
                {{ __('stages.line_by_line') }}
                @if (count($explainPages) > 1)
                    <span class="font-sans text-sm tabular-nums text-[#935073]">{{ $page + 1 }}/{{ count($explainPages) }}</span>
                @endif
            </h3>
            <ol start="{{ $page * 5 + 1 }}" class="mt-4 divide-y divide-[#ECE4DC] rounded-2xl border border-[#ECE4DC] bg-white">
                @foreach ($rows as $row)
                    <li class="grid gap-2 px-4 py-3.5 sm:grid-cols-[1.5rem_minmax(0,15rem)_minmax(0,1fr)] sm:items-start sm:gap-4">
                        <span class="hidden pt-1 text-xs font-semibold text-[#935073] sm:block" aria-hidden="true">{{ $page * 5 + $loop->iteration }}</span>
                        <code dir="ltr" class="self-start justify-self-start break-all rounded-md bg-[#2A1630] px-2 py-1 text-left font-mono text-[13px] text-[#F6DBC0]">{{ $row['code'] }}</code>
                        <span class="text-[15px] leading-7 text-[#2B1730]">{{ \App\Support\GuideText::format($row['text']) }}</span>
                    </li>
                @endforeach
            </ol>
        </div>
    @endforeach

    {{-- 4. Your turn: how it works + challenge --}}
    <div class="lesson-part" data-part="practice" data-part-title="{{ __('stages.parts.practice') }}">
        {{-- How it works --}}
        @if ($logic = $text('logic'))
            <div class="mt-8 flex gap-4 rounded-2xl border border-[#F6DBC0] bg-[#F6DBC0]/35 p-5 sm:p-6">
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-[#502D55] text-[#F6DBC0]" aria-hidden="true">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 18h6"/><path d="M10 22h4"/><path d="M12 2a7 7 0 0 0-4 12.7c.6.5 1 1.3 1 2.3h6c0-1 .4-1.8 1-2.3A7 7 0 0 0 12 2z"/></svg>
                </span>
                <div>
                    <h3 class="font-semibold text-[#502D55]">{{ __('stages.how_it_works') }}</h3>
                    <p class="mt-1.5 max-w-[64ch] leading-7 text-[#2B1730]">{{ \App\Support\GuideText::format($logic) }}</p>
                </div>
            </div>
        @endif

        {{-- Challenge: fills the whole part, the editor is always open (no button to reach it) --}}
        @if ($try = $text('try'))
            <div class="mt-8 overflow-hidden rounded-2xl border border-[#ECE4DC] bg-[#F8F4E9]" data-challenge>
                <div class="flex flex-wrap items-start justify-between gap-3 px-5 pt-5 sm:px-6 sm:pt-6">
                    <div class="min-w-0">
                        <h3 class="flex items-center gap-2.5 font-serif text-xl text-[#2B1730]">
                            <svg class="h-5 w-5 text-[#935073]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polygon points="12 2 15 8.5 22 9.3 17 14 18.2 21 12 17.8 5.8 21 7 14 2 9.3 9 8.5 12 2"/></svg>
                            {{ __('stages.challenge') }}
                        </h3>
                        <p class="mt-2 max-w-[70ch] leading-7 text-[#2B1730]">{{ \App\Support\GuideText::format($try) }}</p>
                    </div>
                    @if ($hasPreview)
                        <span data-try-status
                            @class([
                                'inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-xs font-semibold',
                                'bg-emerald-50 text-emerald-700' => $tried,
                                'bg-white text-[#6E5B70] ring-1 ring-[#ECE4DC]' => ! $tried,
                            ])>
                            <span @class(['h-1.5 w-1.5 rounded-full', 'bg-emerald-500' => $tried, 'bg-[#935073]' => ! $tried]) aria-hidden="true"></span>
                            <span data-try-status-text data-done-label="{{ __('stages.challenge_done') }}">{{ $tried ? __('stages.challenge_done') : __('stages.challenge_todo') }}</span>
                        </span>
                    @endif
                </div>

                @if ($hasPreview)
                    <div id="{{ $id }}-editor" class="mt-5 border-t border-[#ECE4DC] bg-white p-4 sm:p-5" data-editor>
                        <div class="grid gap-4 lg:grid-cols-2">
                            <div class="flex flex-col">
                                <label for="{{ $id }}-code" class="mb-2 flex items-center gap-2 text-sm font-semibold text-[#502D55]">
                                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4z"/></svg>
                                    {{ __('stages.try_it_yourself') }}
                                </label>
                                {{-- Coloured editor: code-colors.js paints the pre under the textarea --}}
                                <div class="code-editor flex-1 overflow-hidden rounded-xl bg-[#2A1630]" dir="ltr" data-code-editor>
                                    <pre class="p-4 text-left text-[#F3ECE4]" aria-hidden="true"><code data-code-colours></code></pre>
                                    <textarea id="{{ $id }}-code" dir="ltr" rows="16" spellcheck="false" autocapitalize="off" data-try-code
                                        class="block h-full min-h-[24rem] w-full resize-none rounded-xl border-0 bg-[#2A1630] p-4 text-left text-[#F3ECE4] ring-1 ring-[#2A1630] focus:ring-2 focus:ring-[#935073]">{{ $document }}</textarea>
                                </div>
                            </div>
                            <div class="flex flex-col">
                                <p class="mb-2 text-sm font-semibold text-[#502D55]">{{ __('stages.result') }}</p>
                                <x-guide.browser :label="__('stages.result')" :srcdoc="$document" height="h-[24rem]" lazy
                                    sandbox="allow-scripts" data-live />
                            </div>
                        </div>

                        <div class="mt-4 flex flex-wrap items-center gap-3">
                            <button type="button" data-run
                                class="inline-flex min-h-[44px] items-center gap-2 rounded-xl bg-[#502D55] px-6 py-2.5 text-sm font-semibold text-[#F8F4E9] hover:bg-[#3D2143] focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#935073]">
                                <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M8 5v14l11-7z"/></svg>
                                {{ __('stages.run') }}
                            </button>
                            <button type="button" data-reset
                                class="inline-flex min-h-[44px] items-center rounded-xl px-4 py-2.5 text-sm font-medium text-[#6E5B70] hover:text-[#502D55]">
                                {{ __('stages.reset') }}
                            </button>
                            <span class="text-sm text-[#6E5B70]" role="status" aria-live="polite" data-run-status
                                data-message="{{ __('stages.result_updated') }}"
                                data-unchanged="{{ __('stages.change_first') }}"></span>
                        </div>
                    </div>
                @endif
            </div>
        @endif
    </div>
</section>
