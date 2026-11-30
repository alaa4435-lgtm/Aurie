@extends('layouts.project')

@php
    $locale = app()->getLocale();
    $titleKey = 'catalog.stages.' . $stage->partSlug();
    $partTitle = Lang::has($titleKey) ? __($titleKey) : $stage->title;
    $hasLessons = $guide?->hasLessons() ?? false;
    $lessons = $hasLessons ? $guide->lessons : [];
    $examples = $guide?->examples ?? [];

    // "Try it yourself" gate for the workspace
    $tried = $progress->triedLessons();
    $requiredCount = count($requiredTries);
    $doneCount = $requiredCount - count($missingTries);
    $gatePercent = $requiredCount > 0 ? (int) round($doneCount / $requiredCount * 100) : 100;
    // Fail closed: a build step without a workspace (stage_builds row) shows "coming soon"
    $buildStage = $stage->build;
    $workspaceUrl = $buildStage?->buildSpec
        ? route('workspace.show', [$project, $buildStage])
        : null;
    $tryUrl = route('stage-progress.tries', $progress);
@endphp

@section('title', $partTitle)
@section('back', route('projects.show', $project))

@section('content')
<style>
    .guide-band { background: radial-gradient(120% 140% at 0% 0%, #3D2143 0%, #2A1630 62%); }
    [dir="rtl"] .guide-band { background: radial-gradient(120% 140% at 100% 0%, #3D2143 0%, #2A1630 62%); }
    .guide-band a:focus-visible { outline: 2px solid #F6DBC0; outline-offset: 3px; }
    html { scroll-padding-top: 5.5rem; }
    @media (prefers-reduced-motion: no-preference) { html { scroll-behavior: smooth; } }
</style>

{{-- Hero: this stage only, and where it sits in the finished website --}}
<div class="guide-band text-[#F8F4E9]">
    <div class="mx-auto grid max-w-6xl gap-12 px-6 py-14 lg:grid-cols-[minmax(0,1fr)_20rem] lg:items-center lg:px-10 lg:py-20">
        <div>
            <p class="text-sm font-medium text-[#F6DBC0]">
                @if ($part && ! $part['is_intro'])
                    {{ __('stages.guide_page.part_of', ['number' => $part['number'], 'total' => $partCount]) }}
                @else
                    {{ __('stages.guide_page.before_you_start') }}
                @endif
            </p>

            <h1 class="mt-3 font-serif text-5xl leading-[1.05] text-white sm:text-6xl">{{ $partTitle }}</h1>

            @if ($guide)
                {{-- The intro: what this stage is about --}}
                <p class="mt-6 max-w-[56ch] text-lg leading-8 text-[#F8F4E9]/90 [&_code]:bg-white/10 [&_code]:text-[#F6DBC0]">
                    <span class="sr-only">{{ __('stages.objective') }}:</span>
                    {{ \App\Support\GuideText::format($guide->localized('objective')) }}
                </p>
            @endif
            <p class="mt-4 max-w-[56ch] text-sm leading-6 text-[#F8F4E9]/65">{{ __('stages.guide_page.whole_site') }}</p>

            @if ($guide)
                <div class="mt-8 flex flex-wrap items-center gap-x-6 gap-y-3 text-sm text-[#F8F4E9]/80">
                    <span class="flex items-center gap-2">
                        <svg class="h-4 w-4 text-[#F6DBC0]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                        {{ __('project.time_estimate', ['minutes' => $guide->estimated_minutes]) }}
                    </span>
                    @if ($hasLessons)
                        <span class="flex items-center gap-2">
                            <svg class="h-4 w-4 text-[#F6DBC0]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 4h7a3 3 0 0 1 3 3v13a2 2 0 0 0-2-2H2z"/><path d="M22 4h-7a3 3 0 0 0-3 3v13a2 2 0 0 1 2-2h8z"/></svg>
                            {{ trans_choice('stages.guide_page.lesson_count', count($lessons)) }}
                        </span>
                    @endif
                    @if ($requiredCount > 0)
                        <a href="#workspace" class="flex items-center gap-2 underline-offset-4 hover:text-white hover:underline">
                            <svg class="h-4 w-4 text-[#F6DBC0]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polygon points="12 2 15 8.5 22 9.3 17 14 18.2 21 12 17.8 5.8 21 7 14 2 9.3 9 8.5 12 2"/></svg>
                            <span data-gate-progress-text data-template="{{ __('stages.guide_page.gate_progress', ['done' => '__DONE__', 'total' => $requiredCount]) }}">{{ __('stages.guide_page.gate_progress', ['done' => $doneCount, 'total' => $requiredCount]) }}</span>
                        </a>
                    @endif
                </div>
            @endif
        </div>

        <div class="flex justify-center lg:justify-end">
            <div>
                <p class="mb-3 text-xs font-medium text-[#F8F4E9]/60">{{ __('stages.guide_page.blueprint_label') }}</p>
                <x-guide.blueprint :parts="$parts" :current="$part" />
            </div>
        </div>
    </div>
</div>

<div class="mx-auto max-w-6xl px-6 py-14 text-[#2B1730] lg:px-10 lg:py-20 {{ $hasLessons ? 'lg:grid lg:grid-cols-[12.5rem_minmax(0,1fr)] lg:gap-14' : '' }}">

    @if ($hasLessons)
        {{-- Lesson rail: jump to a lesson, see which challenges are done --}}
        <aside class="hidden lg:block">
            <nav aria-label="{{ __('stages.lessons') }}" class="sticky top-24">
                <p class="text-sm font-semibold text-[#2B1730]">{{ __('stages.lessons') }}</p>
                <ol class="mt-4 space-y-1 border-s border-[#ECE4DC]">
                    @foreach ($lessons as $index => $lesson)
                        @php $needsTry = in_array($index, $requiredTries, true); @endphp
                        <li>
                            <a href="#lesson-{{ $index + 1 }}" data-rail-item="{{ $index }}"
                                class="-ms-px flex items-start gap-2.5 border-s-2 border-transparent py-1.5 ps-3 text-sm leading-snug text-[#6E5B70] hover:border-[#502D55] hover:text-[#502D55]">
                                <span class="w-4 shrink-0 pt-px text-xs font-semibold text-[#935073]">{{ $index + 1 }}</span>
                                <span class="flex-1">{{ \App\Models\StageGuide::lessonText($lesson, 'title') }}</span>
                                @if ($needsTry)
                                    <svg data-rail-tick @class(['mt-0.5 h-4 w-4 shrink-0 text-emerald-600', 'hidden' => ! in_array($index, $tried, true)]) viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="20 6 9 17 4 12"/></svg>
                                @endif
                            </a>
                        </li>
                    @endforeach
                </ol>
            </nav>
        </aside>
    @endif

    <main class="min-w-0 {{ $hasLessons ? '' : 'mx-auto max-w-[68ch]' }}">
        @if (session('guide-error'))
            <p role="alert" class="mb-10 flex items-center gap-3 rounded-xl border border-[#935073]/30 bg-[#F6DBC0]/40 px-4 py-3 text-sm font-medium text-[#502D55]">
                <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                {{ session('guide-error') }}
            </p>
        @endif

        @if ($hasLessons)
            <div class="space-y-20">
                @foreach ($lessons as $index => $lesson)
                    <div @class(['border-t border-[#ECE4DC] pt-16' => ! $loop->first])>
                        <x-guide.lesson :lesson="$lesson" :number="$index + 1" :guide="$guide"
                            :tried="in_array($index, $tried, true)" :try-url="$tryUrl" />
                    </div>
                @endforeach
            </div>
        @elseif ($guide)
            {{-- Guides without lessons: concepts + examples --}}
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

        {{-- Learning resources --}}
        @if ($stage->resources->isNotEmpty())
            <section class="mt-20 max-w-[68ch]" aria-labelledby="resources-heading">
                <h2 id="resources-heading" class="font-serif text-3xl">{{ __('stages.learning_resources') }}</h2>
                <ul class="mt-6 divide-y divide-[#ECE4DC] border-y border-[#ECE4DC]">
                    @foreach ($stage->resources as $resource)
                        <li>
                            <a href="{{ $resource->url }}" target="_blank" rel="noopener noreferrer"
                                class="flex min-h-[44px] items-center justify-between gap-4 py-3.5 hover:text-[#502D55]">
                                <span class="flex items-center gap-3 font-medium">
                                    @if ($resource->type === 'video')
                                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-[#502D55] text-[#F8F4E9]" aria-hidden="true">
                                            <svg class="h-3.5 w-3.5 translate-x-px" viewBox="0 0 24 24" fill="currentColor"><path d="M8 5v14l11-7z"/></svg>
                                        </span>
                                    @else
                                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-[#F8F4E9] text-[#502D55]" aria-hidden="true">
                                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
                                        </span>
                                    @endif
                                    <span>{{ \App\Support\GuideText::format($resource->localizedTitle()) }}</span>
                                </span>
                                <span class="flex shrink-0 items-center gap-2 text-xs text-[#6E5B70]">
                                    {{ __('stages.guide_page.resource_types.' . $resource->type) }}
                                    <svg class="h-3.5 w-3.5 rtl:-scale-x-100" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/><polyline points="15 3 21 3 21 9"/><line x1="10" y1="14" x2="21" y2="3"/></svg>
                                </span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif

        {{-- Workspace gate: every challenge tried → continue to the workspace --}}
        <section id="workspace" class="guide-band mt-20 scroll-mt-24 rounded-3xl p-7 text-[#F8F4E9] sm:p-10" aria-labelledby="workspace-heading"
            data-gate data-missing="{{ count($missingTries) }}"
            data-missing-template="{{ __('stages.guide_page.gate_missing', ['number' => '__NUMBER__']) }}">
            <div class="grid gap-10 lg:grid-cols-[minmax(0,1fr)_minmax(0,18rem)]">
                <div>
                    <h2 id="workspace-heading" class="font-serif text-3xl text-white">{{ __('stages.guide_page.gate_title') }}</h2>
                    <p class="mt-3 max-w-[52ch] leading-7 text-[#F8F4E9]/80">
                        {{ $requiredCount > 0 ? __('stages.guide_page.gate_text') : __('stages.guide_page.gate_open') }}
                    </p>

                    @if ($requiredCount > 0)
                        <div class="mt-6 max-w-sm">
                            <div class="h-2 overflow-hidden rounded-full bg-white/10" role="progressbar"
                                aria-valuemin="0" aria-valuemax="{{ $requiredCount }}" aria-valuenow="{{ $doneCount }}"
                                aria-labelledby="gate-progress-label">
                                <div class="h-full rounded-full bg-[#F6DBC0] transition-[width] duration-500" style="width: {{ $gatePercent }}%" data-gate-bar></div>
                            </div>
                            <p id="gate-progress-label" class="mt-2 text-sm text-[#F6DBC0]" data-gate-progress-text
                                data-template="{{ __('stages.guide_page.gate_progress', ['done' => '__DONE__', 'total' => $requiredCount]) }}">{{ __('stages.guide_page.gate_progress', ['done' => $doneCount, 'total' => $requiredCount]) }}</p>
                        </div>
                    @endif

                    <div class="mt-8">
                        @if ($progress->isInProgress() && ! $workspaceUrl)
                            {{-- No workspace yet: nothing is completed and nothing redirects --}}
                            <span class="inline-flex min-h-[48px] cursor-not-allowed items-center rounded-xl bg-white/10 px-7 py-3 text-sm font-semibold text-[#F8F4E9]/70" aria-disabled="true" data-workspace-soon>
                                {{ __('stages.continue_to_workspace') }}
                            </span>
                            <p class="mt-3 text-sm text-[#F8F4E9]/65">{{ __('stages.guide_page.workspace_soon') }}</p>
                        @elseif ($progress->isInProgress())
                            <form method="POST" action="{{ route('stage-progress.complete', $progress) }}" data-gate-form>
                                @csrf
                                <button type="submit" data-gate-submit
                                    class="inline-flex min-h-[48px] items-center gap-2 rounded-xl bg-[#F6DBC0] px-7 py-3 text-sm font-semibold text-[#2A1630] hover:bg-white focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#F6DBC0]">
                                    {{ __('stages.continue_to_workspace') }}
                                    <svg class="h-4 w-4 rtl:rotate-180" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></svg>
                                </button>
                                <p class="mt-3 hidden text-sm text-[#F6DBC0]" role="alert" data-gate-message></p>
                            </form>
                        @else
                            <p role="status" class="flex items-center gap-3 text-sm font-medium text-white">
                                <span class="flex h-7 w-7 items-center justify-center rounded-full bg-emerald-500 text-white" aria-hidden="true">
                                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
                                </span>
                                {{ __('stages.guide_page.unlocked') }}
                            </p>
                            <div class="mt-5 flex flex-wrap items-center gap-4">
                                @if ($workspaceUrl)
                                    <a href="{{ $workspaceUrl }}" class="inline-flex min-h-[48px] items-center gap-2 rounded-xl bg-[#F6DBC0] px-7 py-3 text-sm font-semibold text-[#2A1630] hover:bg-white">
                                        {{ __('stages.continue_to_workspace') }}
                                    </a>
                                @else
                                    <span class="inline-flex min-h-[48px] cursor-not-allowed items-center rounded-xl bg-white/10 px-7 py-3 text-sm font-semibold text-[#F8F4E9]/70" data-workspace-soon>
                                        {{ __('stages.continue_to_workspace') }}
                                    </span>
                                @endif
                                <a href="{{ route('projects.show', $project) }}" class="text-sm font-medium text-[#F6DBC0] underline-offset-4 hover:underline">
                                    {{ __('stages.guide_page.back_to_roadmap') }}
                                </a>
                            </div>
                            @unless ($workspaceUrl)
                                <p class="mt-3 text-sm text-[#F8F4E9]/65">{{ __('stages.guide_page.workspace_soon') }}</p>
                            @endunless
                        @endif
                    </div>
                </div>

                @if ($guide)
                    {{-- The build brief for this stage --}}
                    <div class="rounded-2xl bg-white/5 p-5 ring-1 ring-white/10">
                        <h3 class="text-sm font-semibold text-[#F6DBC0]">{{ __('stages.guide_page.build_next') }}</h3>
                        <ul class="mt-4 space-y-3 text-sm leading-6 text-[#F8F4E9]/85 [&_code]:bg-white/10 [&_code]:text-[#F6DBC0]">
                            @foreach ($guide->localized('requirements') as $requirement)
                                <li class="flex gap-2.5">
                                    <svg class="mt-1 h-4 w-4 shrink-0 text-[#F6DBC0]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="9 11 12 14 22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg>
                                    <span>{{ \App\Support\GuideText::format($requirement) }}</span>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endif
            </div>
        </section>
    </main>
</div>

<script>
    // Copy buttons on code blocks
    document.querySelectorAll('[data-copy]').forEach((button) => {
        button.addEventListener('click', async () => {
            const code = button.closest('[data-example]').querySelector('code').textContent;
            const label = button.querySelector('span');

            try {
                await navigator.clipboard.writeText(code);
                label.textContent = button.dataset.copied;
                setTimeout(() => { label.textContent = button.dataset.label; }, 2000);
            } catch (error) {
                // Clipboard blocked: the code stays selectable by hand.
            }
        });
    });

    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;
    const gate = document.querySelector('[data-gate]');

    // Swap in a fresh iframe on every run, so the page always reloads (even with the same code)
    function showDocument(frame, html) {
        const fresh = frame.cloneNode(false);
        fresh.removeAttribute('srcdoc');
        fresh.srcdoc = html;
        frame.replaceWith(fresh);
    }

    // Update the workspace gate from the server's list of untried lessons
    function updateGate(missing) {
        if (! gate) {
            return;
        }

        gate.dataset.missing = String(missing.length);
        gate.dataset.firstMissing = missing.length ? String(missing[0]) : '';

        const total = document.querySelectorAll('[data-requires-try]').length;
        const done = total - missing.length;

        document.querySelectorAll('[data-gate-progress-text]').forEach((el) => {
            el.textContent = el.dataset.template.replace('__DONE__', done);
        });

        const bar = gate.querySelector('[data-gate-bar]');
        if (bar) {
            bar.style.width = (total ? Math.round(done / total * 100) : 100) + '%';
            bar.parentElement.setAttribute('aria-valuenow', String(done));
        }

        if (! missing.length) {
            gate.querySelector('[data-gate-message]')?.classList.add('hidden');
        }
    }

    function markTried(lesson) {
        lesson.dataset.tried = '1';

        const chip = lesson.querySelector('[data-try-status]');
        if (chip) {
            chip.className = 'inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-3 py-1 text-xs font-semibold text-emerald-700';
            chip.querySelector('span[aria-hidden]').className = 'h-1.5 w-1.5 rounded-full bg-emerald-500';
            const text = chip.querySelector('[data-try-status-text]');
            text.textContent = text.dataset.doneLabel;
        }

        document.querySelector(`[data-rail-item="${lesson.dataset.lessonIndex}"] [data-rail-tick]`)?.classList.remove('hidden');
    }

    function recordTry(lesson) {
        if (lesson.dataset.tried === '1' || ! lesson.dataset.tryUrl) {
            return;
        }

        fetch(lesson.dataset.tryUrl, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrfToken },
            body: JSON.stringify({ lesson: Number(lesson.dataset.lessonIndex) }),
        })
            .then((response) => (response.ok ? response.json() : null))
            .then((data) => {
                if (data) {
                    markTried(lesson);
                    updateGate(data.missing);
                }
            })
            .catch(() => {});
    }

    // "Try it yourself": edit the lesson document, Run shows it next to the editor and in the lesson result
    document.querySelectorAll('[data-lesson]').forEach((lesson) => {
        const toggle = lesson.querySelector('[data-try]');
        const editor = lesson.querySelector('[data-editor]');

        if (! toggle || ! editor) {
            return;
        }

        const textarea = editor.querySelector('textarea');
        const status = editor.querySelector('[data-run-status]');

        const say = (message) => {
            status.textContent = message;
            clearTimeout(status.timer);
            status.timer = setTimeout(() => { status.textContent = ''; }, 3000);
        };

        const run = () => {
            lesson.querySelectorAll('[data-live], [data-result]').forEach((frame) => showDocument(frame, textarea.value));

            // A try only counts when the learner changed the code
            if (textarea.value.trim() === textarea.defaultValue.trim()) {
                say(status.dataset.unchanged);

                return;
            }

            say(status.dataset.message);
            recordTry(lesson);
        };

        toggle.addEventListener('click', () => {
            editor.hidden = ! editor.hidden;
            toggle.setAttribute('aria-expanded', String(! editor.hidden));

            if (! editor.hidden) {
                textarea.focus();
            }
        });

        editor.querySelector('[data-run]').addEventListener('click', run);

        // Ctrl/Cmd + Enter runs too
        textarea.addEventListener('keydown', (event) => {
            if (event.key === 'Enter' && (event.ctrlKey || event.metaKey)) {
                event.preventDefault();
                run();
            }
        });

        editor.querySelector('[data-reset]').addEventListener('click', () => {
            textarea.value = textarea.defaultValue;
            lesson.querySelectorAll('[data-live], [data-result]').forEach((frame) => showDocument(frame, textarea.defaultValue));
        });
    });

    // The workspace button explains what is missing instead of being silently disabled
    document.querySelector('[data-gate-form]')?.addEventListener('submit', (event) => {
        const untried = [...document.querySelectorAll('[data-requires-try]')].find((lesson) => lesson.dataset.tried !== '1');

        if (! untried) {
            return;
        }

        event.preventDefault();

        const number = Number(untried.dataset.lessonIndex) + 1;
        const message = gate.querySelector('[data-gate-message]');
        message.textContent = gate.dataset.missingTemplate.replace('__NUMBER__', number);
        message.classList.remove('hidden');

        untried.scrollIntoView({ block: 'start' });
        untried.querySelector('[data-try]')?.focus({ preventScroll: true });
    });
</script>
@endsection
