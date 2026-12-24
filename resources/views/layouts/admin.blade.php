<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex">
    <title>@yield('title') | {{ __('admin.title') }} · Aurie</title>
    <x-layout.favicons />
    {{-- Ctrl+S / ⌘S presses the page's save button, on every page --}}
    <script src="{{ asset('js/save-shortcut.js') }}" defer></script>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Newsreader:wght@400;500;600&family=Tajawal:wght@400;500;700&display=swap" rel="stylesheet">

    {{-- Same built Tailwind as the learner pages (tailwind.learner.config.js scans every view) --}}
    @vite('resources/css/learner.css')
    <style>
        html[lang="ar"] body,
        html[lang="ar"] .font-serif { font-family: 'Tajawal', system-ui, sans-serif; }
    </style>
</head>
<body class="flex min-h-screen flex-col bg-[#FAFAFA] font-sans text-[#6E5B70] antialiased">
    <x-layout.skip-link />

@php
    // [route name, pattern for the active state, label, icon path(s)]
    $sections = [
        ['admin.dashboard', 'admin.dashboard', __('admin.nav.overview'), '<rect x="3" y="3" width="7" height="9" rx="1"/><rect x="14" y="3" width="7" height="5" rx="1"/><rect x="14" y="12" width="7" height="9" rx="1"/><rect x="3" y="16" width="7" height="5" rx="1"/>'],
        ['admin.users.index', 'admin.users.*', __('admin.nav.users'), '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>'],
        ['admin.activity.index', 'admin.activity.*', __('admin.nav.activity'), '<polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/>'],
        ['admin.content.index', 'admin.content.*', __('admin.nav.content'), '<path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"/><path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"/>'],
        ['admin.messages.index', 'admin.messages.*', __('admin.nav.messages'), '<path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/>'],
        ['admin.settings.edit', 'admin.settings.*', __('admin.nav.settings'), '<circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 1 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06A1.65 1.65 0 0 0 4.68 15a1.65 1.65 0 0 0-1.51-1H3a2 2 0 1 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06A1.65 1.65 0 0 0 9 4.68a1.65 1.65 0 0 0 1-1.51V3a2 2 0 1 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06A1.65 1.65 0 0 0 19.4 9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 1 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/>'],
    ];
@endphp

<x-layout.header>
    <x-slot:brand>
        <span class="inline-flex items-center rounded-[6px] bg-[#4f2d52] px-[9px] py-1 text-[10px] font-semibold uppercase leading-none tracking-[0.14em] text-white rtl:normal-case rtl:tracking-normal" data-area-chip>{{ __('admin.chip') }}</span>
    </x-slot:brand>

    <x-slot:end>
        <x-layout.language-switcher />
        <x-layout.user-menu />
    </x-slot:end>
</x-layout.header>

<div class="mx-auto flex w-full max-w-7xl flex-1 flex-col gap-6 px-4 py-6 sm:px-6 lg:flex-row lg:gap-10 lg:px-10 lg:py-10">
    {{-- Side nav: a scrolling row on phones, a column from lg --}}
    <aside class="shrink-0 lg:w-56">
        <nav aria-label="{{ __('admin.nav.label') }}" class="-mx-4 overflow-x-auto px-4 sm:mx-0 sm:px-0 lg:sticky lg:top-24">
            <ul class="flex gap-1 lg:flex-col">
                @foreach ($sections as [$route, $pattern, $label, $icon])
                    @php $active = request()->routeIs($pattern); @endphp
                    <li class="shrink-0">
                        <a href="{{ route($route) }}"
                           @if ($active) aria-current="page" @endif
                           @class([
                               'flex min-h-[44px] items-center gap-3 whitespace-nowrap rounded-lg px-3 text-sm transition-colors focus-visible:outline focus-visible:outline-2 focus-visible:outline-[#935073]',
                               'bg-[#502D55] font-semibold text-white' => $active,
                               'text-[#6E5B70] hover:bg-[#F8F4E9] hover:text-[#502D55]' => ! $active,
                           ])>
                            <svg class="h-[18px] w-[18px] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $icon !!}</svg>
                            <span>{{ $label }}</span>
                            @if ($route === 'admin.messages.index' && $unreadMessages > 0)
                                <span @class([
                                    'ms-auto rounded-md px-1.5 py-0.5 text-[11px] font-bold leading-none',
                                    'bg-white text-[#502D55]' => $active,
                                    'bg-[#F6DBC0] text-[#502D55]' => ! $active,
                                ]) data-unread-count>
                                    {{ $unreadMessages }}<span class="sr-only"> ({{ __('admin.nav.unread', ['count' => $unreadMessages]) }})</span>
                                </span>
                            @endif
                        </a>
                    </li>
                @endforeach
            </ul>
        </nav>
    </aside>

    <main id="main-content" tabindex="-1" class="min-w-0 flex-1 focus:outline-none">
        @if (session('status'))
            <div role="status" class="mb-6 flex items-center gap-3 rounded-xl border border-[#ECE4DC] bg-[#F8F4E9] px-4 py-3 text-sm font-medium text-[#2B1730]" data-flash>
                <svg class="h-5 w-5 shrink-0 text-[#166534]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
                {{ session('status') }}
            </div>
        @endif

        @yield('content')
    </main>
</div>

<x-layout.app-footer from="dashboard" />

{{-- A short message after a save: session('toast'). The script fills it in, so screen readers announce it --}}
@if (session('toast'))
    <div role="status" class="pointer-events-none fixed inset-x-0 bottom-6 z-50 flex justify-center px-4" data-toast="{{ session('toast') }}"></div>
    <template id="toast-template">
        <p class="flex items-center gap-2 rounded-lg bg-[#2A1630] px-4 py-3 text-sm font-semibold text-[#F8F4E9] shadow-lg">
            <svg class="h-4 w-4 shrink-0 text-[#F6DBC0]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="20 6 9 17 4 12"/></svg>
            <span data-toast-text></span>
        </p>
    </template>
    <script>
        window.addEventListener('load', function () {
            const toast = document.querySelector('[data-toast]');
            const message = document.getElementById('toast-template').content.cloneNode(true);

            message.querySelector('[data-toast-text]').textContent = toast.dataset.toast;
            toast.append(message);
            setTimeout(() => toast.remove(), 4000);
        });
    </script>
@endif

{{-- Confirm dialogs (x-admin.confirm): a button with data-open-dialog="<id>" opens <dialog id="<id>"> --}}
<script>
    (function () {
        document.addEventListener('click', function (event) {
            const opener = event.target.closest('[data-open-dialog]');

            if (opener) {
                document.getElementById(opener.dataset.openDialog)?.showModal();

                return;
            }

            if (event.target.closest('[data-close-dialog]')) {
                event.target.closest('dialog')?.close();

                return;
            }

            // A click on the backdrop (the dialog itself, outside its card) closes it
            if (event.target instanceof HTMLDialogElement) {
                event.target.close();
            }
        });
    })();
</script>
@stack('scripts')
</body>
</html>
