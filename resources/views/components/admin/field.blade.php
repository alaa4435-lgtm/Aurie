{{--
    A labelled filter or form field wrapper. The control goes in the slot and uses the "admin-control" look:
    Usage: <x-admin.field for="q" :label="__('admin.users.search')"><input id="q" name="q" class="{{ $control }}"></x-admin.field>
--}}
@props(['for', 'label', 'error' => null, 'help' => null])

<div {{ $attributes->merge(['class' => 'flex min-w-0 flex-col gap-1.5']) }}>
    <label for="{{ $for }}" class="text-sm font-medium text-[#2B1730]">{{ $label }}</label>
    {{ $slot }}
    @if ($help)
        <p id="{{ $for }}-help" class="text-xs text-[#6E5B70]">{{ $help }}</p>
    @endif
    @if ($error)
        <p id="{{ $for }}-error" class="text-xs font-medium text-[#B91C1C]">{{ $error }}</p>
    @endif
</div>
