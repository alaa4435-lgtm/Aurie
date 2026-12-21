{{-- A textarea in the admin look. The value goes in the slot. --}}
@props(['invalid' => false])

<textarea {{ $attributes->merge(['rows' => 4, 'class' => 'w-full  rounded-lg border border-[#ECE4DC] bg-white px-3 text-sm text-[#2B1730] placeholder:text-[#6E5B70]/70 focus:border-[#935073] focus:outline-none focus:ring-2 focus:ring-[#935073]/30 py-2.5 leading-6'.($invalid ? ' !border-[#B91C1C]' : '')]) }} @if ($invalid) aria-invalid="true" @endif>{{ $slot }}</textarea>
