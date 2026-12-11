{{--
    A small drawing of what the learner builds in this stage: a browser with the new part filled in dark,
    and faint lines for the rest of the page. Decorative: the checklist next to it says the same in words.
    $slug is the template part (navbar, hero, …); null = Stage 0 (a first page: a heading and a paragraph).
--}}
@props(['slug' => null])

@php
    $line = 'h-2 rounded-full bg-[#F8F4E9]';
    $ivory = 'rounded-full bg-[#F8F4E9]';
    $peach = 'rounded-full bg-[#F6DBC0]';
    $block = 'rounded-lg bg-[#2A1630]';
@endphp

<div {{ $attributes->merge(['class' => 'overflow-hidden rounded-xl border border-[#ECE4DC] bg-white shadow-sm']) }} aria-hidden="true" data-result-sketch="{{ $slug ?? 'page' }}">
    <div dir="ltr" class="flex items-center gap-1.5 border-b border-[#ECE4DC] px-3 py-2.5">
        <span class="h-2 w-2 rounded-full bg-[#935073]"></span>
        <span class="h-2 w-2 rounded-full bg-[#F6DBC0]"></span>
        <span class="h-2 w-2 rounded-full bg-[#ECE4DC]"></span>
    </div>

    <div class="space-y-3 p-4">
        @switch($slug)
            @case('navbar')
            @case('header')
                <div class="{{ $block }} flex h-9 items-center justify-between gap-3 px-4">
                    <span class="h-2.5 w-14 {{ $peach }}"></span>
                    <span class="flex items-center gap-2.5">
                        <span class="h-2 w-8 {{ $ivory }}"></span>
                        <span class="h-2 w-8 {{ $ivory }}"></span>
                        @if ($slug === 'header')
                            <span class="h-4 w-12 rounded bg-[#F6DBC0]"></span>
                        @else
                            <span class="h-2 w-8 {{ $ivory }}"></span>
                        @endif
                    </span>
                </div>
                <div class="{{ $line }} w-2/3"></div>
                <div class="{{ $line }} w-5/12"></div>
                @break
            @case('hero')
                <div class="{{ $line }} w-full opacity-70"></div>
                <div class="{{ $block }} flex flex-col items-center gap-2.5 px-4 py-6">
                    <span class="h-3 w-1/2 {{ $peach }}"></span>
                    <span class="h-2 w-1/3 {{ $ivory }}"></span>
                    <span class="mt-1 h-5 w-16 rounded bg-[#F6DBC0]"></span>
                </div>
                @break
            @case('about')
                <div class="{{ $block }} flex items-center gap-3 px-4 py-4">
                    <span class="h-10 w-10 shrink-0 rounded-full bg-[#F6DBC0]"></span>
                    <span class="flex flex-1 flex-col gap-2">
                        <span class="h-2.5 w-1/3 {{ $peach }}"></span>
                        <span class="h-2 w-full {{ $ivory }}"></span>
                        <span class="flex gap-1.5"><span class="h-3 w-9 {{ $ivory }}"></span><span class="h-3 w-9 {{ $ivory }}"></span><span class="h-3 w-9 {{ $ivory }}"></span></span>
                    </span>
                </div>
                <div class="{{ $line }} w-1/2"></div>
                @break
            @case('projects')
            @case('features')
                <div class="{{ $line }} w-1/3"></div>
                <div class="grid grid-cols-3 gap-2">
                    @foreach (range(1, 3) as $i)
                        <div class="{{ $block }} flex flex-col gap-1.5 p-2.5">
                            <span class="h-2 w-2/3 {{ $peach }}"></span>
                            <span class="h-1.5 w-full {{ $ivory }}"></span>
                            <span class="h-1.5 w-4/5 {{ $ivory }}"></span>
                        </div>
                    @endforeach
                </div>
                @break
            @case('contact')
            @case('cta')
                <div class="{{ $line }} w-1/2"></div>
                <div class="{{ $block }} flex flex-col gap-2 px-4 py-4">
                    <span class="h-2.5 w-1/3 {{ $peach }}"></span>
                    <span class="h-4 w-full rounded border border-[#F8F4E9]/60"></span>
                    @if ($slug === 'contact')
                        <span class="h-4 w-full rounded border border-[#F8F4E9]/60"></span>
                    @endif
                    <span class="h-4 w-16 rounded bg-[#F6DBC0]"></span>
                </div>
                @break
            @case('footer')
                <div class="{{ $line }} w-2/3"></div>
                <div class="{{ $line }} w-5/12"></div>
                <div class="{{ $block }} flex h-9 items-center justify-center gap-3 px-4">
                    <span class="h-2 w-8 {{ $ivory }}"></span>
                    <span class="h-2 w-8 {{ $ivory }}"></span>
                    <span class="h-2 w-12 {{ $peach }}"></span>
                </div>
                @break
            @default
                {{-- Stage 0: a first page (a heading and a paragraph), drawn like the other parts --}}
                <div class="{{ $block }} flex flex-col gap-2.5 px-4 py-5">
                    <span class="h-3 w-1/2 {{ $peach }}"></span>
                    <span class="h-2 w-full {{ $ivory }}"></span>
                    <span class="h-2 w-4/5 {{ $ivory }}"></span>
                </div>
                <div class="{{ $line }} w-2/3"></div>
        @endswitch
    </div>
</div>
