{{--
    Pagination links for the admin tables, in the site palette (the framework's default view uses gray).
    Usage: {{ $users->links('admin.pagination') }}
--}}
@if ($paginator->hasPages())
    @php
        $item = 'inline-flex min-h-[40px] min-w-[40px] items-center justify-center rounded-lg px-3 text-sm transition-colors focus-visible:outline focus-visible:outline-2 focus-visible:outline-[#935073]';
    @endphp

    <nav role="navigation" aria-label="{{ __('admin.pages') }}" class="mt-6 flex flex-wrap items-center justify-between gap-3" data-pagination>
        <p class="text-sm text-[#6E5B70]">
            {{ $paginator->firstItem() }}–{{ $paginator->lastItem() }} / {{ $paginator->total() }}
        </p>

        <ul class="flex flex-wrap items-center gap-1">
            <li>
                @if ($paginator->onFirstPage())
                    <span class="{{ $item }} cursor-not-allowed text-[#6E5B70]/50" aria-disabled="true" aria-label="{{ __('pagination.previous') }}">
                        <svg class="h-4 w-4 rtl:rotate-180" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><polyline points="15 18 9 12 15 6"/></svg>
                    </span>
                @else
                    <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="{{ $item }} text-[#502D55] hover:bg-[#F8F4E9]" aria-label="{{ __('pagination.previous') }}">
                        <svg class="h-4 w-4 rtl:rotate-180" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><polyline points="15 18 9 12 15 6"/></svg>
                    </a>
                @endif
            </li>

            @foreach ($elements as $element)
                @if (is_string($element))
                    <li><span class="{{ $item }} text-[#6E5B70]" aria-hidden="true">{{ $element }}</span></li>
                @endif

                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        <li>
                            @if ($page == $paginator->currentPage())
                                <span class="{{ $item }} bg-[#502D55] font-semibold text-white" aria-current="page">{{ $page }}</span>
                            @else
                                <a href="{{ $url }}" class="{{ $item }} text-[#502D55] hover:bg-[#F8F4E9]">{{ $page }}</a>
                            @endif
                        </li>
                    @endforeach
                @endif
            @endforeach

            <li>
                @if ($paginator->hasMorePages())
                    <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="{{ $item }} text-[#502D55] hover:bg-[#F8F4E9]" aria-label="{{ __('pagination.next') }}">
                        <svg class="h-4 w-4 rtl:rotate-180" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><polyline points="9 18 15 12 9 6"/></svg>
                    </a>
                @else
                    <span class="{{ $item }} cursor-not-allowed text-[#6E5B70]/50" aria-disabled="true" aria-label="{{ __('pagination.next') }}">
                        <svg class="h-4 w-4 rtl:rotate-180" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><polyline points="9 18 15 12 9 6"/></svg>
                    </span>
                @endif
            </li>
        </ul>
    </nav>
@endif
