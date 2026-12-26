@extends('layouts.admin')

@section('title', __('admin.users.title'))

@php
    $chosen = array_filter($filters);
    $isFiltered = Arr::except($chosen, ['sort', 'dir']) !== [];
    // A chip keeps the search and the order; it replaces the other chips
    $chipUrl = fn (array $chip): string => route('admin.users.index', [...Arr::only($chosen, ['q', 'sort', 'dir']), ...$chip]);
    $chips = [
        [__('admin.all'), []],
        [__('admin.users.chips.learners'), ['role' => 'learner']],
        [__('admin.users.chips.admins'), ['role' => 'admin']],
        [__('admin.users.chips.suspended'), ['status' => 'suspended']],
    ];
    // A click on the current column turns its order around; names start at A, the rest at the highest or newest
    $sortUrl = fn (string $column): string => route('admin.users.index', [
        ...Arr::except($chosen, ['sort', 'dir']),
        'sort' => $column,
        'dir' => $sort === $column ? ($direction === 'asc' ? 'desc' : 'asc') : ($column === 'name' ? 'asc' : 'desc'),
    ]);
    $columns = [
        'name' => __('admin.users.name'),
        'progress' => __('admin.users.progress'),
        'active' => __('admin.users.last_active'),
        'joined' => __('admin.users.joined'),
    ];
    $cell = 'text-start md:px-3 md:py-2 xl:px-5';
    $sortLink = 'inline-flex min-h-[32px] items-center gap-1 whitespace-nowrap transition-colors hover:text-[#502D55] aria-[current=true]:text-[#502D55] focus-visible:rounded focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#502D55]';
@endphp

@section('content')
    <x-admin.page-header class="!mb-6" :title="__('admin.users.title')" :subtitle="__('admin.users.subtitle')" :count="$users->total()" :count-label="trans_choice('admin.users.count', $users->total(), ['count' => $users->total()])" />

    {{-- Without JavaScript the wrong email comes back here from the row's menu --}}
    @if ($errors->deleteUser->any())
        <p role="alert" class="mb-4 rounded-lg bg-[#FEE2E2] px-4 py-3 text-sm font-medium text-[#B91C1C]" data-delete-refused>{{ $errors->deleteUser->first('confirm_email') }}</p>
    @endif

    <x-admin.filter-row :action="route('admin.users.index')" search="q" :value="$filters['q'] ?? ''" :active="$isFiltered"
                        :state="Arr::except($filters, ['q'])" :chips-label="__('admin.users.show')">
        <x-slot:chips>
            @foreach ($chips as [$text, $chip])
                <x-admin.chip :href="$chipUrl($chip)" :active="Arr::only($chosen, ['role', 'status']) === $chip">{{ $text }}</x-admin.chip>
            @endforeach
        </x-slot:chips>
    </x-admin.filter-row>

    <div data-swap="results">
        @if ($users->isEmpty())
            <div class="rounded-xl border border-[#ECE4DC] bg-white px-5 py-12 text-center text-sm text-[#6E5B70]" data-empty>
                <p>{{ __('admin.users.empty') }}</p>
                @if ($isFiltered)
                    <a href="{{ route('admin.users.index') }}" class="mt-2 inline-block font-semibold text-[#502D55] transition-colors hover:text-[#935073] focus-visible:rounded focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#502D55]" data-clear-filters>{{ __('admin.clear') }}</a>
                @endif
            </div>
        @else
            <div class="rounded-xl border border-[#ECE4DC] bg-white">
                <table role="table" class="block w-full text-start text-sm md:table" data-users-table>
                    <thead role="rowgroup" class="block border-b border-[#ECE4DC] text-xs font-semibold text-[#6E5B70] md:table-header-group">
                        {{-- Below md the column names are the "sort by" links above the list --}}
                        <tr role="row" class="flex flex-wrap items-center gap-x-4 px-4 py-2 md:table-row md:border-b md:border-[#ECE4DC] md:p-0">
                            @foreach ($columns as $column => $text)
                                <th role="columnheader" scope="col" @if ($sort === $column) aria-sort="{{ $direction === 'asc' ? 'ascending' : 'descending' }}" @endif @class([$cell, 'md:w-full' => $column === 'name'])>
                                    <a href="{{ $sortUrl($column) }}" @if ($sort === $column) aria-current="true" @endif class="{{ $sortLink }}" data-sort="{{ $column }}">
                                        {{ $text }}
                                        @if ($sort === $column)
                                            <svg @class(['h-3 w-3', 'rotate-180' => $direction === 'asc']) viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="12" y1="5" x2="12" y2="19"/><polyline points="19 12 12 19 5 12"/></svg>
                                        @endif
                                    </a>
                                </th>
                            @endforeach
                            <th role="columnheader" scope="col" class="{{ $cell }} hidden md:table-cell">{{ __('admin.users.status') }}</th>
                            <th role="columnheader" scope="col" class="hidden md:table-cell"><span class="sr-only">{{ __('admin.users.actions_column') }}</span></th>
                        </tr>
                    </thead>
                    <tbody role="rowgroup" class="block divide-y divide-[#ECE4DC] md:table-row-group">
                        @foreach ($users as $user)
                            @include('admin.users.row')
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{ $users->links('admin.pagination') }}
        @endif
    </div>
@endsection

@push('scripts')
    <script src="{{ asset('js/admin/live-list.js') }}?v={{ filemtime(public_path('js/admin/live-list.js')) }}"></script>
    <script src="{{ asset('js/admin/row-menu.js') }}?v={{ filemtime(public_path('js/admin/row-menu.js')) }}"></script>
@endpush
