{{-- Learning resources: videos first, each opens in a new tab --}}
<ul class="divide-y divide-[#ECE4DC] border-y border-[#ECE4DC]">
    @foreach ($stage->resources as $resource)
        <li>
            <a href="{{ $resource->url }}" target="_blank" rel="noopener noreferrer"
                class="flex min-h-[44px] items-center justify-between gap-4 py-3.5 text-[#2B1730] transition-colors hover:text-[#935073]">
                <span class="flex items-center gap-3 font-medium">
                    @if ($resource->type === 'video')
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-[#502D55] text-[#F8F4E9]" aria-hidden="true">
                            <svg class="h-3.5 w-3.5 translate-x-px" viewBox="0 0 24 24" fill="currentColor"><path d="M8 5v14l11-7z"/></svg>
                        </span>
                    @else
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-[#F8F4E9] text-[#502D55]" aria-hidden="true">
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
                        </span>
                    @endif
                    <span>{{ \App\Support\GuideText::format($resource->localizedTitle()) }}</span>
                </span>
                <span class="flex shrink-0 items-center gap-2 text-xs text-[#6E5B70]">
                    {{ __('stages.guide_page.resource_types.' . $resource->type) }}
                    <svg class="h-3.5 w-3.5 rtl:-scale-x-100" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/><polyline points="15 3 21 3 21 9"/><line x1="10" y1="14" x2="21" y2="3"/></svg>
                </span>
            </a>
        </li>
    @endforeach
</ul>
