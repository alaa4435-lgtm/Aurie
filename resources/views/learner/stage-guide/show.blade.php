@extends('layouts.project')

@php
    $locale = app()->getLocale();
    $partTitle = $stage->localizedTitle();
    $hasLessons = $guide?->hasLessons() ?? false;
    $lessons = $hasLessons ? $guide->lessons : [];
    // Another list of lessons is another place to come back to; the original list keeps the learner's saved place
    $placeKey = $hasLessons && ($signature = \App\Support\GuideLessonPlan::signature($guide)) !== '' ? '.'.$signature : '';
    $examples = $guide?->examples ?? [];
    // Optional lessons sit at the end and stay outside the count
    $countedLessons = count(array_filter($lessons, fn (array $lesson) => ! ($lesson['optional'] ?? false)));
    $lessonTitles = array_map(fn (array $lesson) => \App\Models\StageGuide::lessonText($lesson, 'title'), $lessons);
    $stageLabel = $part && ! $part['is_intro']
        ? __('stages.guide_page.part_of', ['number' => $part['number'], 'total' => $partCount])
        : __('stages.guide_page.before_you_start');

    // "Try it yourself" gate for the workspace
    $tried = $progress->triedLessons();
    $requiredCount = count($requiredTries);
    $doneCount = $requiredCount - count($missingTries);
    $gatePercent = $requiredCount > 0 ? (int) round($doneCount / $requiredCount * 100) : 100;
    // Fail closed: a build step without a workspace (stage_builds row) shows "coming soon"
    $buildStage = $stage->build;
    // Set by the admin's preview (ContentManagementController::preview): there is no stored project behind the page then
    $previewBackUrl ??= null;
    $workspaceUrl = $buildStage?->buildSpec && ! $previewBackUrl
        ? route('workspace.show', [$project, $buildStage])
        : null;
    $tryUrl = $previewBackUrl ? null : route('stage-progress.tries', $progress);
    $roadmapUrl = $previewBackUrl ?? route('projects.show', $project);
@endphp

@section('title', $partTitle)
@section('back', $roadmapUrl)
@section('no_footer', '1')
{{-- Lessons play in the focus player: the guide draws its own slim top bar --}}
@if ($hasLessons)
    @section('focus', '1')
@endif

@section('content')
<style>
    .guide-band { background: radial-gradient(120% 140% at 0% 0%, #3D2143 0%, #2A1630 62%); }
    [dir="rtl"] .guide-band { background: radial-gradient(120% 140% at 100% 0%, #3D2143 0%, #2A1630 62%); }
    .guide-band a:focus-visible { outline: 2px solid #F6DBC0; outline-offset: 3px; }
    /* The sticky header and the fixed Back/Next bar: when typing scrolls the page, the caret stays clear of both */
    html { scroll-padding-top: 5.5rem; scroll-padding-bottom: 7rem; }
    html[lang="ar"] .lesson-title { font-weight: 700; letter-spacing: 0; line-height: 1.4; }
    html[lang="ar"] .lesson-lead { line-height: 1.95; }
@if ($hasLessons)
    /* Welcome screen = exactly the viewport: header, the card (fills the rest), the bottom bar. Nothing scrolls */
    html[data-guide-welcome] body { height: 100dvh; min-height: 0; }
    html[data-guide-welcome] main { display: flex; flex-direction: column; min-height: 0; }
    html[data-guide-welcome] main > header { flex-shrink: 0; }
    html[data-guide-welcome] [data-guide-player] { display: flex; flex-direction: column; flex: 1 1 auto; min-height: 0; width: 100%; max-width: none; padding: 0; }
    html[data-guide-welcome] [data-slides] { flex: 1 1 auto; min-height: 0; }
    html[data-guide-welcome] [data-slide-intro] { height: 100%; padding: clamp(12px, 3vh, 28px); }
    html[data-guide-welcome] [data-slide-intro] > .guide-band { height: 100%; align-content: center; overflow: hidden; padding-block: clamp(16px, 4vh, 56px); align-content: safe center; }
    html[data-guide-welcome] [data-guide-player] > [data-player-chrome] { position: static; flex-shrink: 0; }
    /* "safe": on a small phone the end of the drawing is cut, never the name of the stage */
    .welcome-title { font-size: clamp(32px, 6vh, 52px); }
    /* The blueprint's blocks have fixed heights: slides.js shrinks it (zoom) until the card fits, so the card never scrolls */
    /* Without JavaScript: every screen one under the other, the player-only bits stay hidden */
    [data-guide-player]:not(.is-ready) .guide-slide + .guide-slide,
    [data-guide-player]:not(.is-ready) .lesson-part + .lesson-part { margin-top: 4rem; }
    [data-guide-player]:not(.is-ready) .guide-slide + .guide-slide { padding-top: 4rem; border-top: 1px solid #ECE4DC; }
    [data-guide-player].is-ready .gate-card-actions { display: none; }

    .hint summary::-webkit-details-marker { display: none; }
    /* x-guide.panels: the guide script sets --panels-max so code, result and the card fit above the bottom bar */
    @media (min-width: 1024px) { [data-panels] > * { max-height: var(--panels-max, none); } }
    /* Short laptop screens (e.g. 1366x650): tighter headings and card, so code, result and card fit above the bar */
    @media (min-width: 1024px) and (max-height: 820px) {
        div[data-guide-player] { padding-top: .75rem; padding-bottom: 6rem; }
        .lesson-part .lesson-title { margin-top: .125rem; font-size: 1.5rem; }
        .lesson-part .lesson-lead { margin-top: .125rem; font-size: 1rem; line-height: 1.6; }
        .lesson-part h3[data-slide-heading].font-serif { margin-top: .125rem; font-size: 1.5rem; }
        .lesson-part [data-step-dots] { margin-top: .375rem; }
        .lesson-part [data-panels-block] { margin-top: .75rem; }
        .lesson-part [data-below-panels] { margin-top: .75rem; padding: .625rem 1rem; }
        .lesson-part [data-below-panels] p { margin-top: .375rem; font-size: 15px; line-height: 1.5rem; }
        .lesson-part [data-example] pre { --code-line: 20px; font-size: 12px; line-height: 20px; }
    }

    @media (prefers-reduced-motion: no-preference) {
        [data-guide-player].is-ready [data-active-screen] { animation: guide-in .28s ease-out; }
        @keyframes guide-in { from { opacity: 0; transform: translateY(10px); } to { opacity: 1; transform: none; } }
        [data-progress-fill] { transition: width .4s ease-out; }
        .run-status.is-popping { animation: status-pop .35s cubic-bezier(.3, 1.6, .5, 1); }
        @keyframes status-pop { from { transform: scale(.85); opacity: 0; } to { transform: none; opacity: 1; } }
    }

    /* The lessons list */
    dialog[data-lessons-dialog]::backdrop { background: rgba(42, 22, 48, .45); }
    .rail-link[aria-current="true"] { background: #F8F4E9; color: #2B1730; font-weight: 600; }
    .rail-link[aria-current="true"] .rail-dot { background: #502D55; border-color: #502D55; color: #fff; }
    .rail-link[data-visited]:not([aria-current="true"]) .rail-dot { background: #F6DBC0; border-color: #F6DBC0; color: #502D55; }
@endif
</style>

@if ($hasLessons)
    {{-- ───────── Focus player: slim top bar, one idea per screen, one big button at the bottom ───────── --}}
    <header class="sticky top-0 z-30 border-b border-[#ECE4DC] bg-white">
        <div class="mx-auto flex h-16 max-w-6xl items-center gap-3 px-3 sm:gap-5 sm:px-6">
            <a href="{{ $roadmapUrl }}" aria-label="{{ __('stages.focus.close') }}" title="{{ __('stages.focus.close') }}"
                class="flex h-11 w-11 shrink-0 items-center justify-center rounded-lg text-[#6E5B70] transition-colors hover:bg-[#F8F4E9] hover:text-[#502D55] focus-visible:outline focus-visible:outline-2 focus-visible:outline-[#935073]">
                <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
            </a>

            {{-- Without JavaScript: the stage name. With it: one progress bar for the whole guide. --}}
            <p class="min-w-0 flex-1 truncate font-serif text-lg text-[#2B1730]" data-player-fallback>{{ $partTitle }}</p>
            <div class="min-w-0 flex-1" data-player-chrome hidden>
                <div class="h-3 overflow-hidden rounded-full bg-[#ECE4DC]" role="progressbar" aria-label="{{ __('stages.focus.progress') }}"
                    aria-valuemin="0" aria-valuemax="100" aria-valuenow="0" data-progress>
                    <div class="h-full w-0 rounded-full bg-[#935073]" data-progress-fill></div>
                </div>
            </div>

            <div class="shrink-0" data-player-chrome hidden>
            <button type="button" data-lessons-open aria-haspopup="dialog"
                class="inline-flex min-h-[44px] shrink-0 items-center gap-2 rounded-lg border border-[#ECE4DC] px-3 text-sm font-semibold text-[#502D55] transition-colors hover:border-[#935073] hover:text-[#935073] focus-visible:outline focus-visible:outline-2 focus-visible:outline-[#935073]">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="8" y1="6" x2="21" y2="6"/><line x1="8" y1="12" x2="21" y2="12"/><line x1="8" y1="18" x2="21" y2="18"/><line x1="3" y1="6" x2="3.01" y2="6"/><line x1="3" y1="12" x2="3.01" y2="12"/><line x1="3" y1="18" x2="3.01" y2="18"/></svg>
                <span class="hidden sm:inline">{{ __('stages.lesson_menu') }}</span>
                <span class="tabular-nums text-[#6E5B70]" data-lesson-count>0/{{ count($lessons) }}</span>
            </button>
            </div>

            @if ($previewBackUrl)
                {{-- The preview's language comes from its link, not from the switcher --}}
                <span class="shrink-0 rounded-md bg-[#EFE7F1] px-2 py-1 text-xs font-semibold text-[#502D55]" data-preview-label>{{ __('admin.content.lessons.preview') }}</span>
            @else
                <x-layout.language-switcher class="shrink-0" />
            @endif
        </div>
    </header>

    {{-- The lessons list: the only menu, opened from the top bar --}}
    <dialog data-lessons-dialog aria-labelledby="lessons-dialog-title"
        class="w-[calc(100%-2rem)] max-w-md rounded-2xl bg-white p-0 text-[#2B1730] shadow-2xl">
        <nav aria-label="{{ __('stages.lesson_menu') }}" class="p-5 sm:p-6">
            <div class="flex items-center justify-between gap-3">
                <h2 id="lessons-dialog-title" class="font-serif text-2xl">{{ __('stages.lessons') }}</h2>
                <button type="button" data-lessons-close aria-label="{{ __('stages.focus.close_menu') }}"
                    class="flex h-11 w-11 items-center justify-center rounded-lg text-[#6E5B70] transition-colors hover:bg-[#F8F4E9] hover:text-[#502D55] focus-visible:outline focus-visible:outline-2 focus-visible:outline-[#935073]">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                </button>
            </div>
            <p class="mt-1 text-sm text-[#6E5B70]" data-rail-summary data-template="{{ __('stages.focus.lessons_done', ['done' => '__DONE__', 'total' => $countedLessons]) }}">{{ __('stages.focus.lessons_done', ['done' => 0, 'total' => $countedLessons]) }}</p>

            <ol class="mt-4 space-y-1">
                @foreach ($lessons as $index => $lesson)
                    @php
                        $lessonNumber = \App\Support\GuideLessonPlan::number($lesson, $index);
                        $needsTry = in_array($lessonNumber, $requiredTries, true);
                    @endphp
                    <li>
                        <a href="#lesson-{{ $index + 1 }}" data-rail-item="{{ $index }}" data-goto="{{ $index }}"
                            class="rail-link flex min-h-[48px] items-center gap-3 rounded-xl px-3 py-2 text-[15px] leading-snug text-[#2B1730] transition-colors hover:bg-[#F8F4E9] hover:text-[#502D55] focus-visible:outline focus-visible:outline-2 focus-visible:outline-[#935073]">
                            <span class="rail-dot flex h-7 w-7 shrink-0 items-center justify-center rounded-full border border-[#ECE4DC] bg-white text-xs font-semibold tabular-nums text-[#6E5B70]">{{ ($lesson['optional'] ?? false) ? '' : $index + 1 }}</span>
                            <span class="flex-1">{{ $lessonTitles[$index] }}@if ($lesson['optional'] ?? false)<span class="ms-1.5 text-xs font-medium text-[#6E5B70]">({{ __('stages.optional') }})</span>@endif</span>
                            <span class="sr-only" data-visited-label hidden>({{ __('stages.visited') }})</span>
                            @if ($needsTry)
                                <svg data-rail-tick @class(['h-5 w-5 shrink-0 text-[#935073]', 'hidden' => ! in_array($lessonNumber, $tried, true)]) viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-label="{{ __('stages.challenge_done') }}"><polyline points="20 6 9 17 4 12"/></svg>
                            @endif
                        </a>
                    </li>
                @endforeach
            </ol>

            <div class="mt-2 border-t border-[#ECE4DC] pt-2">
                <a href="#workspace" data-goto="{{ count($lessons) }}"
                    class="rail-link flex min-h-[48px] items-center gap-3 rounded-xl px-3 py-2 text-[15px] font-semibold text-[#502D55] transition-colors hover:bg-[#F8F4E9] hover:text-[#935073] focus-visible:outline focus-visible:outline-2 focus-visible:outline-[#935073]">
                    <span class="rail-dot flex h-7 w-7 shrink-0 items-center justify-center rounded-full border border-[#ECE4DC] bg-white text-[#935073]">
                        <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><polygon points="12 2 15 8.5 22 9.3 17 14 18.2 21 12 17.8 5.8 21 7 14 2 9.3 9 8.5 12 2"/></svg>
                    </span>
                    <span class="flex-1">{{ __('stages.guide_page.gate_title') }}</span>
                </a>
            </div>
        </nav>
    </dialog>

    <div class="mx-auto max-w-6xl px-5 pb-28 pt-6 text-[#2B1730] sm:px-8 sm:pt-8" data-guide-player
        data-storage-key="aurie.guide.{{ $progress->id ?? 'preview-'.$stage->id }}{{ $placeKey }}"
        aria-roledescription="carousel" aria-label="{{ __('stages.lessons') }}">

        @if (session('guide-error'))
            <p role="alert" data-guide-error class="mx-auto mb-8 flex max-w-3xl items-center gap-3 rounded-xl border border-[#935073]/30 bg-[#F6DBC0]/40 px-4 py-3 text-sm font-medium text-[#502D55]">
                <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                {{ session('guide-error') }}
            </p>
        @endif

        <div data-slides>
            {{-- Welcome: what this stage is, and where it sits in the website --}}
            <section class="guide-slide" data-slide-intro data-title="{{ $partTitle }}" aria-roledescription="slide" aria-label="{{ $partTitle }}">
                <div class="guide-band mx-auto grid max-w-5xl items-center gap-10 overflow-hidden rounded-3xl px-7 py-10 text-[#F8F4E9] sm:px-12 sm:py-14 lg:grid-cols-[minmax(0,1fr)_18rem]">
                    <div>
                        <p class="text-sm font-semibold text-[#F6DBC0]">{{ $stageLabel }}</p>
                        <h1 tabindex="-1" data-slide-heading class="welcome-title mt-3 font-serif leading-[1.05] text-white focus:outline-none">{{ $partTitle }}</h1>
                        <p class="mt-6 max-w-[48ch] text-lg leading-8 text-[#F8F4E9]/90 [&_code]:bg-white/10 [&_code]:text-[#F6DBC0]">
                            <span class="sr-only">{{ __('stages.objective') }}:</span>
                            {{ \App\Support\GuideText::format($guide->localized('objective')) }}
                        </p>
                        <p class="mt-6 inline-flex items-center gap-2 rounded-full bg-white/10 px-4 py-2 text-sm text-[#F8F4E9]">
                            <svg class="h-4 w-4 shrink-0 text-[#F6DBC0]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                            {{ __('stages.focus.start_text', ['lessons' => trans_choice('stages.guide_page.lesson_count', $countedLessons), 'minutes' => $guide->estimated_minutes]) }}
                        </p>
                    </div>
                    <div class="flex justify-center lg:justify-end">
                        <div class="welcome-blueprint w-full max-w-[16rem]">
                            <p class="mb-3 text-xs font-medium text-[#F8F4E9]/70">{{ __('stages.guide_page.blueprint_label') }}</p>
                            <x-guide.blueprint :parts="$parts" :current="$part" />
                        </div>
                    </div>
                </div>
            </section>

            @foreach ($lessons as $index => $lesson)
                <section class="guide-slide" data-slide="{{ $index }}" data-title="{{ $lessonTitles[$index] }}" @if ($lesson['optional'] ?? false) data-optional-slide @endif
                    aria-roledescription="slide" aria-label="{{ ($lesson['optional'] ?? false) ? __('stages.optional').' · '.$lessonTitles[$index] : __('stages.lesson_of', ['current' => $index + 1, 'total' => $countedLessons]) }}">
                    <x-guide.lesson :lesson="$lesson" :number="$index + 1" :count="$countedLessons" :guide="$guide"
                        :tried="in_array(\App\Support\GuideLessonPlan::number($lesson, $index), $tried, true)" :try-url="$tryUrl" />
                </section>
            @endforeach

            {{-- Ready to build: the workspace gate, then extra resources for the curious --}}
            <section class="guide-slide" data-slide="{{ count($lessons) }}" data-slide-finish data-title="{{ __('stages.guide_page.gate_title') }}"
                aria-roledescription="slide" aria-label="{{ __('stages.guide_page.gate_title') }}">
                <div>
                    @include('learner.stage-guide.partials.gate', ['gateInPlayer' => true])

                    @if ($stage->resources->isNotEmpty())
                        <details class="hint mt-6 rounded-2xl border border-[#ECE4DC]">
                            <summary class="flex min-h-[52px] cursor-pointer list-none items-center justify-between gap-3 px-6 font-semibold text-[#502D55] transition-colors hover:text-[#935073]">
                                <h3 id="resources-heading">{{ __('stages.focus.more_resources') }}</h3>
                                <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="6 9 12 15 18 9"/></svg>
                            </summary>
                            <div class="px-6 pb-4">
                                @include('learner.stage-guide.partials.resources')
                            </div>
                        </details>
                    @endif
                </div>
            </section>
        </div>

        {{-- The one place to move on: Back on the start side, the big button on the end side --}}
        <div class="fixed inset-x-0 bottom-0 z-20 border-t border-[#ECE4DC] bg-white" data-player-chrome hidden>
            <nav class="mx-auto flex max-w-6xl items-center justify-between gap-3 px-4 py-3 sm:px-8 sm:py-4" aria-label="{{ __('stages.lessons') }}">
                <button type="button" data-prev
                    class="inline-flex min-h-[52px] items-center rounded-lg px-4 text-base font-semibold text-[#502D55] transition-colors hover:bg-[#F8F4E9] hover:text-[#935073] focus-visible:outline focus-visible:outline-2 focus-visible:outline-[#935073] disabled:invisible">
                    {{ __('stages.focus.back') }}
                </button>
                <button type="button" data-next
                    data-label-start="{{ __('stages.focus.start') }}"
                    data-label-continue="{{ __('stages.focus.continue') }}"
                    data-label-skip="{{ __('stages.focus.skip') }}"
                    data-label-lesson="{{ __('stages.focus.next_lesson') }}"
                    class="next-button inline-flex min-h-[52px] min-w-[9rem] items-center justify-center rounded-lg border-2 border-transparent bg-[#935073]/20 px-7 text-base font-semibold text-[#502D55] transition-colors hover:bg-[#935073]/30 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#935073] sm:min-w-[12rem]">
                    {{ __('stages.focus.continue') }}
                </button>
                {{-- Last screen: the big button gives way to the workspace button (slides.js shows this) --}}
                <div class="hidden items-center gap-x-6" data-finish-actions>
                    @include('learner.stage-guide.partials.gate-actions', ['gateInPlayer' => true])
                </div>
            </nav>
        </div>
        <p class="sr-only" aria-live="polite" aria-atomic="true" data-slide-status></p>
    </div>
@else
    {{-- ───────── Guides without lessons: one calm page ───────── --}}
    <div class="guide-band text-[#F8F4E9]">
        <div class="mx-auto grid max-w-6xl gap-12 px-6 py-14 lg:grid-cols-[minmax(0,1fr)_20rem] lg:items-center lg:px-10 lg:py-20">
            <div>
                <p class="text-sm font-medium text-[#F6DBC0]">{{ $stageLabel }}</p>
                <h1 class="mt-3 font-serif text-5xl leading-[1.05] text-white sm:text-6xl">{{ $partTitle }}</h1>

                @if ($guide)
                    <p class="mt-6 max-w-[56ch] text-lg leading-8 text-[#F8F4E9]/90 [&_code]:bg-white/10 [&_code]:text-[#F6DBC0]">
                        <span class="sr-only">{{ __('stages.objective') }}:</span>
                        {{ \App\Support\GuideText::format($guide->localized('objective')) }}
                    </p>
                    <p class="mt-4 max-w-[56ch] text-sm leading-6 text-[#F8F4E9]/70">{{ __('stages.guide_page.whole_site') }}</p>
                    <p class="mt-8 flex items-center gap-2 text-sm text-[#F8F4E9]/80">
                        <svg class="h-4 w-4 text-[#F6DBC0]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                        {{ __('project.time_estimate', ['minutes' => $guide->estimated_minutes]) }}
                    </p>
                @endif
            </div>

            <div class="flex justify-center lg:justify-end">
                <div>
                    <p class="mb-3 text-xs font-medium text-[#F8F4E9]/70">{{ __('stages.guide_page.blueprint_label') }}</p>
                    <x-guide.blueprint :parts="$parts" :current="$part" />
                </div>
            </div>
        </div>
    </div>

    <div class="mx-auto max-w-[68ch] px-6 py-14 text-[#2B1730] lg:py-20">
        @if (session('guide-error'))
            <p role="alert" data-guide-error class="mb-10 flex items-center gap-3 rounded-xl border border-[#935073]/30 bg-[#F6DBC0]/40 px-4 py-3 text-sm font-medium text-[#502D55]">
                {{ session('guide-error') }}
            </p>
        @endif

        @if ($guide)
            <section aria-labelledby="concepts-heading">
                <h2 id="concepts-heading" class="font-serif text-3xl">{{ __('stages.concepts') }}</h2>
                <ul class="mt-6 space-y-3 text-[17px] leading-8 text-[#6E5B70]">
                    @foreach ($guide->localized('concepts') as $concept)
                        <li class="flex gap-3">
                            <span class="mt-[13px] h-1.5 w-1.5 shrink-0 rounded-full bg-[#935073]" aria-hidden="true"></span>
                            <span>{{ \App\Support\GuideText::format($concept) }}</span>
                        </li>
                    @endforeach
                </ul>
            </section>

            @if ($examples)
                <section class="mt-14" aria-labelledby="examples-heading">
                    <h2 id="examples-heading" class="font-serif text-3xl">{{ __('stages.examples') }}</h2>
                    <div class="mt-6 space-y-6">
                        @foreach ($examples as $example)
                            <x-guide.code-block :code="$example['code']" :language="$example['language']"
                                :title="$example['title_' . $locale] ?? $example['title_en']" />
                        @endforeach
                    </div>
                </section>
            @endif
        @else
            <p class="rounded-xl border border-[#ECE4DC] bg-[#F8F4E9] px-5 py-4 text-[#6E5B70]">{{ __('stages.guide_page.pending') }}</p>
        @endif

        @if ($stage->resources->isNotEmpty())
            <section class="mt-20" aria-labelledby="resources-heading">
                <h2 id="resources-heading" class="font-serif text-3xl">{{ __('stages.learning_resources') }}</h2>
                <div class="mt-6">
                    @include('learner.stage-guide.partials.resources')
                </div>
            </section>
        @endif

        <div class="mt-20 border-t border-[#ECE4DC] pt-16">
            @include('learner.stage-guide.partials.gate')
        </div>
    </div>
@endif

@if ($hasLessons)
    {{-- Before the code colours: modules run in page order, and an editor on a hidden screen is only measured when it is shown --}}
    <script type="module" src="{{ asset('js/guide/slides.js') }}?v={{ filemtime(public_path('js/guide/slides.js')) }}"></script>
@endif
@include('learner.stage-guide.partials.script')
@endsection
