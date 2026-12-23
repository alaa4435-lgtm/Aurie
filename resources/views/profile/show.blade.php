@extends('layouts.project')

@section('title', __('profile.page.title', ['name' => $user->name, 'username' => $user->username]))
@if ($isOwner)
    @section('back', $user->dashboardUrl())
@endif

{{--
    The learner profile (/u/{username}, ProfilePageController). Visitors see the same page without the edit and menu
    controls (the cover is changed in Edit profile), and without links to certificates and projects (those pages are owner-only).
    Plain JS (public/js/profile.js): copy link, the "..." menu and the heatmap tooltip.
--}}
@section('content')
@php
    $locale = app()->getLocale();
    $focus = 'focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#502D55]';
    $card = 'rounded-2xl border border-[#ECE4DC] bg-white';
    $secondary = "inline-flex h-9 items-center justify-center gap-2 rounded-lg border border-[#ECE4DC] bg-white px-3.5 text-sm font-medium text-[#502D55] transition-colors hover:bg-[#F8F4E9] {$focus}";
    $primary = "inline-flex h-9 items-center justify-center gap-2 rounded-lg bg-[#502D55] px-3.5 text-sm font-medium text-white transition-colors hover:bg-[#3D2143] {$focus}";
    $joined = $user->created_at->locale($locale)->translatedFormat('F Y');
    $shades = ['bg-[#ECE4DC]', 'bg-[#F6DBC0]', 'bg-[#C99AAE]', 'bg-[#935073]', 'bg-[#502D55]'];
    $tabUrl = fn (string $name): string => route('profile.show', array_filter(['username' => $user->username, 'tab' => $name === 'overview' ? null : $name]));
@endphp

<div class="mx-auto w-full max-w-5xl px-4 py-6 sm:px-6 sm:py-10" data-profile data-profile-url="{{ $user->profileUrl() }}">

    @if (session('profile-status'))
        <p role="status" class="mb-4 rounded-lg border border-[#ECE4DC] bg-[#F8F4E9] px-4 py-2.5 text-sm text-[#502D55]" data-profile-status>{{ session('profile-status') }}</p>
    @endif
    @if ($errors->any())
        <p role="alert" class="mb-4 rounded-lg border border-[#B91C1C]/20 bg-white px-4 py-2.5 text-sm text-[#B91C1C]" data-profile-error>{{ $errors->first() }}</p>
    @endif

    {{-- Header: cover, avatar, name, buttons --}}
    <section class="{{ $card }} overflow-hidden" aria-labelledby="profile-name">
        <div class="relative h-32 sm:h-52 {{ $user->cover ? 'bg-[#2A1630]' : 'bg-gradient-to-r from-[#502D55] via-[#935073] to-[#F6DBC0] rtl:bg-gradient-to-l' }}" data-profile-cover>
            @if ($user->cover)
                <img src="{{ $user->cover_url }}" alt="" class="h-full w-full object-cover">
            @endif

        </div>

        <div class="px-5 pb-5 sm:px-8 sm:pb-7">
            <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                <x-ui.avatar :user="$user" size="h-24 w-24 sm:h-32 sm:w-32" text="text-3xl sm:text-4xl" class="relative z-10 -mt-12 ring-4 ring-white sm:-mt-16" />

                <div class="flex items-center gap-2">
                    @if ($isOwner)
                        <a href="{{ route('profile.edit') }}" class="{{ $primary }}" data-profile-edit>
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4z"/></svg>
                            {{ __('profile.page.edit') }}
                        </a>
                    @endif

                    <button type="button" class="{{ $secondary }}" aria-label="{{ __('profile.page.share') }}" data-copy-link>
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/><line x1="8.6" y1="13.5" x2="15.4" y2="17.5"/><line x1="15.4" y1="6.5" x2="8.6" y2="10.5"/></svg>
                        <span class="hidden sm:inline">{{ __('profile.page.share') }}</span>
                    </button>

                    @if ($isOwner)
                        <details class="relative" data-profile-menu>
                            <summary aria-label="{{ __('profile.page.more') }}" class="{{ $secondary }} w-9 cursor-pointer list-none px-0 [&::-webkit-details-marker]:hidden">
                                <span class="flex items-center gap-[3px]" aria-hidden="true"><span class="h-[5px] w-[5px] rounded-full bg-current"></span><span class="h-[5px] w-[5px] rounded-full bg-current"></span><span class="h-[5px] w-[5px] rounded-full bg-current"></span></span>
                            </summary>
                            <div class="absolute end-0 z-20 mt-2 w-60 rounded-xl border border-[#ECE4DC] bg-white p-1.5 text-sm text-[#2B1730] shadow-lg">
                                <button type="button" class="block w-full rounded-lg px-3 py-2 text-start transition-colors hover:bg-[#F8F4E9] {{ $focus }}" data-copy-link>{{ __('profile.page.copy_link') }}</button>
                                <form method="POST" action="{{ route('profile.visibility') }}">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="public" value="{{ $user->profile_public ? 0 : 1 }}">
                                    <button type="submit" class="block w-full rounded-lg px-3 py-2 text-start transition-colors hover:bg-[#F8F4E9] {{ $focus }}" data-visibility-toggle>
                                        {{ $user->profile_public ? __('profile.page.make_private') : __('profile.page.make_public') }}
                                    </button>
                                </form>
                            </div>
                        </details>
                    @endif
                </div>
            </div>

            <div class="mt-4">
                <h1 id="profile-name" class="font-serif text-2xl text-[#2B1730] sm:text-3xl"><bdi>{{ $user->name }}</bdi></h1>
                <p class="mt-1 flex flex-wrap items-center gap-x-3 gap-y-1 text-sm text-[#6E5B70]">
                    <span dir="ltr" data-profile-username>{{ '@'.$user->username }}</span>
                    <span aria-hidden="true">·</span>
                    <span>{{ __('profile.page.joined', ['date' => $joined]) }}</span>
                </p>
                @if ($user->bio)
                    <p class="mt-3 max-w-2xl text-[15px] leading-relaxed text-[#2B1730]" data-profile-bio><bdi>{{ $user->bio }}</bdi></p>
                @endif
                @if ($isOwner && ! $user->profile_public)
                    <p class="mt-3 inline-flex items-center gap-2 rounded-lg bg-[#F8F4E9] px-3 py-1.5 text-xs text-[#6E5B70]" data-private-note>
                        <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/></svg>
                        {{ __('profile.page.private_note') }}
                    </p>
                @endif
            </div>
        </div>
    </section>

    {{-- Stats and template rings --}}
    <section class="{{ $card }} mt-4 flex flex-col gap-5 p-5 sm:p-6 lg:flex-row lg:items-center lg:justify-between" aria-label="{{ __('profile.page.stats_label') }}">
        <dl class="grid flex-1 grid-cols-2 gap-x-4 gap-y-4 sm:grid-cols-4" data-profile-stats>
            @foreach (['stages', 'certificates', 'sites', 'streak'] as $key)
                <div class="min-w-0 border-[#ECE4DC] sm:[&:not(:first-child)]:border-s sm:[&:not(:first-child)]:ps-4">
                    <dt class="text-xs text-[#6E5B70]">{{ __('profile.page.stats.'.$key) }}</dt>
                    <dd class="mt-1 font-serif text-3xl text-[#2B1730]" data-stat="{{ $key }}">{{ $stats[$key] }}</dd>
                </div>
            @endforeach
        </dl>

        @if ($rings !== [])
            <ul class="flex flex-wrap gap-5 border-[#ECE4DC] lg:border-s lg:ps-6" data-profile-rings>
                @foreach ($rings as $ring)
                    @php
                        $templateName = __('catalog.templates.'.$ring['slug'].'.name');
                        $circumference = 2 * M_PI * 26;
                    @endphp
                    <li class="flex items-center gap-3" data-ring="{{ $ring['slug'] }}" title="{{ __('profile.page.progress', ['done' => $ring['done'], 'total' => $ring['total']]) }}">
                        <span class="relative inline-flex h-16 w-16 shrink-0 items-center justify-center" role="img" aria-label="{{ __('profile.page.ring_label', ['template' => $templateName, 'percent' => $ring['percent']]) }}">
                            <svg class="absolute inset-0 h-16 w-16 -rotate-90 rtl:scale-y-[-1]" viewBox="0 0 64 64" aria-hidden="true">
                                <circle cx="32" cy="32" r="26" fill="none" stroke="#ECE4DC" stroke-width="6"/>
                                <circle cx="32" cy="32" r="26" fill="none" stroke="{{ $ring['slug'] === 'landing-page' ? '#935073' : '#502D55' }}" stroke-width="6" stroke-linecap="round"
                                        stroke-dasharray="{{ round($circumference, 2) }}" stroke-dashoffset="{{ round($circumference * (1 - $ring['percent'] / 100), 2) }}" data-ring-fill="{{ $ring['percent'] }}"/>
                            </svg>
                            @if ($ring['slug'] === 'landing-page')
                                <svg class="h-6 w-6 text-[#935073]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="4" width="18" height="16" rx="2"/><line x1="3" y1="9" x2="21" y2="9"/><line x1="8" y1="14" x2="16" y2="14"/></svg>
                            @else
                                <svg class="h-6 w-6 text-[#502D55]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="16 18 22 12 16 6"/><polyline points="8 6 2 12 8 18"/></svg>
                            @endif
                        </span>
                        <span class="text-sm">
                            <span class="block font-medium text-[#2B1730]">{{ $templateName }}</span>
                            <span class="block text-xs text-[#6E5B70]">{{ $ring['percent'] }}%</span>
                        </span>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>

    {{-- Tabs (links, so each tab has its own address and works without JavaScript) --}}
    <nav class="mt-6 overflow-x-auto border-b border-[#ECE4DC] [scrollbar-width:none]" aria-label="{{ __('profile.page.tabs_label') }}">
        <ul class="flex min-w-max gap-6">
            @foreach (\App\Http\Controllers\ProfilePageController::TABS as $name)
                <li>
                    <a href="{{ $tabUrl($name) }}" @if ($tab === $name) aria-current="page" @endif data-profile-tab="{{ $name }}"
                       @class([
                           'relative inline-flex h-11 items-center text-sm transition-colors after:absolute after:inset-x-0 after:-bottom-px after:h-0.5 after:rounded-full focus-visible:rounded focus-visible:outline focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-[#502D55]',
                           'font-semibold text-[#502D55] after:bg-[#502D55]' => $tab === $name,
                           'font-medium text-[#6E5B70] hover:text-[#502D55]' => $tab !== $name,
                       ])>{{ __('profile.page.tabs.'.$name) }}</a>
                </li>
            @endforeach
        </ul>
    </nav>

    <div class="mt-6">
        @if ($tab === 'overview')
            <div class="grid gap-4 lg:grid-cols-3">
                {{-- About --}}
                <section class="{{ $card }} p-5" aria-labelledby="about-title" data-profile-about>
                    <h2 id="about-title" class="text-sm font-semibold text-[#2B1730]">{{ __('profile.page.about') }}</h2>
                    <dl class="mt-4 space-y-3 text-sm">
                        <div>
                            <dt class="text-xs text-[#6E5B70]">{{ __('profile.page.about_joined') }}</dt>
                            <dd class="mt-0.5 text-[#2B1730]">{{ $joined }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-[#6E5B70]">{{ __('profile.page.about_languages') }}</dt>
                            <dd class="mt-0.5 text-[#2B1730]">{{ __('profile.page.about_languages_value') }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-[#6E5B70]">{{ __('profile.page.about_site') }}</dt>
                            <dd class="mt-0.5 min-w-0">
                                @if ($site = $sites->first())
                                    <a href="{{ $site->url() }}" target="_blank" rel="noopener" dir="ltr" class="block truncate font-semibold text-[#502D55] transition-colors hover:text-[#935073] {{ $focus }}" data-about-site>{{ Str::after($site->url(), '://') }}</a>
                                @else
                                    <span class="text-[#6E5B70]">{{ __('profile.page.about_no_site') }}</span>
                                @endif
                            </dd>
                        </div>
                        <div>
                            <dt class="text-xs text-[#6E5B70]">{{ __('profile.page.about_profile') }}</dt>
                            <dd class="mt-0.5 text-[#2B1730]" data-about-visibility>{{ $user->profile_public ? __('profile.page.public') : __('profile.page.private') }}</dd>
                        </div>
                    </dl>
                </section>

                {{-- Pinned certificates --}}
                <section class="{{ $card }} p-5 lg:col-span-2" aria-labelledby="pinned-title" data-profile-pinned>
                    <h2 id="pinned-title" class="text-sm font-semibold text-[#2B1730]">{{ __('profile.page.pinned_title') }}</h2>
                    @if ($certificates->isEmpty())
                        <p class="mt-4 text-sm text-[#6E5B70]">{{ $isOwner ? __('profile.page.pinned_empty_owner') : __('profile.page.pinned_empty') }}</p>
                    @else
                        <ul class="mt-4 grid gap-3 sm:grid-cols-2">
                            @foreach ($certificates as $certificate)
                                <li>@include('profile.partials.certificate', ['certificate' => $certificate, 'compact' => true])</li>
                            @endforeach
                        </ul>
                    @endif
                </section>
            </div>

            {{-- Learning activity heatmap --}}
            <section class="{{ $card }} mt-4 p-5" aria-labelledby="activity-title" data-profile-activity>
                <div class="flex flex-wrap items-baseline justify-between gap-2">
                    <h2 id="activity-title" class="text-sm font-semibold text-[#2B1730]">{{ __('profile.page.activity_title') }}</h2>
                    <p class="text-xs text-[#6E5B70]" data-active-days="{{ $heatmap['active_days'] }}">{{ trans_choice('profile.page.active_days', $heatmap['active_days'], ['count' => $heatmap['active_days']]) }}</p>
                </div>

                <div class="relative mt-4 overflow-x-auto pb-1" data-heatmap>
                    <div class="inline-flex gap-2">
                        {{-- Day names: Mon, Wed, Fri --}}
                        <div class="mt-5 grid grid-rows-7 gap-[3px] text-[10px] leading-[11px] text-[#6E5B70]" aria-hidden="true">
                            @foreach (range(0, 6) as $row)
                                <span class="h-[11px]">{{ in_array($row, [1, 3, 5], true) ? \Illuminate\Support\Carbon::create(2026, 1, 4 + $row)->locale($locale)->translatedFormat('D') : '' }}</span>
                            @endforeach
                        </div>
                        <div>
                            <div class="flex h-5 gap-[3px] text-[10px] text-[#6E5B70]" aria-hidden="true">
                                @foreach ($heatmap['weeks'] as $index => $week)
                                    <span class="relative w-[11px] shrink-0">
                                        @isset($heatmap['months'][$index])
                                            <span class="absolute start-0 top-0 whitespace-nowrap">{{ \Illuminate\Support\Carbon::create($heatmap['year'], $heatmap['months'][$index], 1)->locale($locale)->translatedFormat('M') }}</span>
                                        @endisset
                                    </span>
                                @endforeach
                            </div>
                            <div class="flex gap-[3px]" role="list" aria-label="{{ __('profile.page.activity_title') }}">
                                @foreach ($heatmap['weeks'] as $week)
                                    <div class="grid grid-rows-7 gap-[3px]">
                                        @foreach ($week as $day)
                                            @if ($day === null)
                                                <span class="h-[11px] w-[11px]" aria-hidden="true"></span>
                                            @else
                                                @php $label = trans_choice('profile.page.day_tooltip', $day['count'], ['count' => $day['count'], 'date' => \Illuminate\Support\Carbon::parse($day['date'])->locale($locale)->translatedFormat('j F Y')]); @endphp
                                                <span role="listitem" aria-label="{{ $label }}" data-tip="{{ $label }}" data-day="{{ $day['date'] }}" data-level="{{ $day['level'] }}"
                                                      @class(['h-[11px] w-[11px] rounded-[3px]', $shades[$day['level']], 'opacity-50' => $day['future']])></span>
                                            @endif
                                        @endforeach
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>
                    <span class="pointer-events-none absolute z-10 hidden whitespace-nowrap rounded-md bg-[#2B1730] px-2 py-1 text-xs text-white" role="tooltip" data-heatmap-tip></span>
                </div>

                <div class="mt-3 flex items-center justify-end gap-1.5 text-[11px] text-[#6E5B70]" aria-hidden="true">
                    <span class="me-1">{{ __('profile.page.less') }}</span>
                    @foreach ($shades as $shade)
                        <span class="h-[11px] w-[11px] rounded-[3px] {{ $shade }}"></span>
                    @endforeach
                    <span class="ms-1">{{ __('profile.page.more_shade') }}</span>
                </div>
            </section>
        @elseif ($tab === 'certificates')
            @if ($certificates->isEmpty())
                <p class="{{ $card }} px-5 py-10 text-center text-sm text-[#6E5B70]">{{ __('profile.page.certificates_empty') }}</p>
            @else
                <ul class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3" data-profile-certificates>
                    @foreach ($certificates as $certificate)
                        <li>@include('profile.partials.certificate', ['certificate' => $certificate, 'compact' => false])</li>
                    @endforeach
                </ul>
            @endif
        @elseif ($tab === 'projects')
            @if ($projects->isEmpty())
                <p class="{{ $card }} px-5 py-10 text-center text-sm text-[#6E5B70]">{{ __('profile.page.projects_empty') }}</p>
            @else
                <ul class="grid gap-4 sm:grid-cols-2" data-profile-projects>
                    @foreach ($projects as $project)
                        @php
                            $percent = $project->parts_total ? (int) round($project->parts_done / $project->parts_total * 100) : 0;
                            $isLive = $project->deployment?->published_at !== null;
                        @endphp
                        <li @class([$card, 'relative p-5', 'transition hover:-translate-y-0.5 hover:border-[#935073]/40 hover:shadow-md motion-reduce:transition-none motion-reduce:hover:translate-y-0' => $isOwner]) data-profile-project>
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <h3 class="truncate font-serif text-lg text-[#2B1730]">
                                        @if ($isOwner)
                                            <a href="{{ route('projects.show', $project) }}" class="transition-colors hover:text-[#502D55] after:absolute after:inset-0 after:rounded-2xl {{ $focus }}">{{ $project->title }}</a>
                                        @else
                                            {{ $project->title }}
                                        @endif
                                    </h3>
                                    <p class="mt-0.5 text-xs text-[#6E5B70]">{{ __('catalog.templates.'.$project->template->slug.'.name') }}</p>
                                </div>
                                <span class="flex shrink-0 gap-1.5">
                                    @if ($isLive)
                                        <span class="rounded bg-[#502D55] px-2 py-1 text-[10px] font-bold uppercase tracking-wider text-white rtl:tracking-normal" data-badge="live">{{ __('profile.page.live') }}</span>
                                    @endif
                                    @if ($project->status === 'completed')
                                        <span class="rounded bg-[#F6DBC0] px-2 py-1 text-[10px] font-bold uppercase tracking-wider text-[#502D55] rtl:tracking-normal" data-badge="completed">{{ __('project.status_completed') }}</span>
                                    @else
                                        <span class="rounded bg-[#935073]/10 px-2 py-1 text-[10px] font-bold uppercase tracking-wider text-[#935073] rtl:tracking-normal" data-badge="in_progress">{{ __('project.status_in_progress') }}</span>
                                    @endif
                                </span>
                            </div>
                            <div class="mt-4 h-1.5 overflow-hidden rounded-full bg-[#ECE4DC]" aria-hidden="true">
                                <div class="h-full rounded-full bg-[#502D55]" style="width: {{ $percent }}%"></div>
                            </div>
                            <p class="mt-2 text-xs text-[#6E5B70]">{{ __('profile.page.progress', ['done' => $project->parts_done, 'total' => $project->parts_total]) }}</p>
                        </li>
                    @endforeach
                </ul>
            @endif
        @else
            @if ($sites->isEmpty())
                <p class="{{ $card }} px-5 py-10 text-center text-sm text-[#6E5B70]">{{ __('profile.page.sites_empty') }}</p>
            @else
                <ul class="grid gap-4 sm:grid-cols-2" data-profile-sites>
                    @foreach ($sites as $site)
                        <li class="{{ $card }} flex items-center gap-4 p-5" data-profile-site>
                            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-[#F8F4E9] text-[#502D55]">
                                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><line x1="2" y1="12" x2="22" y2="12"/><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/></svg>
                            </span>
                            <div class="min-w-0">
                                <h3 class="truncate font-medium text-[#2B1730]">{{ $site->project->title }}</h3>
                                <a href="{{ $site->url() }}" target="_blank" rel="noopener" dir="ltr" class="block truncate text-sm font-semibold text-[#502D55] transition-colors hover:text-[#935073] {{ $focus }}">{{ Str::after($site->url(), '://') }}</a>
                                <p class="mt-0.5 text-xs text-[#6E5B70]">{{ __('profile.page.published_on', ['date' => $site->published_at->locale($locale)->translatedFormat('j F Y')]) }}</p>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        @endif
    </div>

    <div class="pointer-events-none fixed inset-x-0 bottom-6 z-50 flex justify-center px-4">
        <p class="hidden rounded-lg bg-[#2B1730] px-4 py-2.5 text-sm text-white shadow-lg" role="status" data-profile-toast>{{ __('profile.page.link_copied') }}</p>
    </div>
</div>

<script src="{{ asset('js/profile.js') }}?v={{ filemtime(public_path('js/profile.js')) }}" defer></script>
@endsection
