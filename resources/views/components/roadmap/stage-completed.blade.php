{{--
    "Stage N Completed!" card. The roadmap shows it once, right after a build step is completed
    (StageProgressController::complete flashes `stage-completed` = the build's stage_progress id).
    Shows the project progress, the stage just finished and the one that is open now,
    then "Continue to Next Stage" (the next stage's guide) and "Back to Dashboard".
--}}
@props(['project', 'parts', 'completedProgressId'])

@php
    $completedPart = $parts->first(fn (array $part) => $part['build']?->id === (int) $completedProgressId);
@endphp

@if ($completedPart)
    @php
        $partName = function (array $part): string {
            $key = 'catalog.stages.'.$part['slug'];

            return Lang::has($key) ? __($key) : ($part['guide'] ?? $part['build'])->stage->title;
        };
        $counted = $parts->where('is_intro', false);
        $percent = $counted->isEmpty() ? 100 : (int) round($counted->where('status', 'completed')->count() / $counted->count() * 100);
        $nextPart = $parts->first(fn (array $part) => $part['status'] === 'in_progress');
        $nextUrl = $nextPart && $nextPart['guide'] ? route('stage-guide.show', [$project, $nextPart['guide']->stage]) : null;
        $learnerName = Str::before(trim(auth()->user()->name), ' ');
        $templateName = __('catalog.templates.'.$project->template->slug.'.name');
    @endphp

    {{-- Closed by a small script below (the learner layout has no Alpine): ×, Esc, a click outside the card --}}
    <div
        class="fixed inset-0 z-50 flex items-center justify-center overflow-y-auto bg-[#2B1730]/40 p-4 backdrop-blur-sm"
        data-stage-completed>
        <div role="dialog" aria-modal="true" aria-labelledby="stage-completed-title" aria-describedby="stage-completed-text"
            class="relative w-full max-w-md rounded-[2rem] border border-slate-100 bg-white px-6 pb-7 pt-10 text-center shadow-2xl sm:px-8">
            <button type="button" data-stage-completed-close class="absolute end-4 top-4 flex h-10 w-10 items-center justify-center rounded-full text-slate-400 hover:bg-slate-50 hover:text-ink">
                <span class="sr-only">{{ __('project.stage_done.close') }}</span>
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M18 6 6 18M6 6l12 12"/></svg>
            </button>

            <span class="mx-auto flex h-16 w-16 items-center justify-center rounded-2xl bg-emerald-100" aria-hidden="true">
                <span class="flex h-8 w-8 items-center justify-center rounded-full bg-emerald-600 text-white">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
                </span>
            </span>

            <h2 id="stage-completed-title" class="mt-6 font-serif text-3xl text-ink">
                {{ __('project.stage_done.title', ['number' => $completedPart['number']]) }}
            </h2>
            <p id="stage-completed-text" class="mx-auto mt-3 max-w-[34ch] text-[15px] leading-7 text-slate-500">
                @if ($nextPart)
                    {{ __('project.stage_done.text', ['name' => $learnerName, 'stage' => $partName($completedPart), 'next' => $partName($nextPart)]) }}
                @else
                    {{ __('project.stage_done.text_last', ['name' => $learnerName, 'stage' => $partName($completedPart), 'template' => $templateName]) }}
                @endif
            </p>

            <div class="mt-7 rounded-2xl bg-slate-50 p-5 text-start">
                <div class="flex items-center justify-between gap-4">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">{{ __('project.stage_done.progress') }}</p>
                    <p class="text-xs font-semibold text-deep" data-stage-completed-percent>{{ __('project.stage_done.percent', ['percent' => $percent]) }}</p>
                </div>
                <div class="mt-3 h-1.5 overflow-hidden rounded-full bg-slate-200" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $percent }}" aria-label="{{ __('project.stage_done.progress') }}">
                    <div class="h-full rounded-full bg-deep" style="width: {{ $percent }}%"></div>
                </div>
                <div class="mt-4 grid grid-cols-2 gap-3 text-sm">
                    <p class="flex min-w-0 items-center gap-2.5 text-ink">
                        <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-emerald-50 text-emerald-600" aria-hidden="true">
                            <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
                        </span>
                        <span class="truncate">{{ $partName($completedPart) }}</span>
                    </p>
                    @if ($nextPart)
                        <p class="flex min-w-0 items-center gap-2.5 text-slate-500">
                            <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-deep/10 text-deep" aria-hidden="true">
                                <svg class="h-3.5 w-3.5 rtl:rotate-180" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></svg>
                            </span>
                            <span class="truncate">{{ $partName($nextPart) }}</span>
                        </p>
                    @endif
                </div>
            </div>

            @if ($nextUrl)
                <a href="{{ $nextUrl }}" autofocus data-stage-completed-continue
                    class="mt-7 flex min-h-[52px] w-full items-center justify-center gap-2 rounded-2xl bg-deep px-6 py-3.5 text-base font-semibold text-white shadow-lg shadow-deep/20 hover:bg-deep/90 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-mauve">
                    {{ __('project.stage_done.continue') }}
                    <svg class="h-4 w-4 rtl:rotate-180" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></svg>
                </a>
            @else
                <button type="button" data-stage-completed-close autofocus
                    class="mt-7 flex min-h-[52px] w-full items-center justify-center rounded-2xl bg-deep px-6 py-3.5 text-base font-semibold text-white shadow-lg shadow-deep/20 hover:bg-deep/90">
                    {{ __('project.stage_done.view_roadmap') }}
                </button>
            @endif
            <a href="{{ auth()->user()->dashboardUrl() }}" class="mt-4 inline-flex min-h-[44px] items-center text-sm font-semibold text-slate-400 hover:text-deep">
                {{ __('project.stage_done.dashboard') }}
            </a>
        </div>
    </div>

    <script>
        (() => {
            const overlay = document.querySelector('[data-stage-completed]');
            const card = overlay?.querySelector('[role="dialog"]');

            if (! overlay || ! card) {
                return;
            }

            const close = () => {
                overlay.remove();
                document.removeEventListener('keydown', onKey);
            };
            const onKey = (event) => {
                if (event.key === 'Escape') {
                    close();
                }
            };

            overlay.querySelectorAll('[data-stage-completed-close]').forEach((button) => button.addEventListener('click', close));
            overlay.addEventListener('click', (event) => {
                if (! card.contains(event.target)) {
                    close();
                }
            });
            document.addEventListener('keydown', onKey);
        })();
    </script>
@endif
