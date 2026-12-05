@extends('layouts.project')

@section('title', $project->title)
@section('back', route('projects.index'))

@php
    // A part = guide step + build step. Stage 0 is shown but not counted.
    $countedParts = $parts->where('is_intro', false);
    $done = $countedParts->where('status', 'completed')->count();
    $total = $countedParts->count();
    $templateName = __('catalog.templates.' . $project->template->slug . '.name');
@endphp

{{-- Next to the logo: "Active project | My Portfolio Website" --}}
@section('header_start')
    <div class="flex min-w-0 items-center gap-2 text-sm" data-active-project>
        <span class="shrink-0 text-slate-400">{{ __('project.active_project') }}</span>
        <span class="text-slate-300" aria-hidden="true">|</span>
        <x-project.title-editor :project="$project" as="span" text-class="font-semibold text-ink" />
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
    <p class="mt-3 text-[15px] text-slate-500">
        {{ __('project.roadmap_subtitle', ['template' => $templateName]) }}
    </p>

    @if (session('stage-completed'))
        <x-roadmap.stage-completed :project="$project" :parts="$parts" :completed-progress-id="session('stage-completed')" />
    @endif

    @if (session('roadmap-status'))
        <p class="mt-6 rounded-2xl border border-emerald-100 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800" role="status" data-roadmap-status>
            {{ session('roadmap-status') }}
        </p>
    @endif

    <div class="relative mt-12">
        {{-- الخط العمودي --}}
        <div class="absolute bottom-6 top-6 w-0.5 bg-slate-200 start-5" aria-hidden="true"></div>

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
                {{-- Marker --}}
                @if ($isDone)
                    <span class="absolute start-0 top-5 flex h-10 w-10 items-center justify-center rounded-full bg-emerald-500 text-white shadow" aria-hidden="true">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
                    </span>
                @elseif ($isCurrent)
                    <span class="absolute start-[-4px] top-4 flex h-12 w-12 items-center justify-center rounded-full bg-deep text-sm font-semibold text-white ring-8 ring-mauve/25" aria-hidden="true">
                        {{ $part['number'] }}
                    </span>
                @else
                    <span class="absolute start-0 top-5 flex h-10 w-10 items-center justify-center rounded-full bg-slate-100 text-slate-400" aria-hidden="true">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="currentColor"><path d="M17 8h-1V6a4 4 0 0 0-8 0v2H7a2 2 0 0 0-2 2v9a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2v-9a2 2 0 0 0-2-2zm-7-2a2 2 0 0 1 4 0v2h-4V6z"/></svg>
                    </span>
                @endif

                <div @class([
                    'border border-slate-100',
                    'rounded-3xl bg-white p-6 shadow-lg' => $isCurrent,
                    'rounded-2xl bg-white/60 p-5' => $isDone,
                    'rounded-2xl bg-white/40 p-5 opacity-70' => ! $isCurrent && ! $isDone,
                ])>
                    <div class="flex items-start justify-between gap-4">
                        <h2 @class(['font-serif', 'text-2xl text-ink' => $isCurrent, 'text-lg text-slate-500' => ! $isCurrent])>
                            {{ $part['number'] }}. {{ $partTitle }}
                        </h2>
                        @if ($isDone)
                            <span class="rounded bg-emerald-50 px-2 py-1 text-[10px] font-bold uppercase tracking-wider text-emerald-600">{{ __('project.stage_completed') }}</span>
                        @elseif ($isCurrent)
                            <span class="text-[10px] font-bold uppercase tracking-wider text-deep">{{ __('project.stage_current') }}</span>
                        @endif
                    </div>

                    {{-- The description says what the stage is about; once it is finished it is not needed --}}
                    @if ($partDesc && ! $isDone)
                        <p class="mt-1 text-sm text-slate-500" data-part-description>{{ $partDesc }}</p>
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
                                <svg class="h-4 w-4 rtl:rotate-180" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></svg>
                            </a>
                            @if ($minutes = $part['guide']->stage->guide?->estimated_minutes)
                                <span class="flex items-center gap-1 text-xs text-slate-400">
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
                                    <svg class="h-4 w-4 rtl:rotate-180" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></svg>
                                </a>
                            @else
                                <span class="inline-flex min-h-[44px] cursor-not-allowed items-center gap-2 rounded-xl bg-deep/50 px-6 py-3 text-sm font-semibold text-white" data-roadmap-action="workspace" data-workspace-soon>
                                    {{ __('stages.continue_to_workspace') }}
                                </span>
                                <span class="text-xs text-slate-400">{{ __('stages.guide_page.workspace_soon') }}</span>
                            @endif
                        </div>
                    @elseif ($isDone)
                        <div class="mt-4 flex flex-wrap items-center gap-4 text-sm font-medium">
                            @if ($workspaceUrl)
                                <a href="{{ $workspaceUrl }}" class="text-deep transition-colors hover:text-mauve" data-roadmap-review="workspace">{{ __('workspace.open_workspace') }}</a>
                            @endif
                            @if ($part['guide'])
                                <a href="{{ route('stage-guide.show', [$project, $part['guide']->stage]) }}" class="text-slate-500 transition-colors hover:text-deep" data-roadmap-review="guide">{{ __('workspace.review_guide') }}</a>
                            @endif
                        </div>
                    @endif
                </div>
            </li>
        @endforeach
        </ol>
    </div>
</div>
@endsection
