{{--
    A live result framed like a small browser window. Extra attributes (sandbox, data-*) go on the iframe.
    Pass sandbox explicitly; it is never allowed to include allow-same-origin.
    With lazy, the document goes in data-srcdoc and the guide slides load it when the slide is first shown.
    When the document has a <title>, the window shows it on a tab, like a real browser
    (the guide page updates that tab while the learner edits the code).
--}}
@props(['srcdoc', 'label', 'height' => 'h-52', 'lazy' => false])

@php
    $hasTitle = preg_match('/<title\b[^>]*>(.*?)<\/title>/is', $srcdoc, $titleMatch) === 1;
    $pageTitle = $hasTitle ? trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags($titleMatch[1]), ENT_QUOTES | ENT_HTML5))) : '';
@endphp

<div class="flex flex-col overflow-hidden rounded-xl border border-[#ECE4DC] bg-white shadow-sm" data-browser>
    <div class="flex items-center gap-1.5 border-b border-[#ECE4DC] bg-[#F8F4E9] px-3 {{ $hasTitle ? 'pt-2' : 'py-2' }}">
        <span class="h-2 w-2 shrink-0 rounded-full bg-[#935073]/50 {{ $hasTitle ? 'mb-2' : '' }}" aria-hidden="true"></span>
        <span class="h-2 w-2 shrink-0 rounded-full bg-[#F6DBC0] {{ $hasTitle ? 'mb-2' : '' }}" aria-hidden="true"></span>
        <span class="h-2 w-2 shrink-0 rounded-full bg-[#ECE4DC] {{ $hasTitle ? 'mb-2' : '' }}" aria-hidden="true"></span>

        @if ($hasTitle)
            {{-- The page name from <title>, on a tab --}}
            <span class="relative -mb-px ms-2 flex min-w-0 max-w-[60%] items-center gap-1.5 rounded-t-lg border border-b-0 border-[#ECE4DC] bg-white px-3 py-1.5"
                data-browser-tab data-untitled="{{ __('stages.untitled_page') }}">
                <svg class="h-3 w-3 shrink-0 text-[#935073]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
                <span dir="auto" @class(['truncate text-xs font-medium', 'text-[#2B1730]' => $pageTitle !== '', 'italic text-[#6E5B70]' => $pageTitle === '']) data-browser-tab-text>{{ $pageTitle !== '' ? $pageTitle : __('stages.untitled_page') }}</span>
            </span>
            <span class="mb-2 ms-auto shrink-0 text-xs font-medium text-[#6E5B70]">{{ $label }}</span>
        @else
            <span class="ms-2 text-xs font-medium text-[#6E5B70]">{{ $label }}</span>
        @endif
    </div>
    <iframe
        {{ $attributes->merge(['class' => "{$height} w-full bg-white"]) }}
        title="{{ $label }}"
        @if ($lazy) data-srcdoc="{{ $srcdoc }}" @else srcdoc="{{ $srcdoc }}" @endif
    ></iframe>
</div>
