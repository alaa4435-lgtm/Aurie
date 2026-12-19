{{--
    The filter form above an admin table (GET). Fields go in the slot; "Filter" and "Clear" are added here.
    Usage: <x-admin.filter-bar :action="route('admin.users.index')" :active="$filters !== []"> ...fields... </x-admin.filter-bar>
--}}
@props(['action', 'active' => false])

<form method="GET" action="{{ $action }}" role="search"
      {{ $attributes->merge(['class' => 'mb-6 grid gap-4 rounded-2xl border border-[#ECE4DC] bg-white p-4 shadow-sm sm:grid-cols-2 sm:p-5 lg:flex lg:flex-wrap lg:items-end']) }}>
    {{ $slot }}

    <div class="flex items-center gap-3 sm:col-span-2 lg:col-auto">
        <button type="submit" class="inline-flex min-h-[44px] items-center gap-2 rounded-lg bg-[#502D55] px-5 text-sm font-semibold text-white transition-colors hover:bg-[#3F2244] focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#935073]">
            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"/></svg>
            {{ __('admin.filter') }}
        </button>
        @if ($active)
            <a href="{{ $action }}" class="inline-flex min-h-[44px] items-center px-2 text-sm font-semibold text-[#502D55] transition-colors hover:text-[#935073] focus-visible:rounded focus-visible:outline focus-visible:outline-2 focus-visible:outline-[#935073]">{{ __('admin.clear') }}</a>
        @endif
    </div>
</form>
