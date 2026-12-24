{{--
    The site-wide top bar: same height, width and style on every page.
    Slots:
      - start: before the logo (e.g. a back button)
      - brand: right after the logo (e.g. "Active project | My Portfolio Website")
      - default: centre content (e.g. section links)
      - end:   right-hand actions (language switcher, user menu, ...)
      - after: content below the bar (e.g. a mobile menu panel)
    dark: the legal and guide pages: a solid bar in the dark page header's colours (#3D2143 to #2A1630, mirrored in RTL)
    with an ivory logo, so the top bar and the dark header below it read as one block.
--}}

@props(['start' => null, 'brand' => null, 'end' => null, 'after' => null, 'dark' => false])

<header {{ $attributes->merge(['class' => $dark
    ? 'sticky top-0 z-50 bg-[linear-gradient(90deg,#3D2143_0%,#2A1630_72%)] rtl:bg-[linear-gradient(270deg,#3D2143_0%,#2A1630_72%)]'
    : 'sticky top-0 z-50 border-b border-[#ECE4DC] bg-white/90 backdrop-blur']) }} @if ($dark) data-header-dark @endif>
    <div class="mx-auto flex h-16 max-w-7xl items-center justify-between gap-4 px-6 lg:px-10">
        <div class="flex items-center gap-4">
            {{ $start }}
            <x-ui.logo @class(['text-[#502D55]' => ! $dark, 'text-[#F8F4E9]' => $dark]) />

            @if ($brand?->isNotEmpty())
                <div class="hidden min-w-0 items-center gap-4 md:flex">
                    <span class="h-6 w-px bg-[#ECE4DC]" aria-hidden="true"></span>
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
