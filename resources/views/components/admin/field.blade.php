{{--
    A labelled filter or form field wrapper. The control goes in the slot and uses the "admin-control" look:
    Usage: <x-admin.field for="q" :label="__('admin.users.search')"><input id="q" name="q" class="{{ $control }}"></x-admin.field>
    actions: a slot at the end of the label's line.
--}}
@props(['for', 'label', 'error' => null, 'help' => null, 'actions' => null])

<div {{ $attributes->merge(['class' => 'flex min-w-0 flex-col gap-1.5']) }}>
    @if ($actions)
        <div class="flex min-h-[22px] flex-wrap items-center gap-x-3 gap-y-1">
            <label for="{{ $for }}" class="text-sm font-medium text-[#2B1730]">{{ $label }}</label>
            <span class="ms-auto flex items-center gap-3">{{ $actions }}</span>
        </div>
    @else
        <label for="{{ $for }}" class="text-sm font-medium text-[#2B1730]">{{ $label }}</label>
    @endif
    {{ $slot }}
    @if ($help)
        <p id="{{ $for }}-help" class="text-xs text-[#6E5B70]">{{ $help }}</p>
    @endif
    @if ($error)
        <p id="{{ $for }}-error" class="text-xs font-medium text-[#B91C1C]">{{ $error }}</p>
    @endif
</div>
