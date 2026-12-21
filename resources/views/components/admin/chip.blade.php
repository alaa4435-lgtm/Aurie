{{-- A quick filter: a link that looks like a small button. Usage: <x-admin.chip :href="…" :active="true">All</x-admin.chip> --}}
@props(['href', 'active' => false])

<a href="{{ $href }}" @if ($active) aria-current="true" @endif
   @class([
       'inline-flex h-9 items-center whitespace-nowrap rounded-lg border px-3 text-[13px] font-medium transition-colors focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#502D55]',
       'border-[#502D55] bg-[#502D55] text-white' => $active,
       'border-[#ECE4DC] bg-white text-[#6E5B70] hover:bg-[#F8F4E9] hover:text-[#502D55]' => ! $active,
   ])>{{ $slot }}</a>
