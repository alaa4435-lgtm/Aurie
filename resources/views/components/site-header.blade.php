{{--
    The site-wide top bar: same height, width and style on every page.
    Slots:
      - start: before the logo (e.g. a back button)
      - brand: right after the logo (e.g. "Active project | My Portfolio Website")
      - default: centre content (e.g. section links)
      - end:   right-hand actions (language switcher, user menu, ...)
      - after: content below the bar (e.g. a mobile menu panel)
--}}

@props(['start' => null, 'brand' => null, 'end' => null, 'after' => null])

<header {{ $attributes->merge(['class' => 'sticky top-0 z-50 border-b border-slate-100 bg-white/90 backdrop-blur']) }}>
    <div class="mx-auto flex h-16 max-w-7xl items-center justify-between gap-4 px-6 lg:px-10">
        <div class="flex items-center gap-4">
            {{ $start }}
            <x-application-logo class="text-[#502D55]" />

            @if ($brand?->isNotEmpty())
                <div class="hidden min-w-0 items-center gap-4 md:flex">
                    <span class="h-6 w-px bg-slate-200" aria-hidden="true"></span>
                    {{ $brand }}
                </div>
            @endif
        </div>

        {{ $slot }}

        <div class="flex items-center gap-3 md:gap-5">
            {{ $end }}
        </div>
    </div>

    {{ $after }}
</header>
