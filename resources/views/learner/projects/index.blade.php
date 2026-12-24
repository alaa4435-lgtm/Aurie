@extends('layouts.project')

@section('title', __('project.index_title'))
@section('back', route('learner.dashboard'))

@section('content')
    <div class="mx-auto max-w-5xl px-4 py-12 md:px-6">
        {{--
            Page header: title on the start side, the page's one primary action ("New project") on the end side,
            next to the list it adds to (not in the site-wide top bar). Below md: full width under the text, 46px high, 12px corners,
            in the same container (same margins) as the cards.
            Hidden while the list is empty: the empty state has its own "create" button (one primary action per screen).
        --}}
        <div class="flex flex-col gap-5 md:flex-row md:items-end md:justify-between">
            <div class="min-w-0">
                <h1 class="font-serif text-4xl text-ink">{{ __('project.index_title') }}</h1>
                <p class="mt-3 text-[15px] text-slate-500">{{ __('project.index_subtitle') }}</p>
            </div>

            @if ($projects->isNotEmpty())
                {{-- Plain primary button: solid plum, 8px corners, small "+" and label, darker on hover. Nothing else. --}}
                <a href="{{ route('projects.create') }}" data-new-project
                    class="inline-flex h-[46px] w-full shrink-0 items-center justify-center gap-2 rounded-xl bg-[#502D55] px-4 text-sm font-medium text-white transition-colors hover:bg-[#3D2143] focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#935073] md:h-10 md:w-auto md:rounded-lg">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                    {{ __('project.new_project') }}
                </a>
            @endif
        </div>

        @if ($projects->isEmpty())
            <div class="mt-12 rounded-3xl border border-dashed border-[#ECE4DC] bg-white px-8 py-16 text-center">
                <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-peach text-mauve">
                    <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                        stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <line x1="12" y1="5" x2="12" y2="19" />
                        <line x1="5" y1="12" x2="19" y2="12" />
                    </svg>
                </div>
                <h2 class="mt-5 font-serif text-2xl text-ink">{{ __('project.empty_title') }}</h2>
                <p class="mx-auto mt-2 max-w-sm text-sm text-slate-500">{{ __('project.empty_text') }}</p>
                <a href="{{ route('projects.create') }}"
                    class="mt-6 inline-block rounded-xl bg-deep px-6 py-3 text-sm font-semibold text-white hover:bg-deep/90">
                    {{ __('project.empty_cta') }}
                </a>
            </div>
        @else
            {{-- grid-cols-1 = minmax(0, 1fr): an auto column grew to the one-line name and pushed the page wider than the phone --}}
            <div class="mt-10 grid grid-cols-1 gap-6 md:grid-cols-2">
                @foreach ($projects as $project)
                    @php
                        $total = $project->stage_progress_count;
                        $done = $project->completed_stages_count;
                        $percent = $total > 0 ? (int) round(($done / $total) * 100) : 0;
                        $isLanding = $project->template->slug === 'landing-page';
                    @endphp

                    {{--
                        The whole card opens the project: the Continue link is stretched over it (after:absolute after:inset-0).
                        The rename pencil/form and Delete sit above it (relative z-10) so they still work on their own.
                    --}}
                    <div class="group relative flex min-w-0 cursor-pointer flex-col rounded-3xl border border-[#ECE4DC] bg-white p-4 shadow-sm transition duration-200 hover:-translate-y-0.5 hover:border-[#935073]/40 hover:shadow-lg focus-within:border-[#935073] motion-reduce:transition-none motion-reduce:hover:translate-y-0 md:p-6"
                        data-project-card>
                        <div class="flex items-start justify-between gap-3 md:gap-4">
                            <div class="flex min-w-0 flex-1 items-center gap-3 md:gap-4">
                                <span
                                    class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl {{ $isLanding ? 'bg-peach text-mauve' : 'bg-deep/10 text-deep' }}">
                                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                        stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <polyline points="16 18 22 12 16 6" />
                                        <polyline points="8 6 2 12 8 18" />
                                    </svg>
                                </span>
                                <div class="min-w-0 flex-1">
                                    <x-project.title-editor :project="$project" as="h2" text-class="font-serif text-xl text-ink" />
                                    {{-- The start date is kept whole: it never breaks at its hyphens into a lone "23" --}}
                                    <p class="text-xs text-[#6E5B70]" data-hide-while-renaming>
                                        {{ __('catalog.templates.' . $project->template->slug . '.name') }}
                                        ·
                                        <span class="whitespace-nowrap" data-project-date>{{ __('project.created_on', ['date' => $project->created_at->format('Y-m-d')]) }}</span>
                                    </p>
                                </div>
                            </div>

                            @if ($project->status === 'completed')
                                <span data-hide-while-renaming
                                    class="shrink-0 rounded bg-emerald-50 px-2 py-1 text-[10px] font-bold uppercase tracking-wider text-emerald-600">{{ __('project.status_completed') }}</span>
                            @else
                                <span data-hide-while-renaming
                                    class="shrink-0 rounded bg-mauve/10 px-2 py-1 text-[10px] font-bold uppercase tracking-wider text-mauve">{{ __('project.status_in_progress') }}</span>
                            @endif
                        </div>

                        <div class="mt-6">
                            <div class="mb-2 flex justify-between text-xs text-slate-400">
                                <span>{{ __('project.progress', ['done' => $done, 'total' => $total]) }}</span>
                                <span>{{ $percent }}%</span>
                            </div>
                            <div class="h-2 overflow-hidden rounded-full bg-slate-100">
                                <div class="h-full rounded-full bg-deep" style="width: {{ $percent }}%"></div>
                            </div>
                        </div>

                        {{-- Below md: Continue fills the row and Delete is a small trash button; from md: the word Delete --}}
                        <div class="mt-6 flex items-center justify-between gap-3">
                            {{-- Soft ivory pill, no underline; fills plum while the card is hovered --}}
                            <a href="{{ route('projects.show', $project) }}" data-project-continue
                                class="inline-flex min-h-[44px] flex-1 items-center justify-center rounded-full bg-[#F8F4E9] px-5 text-sm font-semibold text-deep no-underline ring-1 ring-[#502D55]/10 transition-colors after:absolute after:inset-0 after:rounded-3xl after:content-[''] group-hover:bg-deep group-hover:text-[#F8F4E9] focus:outline-none focus-visible:ring-2 focus-visible:ring-[#935073] md:min-h-[40px] md:flex-none md:justify-start">
                                {{ __('project.continue') }}
                            </a>

                            <form method="POST" action="{{ route('projects.destroy', $project) }}" class="relative z-10"
                                onsubmit="return confirm(@js(__('project.confirm_delete')))">
                                @csrf
                                @method('DELETE')
                                <button aria-label="{{ __('project.delete') }}" title="{{ __('project.delete') }}" data-project-delete
                                    class="inline-flex h-11 w-11 items-center justify-center rounded-lg border border-[#ECE4DC] text-xs font-medium text-[#6E5B70] transition-colors hover:bg-red-50 hover:text-[#B91C1C] focus-visible:outline focus-visible:outline-2 focus-visible:outline-[#B91C1C] md:h-auto md:min-h-[36px] md:w-auto md:border-0 md:px-3">
                                    <svg class="h-[18px] w-[18px] md:hidden" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 6h18"/><path d="M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/><path d="M10 11v6M14 11v6"/></svg>
                                    <span class="hidden md:inline" aria-hidden="true">{{ __('project.delete') }}</span>
                                </button>
                            </form>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
@endsection
