@php
    $isArabic = app()->getLocale() === 'ar';

    $navLinks = [
        '#features' => __('welcome.nav.features'),
        '#how-it-works' => __('welcome.nav.how_it_works'),
        '#about' => __('welcome.nav.about'),
    ];

    $features = [
        'guides' => '<path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/>',
        'workspace' => '<polyline points="16 18 22 12 16 6"/><polyline points="8 6 2 12 8 18"/>',
        'assistant' => '<rect x="3" y="11" width="18" height="10" rx="2"/><circle cx="12" cy="5" r="2"/><path d="M12 7v4"/><line x1="8" y1="16" x2="8" y2="16"/><line x1="16" y1="16" x2="16" y2="16"/>',
        'templates' => '<rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/>',
        'resume' => '<path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/><polyline points="7 3 7 8 15 8"/>',
        'deploy' => '<path d="M12 19V5"/><path d="m5 12 7-7 7 7"/>',
    ];

    $dashboardUrl = auth()->user()?->dashboardUrl();
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ $isArabic ? 'rtl' : 'ltr' }}">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ __('welcome.meta_title') }}</title>
    <x-layout.favicons />

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Tajawal:wght@400;500;700;800&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <style>
        /* ── Aurie "Violet Dusk" palette ── */
        :root {
            --deep: #502D55;
            --mauve: #935073;
            --peach: #F6DBC0;
            --ivory: #F8F4E9;
            --darkBg: #2A1630;
            --cardBg: #3D2143;
            --border: #6B3F6E;
            --ink: #2B1730;
            --muted: #6E5B70;
            --line: #ECE4DC;
        }

        body {
            font-family: 'Inter', 'Tajawal', 'Segoe UI', sans-serif;
            color: var(--ink);
        }

        .text-ink {
            color: var(--ink);
        }

        .text-muted {
            color: var(--muted);
        }

        .border-line {
            border-color: var(--line);
        }

        .hover-ivory:hover {
            background: var(--ivory);
        }

        [dir="rtl"] body {
            font-family: 'Tajawal', 'Inter', 'Segoe UI', sans-serif;
        }

        [x-cloak] {
            display: none !important;
        }

        .btn-primary {
            background: var(--deep);
            color: var(--ivory);
            transition: background .15s ease, transform .15s ease;
        }

        .btn-primary:hover {
            background: var(--cardBg);
            transform: translateY(-1px);
        }

        .btn-outline {
            background: transparent;
            color: var(--deep);
            border: 1px solid var(--border);
        }

        .btn-outline:hover {
            background: var(--ivory);
        }

        .btn-ghost {
            color: var(--deep);
        }

        .btn-ghost:hover {
            color: var(--mauve);
        }

        .text-brand {
            color: var(--deep);
        }

        .bg-brand-deep {
            background: var(--deep);
        }

        .bg-brand-ivory {
            background: var(--ivory);
        }

        .panel-dark {
            background: radial-gradient(120% 120% at 0% 0%, var(--cardBg) 0%, var(--darkBg) 60%);
        }

        /* Closing section: the finished website, one block per stage */
        .build-window {
            background: #FFFFFF;
            border: 1px solid var(--line);
            border-radius: 18px;
            box-shadow: 0 30px 60px -30px rgba(80, 45, 85, 0.35);
            overflow: hidden;
        }

        .build-chrome {
            display: flex;
            align-items: center;
            gap: 6px;
            padding: 12px 16px;
            border-bottom: 1px solid var(--line);
            background: var(--ivory);
        }

        .build-chrome > span:not(.build-file) {
            width: 9px;
            height: 9px;
            border-radius: 9999px;
            background: var(--line);
        }

        .build-chrome > span:first-child {
            background: var(--mauve);
        }

        .build-chrome > span:nth-child(2) {
            background: var(--peach);
        }

        .build-file {
            margin-inline-start: 10px;
            font-size: 12px;
            color: var(--muted);
        }

        .build-page {
            display: flex;
            flex-direction: column;
            gap: 18px;
            padding: 26px 18px 18px;
        }

        .build-block {
            position: relative;
            border: 1px dashed transparent;
            border-radius: 12px;
            padding: 18px 14px 12px;
            background-color: var(--ivory);
        }

        .build-footer {
            background-color: var(--deep);
        }

        .build-tag {
            position: absolute;
            top: -11px;
            inset-inline-start: 12px;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding-block: 2px;
            padding-inline: 3px 10px;
            border: 1px solid var(--line);
            border-radius: 9999px;
            background: #FFFFFF;
            font-size: 11px;
            font-weight: 600;
            line-height: 16px;
            color: var(--ink);
            white-space: nowrap;
        }

        .build-num {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 16px;
            height: 16px;
            border-radius: 9999px;
            background: var(--deep);
            color: var(--ivory);
            font-size: 10px;
        }

        .build-body {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            min-height: 20px;
        }

        .wf-line {
            display: block;
            height: 6px;
            border-radius: 9999px;
            background: var(--peach);
        }

        .wf-strong {
            background: var(--deep);
        }

        .wf-thick {
            height: 10px;
        }

        .wf-light {
            background: rgba(248, 244, 233, 0.45);
        }

        .wf-pill {
            display: block;
            width: 56px;
            height: 16px;
            border-radius: 9999px;
            background: var(--mauve);
        }

        .wf-circle {
            width: 36px;
            height: 36px;
            flex-shrink: 0;
            border-radius: 9999px;
            background: var(--peach);
        }

        .wf-tile {
            height: 38px;
            border-radius: 8px;
            background: var(--peach);
        }

        .wf-field {
            display: block;
            height: 18px;
            border-radius: 6px;
            border: 1px solid var(--line);
            background: #FFFFFF;
        }

        /* Build animation: slots start as dashed outlines, then fill in stage order */
        .build-preview.is-armed .build-block,
        .build-preview.is-armed .build-body {
            transition: opacity .45s ease, transform .45s ease, border-color .45s ease, background-color .45s ease;
            transition-delay: calc(var(--step) * 170ms);
        }

        .build-preview.is-pending .build-block {
            border-color: rgba(147, 80, 115, 0.45);
            background-color: transparent;
        }

        .build-preview.is-pending .build-body {
            opacity: 0;
            transform: translateY(6px);
        }

        @media (prefers-reduced-motion: reduce) {
            .build-preview .build-block,
            .build-preview .build-body {
                transition: none !important;
            }
        }

        .feature-icon {
            width: 40px;
            height: 40px;
            border-radius: 10px;
            background: var(--peach);
            color: var(--deep);
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .code-window {
            background: var(--darkBg);
            border-radius: 14px;
            box-shadow: 0 25px 50px -12px rgba(42, 22, 48, 0.45);
        }

        .code-window .titlebar span {
            width: 10px;
            height: 10px;
            border-radius: 9999px;
            display: inline-block;
        }

        .step-circle {
            width: 48px;
            height: 48px;
            border-radius: 9999px;
            background: var(--deep);
            color: var(--ivory);
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            font-size: 18px;
        }
    </style>
</head>

<body class="bg-white antialiased">

    {{-- ══════════════ NAVBAR ══════════════ --}}
    <x-layout.header x-data="{ open: false }" x-on:keydown.escape.window="open = false">
        <nav class="hidden md:flex items-center gap-8 text-sm font-medium text-muted">
            @foreach ($navLinks as $href => $label)
                <a href="{{ $href }}" class="hover:text-brand transition">{{ $label }}</a>
            @endforeach
        </nav>

        <x-slot:end>
            <x-layout.language-switcher class="hidden md:flex" />

            @guest
                <div class="hidden md:flex items-center gap-3">
                    <a href="{{ route('login') }}" class="btn-ghost text-sm font-semibold px-3 py-2">
                        {{ __('welcome.nav.log_in') }}
                    </a>
                    <a href="{{ route('register') }}" class="btn-primary text-sm font-semibold px-5 py-2.5 rounded-lg">
                        {{ __('welcome.nav.get_started') }}
                    </a>
                </div>
            @endguest

            <x-layout.user-menu />

            {{-- Mobile menu toggle --}}
            <button
                type="button"
                x-on:click="open = ! open"
                x-bind:aria-expanded="open.toString()"
                aria-controls="mobile-menu"
                class="md:hidden inline-flex items-center justify-center rounded-lg p-2 text-brand hover-ivory transition"
            >
                <span class="sr-only" x-text="open ? @js(__('welcome.nav.close_menu')) : @js(__('welcome.nav.open_menu'))">
                    {{ __('welcome.nav.open_menu') }}
                </span>
                <svg x-show="! open" class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true">
                    <line x1="4" y1="6" x2="20" y2="6"/><line x1="4" y1="12" x2="20" y2="12"/><line x1="4" y1="18" x2="20" y2="18"/>
                </svg>
                <svg x-show="open" x-cloak class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true">
                    <line x1="6" y1="6" x2="18" y2="18"/><line x1="18" y1="6" x2="6" y2="18"/>
                </svg>
            </button>
        </x-slot:end>

        {{-- Mobile menu panel --}}
        <x-slot:after>
            <div
                id="mobile-menu"
                x-show="open"
                x-cloak
                x-transition.opacity
                x-on:click.outside="open = false"
                class="md:hidden border-t border-line bg-white px-6 pb-6 pt-4"
            >
                <nav class="flex flex-col gap-1 text-sm font-medium text-ink">
                    @foreach ($navLinks as $href => $label)
                        <a href="{{ $href }}" x-on:click="open = false" class="rounded-lg px-3 py-2.5 hover-ivory hover:text-brand transition">
                            {{ $label }}
                        </a>
                    @endforeach
                </nav>

                <div class="mt-4 flex flex-col gap-3">
                    @guest
                        <a href="{{ route('register') }}" class="btn-primary text-center text-sm font-semibold px-5 py-3 rounded-lg">
                            {{ __('welcome.nav.get_started') }}
                        </a>
                        <a href="{{ route('login') }}" class="btn-outline text-center text-sm font-semibold px-5 py-3 rounded-lg">
                            {{ __('welcome.nav.log_in') }}
                        </a>
                    @endguest

                    <x-layout.language-switcher class="self-start px-3 py-1" />
                </div>
            </div>
        </x-slot:after>
    </x-layout.header>

    {{-- ══════════════ HERO ══════════════ --}}
    <section class="bg-brand-ivory relative overflow-hidden">
        <div class="max-w-7xl mx-auto px-6 lg:px-10 py-16 lg:py-24 grid lg:grid-cols-2 gap-14 lg:gap-20 items-center">

            <div class="max-w-xl">
                <h1 class="text-4xl sm:text-5xl lg:text-[3.5rem] font-extrabold leading-[1.15] tracking-tight text-ink">
                    {{ __('welcome.hero.title') }}
                    <span class="text-brand">{{ __('welcome.hero.title_highlight') }}</span>
                </h1>

                <p class="mt-6 text-lg text-muted max-w-lg leading-8">
                    {{ __('welcome.hero.subtitle') }}
                </p>

                <div class="mt-8 flex flex-wrap gap-4">
                    @auth
                        <a href="{{ $dashboardUrl }}" class="btn-primary px-7 py-3.5 rounded-xl font-semibold text-sm shadow-lg shadow-[#502D55]/10 transition-all duration-200 hover:-translate-y-0.5 hover:shadow-xl">
                            {{ __('welcome.hero.continue') }}
                        </a>
                    @else
                        <a href="{{ route('register') }}" class="btn-primary px-7 py-3.5 rounded-xl font-semibold text-sm shadow-lg shadow-[#502D55]/10 transition-all duration-200 hover:-translate-y-0.5 hover:shadow-xl">
                            {{ __('welcome.hero.get_started') }}
                        </a>
                    @endauth

                    <a href="#how-it-works" class="btn-outline px-7 py-3.5 rounded-xl font-semibold text-sm transition-all duration-200 hover:-translate-y-0.5">
                        {{ __('welcome.hero.how_it_works') }}
                    </a>
                </div>
            </div>

            {{-- Code window mockup: the editor always reads left-to-right --}}
            <div id="demo" dir="ltr" class="code-window overflow-hidden rounded-2xl shadow-2xl shadow-[#502D55]/10 border border-[#502D55]/10">
                <x-home.code-workspace />
            </div>
        </div>
    </section>

    {{-- ══════════════ FEATURES ══════════════ --}}
    <section id="features" class="scroll-mt-20 max-w-7xl mx-auto px-6 lg:px-10 py-16 text-center">
        <h2 class="text-3xl sm:text-4xl font-extrabold text-ink">{{ __('welcome.features.heading') }}</h2>
        <p class="mt-3 text-muted max-w-xl mx-auto">{{ __('welcome.features.subheading') }}</p>

        <div class="mt-12 grid sm:grid-cols-2 lg:grid-cols-3 gap-6 text-start">
            @foreach ($features as $key => $icon)
                <div class="rounded-2xl border border-line p-6 hover:shadow-lg hover:-translate-y-0.5 transition">
                    <div class="feature-icon">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $icon !!}</svg>
                    </div>
                    <h3 class="mt-4 font-semibold text-ink">{{ __("welcome.features.{$key}.title") }}</h3>
                    <p class="mt-1.5 text-sm text-muted leading-relaxed">{{ __("welcome.features.{$key}.text") }}</p>
                </div>
            @endforeach
        </div>
    </section>

    {{-- ══════════════ STATS BAR ══════════════ --}}
    <section class="panel-dark">
        <dl class="max-w-4xl mx-auto px-6 lg:px-10 py-10 grid grid-cols-1 sm:grid-cols-3 gap-8 text-center text-white">
            @foreach ($stats as $key => $value)
                <div class="flex flex-col-reverse">
                    <dt class="mt-1 text-sm text-white/70">{{ __("welcome.stats.{$key}") }}</dt>
                    <dd class="text-3xl sm:text-4xl font-extrabold" dir="ltr">{{ $value }}</dd>
                </div>
            @endforeach
        </dl>
    </section>

    {{-- ══════════════ HOW IT WORKS ══════════════ --}}
    <section id="how-it-works" class="scroll-mt-20 bg-brand-ivory">
        <div class="max-w-5xl mx-auto px-6 lg:px-10 py-16 text-center">
            <h2 class="text-3xl sm:text-4xl font-extrabold text-ink">{{ __('welcome.how.heading') }}</h2>
            <p class="mt-3 text-muted">{{ __('welcome.how.subheading') }}</p>

            <ol class="mt-12 grid md:grid-cols-3 gap-10">
                @foreach (['pick', 'build', 'ship'] as $step)
                    <li class="flex flex-col items-center">
                        <div class="step-circle" aria-hidden="true">{{ $loop->iteration }}</div>
                        <h3 class="mt-4 font-semibold text-ink">{{ __("welcome.how.{$step}.title") }}</h3>
                        <p class="mt-1.5 text-sm text-muted leading-relaxed max-w-xs">{{ __("welcome.how.{$step}.text") }}</p>
                    </li>
                @endforeach
            </ol>
        </div>
    </section>

    {{-- ══════════════ ABOUT ══════════════ --}}
    @php
        $aboutPoints = [
            'beginners' => '<path d="M7 20h10"/><path d="M12 20v-8"/><path d="M12 12c0-4 3-6 7-6 0 4-3 6-7 6z"/><path d="M12 14c0-3-2-5-6-5 0 3 2 5 6 5z"/>',
            'bilingual' => '<path d="m5 8 6 6"/><path d="m4 14 6-6 2-3"/><path d="M2 5h12"/><path d="M7 2h1"/><path d="m22 22-5-10-5 10"/><path d="M14 18h6"/>',
            'practice' => '<path d="M12 20h9"/><path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L7 19l-4 1 1-4Z"/>',
        ];
    @endphp
    <section id="about" class="scroll-mt-20 bg-white">
        <div class="max-w-7xl mx-auto px-6 lg:px-10 py-16 lg:py-24 grid lg:grid-cols-[minmax(0,5fr)_minmax(0,6fr)] gap-12 lg:gap-20 items-center">

            {{-- The pitch: learning by building, not by watching --}}
            <div class="max-w-lg">
                <p class="text-xs font-bold uppercase tracking-[0.18em] text-[#935073]">{{ __('welcome.about.eyebrow') }}</p>
                <h2 class="mt-3 text-3xl sm:text-4xl font-extrabold tracking-tight leading-[1.15] text-ink">{{ __('welcome.about.heading') }}</h2>
                <p class="mt-5 text-lg text-muted leading-8">{{ __('welcome.about.text') }}</p>

                <div class="mt-8 rounded-2xl border border-line bg-brand-ivory p-5 space-y-3 text-sm">
                    <p class="flex items-center gap-3 text-muted">
                        <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full border border-line bg-white" aria-hidden="true">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><line x1="6" y1="6" x2="18" y2="18"/><line x1="18" y1="6" x2="6" y2="18"/></svg>
                        </span>
                        <span class="line-through decoration-[#935073]/50">{{ __('welcome.about.compare.before') }}</span>
                    </p>
                    <p class="flex items-center gap-3 font-semibold text-ink">
                        <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-brand-deep text-[#F8F4E9]" aria-hidden="true">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
                        </span>
                        {{ __('welcome.about.compare.after') }}
                    </p>
                </div>
            </div>

            {{-- Three reasons, each with a small proof of what it means in practice --}}
            <ul class="grid gap-5">
                @foreach ($aboutPoints as $point => $icon)
                    <li class="flex gap-5 rounded-2xl border border-line bg-white p-6 transition hover:-translate-y-0.5 hover:shadow-lg hover:shadow-[#502D55]/5">
                        <span class="feature-icon shrink-0" aria-hidden="true">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">{!! $icon !!}</svg>
                        </span>

                        <div class="min-w-0">
                            <h3 class="font-semibold text-ink">{{ __("welcome.about.points.{$point}.title") }}</h3>
                            <p class="mt-1.5 text-sm text-muted leading-relaxed">{{ __("welcome.about.points.{$point}.text") }}</p>

                            <div class="mt-3 flex flex-wrap gap-2 text-xs font-semibold">
                                @switch($point)
                                    @case('beginners')
                                        <span class="rounded-full bg-brand-ivory px-3 py-1 text-brand">{{ __('welcome.about.points.beginners.detail') }}</span>
                                        @break
                                    @case('bilingual')
                                        <span class="rounded-full bg-brand-ivory px-3 py-1 text-brand" lang="en" dir="ltr">English</span>
                                        <span class="rounded-full bg-brand-ivory px-3 py-1 text-brand" lang="ar" dir="rtl">العربية</span>
                                        @break
                                    @case('practice')
                                        <code class="rounded-md bg-[#2A1630] px-3 py-1 font-mono font-medium text-[#F6DBC0]" dir="ltr">&lt;h1&gt;{{ __('welcome.about.points.practice.detail') }}&lt;/h1&gt;</code>
                                        @break
                                @endswitch
                            </div>
                        </div>
                    </li>
                @endforeach
            </ul>
        </div>
    </section>

    {{-- ══════════════ CTA — the finished website, assembled stage by stage ══════════════ --}}
    @php
        $buildStages = ['navbar', 'hero', 'about', 'projects', 'contact', 'footer'];
    @endphp
    <section id="get-started" class="bg-brand-ivory">
        <div class="max-w-7xl mx-auto px-6 lg:px-10 py-20 lg:py-24 grid lg:grid-cols-[minmax(0,5fr)_minmax(0,6fr)] gap-14 lg:gap-20 items-center">

            <div class="max-w-lg">
                <h2 class="text-3xl sm:text-4xl lg:text-5xl font-extrabold tracking-tight leading-[1.15] text-ink">
                    @auth
                        {{ __('welcome.cta.heading_auth') }}
                    @else
                        {{ __('welcome.cta.heading') }}
                    @endauth
                </h2>

                <p class="mt-5 text-lg leading-8 text-muted">
                    @auth
                        {{ __('welcome.cta.text_auth') }}
                    @else
                        {{ __('welcome.cta.text') }}
                    @endauth
                </p>

                <div class="mt-8 flex flex-wrap gap-4">
                    @auth
                        <a href="{{ $dashboardUrl }}" class="btn-primary px-7 py-3.5 rounded-xl font-semibold text-sm shadow-lg shadow-[#502D55]/10">
                            {{ __('welcome.cta.button_auth') }}
                        </a>
                    @else
                        <a href="{{ route('register') }}" class="btn-primary px-7 py-3.5 rounded-xl font-semibold text-sm shadow-lg shadow-[#502D55]/10">
                            {{ __('welcome.cta.button') }}
                        </a>
                        <a href="{{ route('login') }}" class="btn-outline px-7 py-3.5 rounded-xl font-semibold text-sm">
                            {{ __('welcome.nav.log_in') }}
                        </a>
                    @endauth
                </div>
            </div>

            {{-- The portfolio a learner ends up with: one labelled block per stage --}}
            <figure class="build-preview" data-build aria-label="{{ __('welcome.cta.preview_label') }}">
                <div class="build-window">
                    <div class="build-chrome">
                        <span></span><span></span><span></span>
                        <span class="build-file" dir="ltr">index.html</span>
                    </div>

                    <ol class="build-page">
                        @foreach ($buildStages as $stage)
                            <li class="build-block build-{{ $stage }}" style="--step: {{ $loop->index }}">
                                <span class="build-tag">
                                    <span class="build-num">{{ $loop->iteration }}</span>
                                    {{ __("catalog.stages.{$stage}") }}
                                </span>

                                <div class="build-body" aria-hidden="true">
                                    @switch($stage)
                                        @case('navbar')
                                            <span class="wf-line wf-strong w-14"></span>
                                            <span class="flex gap-2"><span class="wf-line w-8"></span><span class="wf-line w-8"></span><span class="wf-line w-8"></span></span>
                                            @break
                                        @case('hero')
                                            <span class="flex flex-1 flex-col gap-2">
                                                <span class="wf-line wf-strong wf-thick w-3/4"></span>
                                                <span class="wf-line w-1/2"></span>
                                                <span class="wf-pill mt-1"></span>
                                            </span>
                                            @break
                                        @case('about')
                                            <span class="wf-circle"></span>
                                            <span class="flex flex-1 flex-col gap-2"><span class="wf-line w-full"></span><span class="wf-line w-5/6"></span><span class="wf-line w-2/3"></span></span>
                                            @break
                                        @case('projects')
                                            <span class="grid flex-1 grid-cols-3 gap-2"><span class="wf-tile"></span><span class="wf-tile"></span><span class="wf-tile"></span></span>
                                            @break
                                        @case('contact')
                                            <span class="wf-field flex-1"></span>
                                            <span class="wf-pill"></span>
                                            @break
                                        @case('footer')
                                            <span class="wf-line wf-light w-16"></span>
                                            <span class="flex gap-2"><span class="wf-line wf-light w-6"></span><span class="wf-line wf-light w-6"></span></span>
                                            @break
                                    @endswitch
                                </div>
                            </li>
                        @endforeach
                    </ol>
                </div>
            </figure>
        </div>
    </section>

    <script>
        // One orchestrated moment: the six stages fill in, in order, when the preview scrolls into view.
        document.addEventListener('DOMContentLoaded', () => {
            const preview = document.querySelector('[data-build]');

            if (! preview || ! ('IntersectionObserver' in window) || window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
                return;
            }

            preview.classList.add('is-pending');
            void preview.offsetWidth;
            preview.classList.add('is-armed');

            new IntersectionObserver((entries, observer) => {
                if (entries.some((entry) => entry.isIntersecting)) {
                    preview.classList.remove('is-pending');
                    observer.disconnect();
                }
            }, { threshold: 0.35 }).observe(preview);
        });
    </script>

    {{-- ══════════════ FOOTER ══════════════ --}}
    <x-layout.footer />

</body>

</html>
