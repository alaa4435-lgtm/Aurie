{{--
    A small bar chart drawn with plain HTML (no chart library): one bar per day, scaled to the busiest day.
    Screen readers get the same numbers as a table.
    Usage: <x-admin.bar-chart :title="__('admin.dashboard.charts.signups')" :series="$signups" :days="14" />
    $series: list of ['date' => Carbon, 'total' => int]
--}}
@props(['title', 'series', 'days'])

@php
    $max = max(1, collect($series)->max('total'));
    $sum = collect($series)->sum('total');
    $first = $series[0]['date'] ?? null;
    $last = $series[array_key_last($series)]['date'] ?? null;
@endphp

<figure {{ $attributes->merge(['class' => 'rounded-2xl border border-[#ECE4DC] bg-white p-5 shadow-sm sm:p-6']) }} data-chart>
    <figcaption class="flex flex-wrap items-baseline justify-between gap-2">
        <span class="font-serif text-xl text-[#2B1730]">{{ $title }}</span>
        <span class="text-sm text-[#6E5B70]">
            {{ __('admin.dashboard.charts.period', ['days' => $days]) }} · {{ __('admin.dashboard.charts.total', ['count' => $sum]) }}
        </span>
    </figcaption>

    <div class="relative mt-6" aria-hidden="true">
        <div class="pointer-events-none absolute inset-x-0 top-0 border-t border-dashed border-[#ECE4DC]"></div>
        <span class="absolute -top-2.5 end-0 bg-white ps-1 text-[11px] text-[#6E5B70]">{{ $max }}</span>

        <div class="flex h-36 items-end gap-1 border-b border-[#ECE4DC] sm:gap-1.5">
            @foreach ($series as $day)
                @php $height = $day['total'] > 0 ? max(4, round($day['total'] / $max * 100)) : 0; @endphp
                <div class="group relative flex h-full flex-1 items-end" title="{{ $day['date']->translatedFormat('j M') }}: {{ $day['total'] }}">
                    <div @class([
                        'w-full rounded-t-[3px] transition-colors',
                        'bg-[#502D55] group-hover:bg-[#935073]' => $day['total'] > 0,
                    ]) style="height: {{ $height }}%"></div>
                </div>
            @endforeach
        </div>

        <div class="mt-2 flex justify-between text-[11px] text-[#6E5B70]">
            <span>{{ $first?->translatedFormat('j M') }}</span>
            <span>{{ $last?->translatedFormat('j M') }}</span>
        </div>
    </div>

    {{-- A table ignores sr-only's 1px size, so the wrapper hides it (else its rows push the page below the footer) --}}
    <div class="sr-only">
    <table>
        <caption>{{ $title }}, {{ __('admin.dashboard.charts.period', ['days' => $days]) }}</caption>
        <thead><tr><th scope="col">{{ __('admin.dashboard.charts.day') }}</th><th scope="col">{{ __('admin.dashboard.charts.count') }}</th></tr></thead>
        <tbody>
            @foreach ($series as $day)
                <tr><td>{{ $day['date']->translatedFormat('j F') }}</td><td>{{ $day['total'] }}</td></tr>
            @endforeach
        </tbody>
    </table>
    </div>
</figure>
