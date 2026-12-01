<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title') · Aurie</title>
    <x-layout.favicons />

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Newsreader:wght@400;500;600&family=Tajawal:wght@400;500;700&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
    {{-- One code theme for the guide and the workspace (colours + JetBrains Mono) --}}
    <link rel="stylesheet" href="{{ asset('css/code-theme.css') }}">

    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: { deep: '#502D55', mauve: '#935073', peach: '#F6DBC0', ink: '#0F172A' },
                    fontFamily: {
                        serif: ['Newsreader', 'Georgia', 'serif'],
                        sans: ['Inter', 'system-ui', 'sans-serif'],
                    },
                },
            },
        };
    </script>
    <style>
        html[lang="ar"] body,
        html[lang="ar"] .font-serif { font-family: 'Tajawal', system-ui, sans-serif; }
    </style>
</head>
<body class="min-h-screen flex flex-col bg-[#FAFAFA] font-sans text-slate-600 antialiased">

<x-layout.header>
    <x-slot:start>
        @hasSection('back')
            <a href="@yield('back')" aria-label="{{ __('project.back') }}" class="text-slate-400 hover:text-deep">
                <svg class="h-5 w-5 rtl:rotate-180" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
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

        @yield('header_end')

        <x-layout.user-menu />
    </x-slot:end>
</x-layout.header>

<main class="flex-1">
    @yield('content')
</main>

{{-- Slim footer, except on full-screen working pages (guide, workspace) --}}
@unless (View::hasSection('no_footer'))
    <x-layout.app-footer :from="request()->routeIs('profile.*') ? 'profile' : 'dashboard'" />
@endunless

</body>
</html>