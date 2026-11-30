{{--
    A tag / CSS card from App\Support\GuideTags: the tag on a dark chip, its name, what it does,
    when to use it, and a tiny live result. The sample iframe runs no scripts (empty sandbox).
    With lazy, the sample goes in data-srcdoc and the guide slides load it when the slide is first shown.
--}}
@props(['tag', 'lazy' => false])

@php
    $card = \App\Support\GuideTags::forLocale($tag);
@endphp

@if ($card)
    <div {{ $attributes->merge(['class' => 'group flex flex-col rounded-2xl border border-[#ECE4DC] bg-white p-4 transition-colors hover:border-[#935073]/40']) }} data-tag-card="{{ $card['key'] }}">
        <div class="flex items-start justify-between gap-3">
            <p dir="ltr" class="inline-flex rounded-lg bg-[#2A1630] px-2.5 py-1 text-left font-mono text-base font-semibold text-[#F6DBC0]">{{ $card['label'] }}</p>
            <span class="pt-1 text-[11px] font-medium text-[#6E5B70]">{{ $card['kind'] === 'css' ? 'CSS' : 'HTML' }}</span>
        </div>
        <p class="mt-3 font-semibold text-[#2B1730]">{{ $card['name'] }}</p>

        <dl class="mt-2 space-y-2 text-sm leading-6">
            <div>
                <dt class="sr-only">{{ __('stages.what_it_does') }}</dt>
                <dd class="text-[#6E5B70]">{{ \App\Support\GuideText::format($card['what']) }}</dd>
            </div>
            <div class="flex gap-2">
                <dt class="shrink-0 font-medium text-[#502D55]">{{ __('stages.use_it') }}:</dt>
                <dd class="text-[#6E5B70]">{{ \App\Support\GuideText::format($card['use']) }}</dd>
            </div>
        </dl>

        <div class="mt-auto pt-4">
            @if ($card['sample'] !== null)
                <div class="overflow-hidden rounded-lg border border-[#ECE4DC]">
                    <div class="flex gap-1 border-b border-[#ECE4DC] bg-[#F8F4E9] px-2 py-1" aria-hidden="true">
                        <span class="h-1.5 w-1.5 rounded-full bg-[#935073]/50"></span>
                        <span class="h-1.5 w-1.5 rounded-full bg-[#F6DBC0]"></span>
                        <span class="h-1.5 w-1.5 rounded-full bg-[#ECE4DC]"></span>
                    </div>
                    <iframe
                        sandbox=""
                        loading="lazy"
                        title="{{ $card['name'] }}"
                        @if ($lazy) data-srcdoc="{{ \App\Models\StageGuide::previewDocument($card['sample']) }}" @else srcdoc="{{ \App\Models\StageGuide::previewDocument($card['sample']) }}" @endif
                        class="h-20 w-full bg-white"
                    ></iframe>
                </div>
            @else
                <p class="flex h-[6.25rem] items-center justify-center rounded-lg border border-dashed border-[#ECE4DC] px-3 text-center text-xs text-[#6E5B70]">
                    {{ __('stages.not_shown') }}
                </p>
            @endif
        </div>
    </div>
@endif
