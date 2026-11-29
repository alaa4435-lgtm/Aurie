{{--
    A small wireframe of the learner's finished website. Every stage is one block, top to bottom.
    Done stages are filled, the current stage is highlighted and named, later stages are faint outlines
    with no labels — so the page only talks about the current stage.
    Stage 0 has no template part yet: it shows a single first page (a heading and a paragraph).
--}}
@props(['parts', 'current' => null])

@php
    $isIntro = $current['is_intro'] ?? true;
    $templateParts = $parts->where('is_intro', false)->values();
    $currentSlug = $current['slug'] ?? null;
    $titleKey = 'catalog.stages.' . $currentSlug;
    $currentTitle = ! $isIntro && $currentSlug && Lang::has($titleKey) ? __($titleKey) : null;

    $bar = 'rounded-full bg-current';
@endphp

<figure {{ $attributes->merge(['class' => 'w-full max-w-sm']) }} data-blueprint>
    <div class="overflow-hidden rounded-2xl bg-[#F8F4E9] shadow-2xl shadow-black/30 ring-1 ring-white/10">
        {{-- Browser chrome --}}
        <div class="flex items-center gap-1.5 border-b border-[#ECE4DC] bg-white px-3 py-2" aria-hidden="true">
            <span class="h-2 w-2 rounded-full bg-[#935073]/60"></span>
            <span class="h-2 w-2 rounded-full bg-[#F6DBC0]"></span>
            <span class="h-2 w-2 rounded-full bg-[#ECE4DC]"></span>
            <span dir="ltr" class="ms-2 flex-1 truncate rounded-md bg-[#F8F4E9] px-2 py-0.5 text-left font-mono text-[10px] text-[#6E5B70]">index.html</span>
        </div>

        <div class="space-y-1.5 p-3" aria-hidden="true">
            @if ($isIntro)
                {{-- Stage 0: one simple page --}}
                <div class="rounded-lg bg-white p-4 text-[#935073] ring-2 ring-[#935073]" data-block="intro-web-dev" data-state="current">
                    <div class="h-3 w-3/5 {{ $bar }}"></div>
                    <div class="mt-3 h-1.5 w-11/12 {{ $bar }} opacity-40"></div>
                    <div class="mt-1.5 h-1.5 w-4/5 {{ $bar }} opacity-40"></div>
                    <div class="mt-4 h-5 w-20 rounded-md bg-[#502D55]"></div>
                </div>
                @foreach (range(1, 3) as $i)
                    <div class="h-6 rounded-md border border-dashed border-[#6E5B70]/25"></div>
                @endforeach
            @else
                @foreach ($templateParts as $block)
                    @php
                        $state = $block['slug'] === $currentSlug ? 'current' : ($block['status'] === 'completed' ? 'done' : 'todo');
                        $shell = match ($state) {
                            'current' => 'bg-white text-[#935073] ring-2 ring-[#935073]',
                            'done' => 'bg-[#502D55]/10 text-[#502D55]/70',
                            default => 'border border-dashed border-[#6E5B70]/25 text-[#6E5B70]/20',
                        };
                    @endphp

                    <div class="rounded-md px-2.5 {{ $shell }}" data-block="{{ $block['slug'] }}" data-state="{{ $state }}">
                        @switch($block['slug'])
                            @case('navbar')
                            @case('header')
                                <div class="flex h-7 items-center justify-between">
                                    <div class="h-2 w-8 {{ $bar }}"></div>
                                    <div class="flex gap-1.5"><div class="h-1.5 w-5 {{ $bar }}"></div><div class="h-1.5 w-5 {{ $bar }}"></div><div class="h-1.5 w-5 {{ $bar }}"></div></div>
                                </div>
                                @break
                            @case('hero')
                                <div class="py-3">
                                    <div class="h-2.5 w-3/5 {{ $bar }}"></div>
                                    <div class="mt-2 h-1.5 w-2/5 {{ $bar }} opacity-60"></div>
                                    <div class="mt-2.5 h-3.5 w-14 rounded bg-current opacity-80"></div>
                                </div>
                                @break
                            @case('about')
                                <div class="flex items-center gap-2.5 py-2.5">
                                    <div class="h-7 w-7 shrink-0 rounded-full bg-current opacity-60"></div>
                                    <div class="flex-1 space-y-1.5"><div class="h-1.5 w-full {{ $bar }}"></div><div class="h-1.5 w-3/4 {{ $bar }} opacity-60"></div></div>
                                </div>
                                @break
                            @case('projects')
                            @case('features')
                                <div class="grid grid-cols-3 gap-1.5 py-2.5">
                                    @foreach (range(1, 3) as $i)
                                        <div class="h-8 rounded bg-current opacity-30"></div>
                                    @endforeach
                                </div>
                                @break
                            @case('contact')
                                <div class="space-y-1.5 py-2.5">
                                    <div class="h-2.5 w-full rounded border border-current opacity-60"></div>
                                    <div class="h-2.5 w-full rounded border border-current opacity-60"></div>
                                    <div class="h-3 w-10 rounded bg-current opacity-80"></div>
                                </div>
                                @break
                            @case('cta')
                                <div class="flex flex-col items-center gap-1.5 py-3">
                                    <div class="h-2 w-1/2 {{ $bar }}"></div>
                                    <div class="h-3.5 w-16 rounded bg-current opacity-80"></div>
                                </div>
                                @break
                            @default
                                <div class="flex h-6 items-center justify-center gap-2">
                                    <div class="h-1.5 w-6 {{ $bar }}"></div><div class="h-1.5 w-6 {{ $bar }}"></div><div class="h-1.5 w-10 {{ $bar }} opacity-60"></div>
                                </div>
                        @endswitch
                    </div>
                @endforeach
            @endif
        </div>
    </div>

    <figcaption class="mt-3 flex items-center gap-2 text-xs text-[#F8F4E9]/70">
        <span class="h-2.5 w-2.5 rounded-sm ring-2 ring-[#F6DBC0]" aria-hidden="true"></span>
        {{ __('stages.guide_page.this_stage') }}:
        <span class="font-semibold text-[#F6DBC0]">{{ $currentTitle ?? __('stages.guide_page.stage_zero_site') }}</span>
    </figcaption>
</figure>
