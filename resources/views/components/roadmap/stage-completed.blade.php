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
            class="relative w-full max-w-md rounded-3xl border border-[#ECE4DC] bg-white px-6 pb-7 pt-10 text-center shadow-xl sm:px-8">
            <button type="button" data-stage-completed-close class="absolute end-4 top-4 flex h-10 w-10 items-center justify-center rounded-lg text-[#6E5B70] transition-colors hover:bg-[#F8F4E9] hover:text-[#502D55] focus-visible:outline focus-visible:outline-2 focus-visible:outline-[#935073]">
                <span class="sr-only">{{ __('project.stage_done.close') }}</span>
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M18 6 6 18M6 6l12 12"/></svg>
            </button>

            {{-- The same star medal as a finished guide lesson; confetti only without reduced motion --}}
            <div class="relative mx-auto h-20 w-20" data-stage-completed-medal>
                <span class="stage-done-medal flex h-20 w-20 items-center justify-center rounded-full bg-[#F6DBC0] text-[#502D55]" aria-hidden="true">
                    <svg class="h-10 w-10" viewBox="0 0 24 24" fill="currentColor"><polygon points="12 2 15 8.5 22 9.3 17 14 18.2 21 12 17.8 5.8 21 7 14 2 9.3 9 8.5 12 2"/></svg>
                </span>
            </div>

            <h2 id="stage-completed-title" class="mt-6 font-serif text-3xl text-ink">
                {{ __('project.stage_done.title', ['number' => $completedPart['number']]) }}
            </h2>
            <p id="stage-completed-text" class="mx-auto mt-3 max-w-[34ch] text-[15px] leading-7 text-[#6E5B70]">
                @if ($nextPart)
                    {{ __('project.stage_done.text', ['name' => $learnerName, 'stage' => $partName($completedPart), 'next' => $partName($nextPart)]) }}
                @else
                    {{ __('project.stage_done.text_last', ['name' => $learnerName, 'stage' => $partName($completedPart), 'template' => $templateName]) }}
                @endif
            </p>

            <div class="mt-7 rounded-2xl bg-[#F8F4E9] p-5 text-start">
                <div class="flex items-center justify-between gap-4">
                    <p class="text-xs font-semibold text-[#6E5B70]">{{ __('project.stage_done.progress') }}</p>
                    <p class="text-xs font-semibold text-deep" data-stage-completed-percent>{{ __('project.stage_done.percent', ['percent' => $percent]) }}</p>
                </div>
                <div class="mt-3 h-1.5 overflow-hidden rounded-full bg-[#ECE4DC]" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $percent }}" aria-label="{{ __('project.stage_done.progress') }}">
                    <div class="h-full rounded-full bg-deep" style="width: {{ $percent }}%"></div>
                </div>
                <div class="mt-4 grid grid-cols-2 gap-3 text-sm">
                    <p class="flex min-w-0 items-center gap-2.5 text-ink">
                        <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-[#E7F4EC] text-[#1F7A4D]" aria-hidden="true">
                            <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
                        </span>
                        <span class="truncate">{{ $partName($completedPart) }}</span>
                    </p>
                    @if ($nextPart)
                        <p class="flex min-w-0 items-center gap-2.5 text-[#6E5B70]">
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
                    class="mt-7 flex min-h-[52px] w-full items-center justify-center rounded-lg bg-[#502D55] px-6 py-3.5 text-base font-semibold text-white transition-colors hover:bg-[#3D2143] focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#935073]">
                    {{ __('project.stage_done.continue') }}
                </a>
            @else
                <button type="button" data-stage-completed-close autofocus
                    class="mt-7 flex min-h-[52px] w-full items-center justify-center rounded-lg bg-[#502D55] px-6 py-3.5 text-base font-semibold text-white transition-colors hover:bg-[#3D2143] focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#935073]">
                    {{ __('project.stage_done.view_roadmap') }}
                </button>
            @endif
            <a href="{{ auth()->user()->dashboardUrl() }}" class="mt-4 inline-flex min-h-[44px] items-center text-sm font-semibold text-[#502D55] transition-colors hover:text-[#935073] focus-visible:outline focus-visible:outline-2 focus-visible:outline-[#935073]">
                {{ __('project.stage_done.dashboard') }}
            </a>
        </div>
    </div>

    <style>
        @media (prefers-reduced-motion: no-preference) {
            .stage-done-medal { animation: stage-done-pop .6s cubic-bezier(.3, 1.6, .5, 1) both; }
            @keyframes stage-done-pop { from { transform: scale(.3) rotate(-20deg); opacity: 0; } to { transform: none; opacity: 1; } }
            .stage-done-confetti { position: absolute; top: 50%; left: 50%; width: 9px; height: 14px; border-radius: 2px; pointer-events: none;
                animation: stage-done-fly 1.2s cubic-bezier(.15, .6, .35, 1) forwards; }
            @keyframes stage-done-fly {
                from { transform: translate(-50%, -50%) rotate(0); opacity: 1; }
                to { transform: translate(calc(-50% + var(--x)), calc(-50% + var(--y))) rotate(var(--r)); opacity: 0; }
            }
        }
    </style>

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

            // A burst of brand-coloured confetti around the star (none with reduced motion)
            const medal = overlay.querySelector('[data-stage-completed-medal]');

            if (medal && ! window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
                const colours = ['#502D55', '#935073', '#F6DBC0', '#E7B9A0'];

                for (let i = 0; i < 36; i++) {
                    const piece = document.createElement('span');
                    const angle = (Math.PI * 2 * i) / 36 + Math.random() * 0.3;
                    const distance = 100 + Math.random() * 110;
                    piece.className = 'stage-done-confetti';
                    piece.setAttribute('aria-hidden', 'true');
                    piece.style.background = colours[i % colours.length];
                    piece.style.setProperty('--x', `${Math.cos(angle) * distance}px`);
                    piece.style.setProperty('--y', `${Math.sin(angle) * distance - 30}px`);
                    piece.style.setProperty('--r', `${Math.round(Math.random() * 540 - 270)}deg`);
                    medal.append(piece);
                    setTimeout(() => piece.remove(), 1300);
                }
            }
        })();
    </script>
@endif
