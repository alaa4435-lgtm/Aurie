{{--
    Workspace gate: every challenge tried → continue to the workspace.
    Fail closed: a build step without a workspace (stage_builds row) shows "coming soon" and posts nothing.
--}}
<section id="workspace" class="scroll-mt-24" aria-labelledby="workspace-heading"
    data-gate data-missing="{{ count($missingTries) }}"
    data-missing-template="{{ __('stages.guide_page.gate_missing', ['number' => '__NUMBER__']) }}">
    <div class="text-center">
        <span class="mx-auto flex h-24 w-24 items-center justify-center rounded-full bg-[#502D55] text-[#F6DBC0]" aria-hidden="true">
            <svg class="h-11 w-11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m15 12-8.4 8.4a2.1 2.1 0 1 1-3-3L12 9"/><path d="M17.6 15 22 10.6"/><path d="m20.9 11.7-1.3-1.3c-.6-.6-.9-1.4-.9-2.3V6.9l-2.5-2.5A6 6 0 0 0 12.2 3H9l.9.8A6.6 6.6 0 0 1 12 8.7v1.4l2 2h1.2c.8 0 1.6.3 2.1.9l1.3 1.3"/></svg>
        </span>
        <h2 id="workspace-heading" tabindex="-1" data-slide-heading class="mt-6 font-serif text-[2.25rem] leading-tight text-[#2B1730] focus:outline-none">{{ __('stages.guide_page.gate_title') }}</h2>
        <p class="mx-auto mt-3 max-w-[48ch] text-lg leading-8 text-[#6E5B70]">
            {{ $requiredCount > 0 ? __('stages.guide_page.gate_text') : __('stages.guide_page.gate_open') }}
        </p>

        @if ($requiredCount > 0)
            <div class="mx-auto mt-6 max-w-xs">
                <div class="h-3 overflow-hidden rounded-full bg-[#ECE4DC]" role="progressbar"
                    aria-valuemin="0" aria-valuemax="{{ $requiredCount }}" aria-valuenow="{{ $doneCount }}"
                    aria-labelledby="gate-progress-label">
                    <div class="h-full rounded-full bg-[#935073] transition-[width] duration-500" style="width: {{ $gatePercent }}%" data-gate-bar></div>
                </div>
                <p id="gate-progress-label" class="mt-2 text-sm font-medium text-[#502D55]" data-gate-progress-text
                    data-template="{{ __('stages.guide_page.gate_progress', ['done' => '__DONE__', 'total' => $requiredCount]) }}">{{ __('stages.guide_page.gate_progress', ['done' => $doneCount, 'total' => $requiredCount]) }}</p>
            </div>
        @endif

        <div class="mt-8">
            @if ($progress->isInProgress() && ! $workspaceUrl)
                {{-- No workspace yet: nothing is completed and nothing redirects --}}
                <span class="inline-flex min-h-[52px] cursor-not-allowed items-center rounded-lg bg-[#ECE4DC] px-8 text-base font-semibold text-[#6E5B70]" aria-disabled="true" data-workspace-soon>
                    {{ __('stages.continue_to_workspace') }}
                </span>
                <p class="mt-3 text-sm text-[#6E5B70]">{{ __('stages.guide_page.workspace_soon') }}</p>
            @elseif ($progress->isInProgress())
                <form method="POST" action="{{ route('stage-progress.complete', $progress) }}" data-gate-form>
                    @csrf
                    <button type="submit" data-gate-submit
                        class="inline-flex min-h-[52px] items-center gap-2 rounded-lg bg-[#502D55] px-8 text-base font-semibold text-white hover:bg-[#3D2143] focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#935073]">
                        {{ __('stages.continue_to_workspace') }}
                    </button>
                    <p class="mx-auto mt-3 hidden max-w-[48ch] text-sm font-medium text-[#B91C1C]" role="alert" data-gate-message></p>
                </form>
            @else
                <p role="status" class="inline-flex items-center gap-3 text-sm font-medium text-[#2B1730]">
                    <span class="flex h-7 w-7 items-center justify-center rounded-full bg-emerald-600 text-white" aria-hidden="true">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
                    </span>
                    {{ __('stages.guide_page.unlocked') }}
                </p>
                <div class="mt-5 flex flex-wrap items-center justify-center gap-4">
                    @if ($workspaceUrl)
                        <a href="{{ $workspaceUrl }}" class="inline-flex min-h-[52px] items-center rounded-lg bg-[#502D55] px-8 text-base font-semibold text-white hover:bg-[#3D2143]">
                            {{ __('stages.continue_to_workspace') }}
                        </a>
                    @else
                        <span class="inline-flex min-h-[52px] cursor-not-allowed items-center rounded-lg bg-[#ECE4DC] px-8 text-base font-semibold text-[#6E5B70]" data-workspace-soon>
                            {{ __('stages.continue_to_workspace') }}
                        </span>
                    @endif
                    <a href="{{ route('projects.show', $project) }}" class="text-sm font-semibold text-[#502D55] transition-colors hover:text-[#935073]">
                        {{ __('stages.guide_page.back_to_roadmap') }}
                    </a>
                </div>
                @unless ($workspaceUrl)
                    <p class="mt-3 text-sm text-[#6E5B70]">{{ __('stages.guide_page.workspace_soon') }}</p>
                @endunless
            @endif
        </div>
    </div>

    @if ($guide && $guide->localized('requirements'))
        {{-- The build brief for this stage --}}
        <div class="mx-auto mt-12 max-w-2xl rounded-2xl bg-[#F8F4E9] p-6">
            <h3 class="font-semibold text-[#502D55]">{{ __('stages.guide_page.build_next') }}</h3>
            <ul class="mt-4 space-y-3 leading-7 text-[#2B1730]">
                @foreach ($guide->localized('requirements') as $requirement)
                    <li class="flex gap-3">
                        <svg class="mt-1.5 h-4 w-4 shrink-0 text-[#935073]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="20 6 9 17 4 12"/></svg>
                        <span>{{ \App\Support\GuideText::format($requirement) }}</span>
                    </li>
                @endforeach
            </ul>
        </div>
    @endif
</section>
