{{--
    The heading of an admin page: serif title, one muted line, optional actions at the end.
    Usage: <x-admin.page-header :title="__('admin.users.title')" :subtitle="__('admin.users.subtitle')" />
--}}
@props(['title', 'subtitle' => null, 'back' => null, 'backLabel' => null, 'count' => null, 'countLabel' => null])

<div {{ $attributes->merge(['class' => 'mb-8']) }}>
    @if ($back)
        <a href="{{ $back }}" class="mb-3 inline-flex min-h-[44px] items-center gap-1.5 text-sm font-semibold text-[#502D55] transition-colors hover:text-[#935073] focus-visible:rounded focus-visible:outline focus-visible:outline-2 focus-visible:outline-[#935073]">
            <svg class="h-4 w-4 rtl:rotate-180" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="15 18 9 12 15 6"/></svg>
            {{ $backLabel }}
        </a>
    @endif

    <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div class="min-w-0">
            <div class="flex items-center gap-3">
                <h1 class="min-w-0 font-serif text-3xl text-[#2B1730] sm:text-4xl">{{ $title }}</h1>
                @if ($count !== null)
                    {{-- The number of results; the filters update it (live-list.js) --}}
                    <p class="rounded-md bg-[#EFE7F1] px-2 py-1 text-sm font-semibold leading-none text-[#502D55]" aria-live="polite" data-swap="count"><span aria-hidden="true">{{ number_format($count) }}</span><span class="sr-only">{{ $countLabel }}</span></p>
                @endif
            </div>
            @if ($subtitle)
                <p class="mt-2 text-[15px] text-[#6E5B70]">{{ $subtitle }}</p>
            @endif
        </div>

        @isset($actions)
            <div class="flex shrink-0 flex-wrap gap-3">{{ $actions }}</div>
        @endisset
    </div>
</div>
