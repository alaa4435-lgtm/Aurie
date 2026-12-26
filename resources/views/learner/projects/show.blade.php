@extends('layouts.project')

@section('title', $project->title)
@section('back', route('projects.index'))

@php
    // A part = guide step + build step. Stage 0 is shown but not counted.
    $countedParts = $parts->where('is_intro', false);
    $done = $countedParts->where('status', 'completed')->count();
    $total = $countedParts->count();
    $isFinished = $project->hasEveryStageCompleted();
    $badge = 'rounded px-2 py-1 text-[10px] font-bold uppercase tracking-wider rtl:tracking-normal';
    $templateName = __('catalog.templates.' . $project->template->slug . '.name');
@endphp

{{-- Next to the logo: a dot + the project name; "Active project" stays for screen readers and as the dot's tooltip --}}
@section('header_start')
    <div class="flex min-w-0 items-center gap-2 text-sm" data-active-project>
        <span class="h-2 w-2 shrink-0 rounded-full bg-[#935073]" title="{{ __('project.active_project') }}" aria-hidden="true" data-active-dot></span>
        <span class="sr-only">{{ __('project.active_project') }}:</span>
        <span class="truncate font-semibold text-ink" data-project-name>{{ $project->title }}</span>
    </div>
@endsection

@section('header_end')
    <div class="font-serif text-lg font-semibold text-deep" title="{{ __('catalog.steps.parts_label') }}">
        <span class="sr-only">{{ __('catalog.steps.parts_label') }}:</span>
        <span data-parts-counter>{{ $done }}/{{ $total }}</span>
    </div>
@endsection

@section('content')
<div class="mx-auto max-w-3xl px-6 py-12">
    <h1 class="font-serif text-4xl text-ink">{{ __('project.roadmap_title') }}</h1>
    <p class="mt-3 text-[15px] text-[#6E5B70]">
        {{ __('project.roadmap_subtitle', ['template' => $templateName]) }}
    </p>

    @if (session('stage-completed'))
        @php
            // "Next stage" in the dialog: the open part's guide, or its workspace when it has no guide
            $nextPart = $parts->first(fn (array $part) => $part['status'] === 'in_progress');
            $nextBuildStage = $nextPart['build']?->stage;
            $nextUrl = match (true) {
                $nextPart === null => null,
                $nextPart['guide'] !== null => route('stage-guide.show', [$project, $nextPart['guide']->stage]),
                (bool) $nextBuildStage?->buildSpec => route('workspace.show', [$project, $nextBuildStage]),
                default => null,
            };
        @endphp
        <x-roadmap.stage-completed :project="$project" :completed-progress-id="session('stage-completed')" :next-url="$nextUrl" />
    @endif

    @if (session('roadmap-status'))
        <p class="mt-6 rounded-2xl border border-[#F6DBC0] bg-[#F6DBC0]/60 px-4 py-3 text-sm font-medium text-[#502D55]" role="status" data-roadmap-status>
            {{ session('roadmap-status') }}
        </p>
    @endif

    <div class="relative mt-12">
        <ol>

        @foreach ($parts as $part)
            @php
                $titleKey = 'catalog.stages.' . $part['slug'];
                $descKey = 'catalog.stage_descriptions.' . $part['slug'];
                $firstStage = ($part['guide'] ?? $part['build'])->stage;
                $partTitle = Lang::has($titleKey) ? __($titleKey) : $firstStage->title;
                $partDesc = Lang::has($descKey) ? __($descKey) : $firstStage->description;
                $isCurrent = $part['status'] === 'in_progress';
                $isDone = $part['status'] === 'completed';
            @endphp

            <li class="relative pb-10 ps-16" data-part="{{ $part['slug'] }}">
                {{-- The timeline: from this circle down to the next one ("Your website" comes last, so it ends there) --}}
                <span class="absolute -bottom-5 start-5 top-10 w-0.5 bg-[#ECE4DC]" aria-hidden="true"></span>

                {{-- Marker --}}
                @if ($isDone)
                    <span class="absolute start-0 top-5 flex h-10 w-10 items-center justify-center rounded-full bg-[#502D55] text-white shadow" aria-hidden="true">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
                    </span>
                @elseif ($isCurrent)
                    <span class="absolute start-[-4px] top-4 flex h-12 w-12 items-center justify-center rounded-full bg-deep text-sm font-semibold text-white ring-8 ring-mauve/25" aria-hidden="true">
                        {{ $part['number'] }}
                    </span>
                @else
                    <span class="absolute start-0 top-5 flex h-10 w-10 items-center justify-center rounded-full bg-[#F8F4E9] text-[#6E5B70]" aria-hidden="true">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="currentColor"><path d="M17 8h-1V6a4 4 0 0 0-8 0v2H7a2 2 0 0 0-2 2v9a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2v-9a2 2 0 0 0-2-2zm-7-2a2 2 0 0 1 4 0v2h-4V6z"/></svg>
                    </span>
                @endif

                <div @class([
                    'border border-[#ECE4DC]',
                    'rounded-3xl bg-white p-6 shadow-lg' => $isCurrent,
                    'rounded-2xl bg-white/60 p-5' => $isDone,
                    'rounded-2xl bg-white/40 p-5 opacity-70' => ! $isCurrent && ! $isDone,
                ])>
                    <div class="flex items-start justify-between gap-4">
                        <h2 @class(['font-serif', 'text-2xl text-ink' => $isCurrent, 'text-lg text-[#6E5B70]' => ! $isCurrent])>
                            {{ $part['number'] }}. {{ $partTitle }}
                        </h2>
                        @if ($isDone)
                            <span class="{{ $badge }} bg-[#F6DBC0] text-[#502D55]">{{ __('project.stage_completed') }}</span>
                        @elseif ($isCurrent)
                            <span class="text-[10px] font-bold uppercase tracking-wider text-deep">{{ __('project.stage_current') }}</span>
                        @endif
                    </div>

                    {{-- The description says what the stage is about; once it is finished it is not needed --}}
                    @if ($partDesc && ! $isDone)
                        <p class="mt-1 text-sm text-[#6E5B70]" data-part-description>{{ $partDesc }}</p>
                    @endif

                    {{--
                        One stage in the UI. Guide not finished yet → the button opens the stage guide.
                        Guide finished → the button opens the workspace (the workspace links back to the guide).
                        Completed stage → "Open workspace" and "Review guide". Locked stages have no links.
                        A build step without a workspace (stage_builds row) shows "coming soon".
                    --}}
                    @php
                        $buildStage = $part['build']?->stage;
                        $workspaceUrl = $buildStage?->buildSpec ? route('workspace.show', [$project, $buildStage]) : null;
                    @endphp
                    @if ($isCurrent && $part['guide'] && ! $part['guide']->isCompleted())
                        <div class="mt-6 flex flex-wrap items-center gap-4">
                            <a href="{{ route('stage-guide.show', [$project, $part['guide']->stage]) }}" class="inline-flex min-h-[44px] items-center gap-2 rounded-xl bg-deep px-6 py-3 text-sm font-semibold text-white hover:bg-deep/90" data-roadmap-action="guide">
                                {{ __('project.enter_guide') }}
                            </a>
                            @if ($minutes = $part['guide']->stage->guide?->estimated_minutes)
                                <span class="flex items-center gap-1 text-xs text-[#6E5B70]">
                                    <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                                    {{ __('project.time_estimate', ['minutes' => $minutes]) }}
                                </span>
                            @endif
                        </div>
                    @elseif ($isCurrent && $part['build'])
                        <div class="mt-6 flex flex-wrap items-center gap-4">
                            @if ($workspaceUrl)
                                <a href="{{ $workspaceUrl }}" class="inline-flex min-h-[44px] items-center gap-2 rounded-xl bg-deep px-6 py-3 text-sm font-semibold text-white hover:bg-deep/90" data-roadmap-action="workspace">
                                    {{ __('stages.continue_to_workspace') }}
                                </a>
                            @else
                                <span class="inline-flex min-h-[44px] cursor-not-allowed items-center gap-2 rounded-xl bg-deep/50 px-6 py-3 text-sm font-semibold text-white" data-roadmap-action="workspace" data-workspace-soon>
                                    {{ __('stages.continue_to_workspace') }}
                                </span>
                                <span class="text-xs text-[#6E5B70]">{{ __('stages.guide_page.workspace_soon') }}</span>
                            @endif
                        </div>
                    @elseif ($isDone)
                        <div class="mt-4 flex flex-wrap items-center gap-4 text-sm font-medium">
                            @if ($workspaceUrl)
                                <a href="{{ $workspaceUrl }}" class="inline-flex min-h-[44px] items-center text-deep transition-colors hover:text-mauve focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#935073] lg:min-h-0" data-roadmap-review="workspace">{{ __('workspace.open_workspace') }}</a>
                            @endif
                            @if ($part['guide'])
                                <a href="{{ route('stage-guide.show', [$project, $part['guide']->stage]) }}" class="inline-flex min-h-[44px] items-center text-[#6E5B70] transition-colors hover:text-deep focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#935073] lg:min-h-0" data-roadmap-review="guide">{{ __('workspace.review_guide') }}</a>
                            @endif
                            @if ($certificate = $buildStage ? $certificates->get($buildStage->id) : null)
                                <a href="{{ route('certificates.show', $certificate) }}" class="inline-flex min-h-[44px] items-center font-semibold text-[#502D55] transition-colors hover:text-[#935073] focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#935073] lg:min-h-0" data-roadmap-certificate>{{ __('certificate.link') }}<span class="sr-only">: {{ $partTitle }}</span></a>
                            @endif
                        </div>
                    @endif
                </div>
            </li>
        @endforeach

        {{-- The last step: locked like the stages before it, then a card like a finished stage. Only "View" is a link --}}
        @if ($isFinished)
            @php $isLive = $project->deployment?->isPublished() ?? false; @endphp
            <li class="relative ps-16" data-website-step>
                <span class="absolute start-0 top-5 flex h-10 w-10 items-center justify-center rounded-full bg-[#502D55] text-white shadow" aria-hidden="true">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="currentColor"><polygon points="12 2 15 8.5 22 9.3 17 14 18.2 21 12 17.8 5.8 21 7 14 2 9.3 9 8.5 12 2"/></svg>
                </span>
                <div class="rounded-2xl border border-[#ECE4DC] bg-white/60 p-5">
                    <div class="flex items-start justify-between gap-4">
                        <h2 class="font-serif text-lg text-[#6E5B70]">{{ __('project.complete.step') }}</h2>
                        <span class="{{ $badge }} {{ $isLive ? 'bg-[#DCFCE7] text-[#166534]' : 'bg-[#F6DBC0] text-[#502D55]' }}" data-website-badge>{{ __($isLive ? 'project.complete.done' : 'project.complete.ready') }}</span>
                    </div>
                    <div class="mt-3 flex items-center justify-between gap-4">
                        <p class="text-sm text-[#6E5B70]">{{ trans_choice('project.complete.all_done', $total) }}</p>
                        <a href="{{ route('projects.complete', $project) }}" class="inline-flex min-h-[44px] shrink-0 items-center rounded-lg bg-[#502D55] px-4 text-sm font-semibold text-white transition-colors hover:bg-[#3D2143] focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#935073] lg:min-h-[36px]">
                            {{ __('project.complete.view') }}<span class="sr-only">: {{ __('project.complete.step') }}</span>
                        </a>
                    </div>
                </div>
            </li>
        @else
            <li class="relative ps-16" data-website-step="locked">
                <span class="absolute start-0 top-5 flex h-10 w-10 items-center justify-center rounded-full bg-[#F8F4E9] text-[#6E5B70]" aria-hidden="true">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="currentColor"><path d="M17 8h-1V6a4 4 0 0 0-8 0v2H7a2 2 0 0 0-2 2v9a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2v-9a2 2 0 0 0-2-2zm-7-2a2 2 0 0 1 4 0v2h-4V6z"/></svg>
                </span>
                <div class="rounded-2xl border border-[#ECE4DC] bg-white/40 p-5 opacity-70">
                    <h2 class="font-serif text-lg text-[#6E5B70]">{{ __('project.complete.step') }}</h2>
                    <p class="mt-1 text-sm text-[#6E5B70]">{{ __('project.complete.step_locked') }}</p>
                </div>
            </li>
        @endif
        </ol>
    </div>
</div>
@endsection
