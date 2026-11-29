{{--
    One guide lesson, in this order: title + intro, tag cards, code + result, line by line, how it works, challenge.
    Result iframes use sandbox="allow-scripts" only (never allow-same-origin), so lesson code cannot reach the app.
    A lesson with a result also has a "Try it yourself" challenge; running it is recorded via $tryUrl.
--}}
@props(['lesson', 'number', 'guide', 'tried' => false, 'tryUrl' => null])

@php
    $text = fn (string $field) => \App\Models\StageGuide::lessonText($lesson, $field);
    $id = 'lesson-'.$number;
    $title = $text('title');
    $hasPreview = (bool) ($lesson['preview'] ?? true);
    $isCompare = $hasPreview && (bool) ($lesson['compare'] ?? false);
    $document = $guide->lessonDocument($lesson);
    $explain = $text('explain') ?? [];
@endphp

<section id="{{ $id }}" aria-labelledby="{{ $id }}-title" class="scroll-mt-24" data-lesson
    data-lesson-index="{{ $number - 1 }}"
    @if ($hasPreview) data-requires-try data-tried="{{ $tried ? '1' : '0' }}" data-try-url="{{ $tryUrl }}" @endif>

    {{-- 1. Number, title and intro --}}
    <header class="grid gap-x-6 sm:grid-cols-[auto_minmax(0,1fr)]">
        <span class="hidden font-serif text-6xl leading-none text-[#935073]/30 sm:block" aria-hidden="true">{{ sprintf('%02d', $number) }}</span>
        <div>
            <p class="text-sm font-medium text-[#935073]">{{ __('stages.lesson_number', ['number' => $number]) }}</p>
            <h2 id="{{ $id }}-title" class="mt-1 font-serif text-3xl leading-tight text-[#2B1730]">{{ $title }}</h2>
            <p class="mt-3 max-w-[64ch] text-[17px] leading-8 text-[#6E5B70]">{{ \App\Support\GuideText::format($text('intro')) }}</p>
        </div>
    </header>

    {{-- 2. Tag cards --}}
    @if (! empty($lesson['tags']))
        <div class="mt-8 grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
            @foreach ($lesson['tags'] as $tag)
                <x-guide.tag-card :tag="$tag" />
            @endforeach
        </div>
    @endif

    {{-- 3 + 4. Code and its result, side by side on wide screens --}}
    <div @class(['mt-8 grid items-start gap-4', 'lg:grid-cols-2' => $hasPreview])>
        <x-guide.code-block :code="$lesson['code']" :language="$lesson['language']" :title="__('stages.code')" />

        @if ($hasPreview)
            <div>
                <h3 class="sr-only">{{ __('stages.result') }}</h3>
                @if ($isCompare)
                    <div class="grid gap-3">
                        <x-guide.browser :label="__('stages.before')" :srcdoc="$guide->lessonDocument($lesson, withStyle: false)"
                            height="h-32" sandbox="allow-scripts" data-preview />
                        <x-guide.browser :label="__('stages.after')" :srcdoc="$document"
                            height="h-32" sandbox="allow-scripts" data-preview data-result />
                    </div>
                @else
                    <x-guide.browser :label="__('stages.result')" :srcdoc="$document"
                        sandbox="allow-scripts" data-preview data-result />
                @endif
            </div>
        @endif
    </div>

    {{-- 5. Line by line (after the code) --}}
    @if ($explain)
        <div class="mt-10">
            <h3 class="font-serif text-xl text-[#2B1730]">{{ __('stages.line_by_line') }}</h3>
            <ol class="mt-4 divide-y divide-[#ECE4DC] rounded-2xl border border-[#ECE4DC] bg-white">
                @foreach ($explain as $row)
                    <li class="grid gap-2 px-4 py-3.5 sm:grid-cols-[1.5rem_minmax(0,15rem)_minmax(0,1fr)] sm:items-start sm:gap-4">
                        <span class="hidden pt-1 text-xs font-semibold text-[#935073] sm:block" aria-hidden="true">{{ $loop->iteration }}</span>
                        <code dir="ltr" class="self-start justify-self-start break-all rounded-md bg-[#2A1630] px-2 py-1 text-left font-mono text-[13px] text-[#F6DBC0]">{{ $row['code'] }}</code>
                        <span class="text-[15px] leading-7 text-[#2B1730]">{{ \App\Support\GuideText::format($row['text']) }}</span>
                    </li>
                @endforeach
            </ol>
        </div>
    @endif

    {{-- 6. How it works --}}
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

    {{-- 7. Challenge --}}
    @if ($try = $text('try'))
        <div class="mt-6 rounded-2xl border border-[#ECE4DC] bg-[#F8F4E9] p-5 sm:p-6">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h3 class="flex items-center gap-2.5 font-semibold text-[#2B1730]">
                    <svg class="h-5 w-5 text-[#935073]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polygon points="12 2 15 8.5 22 9.3 17 14 18.2 21 12 17.8 5.8 21 7 14 2 9.3 9 8.5 12 2"/></svg>
                    {{ __('stages.challenge') }}
                </h3>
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
            <p class="mt-2 max-w-[64ch] leading-7 text-[#2B1730]">{{ \App\Support\GuideText::format($try) }}</p>

            @if ($hasPreview)
                <button type="button" data-try aria-expanded="false" aria-controls="{{ $id }}-editor"
                    class="mt-4 inline-flex min-h-[44px] items-center gap-2 rounded-xl bg-[#502D55] px-5 py-2.5 text-sm font-semibold text-[#F8F4E9] hover:bg-[#3D2143] focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#935073]">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4z"/></svg>
                    {{ __('stages.try_it_yourself') }}
                </button>

                <div id="{{ $id }}-editor" class="mt-5" hidden data-editor>
                    <div class="grid gap-4 lg:grid-cols-2">
                        <div>
                            <label for="{{ $id }}-code" class="mb-1.5 block text-xs font-medium text-[#6E5B70]">{{ __('stages.code') }}</label>
                            <textarea id="{{ $id }}-code" dir="ltr" rows="13" spellcheck="false" autocapitalize="off"
                                class="block w-full rounded-xl border-0 bg-[#2A1630] p-4 text-left font-mono text-[13px] leading-6 text-[#F8F4E9] ring-1 ring-[#2A1630] focus:ring-2 focus:ring-[#935073]">{{ $document }}</textarea>
                        </div>
                        <div>
                            <p class="mb-1.5 text-xs font-medium text-[#6E5B70]" aria-hidden="true">&nbsp;</p>
                            <x-guide.browser :label="__('stages.result')" :srcdoc="$document" height="h-[19.5rem]"
                                sandbox="allow-scripts" data-live />
                        </div>
                    </div>

                    <div class="mt-3 flex flex-wrap items-center gap-3">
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
</section>
