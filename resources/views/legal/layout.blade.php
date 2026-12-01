{{--
    Document pages layout (Terms of Service / Privacy Policy / Contact).
    Child views provide:
        @section('title')
        @section('updated')   optional "Last updated" date
        @section('toc')       optional "On this page" items: <li><a href="#id">…</a></li>
        @section('content')   plain h2 / h3 / p / ul / ol / a — styled here, no classes needed
        @section('body')      optional: replaces the reading column with a full-width body
--}}

@php
    $isArabic = app()->getLocale() === 'ar';

    $documents = [
        'terms' => __('terms.terms_title'),
        'privacy' => __('privacy.privacy_title'),
        'contact' => __('contact.contact_title'),
    ];
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ $isArabic ? 'rtl' : 'ltr' }}">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title') · Aurie</title>
    <x-layout.favicons />

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Tajawal:wght@400;500;700;800&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <style>
        body {
            font-family: 'Inter', 'Tajawal', 'Segoe UI', sans-serif;
        }

        [dir="rtl"] body {
            font-family: 'Tajawal', 'Inter', 'Segoe UI', sans-serif;
        }

        /* Keep anchored sections and focused links clear of the sticky top bar */
        html {
            scroll-padding-top: 5.5rem;
        }

        @media (prefers-reduced-motion: no-preference) {
            html {
                scroll-behavior: smooth;
            }
        }

        /* One visible keyboard focus style for every link on the page */
        a:focus-visible,
        summary:focus-visible,
        button:focus-visible {
            outline: 2px solid #935073;
            outline-offset: 3px;
            border-radius: 4px;
        }

        .doc-band {
            background: radial-gradient(120% 120% at 0% 0%, #3D2143 0%, #2A1630 60%);
        }

        [dir="rtl"] .doc-band {
            background: radial-gradient(120% 120% at 100% 0%, #3D2143 0%, #2A1630 60%);
        }

        /* Peach focus ring stays visible on the dark band */
        .doc-band a:focus-visible {
            outline-color: #F6DBC0;
        }

        .doc-tabs {
            scrollbar-width: none;
        }

        .doc-tabs::-webkit-scrollbar {
            display: none;
        }
    </style>
</head>

<body class="min-h-screen flex flex-col bg-white text-[#2B1730] antialiased">

    <x-layout.header>
        <x-slot:end>
            <x-layout.language-switcher />

            @guest
                <a href="{{ route('login') }}" class="text-sm font-semibold text-[#502D55] hover:text-[#935073] transition-colors">
                    {{ __('welcome.nav.log_in') }}
                </a>
            @endguest

            <x-layout.user-menu />
        </x-slot:end>
    </x-layout.header>

    <main class="flex-1">

        {{-- Title band: the same deep purple treatment as the welcome page's dark sections --}}
        <div class="doc-band">
            <div class="max-w-6xl mx-auto px-6 lg:px-10 pt-10 lg:pt-14">
                {{-- Breadcrumb starts where the learner came from: Home (default), Login or Register (?from=) --}}
                @php $origin = \App\Support\LegalOrigin::fromRequest(request()); @endphp
                <nav aria-label="{{ __('terms.breadcrumb') }}" class="text-sm text-[#F8F4E9]/70">
                    <ol class="flex items-center gap-2">
                        <li><a href="{{ $origin->url() }}" class="hover:text-[#F6DBC0] transition-colors" data-breadcrumb-origin="{{ $origin->key }}">{{ $origin->label() }}</a></li>
                        <li aria-hidden="true" class="text-[#F8F4E9]/30">/</li>
                        <li aria-current="page" class="text-[#F6DBC0]">@yield('title')</li>
                    </ol>
                </nav>

                <h1 class="mt-4 text-4xl sm:text-5xl font-extrabold tracking-tight text-white">
                    @yield('title')
                </h1>

                @hasSection('updated')
                    <p class="mt-3 text-sm text-[#F8F4E9]/70">
                        {{ __('terms.last_updated') }}: <time>@yield('updated')</time>
                    </p>
                @endif

                <nav aria-label="{{ implode(' / ', $documents) }}" class="doc-tabs mt-10 -mx-6 px-6 flex gap-6 sm:gap-8 overflow-x-auto whitespace-nowrap text-sm font-medium">
                    @foreach ($documents as $routeName => $label)
                        @php $active = request()->routeIs($routeName); @endphp

                        <a
                            href="{{ route($routeName, $origin->query()) }}"
                            @if ($active) aria-current="page" @endif
                            class="shrink-0 border-b-2 pt-1 pb-4 transition-colors
                                {{ $active
                                    ? 'border-[#F6DBC0] text-[#F6DBC0]'
                                    : 'border-transparent text-[#F8F4E9]/70 hover:text-white' }}"
                        >
                            {{ $label }}
                        </a>
                    @endforeach
                </nav>
            </div>
        </div>

        @hasSection('body')
        {{-- Full-width body (e.g. the contact page's info + form columns) --}}
        <div class="max-w-6xl mx-auto px-6 lg:px-10 py-12 lg:py-16">
            @yield('body')
        </div>
        @else
        {{-- Reading area --}}
        <div class="max-w-6xl mx-auto px-6 lg:px-10 py-12 lg:py-16 @hasSection('toc') lg:grid lg:grid-cols-[15rem_minmax(0,1fr)] lg:gap-16 @endif">

            @hasSection('toc')
                <aside class="hidden lg:block">
                    <nav aria-label="{{ __('terms.on_this_page') }}" class="sticky top-24">
                        <p class="text-sm font-semibold text-[#2B1730]">{{ __('terms.on_this_page') }}</p>
                        <ol class="mt-4 space-y-2.5 border-s border-[#ECE4DC] text-sm leading-snug text-[#6E5B70] [&_a]:-ms-px [&_a]:block [&_a]:border-s [&_a]:border-transparent [&_a]:ps-4 [&_a:hover]:border-[#502D55] [&_a:hover]:text-[#502D55]">
                            @yield('toc')
                        </ol>
                    </nav>
                </aside>
            @endif

            @hasSection('toc')
                {{-- Mobile: the same section list, collapsed so the text comes first --}}
                <details class="lg:hidden mb-10 border-b border-[#ECE4DC] pb-4">
                    <summary class="cursor-pointer py-2 text-sm font-semibold text-[#2B1730]">{{ __('terms.on_this_page') }}</summary>
                    <ol class="mt-3 space-y-3 text-sm text-[#6E5B70] [&_a:hover]:text-[#502D55]">
                        @yield('toc')
                    </ol>
                </details>
            @endif

            <article
                class="max-w-[68ch] text-base leading-7 text-[#6E5B70]
                       [&_section]:scroll-mt-24
                       [&_section+section]:mt-12
                       [&_h2]:text-xl [&_h2]:font-bold [&_h2]:leading-snug [&_h2]:text-[#2B1730]
                       [&_h3]:mt-8 [&_h3]:font-semibold [&_h3]:text-[#2B1730]
                       [&_p]:mt-3
                       [&_ul]:mt-3 [&_ul]:list-disc [&_ul]:space-y-2 [&_ul]:ps-6
                       [&_ol]:mt-3 [&_ol]:list-decimal [&_ol]:space-y-2 [&_ol]:ps-6
                       [&_strong]:font-semibold [&_strong]:text-[#2B1730]
                       [&_a]:font-medium [&_a]:text-[#935073] [&_a]:underline [&_a]:underline-offset-4 [&_a:hover]:text-[#502D55]"
            >
                @yield('content')
            </article>
        </div>
        @endif
    </main>

    <x-layout.footer />

</body>

</html>
