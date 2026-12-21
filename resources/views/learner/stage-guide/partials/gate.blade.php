{{--
    Ready to build: one card. Start side: where the learner stands and the build checklist; end side: a sketch of the result.
    In the slide player ($gateInPlayer) the buttons sit in the bottom bar (gate-actions), elsewhere under the checklist.
    Fail closed: a build step without a workspace (stage_builds row) shows "coming soon" and posts nothing.
--}}
@php
    $gateInPlayer ??= false;
    $isIntroPart = ! $part || $part['is_intro'];
    $headingKey = $isIntroPart ? null : 'stages.gate_headings.'.$part['slug'];
    $gateHeading = match (true) {
        $isIntroPart => __('stages.guide_page.gate_heading_intro'),
        Lang::has($headingKey) => __($headingKey),
        default => __('stages.guide_page.gate_heading', ['part' => \Illuminate\Support\Str::lower($partTitle)]),
    };
    // Three short lines (lang: stages.checklist.<template>-<part>, else <part>); the long build requirements only as a fallback
    $checklistKey = 'stages.checklist.'.($isIntroPart ? 'intro-web-dev' : $part['slug']);
    $templateChecklistKey = "stages.checklist.{$project->template->slug}-".($part['slug'] ?? '');
    $checklistKey = ! $isIntroPart && Lang::has($templateChecklistKey) ? $templateChecklistKey : $checklistKey;
    $requirements = Lang::has($checklistKey) ? __($checklistKey) : ($guide?->localized('requirements') ?: []);
    $line = 'mt-2 max-w-[52ch] text-[17px] leading-7 text-[#6E5B70]';
@endphp
<section id="workspace" class="scroll-mt-24" aria-labelledby="workspace-heading"
    data-gate data-missing="{{ count($missingTries) }}"
    data-missing-template="{{ __('stages.guide_page.gate_missing', ['number' => '__NUMBER__']) }}">
    <div @class([
        'grid content-center items-center gap-8 rounded-3xl bg-[#F8F4E9] px-6 py-8 sm:px-10 sm:py-10 lg:grid-cols-[minmax(0,1fr)_minmax(0,24rem)] lg:gap-14',
        'lg:min-h-[calc(100dvh-12rem)]' => $gateInPlayer,
    ])>
        <div>
            <p class="text-sm font-medium text-[#935073]">{{ __('stages.guide_page.gate_title') }}</p>
            <h2 id="workspace-heading" tabindex="-1" data-slide-heading class="lesson-title mt-2 font-serif text-[2rem] leading-tight text-[#2B1730] focus:outline-none sm:text-[2.25rem]">{{ $gateHeading }}</h2>

            {{-- One line says where the learner stands: only the bar and the count while challenges are missing --}}
            @if (! $progress->isInProgress())
                <p class="{{ $line }}" role="status">{{ __('stages.guide_page.unlocked') }}</p>
            @elseif ($requiredCount === 0)
                <p class="{{ $line }}">{{ __('stages.guide_page.gate_open') }}</p>
            @else
                <div @class(['mt-4', 'hidden' => $doneCount >= $requiredCount]) data-gate-pending>
                    <div class="flex max-w-sm items-center gap-3">
                        <div class="h-2 flex-1 overflow-hidden rounded-full bg-[#ECE4DC]" role="progressbar"
                            aria-valuemin="0" aria-valuemax="{{ $requiredCount }}" aria-valuenow="{{ $doneCount }}"
                            aria-labelledby="gate-progress-label">
                            <div class="h-full rounded-full bg-[#935073] transition-[width] duration-500" style="width: {{ $gatePercent }}%" data-gate-bar></div>
                        </div>
                        <p id="gate-progress-label" class="shrink-0 text-sm font-medium text-[#502D55]" data-gate-progress-text
                            data-template="{{ __('stages.guide_page.gate_progress', ['done' => '__DONE__', 'total' => $requiredCount]) }}">{{ __('stages.guide_page.gate_progress', ['done' => $doneCount, 'total' => $requiredCount]) }}</p>
                    </div>
                </div>
                <p @class([$line, 'hidden' => $doneCount < $requiredCount]) data-gate-ready>{{ __('stages.guide_page.gate_ready') }}</p>
            @endif

            @unless ($workspaceUrl || $previewBackUrl)
                <p class="mt-2 text-sm text-[#6E5B70]">{{ __('stages.guide_page.workspace_soon') }}</p>
            @endunless
            <p class="mt-3 hidden max-w-[52ch] text-sm font-medium text-[#B91C1C]" role="alert" data-gate-message></p>

            @if ($requirements)
                {{-- The build brief: what the learner builds in the workspace --}}
                <h3 class="sr-only">{{ __('stages.guide_page.build_next') }}</h3>
                <ul class="mt-6 space-y-3.5 text-[17px] leading-7 text-[#2B1730] [&_code]:rounded-md [&_code]:bg-white [&_code]:px-1.5 [&_code]:py-0.5 [&_code]:text-[#2B1730]" data-gate-checklist>
                    @foreach ($requirements as $requirement)
                        <li class="flex gap-3">
                            <span class="mt-[5px] h-[18px] w-[18px] shrink-0 rounded-full border-2 border-[#935073]" aria-hidden="true"></span>
                            <span>{{ \App\Support\GuideText::format($requirement) }}</span>
                        </li>
                    @endforeach
                </ul>
            @endif

            {{-- In the player these buttons are in the bottom bar; this copy is for a page without JavaScript --}}
            <div @class(['mt-8 flex flex-wrap items-center gap-x-6 gap-y-3', 'gate-card-actions' => $gateInPlayer])>
                @include('learner.stage-guide.partials.gate-actions', ['gateInPlayer' => false])
            </div>
        </div>

        <figure class="w-full">
            <figcaption class="mb-3 text-sm font-medium text-[#6E5B70]">{{ __('stages.guide_page.gate_result_label') }}</figcaption>
            <x-guide.result-sketch :slug="$isIntroPart ? null : $part['slug']" />
        </figure>
    </div>
</section>
