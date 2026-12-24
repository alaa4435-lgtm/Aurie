<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title') · Aurie</title>
    <x-layout.favicons />
    {{-- Ctrl+S / ⌘S presses the page's save button, on every page --}}
    <script src="{{ asset('js/save-shortcut.js') }}" defer></script>
    <script src="{{ asset('js/auto-dismiss.js') }}" defer></script>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Newsreader:wght@400;500;600&family=Tajawal:wght@400;500;700&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
    {{-- One code theme for the guide and the workspace (colours + JetBrains Mono) --}}
    <link rel="stylesheet" href="{{ asset('css/code-theme.css') }}?v={{ filemtime(public_path('css/code-theme.css')) }}">

    {{-- Built Tailwind (tailwind.learner.config.js): no run-time CDN --}}
    @vite('resources/css/learner.css')
    <style>
        html[lang="ar"] body,
        html[lang="ar"] .font-serif { font-family: 'Tajawal', system-ui, sans-serif; }
    </style>
</head>
<body class="min-h-screen flex flex-col bg-[#FAFAFA] font-sans text-[#6E5B70] antialiased">
<x-layout.skip-link />

{{-- Focus pages (the stage guide player) draw their own slim top bar instead --}}
@unless (View::hasSection('focus'))
<x-layout.header>
    <x-slot:start>
        @hasSection('back')
            <a href="@yield('back')" aria-label="{{ __('project.back') }}" class="text-[#6E5B70] transition-colors hover:text-[#502D55]">
                <svg class="h-5 w-5 rtl:rotate-180" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <line x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/>
                </svg>
            </a>
        @endif
    </x-slot:start>

    @hasSection('header_start')
        <x-slot:brand>
            @yield('header_start')
        </x-slot:brand>
    @endif

    <x-slot:end>
        <x-layout.language-switcher />

        {{-- Help: the User Guide, the breadcrumb leads back to the dashboard --}}
        <a href="{{ route('guide', ['from' => 'dashboard']) }}" aria-label="{{ __('guide.help_link') }}" title="{{ __('guide.help_link') }}" data-help-link
            class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-full border border-[#ECE4DC] bg-white text-sm font-semibold text-[#502D55] transition-colors hover:border-[#935073] hover:text-[#935073] focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#935073]">?</a>

        @yield('header_end')

        <x-layout.user-menu />
    </x-slot:end>
</x-layout.header>
@endunless

<main id="main-content" tabindex="-1" class="flex-1 focus:outline-none">
    @yield('content')
</main>

{{-- Slim footer, except on full-screen working pages (guide, workspace) --}}
@unless (View::hasSection('no_footer'))
    <x-layout.app-footer :from="request()->routeIs('profile.*') ? 'profile' : 'dashboard'" />
@endunless

</body>
</html>