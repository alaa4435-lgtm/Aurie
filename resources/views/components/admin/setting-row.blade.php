{{--
    One setting: its name and a short help line at the start, its control (the slot) at the end.
    Usage: <x-admin.setting-row for="ai_enabled" :label="…" :help="…" :error="$errors->first('ai_enabled')">control</x-admin.setting-row>
    The control points to the help with aria-describedby="{for}-help" (and "{for}-error").
--}}
@props(['for' => null, 'label', 'help' => null, 'error' => null])

<div {{ $attributes->merge(['class' => 'flex items-center justify-between gap-4 px-5 py-4 sm:gap-8 sm:px-6']) }}>
    <div class="min-w-0">
        @if ($for)
            <label for="{{ $for }}" class="text-sm font-medium text-[#2B1730]">{{ $label }}</label>
        @else
            <p class="text-sm font-medium text-[#2B1730]">{{ $label }}</p>
        @endif
        @if ($help)
            <p id="{{ $for }}-help" class="mt-0.5 text-[13px] leading-5 text-[#6E5B70]">{{ $help }}</p>
        @endif
        @if ($error)
            <p id="{{ $for }}-error" class="mt-1 text-[13px] font-medium leading-5 text-[#B91C1C]">{{ $error }}</p>
        @endif
    </div>
    <div class="shrink-0">{{ $slot }}</div>
</div>
