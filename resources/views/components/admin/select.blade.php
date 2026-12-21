{{-- A select in the admin look. Options go in the slot. --}}
@props(['invalid' => false])

<select {{ $attributes->merge(['class' => 'w-full min-h-[44px] rounded-lg border border-[#ECE4DC] bg-white px-3 text-sm text-[#2B1730] placeholder:text-[#6E5B70]/70 focus:border-[#935073] focus:outline-none focus:ring-2 focus:ring-[#935073]/30 pe-8'.($invalid ? ' !border-[#B91C1C]' : '')]) }} @if ($invalid) aria-invalid="true" @endif>
    {{ $slot }}
</select>
