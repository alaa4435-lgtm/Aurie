{{-- Title + optional description at the top of every auth screen (same size and spacing everywhere). --}}
@props(['title', 'description' => null])

<div {{ $attributes }}>
    <h1 class="font-serif text-[2rem] leading-tight text-[#2B1730]">{{ $title }}</h1>
    @if ($description)
        <p class="mt-2 text-[15px] leading-7 text-[#6E5B70]">{{ $description }}</p>
    @endif
</div>
