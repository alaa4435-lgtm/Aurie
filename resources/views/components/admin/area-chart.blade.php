{{--
    A small area chart, one point per day (inline SVG, no chart library). The line comes from App\Support\SmoothLine.
    public/js/admin/area-chart.js shows the dot and the tooltip (pointer, or arrow keys once a day has the focus).
    Screen readers get a one-line summary and the same numbers as a table.
    Usage: <x-admin.area-chart name="signups" :title="__('admin.dashboard.charts.signups')" :series="$signups" :days="14" />
    $series: list of ['date' => Carbon, 'total' => int]
--}}
@props(['name', 'title', 'series', 'days'])

@php
    $values = array_column($series, 'total');
    $count = count($series);
    $sum = array_sum($values);
    $max = max(1, ...$values);
    $line = \App\Support\SmoothLine::path($values, $max);
    $period = __('admin.dashboard.charts.period', ['days' => $days]);
    $busiest = collect($series)->sortByDesc('total')->first();
    $summary = $sum === 0
        ? __('admin.dashboard.charts.summary_empty', ['title' => $title, 'days' => $days])
        : __('admin.dashboard.charts.summary', [
            'title' => $title, 'days' => $days, 'count' => $sum,
            'date' => $busiest['date']->translatedFormat('j F'), 'max' => $busiest['total'],
        ]);
    $middle = intdiv($count, 2);
@endphp

<figure {{ $attributes->merge(['class' => 'min-w-0 rounded-xl border border-[#ECE4DC] bg-white p-5']) }} data-chart="{{ $name }}">
    <figcaption class="flex flex-wrap items-baseline justify-between gap-x-3 gap-y-1">
        <span class="font-serif text-lg leading-6 text-[#2B1730]" id="chart-{{ $name }}-title">{{ $title }}</span>
        <span class="text-xs text-[#6E5B70]">{{ $period }} · {{ __('admin.dashboard.charts.total', ['count' => $sum]) }}</span>
    </figcaption>

    <p class="sr-only" id="chart-{{ $name }}-summary">{{ $summary }}</p>

    <div class="mt-5 flex h-[180px] gap-2">
        <span class="-mt-2 min-w-4 shrink-0 text-end text-[11px] leading-4 text-[#6E5B70]" aria-hidden="true" data-chart-max>{{ number_format($max) }}</span>

        <div class="flex min-w-0 flex-1 flex-col pe-2">
            <div class="relative flex-1 touch-pan-y" role="group" aria-labelledby="chart-{{ $name }}-title" aria-describedby="chart-{{ $name }}-summary" data-chart-plot>
                @foreach (['top-0', 'top-1/2', 'top-full'] as $position)
                    <div class="pointer-events-none absolute inset-x-0 {{ $position }} border-t border-[#ECE4DC]" data-grid-line></div>
                @endforeach

                {{-- Time runs with the reading direction: mirrored in Arabic --}}
                <svg class="pointer-events-none absolute inset-0 h-full w-full overflow-visible rtl:-scale-x-100" viewBox="0 0 100 100" preserveAspectRatio="none" aria-hidden="true">
                    <path d="{{ $line }} L100 100 L0 100 Z" fill="#502D55" fill-opacity="0.08"/>
                    <path d="{{ $line }}" fill="none" stroke="#502D55" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" vector-effect="non-scaling-stroke"/>
                </svg>

                {{-- One Tab stop per chart (the last day); the arrow keys move between the days --}}
                @foreach ($series as $index => $day)
                    <button type="button" tabindex="{{ $loop->last ? 0 : -1 }}" data-day data-value="{{ number_format($day['total']) }}" data-date="{{ $day['date']->translatedFormat('j F') }}"
                            aria-label="{{ $day['date']->translatedFormat('j F') }}: {{ $day['total'] }}"
                            class="group pointer-events-none absolute h-3 w-3 -translate-x-1/2 -translate-y-1/2 rounded-full outline-none rtl:translate-x-1/2"
                            style="inset-inline-start: {{ \App\Support\SmoothLine::x($index, $count) }}%; top: {{ \App\Support\SmoothLine::y($day['total'], $max) }}%">
                        <span class="block h-full w-full rounded-full border-2 border-white bg-[#502D55] opacity-0 group-data-[active=true]:opacity-100 group-focus-visible:opacity-100 group-focus-visible:outline group-focus-visible:outline-2 group-focus-visible:outline-offset-2 group-focus-visible:outline-[#502D55]"></span>
                    </button>
                @endforeach

                <div class="pointer-events-none absolute left-0 top-0 z-10 hidden whitespace-nowrap rounded-lg border border-[#ECE4DC] bg-white px-3 py-1.5 text-center shadow-[0_8px_24px_-8px_rgba(43,23,48,0.25)]" aria-hidden="true" data-chart-tooltip>
                    <span class="block text-sm font-semibold leading-5 text-[#2B1730]" data-tooltip-value></span>
                    <span class="block text-[11px] leading-4 text-[#6E5B70]" data-tooltip-date></span>
                </div>
            </div>

            <div class="relative mt-2 h-4 text-[11px] leading-4 text-[#6E5B70]" aria-hidden="true" data-chart-labels>
                @if ($count > 0)
                    <span class="absolute start-0">{{ $series[0]['date']->translatedFormat('j M') }}</span>
                @endif
                @if ($count > 2)
                    <span class="absolute -translate-x-1/2 rtl:translate-x-1/2" style="inset-inline-start: {{ \App\Support\SmoothLine::x($middle, $count) }}%">{{ $series[$middle]['date']->translatedFormat('j M') }}</span>
                @endif
                @if ($count > 1)
                    <span class="absolute end-0">{{ $series[$count - 1]['date']->translatedFormat('j M') }}</span>
                @endif
            </div>
        </div>
    </div>

    {{-- A table ignores sr-only's 1px size, so the wrapper hides it (else its rows push the page below the footer) --}}
    <div class="sr-only">
        <table>
            <caption>{{ $title }}, {{ $period }}</caption>
            <thead><tr><th scope="col">{{ __('admin.dashboard.charts.day') }}</th><th scope="col">{{ __('admin.dashboard.charts.count') }}</th></tr></thead>
            <tbody>
                @foreach ($series as $day)
                    <tr><td>{{ $day['date']->translatedFormat('j F') }}</td><td>{{ $day['total'] }}</td></tr>
                @endforeach
            </tbody>
        </table>
    </div>
</figure>
