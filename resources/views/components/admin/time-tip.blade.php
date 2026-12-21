{{--
    A short time with the exact one in a small tooltip on hover. Screen readers read both.
    Usage: <x-admin.time-tip :time="$log->created_at" :tip="'IP …'">14:05</x-admin.time-tip>
--}}
@props(['time', 'tip' => null])

<span {{ $attributes->merge(['class' => 'group/tip relative z-10 inline-block hover:z-30']) }}>
    <time datetime="{{ $time->toIso8601String() }}">{{ $slot }}</time>
    <span class="sr-only">({{ $time->translatedFormat('j M Y, H:i') }})</span>
    <span class="pointer-events-none absolute bottom-full end-0 mb-1.5 hidden whitespace-nowrap rounded-lg border border-[#ECE4DC] bg-white px-3 py-1.5 text-start text-xs leading-5 text-[#6E5B70] shadow-[0_8px_24px_-8px_rgba(43,23,48,0.25)] group-hover/tip:block" aria-hidden="true" data-tip>
        <span class="block font-medium text-[#2B1730]">{{ $time->translatedFormat('j M Y, H:i:s') }}</span>
        @if ($tip)
            <span class="block">{{ $tip }}</span>
        @endif
    </span>
</span>
