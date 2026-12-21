{{--
    The filters above an admin list (GET), in one row: search, quick chips, more fields, "Clear".
    public/js/admin/live-list.js applies them on change: it loads the page's data-swap parts again without a reload.
    Without JavaScript the form is sent with Enter or the button.
    Usage:
      <x-admin.filter-row :action="route('admin.users.index')" search="q" :value="$filters['q'] ?? ''" :active="$isFiltered"
                          :state="['role' => 'learner']" :chips-label="__('admin.users.show')">
          <x-slot:chips> <x-admin.chip …> </x-slot:chips>
          …more fields…
      </x-admin.filter-row>
    $state: the filters chosen with links (chips, sorting), sent along with the search.
--}}
@props(['action', 'search', 'value' => '', 'active' => false, 'state' => [], 'chipsLabel'])

<form method="GET" action="{{ $action }}" role="search" data-live-filters
      {{ $attributes->merge(['class' => 'mb-4 flex flex-wrap items-center gap-x-4 gap-y-3']) }}>
    <div class="relative w-full sm:w-60">
        <label for="{{ $search }}" class="sr-only">{{ __('admin.users.search') }}</label>
        <svg class="pointer-events-none absolute start-3 top-1/2 h-4 w-4 -translate-y-1/2 text-[#6E5B70]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><line x1="21" y1="21" x2="16.5" y2="16.5"/></svg>
        <input id="{{ $search }}" name="{{ $search }}" type="search" value="{{ $value }}" maxlength="100" autocomplete="off" placeholder="{{ __('admin.users.search_placeholder') }}"
               class="h-9 w-full rounded-lg border border-[#ECE4DC] bg-white pe-3 ps-9 text-sm text-[#2B1730] placeholder:text-[#6E5B70] focus:border-[#935073] focus:outline-none focus:ring-2 focus:ring-[#935073]/30">
    </div>

    <div class="flex flex-wrap items-center gap-1.5" role="group" aria-label="{{ $chipsLabel }}" data-swap="chips">
        {{ $chips }}
        @foreach (array_filter($state) as $name => $chosen)
            <input type="hidden" name="{{ $name }}" value="{{ $chosen }}">
        @endforeach
    </div>

    {{ $slot }}

    <noscript>
        <button type="submit" class="inline-flex h-9 items-center rounded-lg bg-[#502D55] px-4 text-sm font-semibold text-white">{{ __('admin.filter') }}</button>
    </noscript>

    <div class="empty:hidden" data-swap="clear">@if ($active)<a href="{{ $action }}" class="inline-flex h-9 items-center text-sm font-semibold text-[#502D55] transition-colors hover:text-[#935073] focus-visible:rounded focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#502D55]" data-clear-filters>{{ __('admin.clear') }}</a>@endif</div>
</form>
