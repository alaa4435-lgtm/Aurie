{{-- Dark code block with a language label and a copy button. Always LTR, even on Arabic pages.
     Coloured by public/js/guide/code-colors.js (data-highlight); plain text without JS.
     Its header is the same h-10 strip as a result window's (x-guide.browser), so code and result line up side by side.
     $highlight: runs of [first line, count] drawn as a peach band with a bar at the start (lines are --code-line tall, padding 16px). --}}
@props(['code', 'language', 'title' => null, 'highlight' => []])

@php
    // Positions follow --code-line (24px; 20px on short laptop screens, see stage-guide/show) so the bands stay on their lines
    $top = fn (array $run): string => 'calc(16px + '.($run[0] - 1).' * var(--code-line, 24px))';
    $tall = fn (array $run): string => 'calc('.$run[1].' * var(--code-line, 24px))';
    $bands = collect($highlight)->flatMap(fn (array $run): array => [
        'linear-gradient(#F6DBC0,#F6DBC0) 0 '.$top($run).' / 4px '.$tall($run).' no-repeat',
        'linear-gradient(rgba(246,219,192,.18),rgba(246,219,192,.18)) 0 '.$top($run).' / 100% '.$tall($run).' no-repeat',
    ])->implode(', ');
@endphp

<figure {{ $attributes->merge(['class' => 'flex flex-col overflow-hidden rounded-xl bg-[#2A1630]']) }} data-example>
    <figcaption class="flex h-10 shrink-0 items-center justify-between gap-4 border-b border-white/10 ps-4 pe-1.5">
        <span class="text-sm font-medium text-[#F8F4E9]">
            @if ($title)
                {{ $title }}
                <span class="ms-2 text-xs font-normal text-[#F6DBC0]/70">{{ $language }}</span>
            @else
                <span class="text-xs font-normal text-[#F6DBC0]/70">{{ $language }}</span>
            @endif
        </span>
        <button type="button" data-copy
            data-label="{{ __('stages.copy') }}"
            data-copied="{{ __('stages.copied') }}"
            class="min-h-[32px] rounded-md px-2.5 text-xs font-medium text-[#F6DBC0] hover:bg-white/10 focus-visible:outline focus-visible:outline-2 focus-visible:outline-[#F6DBC0]">
            <span aria-live="polite">{{ __('stages.copy') }}</span>
        </button>
    </figcaption>
    <pre dir="ltr" class="min-h-0 flex-1 overflow-auto p-4 text-left text-[13px] leading-6 text-[#F3ECE4]" @if ($bands !== '') style="background: {{ $bands }}; background-attachment: local;" data-code-highlight @endif><code class="code-font" data-highlight="{{ $language }}">{{ $code }}</code></pre>
</figure>
