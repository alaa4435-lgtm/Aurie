{{--
    The Ready-to-build buttons: back to the roadmap, then the one primary action (the workspace).
    In the slide player they sit in the bottom bar; on guides without lessons, under the checklist.
--}}
@unless (($gateInPlayer ?? false) || $previewBackUrl)
    {{-- The bottom bar has Back already: "Back to roadmap" only sits under the checklist --}}
    <a href="{{ route('projects.show', $project) }}" class="inline-flex min-h-[44px] items-center text-base font-semibold text-[#502D55] transition-colors hover:text-[#935073] focus-visible:outline focus-visible:outline-2 focus-visible:outline-[#935073]">
        {{ __('stages.guide_page.back_to_roadmap') }}
    </a>
@endunless

@php
    // Bottom bar of the slide player: a soft mauve "Start building"; under the checklist: the solid plum button
    $workspaceLabel = ($gateInPlayer ?? false) ? __('stages.focus.start_building') : __('stages.continue_to_workspace');
    $workspaceClasses = 'inline-flex min-h-[52px] items-center justify-center rounded-lg px-7 text-base font-semibold transition-colors focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#935073] sm:min-w-[12rem] '
        .(($gateInPlayer ?? false)
            ? 'bg-[#935073]/20 text-[#502D55] hover:bg-[#935073]/30'
            : 'bg-[#502D55] text-white hover:bg-[#3D2143]');
@endphp

@if ($previewBackUrl)
    {{-- The admin's preview: nothing to complete, the way out is the editor --}}
    <a href="{{ $previewBackUrl }}" class="{{ $workspaceClasses }}">{{ __('admin.content.lessons.back_to_editor') }}</a>
@elseif (! $workspaceUrl)
    {{-- No workspace yet: nothing is completed and nothing redirects --}}
    <span class="inline-flex min-h-[52px] cursor-not-allowed items-center justify-center rounded-lg bg-[#ECE4DC] px-7 text-base font-semibold text-[#6E5B70]" aria-disabled="true" data-workspace-soon>
        {{ $workspaceLabel }}
    </span>
@elseif ($progress->isInProgress())
    <form method="POST" action="{{ route('stage-progress.complete', $progress) }}" data-gate-form>
        @csrf
        <button type="submit" data-gate-submit class="{{ $workspaceClasses }}">
            {{ $workspaceLabel }}
        </button>
    </form>
@else
    <a href="{{ $workspaceUrl }}" class="{{ $workspaceClasses }}">
        {{ $workspaceLabel }}
    </a>
@endif
