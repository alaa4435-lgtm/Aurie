{{--
    One guide lesson, as screens for the focus player (public/js/guide/slides.js shows one at a time).
    Lessons with steps (most of them): build first, then see it whole.
      step       one screen per step: the new line(s), what they do, and the result so far with the part they
                 made outlined. Step 1 opens with the lesson title and its one sentence. A note the admin added
                 is a screen of its own among them: its title and text in the beige card the steps use.
      full code  every step together: the whole code with what the browser shows (lesson-learn.blade.php)
      practice   your turn: the challenge, its editor + live result; "How it works" is a hint you open
    Lessons without steps open with "learn" (title, sentence, code, result, a note per line), then practice.
    Result iframes use sandbox="allow-scripts" only (never allow-same-origin), so lesson code cannot reach the app.
    A lesson with a result also has a challenge; running changed code is recorded via $tryUrl.
--}}
@props(['lesson', 'number', 'guide', 'count' => null, 'tried' => false, 'tryUrl' => null])

@php
    $text = fn (string $field) => \App\Models\StageGuide::lessonText($lesson, $field);
    // The full code the admin wrote by hand, if any: "The full code" and "Your turn" use it, the step screens do not
    $full = filled($lesson['manual_code'] ?? null) ? [...$lesson, 'code' => $lesson['manual_code']] : $lesson;
    $id = 'lesson-'.$number;
    $title = $text('title');
    $hasPreview = (bool) ($lesson['preview'] ?? true);
    // An optional lesson (a picture): its challenge is never counted or recorded
    $isOptional = (bool) ($lesson['optional'] ?? false);
    $isCompare = $hasPreview && (bool) ($lesson['compare'] ?? false);
    $document = $guide->lessonDocument($full);
    // The editor holds only the lesson's own code; the result adds the preview lines when it is drawn
    $editorCode = \App\Models\StageGuide::editorCode($full);
    $language = $lesson['language'] ?? 'html';
    $steps = $guide->lessonSteps($lesson);
    $explain = $steps === [] ? ($text('explain') ?? []) : [];
    $logic = $text('logic');
    $try = $text('try');
    // What the challenge asks for (App\Support\GuideTryGoals): Run says "Done" only when the code does it
    $tryGoal = $hasPreview ? \App\Support\GuideTryGoals::for($guide, $lesson) : null;
    $lessonOf = $count ? __('stages.lesson_of', ['current' => $number, 'total' => $count]) : __('stages.lesson_number', ['number' => $number]);
    // An optional lesson is outside the "Lesson N of M" count
    $eyebrow = $isOptional ? __('stages.optional').' · '.$title : $lessonOf.' · '.$title;
    $heading = 'focus:outline-none font-serif text-[1.75rem] leading-tight text-[#2B1730] sm:text-[2rem]';
@endphp

<section id="{{ $id }}" aria-labelledby="{{ $id }}-title" data-lesson
    data-lesson-index="{{ $number - 1 }}" data-lesson-number="{{ \App\Support\GuideLessonPlan::number($lesson, $number - 1) }}"
    @if ($isOptional) data-optional @endif
    @if (\App\Support\GuideLessonPlan::countsTry($lesson)) data-requires-try data-tried="{{ $tried ? '1' : '0' }}" data-try-url="{{ $tryUrl }}" @endif
    @if ($tryGoal) data-try-goal="{{ json_encode($tryGoal, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) }}" @endif>

    {{-- Without steps: learn first (the title, the code, what it shows, what each line does) --}}
    @if ($steps === [])
        @include('components.guide.lesson-learn', ['afterSteps' => false])
    @endif

    {{-- Step by step: each step adds a few lines, says what they do and shows the result so far --}}
    @foreach ($steps as $index => $step)
        @php($stepOf = __('stages.step_of', ['current' => $index + 1, 'total' => count($steps)]))
        <div class="lesson-part" data-part="step" data-part-title="{{ __('stages.parts.steps') }} · {{ $stepOf }}">
            @if ($index === 0)
                <p class="text-sm font-semibold text-[#935073]">{{ $lessonOf }}</p>
                <h2 id="{{ $id }}-title" tabindex="-1" data-slide-heading class="lesson-title mt-2 font-serif text-[1.75rem] leading-tight text-[#2B1730] focus:outline-none sm:text-[2rem]">{{ $title }}</h2>
                <p class="lesson-lead mt-2 max-w-[60ch] text-lg leading-[1.75] text-[#4A3A4D]">{{ \App\Support\GuideText::format($text('intro')) }}</p>
            @else
                <p class="text-sm font-semibold text-[#935073]">{{ $eyebrow }}</p>
                <h3 tabindex="-1" data-slide-heading class="mt-2 {{ $heading }}">{{ __('stages.parts.steps') }}</h3>
            @endif

            <div class="mt-3 flex items-center gap-3" aria-hidden="true" data-step-dots>
                <span class="text-sm font-semibold text-[#502D55]">{{ $stepOf }}</span>
                <span class="flex gap-1">
                    @foreach ($steps as $dot)
                        <span @class(['h-1.5 w-5 rounded-full', 'bg-[#935073]' => $loop->index <= $index, 'bg-[#ECE4DC]' => $loop->index > $index])></span>
                    @endforeach
                </span>
            </div>
            <p class="sr-only">{{ $stepOf }}</p>

            @if ($step['note'])
                {{-- A note: no code, only its title and text in the steps' beige card --}}
                <div class="mt-5 rounded-2xl bg-[#F8F4E9] p-4 sm:p-5" data-note-screen>
                    <h4 class="font-serif text-xl leading-snug text-[#2B1730]">{{ $step['title'] }}</h4>
                    <p class="mt-2 text-[17px] leading-7 text-[#2B1730]">{{ \App\Support\GuideText::format($step['text']) }}</p>
                </div>
            @else
            {{-- Code and result side by side, what the new line(s) do in a card under both (x-guide.panels) --}}
            <x-guide.panels data-step>
                <x-slot:code>
                    <x-guide.code-block :code="$step['code']" :language="$language" :highlight="$step['new']" class="min-h-0 flex-1" />
                </x-slot:code>
                @if ($hasPreview)
                    <x-slot:result>
                        <x-guide.browser :label="__('stages.result')" :srcdoc="$step['document']" lazy fit
                            sandbox="allow-scripts" data-step-result />
                    </x-slot:result>
                @endif
                <div class="flex flex-wrap gap-1.5" dir="ltr">
                    @foreach ($step['new_lines'] as $line)
                        <code dir="ltr" class="max-w-full break-all rounded-md bg-[#2A1630] px-2 py-0.5 font-mono text-[13px] text-[#F6DBC0]">{{ $line }}</code>
                    @endforeach
                </div>
                <p class="mt-3 text-[17px] leading-7 text-[#2B1730]">{{ \App\Support\GuideText::format($step['text']) }}</p>
            </x-guide.panels>
            @endif
        </div>
    @endforeach

    {{-- With steps: the full code comes after them, so the learner sees the whole thing they just built --}}
    @if ($steps !== [])
        @include('components.guide.lesson-learn', ['afterSteps' => true, 'lesson' => $full])
    @endif

    {{-- 3. Your turn: a compact goal card, then the editor (with its toolbar) and the result side by side, all on one screen --}}
    @if (filled($logic) || filled($try))
        @php($fileName = ['css' => 'style.css', 'javascript' => 'script.js'][$language] ?? 'index.html')
        <div class="lesson-part" data-part="practice" data-part-title="{{ __('stages.parts.practice') }}">
            <h3 tabindex="-1" data-slide-heading class="text-sm font-semibold text-[#935073] focus:outline-none">
                {{ __('stages.parts.practice') }}<span class="font-medium text-[#6E5B70]"> · {{ $eyebrow }}</span>
            </h3>

            @if ($try)
                <div class="mt-2" data-challenge>
                    {{-- The goal: the star, the task (two lines at most on a laptop), the hint button on the end side --}}
                    <div class="flex flex-wrap items-start gap-x-3 gap-y-2 rounded-xl bg-[#F8F4E9] px-4 py-2.5" data-challenge-card>
                        <svg class="mt-0.5 h-5 w-5 shrink-0 text-[#935073]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polygon points="12 2 15 8.5 22 9.3 17 14 18.2 21 12 17.8 5.8 21 7 14 2 9.3 9 8.5 12 2"/></svg>
                        <p class="min-w-0 flex-1 basis-[14rem] text-[15px] leading-6 text-[#2B1730]" data-challenge-text><span class="sr-only">{{ __('stages.challenge') }}: </span>{{ \App\Support\GuideText::format($try) }}</p>
                        @if ($logic)
                            <button type="button" data-hint-toggle aria-expanded="false" aria-controls="{{ $id }}-hint"
                                class="ms-auto inline-flex min-h-[32px] shrink-0 items-center gap-1.5 rounded-full border border-[#F6DBC0] bg-white px-3 text-xs font-semibold text-[#502D55] transition-colors hover:border-[#935073] hover:text-[#935073] focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#935073] aria-expanded:border-[#935073]">
                                <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 18h6"/><path d="M10 22h4"/><path d="M12 2a7 7 0 0 0-4 12.7c.6.5 1 1.3 1 2.3h6c0-1 .4-1.8 1-2.3A7 7 0 0 0 12 2z"/></svg>
                                {{ __('stages.focus.need_hint') }}
                            </button>
                        @endif
                    </div>

                    {{-- The hint opens under the card (shown without JavaScript; the guide script hides it until asked) --}}
                    @if ($logic)
                        <div id="{{ $id }}-hint" class="hint mt-2 rounded-xl border border-[#F6DBC0] bg-[#F6DBC0]/30 px-4 py-3 text-[15px] leading-6 text-[#2B1730]" data-hint-panel>
                            <span class="sr-only">{{ __('stages.how_it_works') }}: </span>{{ \App\Support\GuideText::format($logic) }}
                        </div>
                    @endif

                    @if ($hasPreview)
                        {{-- Two panels with the same header strip and the same footer strip. Side by side (900px and wider)
                             they share three grid rows (subgrid), so the headers, the bodies and the footers line up. --}}
                        @php($strip = 'flex min-w-0 items-center gap-2 bg-white px-3')
                        <div id="{{ $id }}-editor" class="mt-3 grid grid-cols-[minmax(0,1fr)] gap-4 min-[900px]:grid-cols-2 min-[900px]:grid-rows-[auto_auto_auto] min-[900px]:gap-y-0" data-editor
                            data-language="{{ $language }}"
                            data-preview-base="{{ '<meta charset="utf-8">'.\App\Models\StageGuide::PREVIEW_BASE_STYLE }}"
                            @if ($template = $guide->previewTemplate($full)) data-preview-template="{{ $template }}" data-preview-code="{{ \App\Models\StageGuide::PREVIEW_CODE }}" @endif>
                            <div class="grid min-w-0 grid-rows-[auto_auto_auto] overflow-hidden rounded-xl border border-[#ECE4DC] bg-white min-[900px]:row-span-3 min-[900px]:grid-rows-subgrid" data-editor-panel>
                                {{-- Header: the file name only, on the editor's own dark colour (like a code block's header) --}}
                                <div class="flex h-10 min-w-0 items-center gap-2 border-b border-white/10 bg-[#2A1630] px-4" data-editor-toolbar>
                                    <svg class="h-3.5 w-3.5 shrink-0 text-[#F6DBC0]/70" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
                                    <span dir="ltr" class="truncate font-mono text-xs font-semibold text-[#F8F4E9]" data-file-name>{{ $fileName }}</span>
                                </div>
                                <label for="{{ $id }}-code" class="sr-only">{{ __('stages.try_it_yourself') }} ({{ $fileName }})</label>
                                {{-- A plain text box: what you see is exactly where the cursor and the selection are.
                                     Its height follows the code (5 lines at least); it scrolls inside only when the code
                                     is taller than the room above the bottom bar --}}
                                <div class="relative min-h-0 bg-[#2A1630]" data-editor-body>
                                    <textarea id="{{ $id }}-code" dir="ltr" rows="8" spellcheck="false" autocapitalize="off" autocomplete="off" data-try-code data-language="{{ $language }}"
                                        class="code-font code-input block w-full resize-none overflow-y-auto border-0 bg-[#2A1630] p-4 text-left text-[#F3ECE4] focus:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-[#935073]">{{ $editorCode }}</textarea>
                                </div>
                                {{-- Footer: Run, Reset, then what happened after Run (it works, nothing changed yet, or the line with a mistake) --}}
                                <div class="{{ $strip }} min-h-12 flex-wrap border-t border-[#ECE4DC] py-1.5" data-editor-footer>
                                    <button type="button" data-run
                                        class="inline-flex min-h-[34px] shrink-0 items-center gap-1.5 rounded-lg bg-[#502D55] px-4 text-sm font-semibold text-white transition-colors hover:bg-[#3E2242] focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#935073]">
                                        <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M8 5v14l11-7z"/></svg>
                                        {{ __('stages.run') }}
                                    </button>
                                    <button type="button" data-reset
                                        class="inline-flex min-h-[34px] shrink-0 items-center rounded-lg px-2 text-sm font-semibold text-[#502D55] transition-colors hover:text-[#935073] focus-visible:outline focus-visible:outline-2 focus-visible:outline-[#935073]">
                                        {{ __('stages.reset') }}
                                    </button>
                                    <p class="hidden" role="status" aria-live="polite" dir="auto" data-run-status
                                        data-message="{{ __('stages.focus.try_success') }}"
                                        data-unchanged="{{ __('stages.change_first') }}"
                                        data-empty="{{ __('stages.write_first') }}"></p>
                                </div>
                            </div>
                            {{-- The result: as tall as the editor, its page scaled to fit (no inner scrollbar) --}}
                            <div class="grid min-w-0 grid-rows-[auto_minmax(14rem,1fr)_auto] overflow-hidden rounded-xl border border-[#ECE4DC] bg-white min-[900px]:row-span-3 min-[900px]:grid-rows-subgrid" data-result-panel data-browser>
                                {{-- Header: "Result", the page name on a tab (when the page has a <title>), the challenge status on the end side --}}
                                @php($hasPageTitle = preg_match('/<title\b[^>]*>.*?<\/title>/is', $document) === 1)
                                <div class="flex h-10 min-w-0 items-center gap-1.5 border-b border-[#ECE4DC] bg-[#F8F4E9] px-3">
                                    @foreach (['bg-[#935073]/50', 'bg-[#F6DBC0]', 'bg-[#ECE4DC]'] as $dot)
                                        <span class="h-2.5 w-2.5 shrink-0 rounded-full {{ $dot }} self-center" aria-hidden="true"></span>
                                    @endforeach
                                    <span class="ms-1 shrink-0 self-center text-sm font-medium text-[#6E5B70]">{{ __('stages.result') }}</span>
                                    @if ($hasPageTitle)
                                        <x-guide.browser-tab :srcdoc="$document" class="ms-1 max-w-[55%] self-end" />
                                    @endif
                                    @if ($isOptional)
                                        <span class="ms-auto inline-flex shrink-0 items-center self-center rounded-full bg-white px-2.5 py-0.5 text-xs font-semibold text-[#6E5B70] ring-1 ring-[#ECE4DC]" data-optional-chip>{{ __('stages.optional') }}</span>
                                    @else
                                    <span data-try-status
                                        @class([
                                            'ms-auto inline-flex shrink-0 items-center self-center gap-1.5 rounded-full px-2.5 py-0.5 text-xs font-semibold',
                                            'bg-[#F6DBC0]/60 text-[#502D55]' => $tried,
                                            'bg-white text-[#6E5B70] ring-1 ring-[#ECE4DC]' => ! $tried,
                                        ])>
                                        <span @class(['h-1.5 w-1.5 rounded-full', 'bg-[#502D55]' => $tried, 'bg-[#935073]' => ! $tried]) aria-hidden="true"></span>
                                        <span data-try-status-text data-done-label="{{ __('stages.challenge_done') }}">{{ $tried ? __('stages.challenge_done') : __('stages.challenge_todo') }}</span>
                                    </span>
                                    @endif
                                </div>
                                <div class="relative min-h-0 overflow-hidden bg-white" data-fit-box>
                                    <iframe class="absolute top-0 start-0 h-full w-full bg-white" sandbox="allow-scripts" data-live="data-live"
                                        title="{{ __('stages.result') }}" data-fit data-srcdoc="{{ $document }}"></iframe>
                                </div>
                                {{-- An empty footer as tall as the editor's, so both panels end on one line --}}
                                <div class="{{ $strip }} min-h-12 border-t border-[#ECE4DC]" aria-hidden="true" data-result-footer></div>
                            </div>
                        </div>
                    @endif
                </div>
            @endif
        </div>
    @endif
</section>
