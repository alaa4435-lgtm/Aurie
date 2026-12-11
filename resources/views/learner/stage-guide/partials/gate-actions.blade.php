{{--
    The Ready-to-build buttons: back to the roadmap, then the one primary action (the workspace).
    In the slide player they sit in the bottom bar; on guides without lessons, under the checklist.
--}}
<a href="{{ route('projects.show', $project) }}" @class([
    'min-h-[44px] items-center text-base font-semibold text-[#502D55] transition-colors hover:text-[#935073] focus-visible:outline focus-visible:outline-2 focus-visible:outline-[#935073]',
    'hidden sm:inline-flex' => $gateInPlayer ?? false,
    'inline-flex' => ! ($gateInPlayer ?? false),
])>
    {{ __('stages.guide_page.back_to_roadmap') }}
</a>

@if (! $workspaceUrl)
    {{-- No workspace yet: nothing is completed and nothing redirects --}}
    <span class="inline-flex min-h-[52px] cursor-not-allowed items-center justify-center rounded-lg bg-[#ECE4DC] px-7 text-base font-semibold text-[#6E5B70]" aria-disabled="true" data-workspace-soon>
        {{ __('stages.continue_to_workspace') }}
    </span>
@elseif ($progress->isInProgress())
    <form method="POST" action="{{ route('stage-progress.complete', $progress) }}" data-gate-form>
        @csrf
        <button type="submit" data-gate-submit
            class="inline-flex min-h-[52px] items-center justify-center rounded-lg bg-[#502D55] px-7 text-base font-semibold text-white transition-colors hover:bg-[#3D2143] focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#935073] sm:min-w-[12rem]">
            {{ __('stages.continue_to_workspace') }}
        </button>
    </form>
@else
    <a href="{{ $workspaceUrl }}" class="inline-flex min-h-[52px] items-center justify-center rounded-lg bg-[#502D55] px-7 text-base font-semibold text-white transition-colors hover:bg-[#3D2143] focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#935073] sm:min-w-[12rem]">
        {{ __('stages.continue_to_workspace') }}
    </a>
@endif
