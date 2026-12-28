{{--
    The round "?" in the top bar (learner pages and welcome page). public/js/help-sheet.js opens the help sheet on click;
    it stays a real link to the User Guide for a new tab, no JavaScript or a failed request.
    For an admin it is a plain link to the Admin Guide: the sheet is about the learner's pages.
    from: where the guide's breadcrumb leads back to (see App\Support\LegalOrigin).
--}}
@props(['from' => null])

@php
    $class = 'inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-full border border-[#ECE4DC] bg-white text-sm font-semibold text-[#502D55] transition-colors hover:border-[#935073] hover:text-[#935073] focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#935073] aria-busy:cursor-progress';
@endphp

@if (auth()->user()?->isAdmin())
    <a href="{{ route('admin.guide') }}" aria-label="{{ __('guide.help_link') }}" title="{{ __('guide.help_link') }}" class="{{ $class }}" data-admin-help>?</a>
@else
    <a href="{{ route('guide', array_filter(['from' => $from])) }}" aria-label="{{ __('guide.help_link') }}" title="{{ __('guide.help_link') }}" aria-haspopup="dialog" data-help-link data-help-sheet-url="{{ route('help-sheet', absolute: false) }}"
        class="{{ $class }}">?</a>

    @once
        <script src="{{ asset('js/help-sheet.js') }}?v={{ filemtime(public_path('js/help-sheet.js')) }}" defer></script>
    @endonce
@endif
