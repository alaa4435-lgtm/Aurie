{{--
    A live result framed like a small browser window. Extra attributes (sandbox, data-*) go on the iframe.
    Pass sandbox explicitly; it is never allowed to include allow-same-origin.
--}}
@props(['srcdoc', 'label', 'height' => 'h-52'])

<div class="flex flex-col overflow-hidden rounded-xl border border-[#ECE4DC] bg-white shadow-sm">
    <div class="flex items-center gap-1.5 border-b border-[#ECE4DC] bg-[#F8F4E9] px-3 py-2">
        <span class="h-2 w-2 rounded-full bg-[#935073]/50" aria-hidden="true"></span>
        <span class="h-2 w-2 rounded-full bg-[#F6DBC0]" aria-hidden="true"></span>
        <span class="h-2 w-2 rounded-full bg-[#ECE4DC]" aria-hidden="true"></span>
        <span class="ms-2 text-xs font-medium text-[#6E5B70]">{{ $label }}</span>
    </div>
    <iframe
        {{ $attributes->merge(['class' => "{$height} w-full bg-white"]) }}
        title="{{ $label }}"
        srcdoc="{{ $srcdoc }}"
    ></iframe>
</div>
