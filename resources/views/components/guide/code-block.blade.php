{{-- Dark code block with a language label and a copy button. Always LTR, even on Arabic pages.
     Coloured by public/js/guide/code-colors.js (data-highlight); plain text without JS. --}}
@props(['code', 'language', 'title' => null])

<figure {{ $attributes->merge(['class' => 'overflow-hidden rounded-xl bg-[#2A1630]']) }} data-example>
    <figcaption class="flex items-center justify-between gap-4 border-b border-white/10 px-4 py-2.5">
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
    <pre dir="ltr" class="overflow-x-auto p-4 text-left text-[13px] leading-6 text-[#F3ECE4]"><code class="code-font" data-highlight="{{ $language }}">{{ $code }}</code></pre>
</figure>
