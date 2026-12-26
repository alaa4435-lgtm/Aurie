@extends('layouts.admin')

@section('title', __('admin.activity.title'))

@php
    $isFiltered = array_filter($filters) !== [];
    // A chip keeps the search and the dates
    $chipUrl = fn (?string $group): string => route('admin.activity.index', array_filter([
        ...Arr::only($filters, ['user', 'subject', 'range', 'from', 'to', 'date']),
        'group' => $group,
    ]));
    $dateInput = 'h-9 rounded-lg border border-[#ECE4DC] bg-white py-0 text-sm text-[#2B1730] focus:border-[#935073] focus:outline-none focus:ring-2 focus:ring-[#935073]/30';
@endphp

@section('content')
    <x-admin.page-header class="!mb-6" :title="__('admin.activity.title')" :subtitle="__('admin.activity.subtitle')" />

    <x-admin.filter-row :action="route('admin.activity.index')" search="user" :value="$filters['user'] ?? ''" :active="$isFiltered"
                        :state="Arr::only($filters, ['group', 'action'])" :chips-label="__('admin.activity.group')">
        <x-slot:chips>
            <x-admin.chip :href="$chipUrl(null)" :active="! isset($filters['group']) && ! isset($filters['action'])">{{ __('admin.all') }}</x-admin.chip>
            @foreach (__('admin.activity.groups') as $group => $label)
                <x-admin.chip :href="$chipUrl($group)" :active="($filters['group'] ?? null) === $group">{{ $label }}</x-admin.chip>
            @endforeach
        </x-slot:chips>

        {{-- Filter by the account an admin action was about (suspended, reactivated, deleted, pictures) --}}
        <div class="w-full sm:w-52">
            <label for="subject" class="sr-only">{{ __('admin.activity.subject') }}</label>
            <input id="subject" name="subject" type="search" value="{{ $filters['subject'] ?? '' }}" maxlength="100" autocomplete="off" placeholder="{{ __('admin.activity.subject_placeholder') }}" data-subject-filter
                   class="h-9 w-full rounded-lg border border-[#ECE4DC] bg-white px-3 text-sm text-[#2B1730] placeholder:text-[#6E5B70] focus:border-[#935073] focus:outline-none focus:ring-2 focus:ring-[#935073]/30">
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <label for="range" class="sr-only">{{ __('admin.activity.range') }}</label>
            <select id="range" name="range" class="{{ $dateInput }} pe-8 ps-3" data-range>
                @foreach (__('admin.activity.ranges') as $value => $label)
                    <option value="{{ $value }}" @selected((string) $range === (string) $value)>{{ $label }}</option>
                @endforeach
            </select>

            <div @class(['flex-wrap items-center gap-2', 'flex' => $range === 'custom', 'hidden' => $range !== 'custom']) data-custom-range>
                @foreach (['from', 'to'] as $edge)
                    <label class="flex items-center gap-1.5 text-xs text-[#6E5B70]">
                        {{ __('admin.activity.'.$edge) }}
                        <input type="date" name="{{ $edge }}" value="{{ $range === 'custom' ? ($filters[$edge] ?? '') : '' }}" @disabled($range !== 'custom') class="{{ $dateInput }} px-2">
                    </label>
                @endforeach
            </div>
        </div>

        {{-- Straight to a day: it and everything before it, without "Load more" --}}
        <label class="flex items-center gap-1.5 text-xs text-[#6E5B70]">
            {{ __('admin.activity.date') }}
            <input type="date" name="date" value="{{ $filters['date'] ?? '' }}" max="{{ today()->toDateString() }}" class="{{ $dateInput }} px-2" data-go-to-date>
        </label>
    </x-admin.filter-row>

    <div data-swap="results">
        @if ($logs->isEmpty())
            <div class="rounded-xl border border-[#ECE4DC] bg-white px-5 py-12 text-center text-sm text-[#6E5B70]" data-empty>
                <p>{{ __('admin.activity.empty') }}</p>
                @if ($isFiltered)
                    <a href="{{ route('admin.activity.index') }}" class="mt-2 inline-block font-semibold text-[#502D55] transition-colors hover:text-[#935073] focus-visible:rounded focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#502D55]" data-clear-filters>{{ __('admin.clear') }}</a>
                @endif
            </div>
        @else
            <div class="rounded-xl border border-[#ECE4DC] bg-white pb-2" data-log-days>
                @foreach ($days as $date => $dayLogs)
                    @php $day = $dayLogs->first()->created_at; @endphp
                    <section aria-labelledby="day-{{ $date }}" class="border-[#ECE4DC] [&:not(:first-child)]:mt-2 [&:not(:first-child)]:border-t" data-log-day="{{ $date }}">
                        <h2 id="day-{{ $date }}" class="px-4 pb-1 pt-4 text-[11px] font-semibold uppercase tracking-[0.08em] text-[#6E5B70] sm:px-5 rtl:text-xs rtl:tracking-normal">
                            {{ match (true) {
                                $day->isToday() => __('admin.activity.today'),
                                $day->isYesterday() => __('admin.activity.yesterday'),
                                default => $day->translatedFormat('j M Y'),
                            } }}
                        </h2>
                        <ul>
                            @foreach ($dayLogs as $log)
                                @include('admin.activity.row')
                            @endforeach
                        </ul>
                    </section>
                @endforeach
            </div>

            <div class="mt-4 flex flex-wrap justify-center gap-3" data-more>
                @php $moreButton = 'inline-flex h-10 items-center rounded-lg border border-[#ECE4DC] bg-white px-5 text-sm font-semibold text-[#502D55] transition-colors hover:bg-[#F8F4E9] focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#502D55]'; @endphp
                {{-- Without JavaScript "Load more" opens the next page, so there is a way back --}}
                @unless ($logs->onFirstPage())
                    <a href="{{ $logs->url(1) }}" class="{{ $moreButton }}">{{ __('admin.activity.newest') }}</a>
                    <a href="{{ $logs->previousPageUrl() }}" class="{{ $moreButton }}">{{ __('admin.activity.previous') }}</a>
                @endunless
                @if ($logs->hasMorePages())
                    <a href="{{ $logs->nextPageUrl() }}" class="{{ $moreButton }}" data-load-more>{{ __('admin.activity.load_more') }}</a>
                    <a href="{{ $logs->url($logs->lastPage()) }}" class="{{ $moreButton }}" data-oldest>{{ __('admin.activity.oldest') }}</a>
                @endif
            </div>
        @endif
    </div>
@endsection

@push('scripts')
    <script src="{{ asset('js/admin/live-list.js') }}?v={{ filemtime(public_path('js/admin/live-list.js')) }}"></script>
@endpush
