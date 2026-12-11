{{--
    A live result framed like a small browser window. Extra attributes (sandbox, data-*) go on the iframe.
    Pass sandbox explicitly; it is never allowed to include allow-same-origin.
    With lazy, the document goes in data-srcdoc and the guide slides load it when the slide is first shown.
    When the document has a <title>, the window shows it on a tab, like a real browser
    (x-guide.browser-tab; the guide page updates it while the learner edits the code).
    With fit, the window fills its parent's height and the page inside is scaled down to fit it, with no inner
    scrollbar (the guide script sizes it from what the page reports: see fitFrame in stage-guide/partials/script).
--}}
@props(['srcdoc', 'label', 'height' => 'h-52', 'lazy' => false, 'fit' => false])

@php
    $hasTitle = preg_match('/<title\b[^>]*>.*?<\/title>/is', $srcdoc) === 1;
@endphp

<div @class(['flex flex-col overflow-hidden rounded-xl border border-[#ECE4DC] bg-white shadow-sm', 'min-h-0 flex-1' => $fit]) data-browser>
    <div class="flex h-10 shrink-0 gap-1.5 border-b border-[#ECE4DC] bg-[#F8F4E9] px-3 {{ $hasTitle ? 'items-end' : 'items-center' }}">
        <span class="h-2.5 w-2.5 shrink-0 rounded-full bg-[#935073]/50 {{ $hasTitle ? 'mb-2.5' : '' }}" aria-hidden="true"></span>
        <span class="h-2.5 w-2.5 shrink-0 rounded-full bg-[#F6DBC0] {{ $hasTitle ? 'mb-2.5' : '' }}" aria-hidden="true"></span>
        <span class="h-2.5 w-2.5 shrink-0 rounded-full bg-[#ECE4DC] {{ $hasTitle ? 'mb-2.5' : '' }}" aria-hidden="true"></span>

        @if ($hasTitle)
            {{-- The page name from <title>, on a tab --}}
            <x-guide.browser-tab :srcdoc="$srcdoc" class="ms-2 max-w-[60%]" />
            <span class="mb-1.5 ms-auto shrink-0 text-sm font-medium text-[#6E5B70]">{{ $label }}</span>
        @else
            <span class="ms-2 text-sm font-medium text-[#6E5B70]">{{ $label }}</span>
        @endif
    </div>
    @if ($fit)
        <div class="relative min-h-0 flex-1 overflow-hidden bg-white" data-fit-box>
            <iframe
                {{ $attributes->merge(['class' => 'absolute top-0 start-0 h-full w-full bg-white']) }}
                title="{{ $label }}" data-fit
                @if ($lazy) data-srcdoc="{{ $srcdoc }}" @else srcdoc="{{ $srcdoc }}" @endif
            ></iframe>
        </div>
    @else
        <iframe
            {{ $attributes->merge(['class' => "{$height} w-full bg-white"]) }}
            title="{{ $label }}"
            @if ($lazy) data-srcdoc="{{ $srcdoc }}" @else srcdoc="{{ $srcdoc }}" @endif
        ></iframe>
    @endif
</div>
