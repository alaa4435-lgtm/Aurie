{{--
    "Stage complete" dialog with the stage's certificate (skill: aurie-certificate-design). Shown once, right after a
    build step is completed (StageProgressController::complete flashes `stage-completed` = the build's
    stage_progress id): on the roadmap for a middle stage, on "Your website is ready" after the last stage.
    Check circle, title, one line, the certificate preview, then the buttons. "Next stage" is the primary;
    without a next stage (the last one) it is hidden and "All stages" becomes the primary.
    Plain JS (the learner layout has no Alpine): focus trap, Esc, ×, a click outside the card.
--}}
@props(['project', 'completedProgressId', 'nextUrl' => null])

@php
    $completed = \App\Models\StageProgress::query()
        ->whereKey((int) $completedProgressId)
        ->where('project_id', $project->id)
        ->with('stage')
        ->first();
    $certificate = $completed
        ? \App\Models\Certificate::query()
            ->where('user_id', $project->user_id)
            ->where('stage_id', $completed->stage_id)
            ->with(['user', 'stage.template', 'project'])
            ->first()
        : null;
@endphp

@if ($completed && $certificate)
    @php
        $focus = 'focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#935073]';
        $primary = 'inline-flex min-h-[44px] items-center justify-center rounded-lg bg-[#502D55] px-5 text-[15px] font-semibold text-white transition-colors hover:bg-[#3D2143] '.$focus;
        $secondary = 'inline-flex min-h-[44px] items-center justify-center rounded-lg border border-[#ECE4DC] bg-white px-4 text-[15px] font-semibold text-[#502D55] transition-colors hover:border-[#935073] hover:bg-[#F8F4E9] '.$focus;
        $allStagesUrl = route('projects.show', $project);
        $printUrl = route('certificates.show', ['certificate' => $certificate, 'print' => 1]);
    @endphp

    <div
        class="fixed inset-0 z-50 flex items-center justify-center overflow-y-auto bg-[#2B1730]/40 p-4"
        data-stage-completed>
        <div role="dialog" aria-modal="true" aria-labelledby="stage-completed-title" aria-describedby="stage-completed-text"
            class="relative my-auto flex w-full max-w-[440px] flex-col items-center gap-3 rounded-2xl border border-[#ECE4DC] bg-white p-5 text-center shadow-xl sm:p-6">
            <button type="button" data-stage-completed-close class="absolute end-2.5 top-2.5 flex h-8 w-8 items-center justify-center rounded-lg text-[#6E5B70] transition-colors hover:bg-[#F8F4E9] hover:text-[#502D55] focus-visible:outline focus-visible:outline-2 focus-visible:outline-[#935073]">
                <span class="sr-only">{{ __('certificate.close') }}</span>
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M18 6 6 18M6 6l12 12"/></svg>
            </button>

            {{-- Check circle: peach with a plum check (no green); confetti only without reduced motion --}}
            <div class="relative h-12 w-12" data-stage-completed-medal>
                <span class="stage-done-medal flex h-12 w-12 items-center justify-center rounded-full bg-[#F6DBC0] text-[#502D55]" aria-hidden="true">
                    <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
                </span>
            </div>

            <div>
                <h2 id="stage-completed-title" class="font-serif text-2xl leading-tight text-[#2B1730]">{{ __('certificate.dialog_title') }}</h2>
                <p id="stage-completed-text" class="mt-1 text-balance text-[15px] leading-6 text-[#6E5B70]">
                    {{ __('certificate.dialog_text', ['stage' => $certificate->stageTitle()]) }}
                </p>
            </div>

            <x-certificate.card :certificate="$certificate" class="mt-1" />

            {{-- Phones: the primary on top. From sm: "Print" at the start, the stage buttons at the end --}}
            <div class="mt-2 flex w-full flex-col-reverse gap-2 sm:flex-row sm:items-center">
                <a href="{{ $printUrl }}" class="{{ $secondary }} sm:me-auto" data-stage-completed-print>{{ __('certificate.print') }}</a>
                @if ($nextUrl)
                    <a href="{{ $allStagesUrl }}" class="{{ $secondary }}" data-stage-completed-all>{{ __('certificate.all_stages') }}</a>
                    <a href="{{ $nextUrl }}" class="{{ $primary }}" data-stage-completed-primary data-stage-completed-next>{{ __('certificate.next_stage') }}</a>
                @else
                    <a href="{{ $allStagesUrl }}" class="{{ $primary }}" data-stage-completed-primary data-stage-completed-all>{{ __('certificate.all_stages') }}</a>
                @endif
            </div>
        </div>
    </div>

    <style>
        @media (prefers-reduced-motion: no-preference) {
            .stage-done-medal { animation: stage-done-pop .45s ease-out both; }
            @keyframes stage-done-pop { from { transform: scale(.6); opacity: 0; } to { transform: none; opacity: 1; } }
            .stage-done-confetti { position: absolute; top: 50%; left: 50%; width: 8px; height: 12px; border-radius: 2px; pointer-events: none;
                animation: stage-done-fly 1.1s cubic-bezier(.15, .6, .35, 1) forwards; }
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

            const opener = document.activeElement;
            const focusables = () => [...card.querySelectorAll('a[href], button:not([disabled])')];

            const close = () => {
                overlay.remove();
                document.removeEventListener('keydown', onKey);
                opener?.focus?.();
            };
            const onKey = (event) => {
                if (event.key === 'Escape') {
                    close();

                    return;
                }

                // Focus trap: Tab and Shift+Tab stay inside the dialog
                if (event.key === 'Tab') {
                    const items = focusables();
                    const first = items[0];
                    const last = items[items.length - 1];

                    if (event.shiftKey && (document.activeElement === first || ! card.contains(document.activeElement))) {
                        event.preventDefault();
                        last.focus();
                    } else if (! event.shiftKey && (document.activeElement === last || ! card.contains(document.activeElement))) {
                        event.preventDefault();
                        first.focus();
                    }
                }
            };

            overlay.querySelectorAll('[data-stage-completed-close]').forEach((button) => button.addEventListener('click', close));
            overlay.addEventListener('click', (event) => {
                if (! card.contains(event.target)) {
                    close();
                }
            });
            document.addEventListener('keydown', onKey);

            // First focus: "Next stage", or "All stages" on the last stage
            card.querySelector('[data-stage-completed-primary]')?.focus();

            // A short burst of brand-coloured confetti around the check (none with reduced motion)
            const medal = overlay.querySelector('[data-stage-completed-medal]');

            if (medal && ! window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
                const colours = ['#502D55', '#935073', '#F6DBC0', '#6E5B70'];

                for (let i = 0; i < 24; i++) {
                    const piece = document.createElement('span');
                    const angle = (Math.PI * 2 * i) / 24 + Math.random() * 0.3;
                    const distance = 50 + Math.random() * 60;
                    piece.className = 'stage-done-confetti';
                    piece.setAttribute('aria-hidden', 'true');
                    piece.style.background = colours[i % colours.length];
                    piece.style.setProperty('--x', `${Math.cos(angle) * distance}px`);
                    piece.style.setProperty('--y', `${Math.sin(angle) * distance - 20}px`);
                    piece.style.setProperty('--r', `${Math.round(Math.random() * 540 - 270)}deg`);
                    medal.append(piece);
                    setTimeout(() => piece.remove(), 1200);
                }
            }
        })();
    </script>
@endif
