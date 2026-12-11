{{--
    Document pages layout (Terms of Service / Privacy Policy / Contact): one base for all three.
    Child views provide:
        @section('title')
        @section('updated')   optional "Last updated" date
        @section('lead')      optional short hero line (pages without a date, e.g. Contact)
        $sections             optional: the page's sections (lang array of heading / toc / paragraphs):
                              rendered as numbered sections plus an "On this page" list of their short `toc` labels
        @section('body')      optional: a full-width body instead (e.g. the contact page's info + form columns)
    Speed: no Alpine/app.js here (nothing on these pages uses it), one font family per language,
    cross-document view transitions (the purple band stays put) and speculation rules that prerender
    the other two legal pages on hover/focus of their links. No JS router.
--}}

@php
    $isArabic = app()->getLocale() === 'ar';
    $origin = \App\Support\LegalOrigin::fromRequest(request());
    $pageTitle = trim($__env->yieldContent('title'));
    $sections = $sections ?? null;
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
    @if ($isArabic)
        <link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@400;500;700;800&display=swap" rel="stylesheet">
    @else
        <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @endif

    @vite(['resources/css/app.css'])

    {{-- Prerender the other two legal pages (same origin query, same language) when their links are hovered or focused --}}
    <script type="speculationrules">
        {!! json_encode(['prerender' => [['urls' => \App\Support\LegalPages::otherUrls($origin), 'eagerness' => 'moderate']]], JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}
    </script>

    <style>
        body {
            font-family: 'Inter', 'Tajawal', 'Segoe UI', sans-serif;
        }

        [dir="rtl"] body {
            font-family: 'Tajawal', 'Inter', 'Segoe UI', sans-serif;
        }

        /* One centred column for the hero text, the tab nav, the table of contents and the content */
        .legal-container {
            width: 100%;
            max-width: 70rem;
            margin-inline: auto;
            padding-inline: 1.5rem;
        }

        @media (prefers-reduced-motion: no-preference) {
            html {
                scroll-behavior: smooth;
            }

            /* Moving between the legal pages: the purple band and the header stay still, only the content changes */
            @view-transition {
                navigation: auto;
            }
        }

        body > header {
            view-transition-name: site-header;
        }

        .doc-band {
            view-transition-name: legal-hero;
        }

        .legal-bar {
            view-transition-name: legal-bar;
        }

        ::view-transition-group(*),
        ::view-transition-old(*),
        ::view-transition-new(*) {
            animation-duration: 150ms;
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

        /* Peach focus ring stays visible on the dark band (the legal nav sets its own) */
        .doc-band a:not(.legal-nav__tab):focus-visible {
            outline-color: #F6DBC0;
        }

        .legal-toc summary::-webkit-details-marker {
            display: none;
        }

        .legal-toc[open] .legal-toc__chevron {
            transform: rotate(180deg);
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

        {{-- Past ~80px of scroll the hero "collapses" into this slim sticky bar (takes no room, nothing jumps) --}}
        <x-legal.bar :origin="$origin" :title="$pageTitle" />

        {{-- Title band: full-width purple, its content in the centred container --}}
        <div class="doc-band">
            <div class="legal-container pt-10 pb-10 lg:pt-14 lg:pb-12">
                {{-- Breadcrumb starts where the learner came from: Home (default), Login or Register (?from=) --}}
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

                {{-- Pages without a date (Contact) put one short line here, so every hero has the same height --}}
                @hasSection('lead')
                    <p class="mt-3 text-sm text-[#F8F4E9]/70" data-legal-lead>@yield('lead')</p>
                @endif
            </div>
        </div>

        {{-- The legal nav hangs down from the hero like a tab, on the container's start edge --}}
        <div class="legal-container" data-legal-nav-slot>
            <x-legal.nav :origin="$origin" />
        </div>

        @hasSection('body')
            {{-- Full-width body (e.g. the contact page's info + form columns) --}}
            <div class="legal-container pt-14 pb-12 lg:pt-16 lg:pb-16">
                @yield('body')
            </div>
        @else
            {{-- Reading area: the table of contents on the start side, the text next to it --}}
            <div @class([
                'legal-container pt-14 pb-12 lg:pt-16 lg:pb-16',
                'lg:grid lg:grid-cols-[13rem_minmax(0,1fr)] lg:gap-14' => $sections,
            ])>
                @if ($sections)
                    @php
                        $tocLink = 'block py-[5px] text-[13px] leading-snug text-[#6E5B70] transition-colors hover:text-[#502D55] aria-[current=location]:font-medium aria-[current=location]:text-[#502D55]';
                    @endphp

                    <aside class="hidden lg:block">
                        <nav aria-label="{{ __('terms.on_this_page') }}" class="sticky top-[7.5rem]" data-toc>
                            <p class="text-[11px] font-medium text-[#6E5B70]">{{ __('terms.on_this_page') }}</p>
                            <ol class="mt-2 border-s border-[#ECE4DC]">
                                @foreach ($sections as $section)
                                    <li>
                                        <a href="#section-{{ $loop->iteration }}" data-toc-link
                                            class="-ms-px border-s-2 border-transparent ps-3 aria-[current=location]:border-[#502D55] {{ $tocLink }}"
                                            @if ($loop->first) aria-current="location" @endif>{{ $section['toc'] }}</a>
                                    </li>
                                @endforeach
                            </ol>
                        </nav>
                    </aside>

                    {{-- Narrow screens: the same list, collapsed at the top of the text --}}
                    <details class="legal-toc mb-8 rounded-lg border border-[#ECE4DC] lg:hidden" data-toc-mobile>
                        <summary class="flex min-h-[44px] cursor-pointer list-none items-center justify-between gap-3 px-4 text-[13px] font-medium text-[#2B1730]">
                            {{ __('terms.on_this_page') }}
                            <svg class="legal-toc__chevron h-4 w-4 shrink-0 text-[#6E5B70] transition-transform" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="6 9 12 15 18 9"/></svg>
                        </summary>
                        <ol class="border-t border-[#ECE4DC] px-4 py-2">
                            @foreach ($sections as $section)
                                <li><a href="#section-{{ $loop->iteration }}" data-toc-link class="{{ $tocLink }}">{{ $section['toc'] }}</a></li>
                            @endforeach
                        </ol>
                    </details>
                @endif

                <article
                    class="max-w-[68ch] text-base leading-7 text-[#6E5B70]
                           [&_section]:scroll-mt-[7.75rem]
                           [&_section+section]:mt-12
                           [&_h2]:text-xl [&_h2]:font-bold [&_h2]:leading-snug [&_h2]:text-[#2B1730]
                           [&_h3]:mt-8 [&_h3]:font-semibold [&_h3]:text-[#2B1730]
                           [&_p]:mt-3
                           [&_ul]:mt-3 [&_ul]:list-disc [&_ul]:space-y-2 [&_ul]:ps-6
                           [&_ol]:mt-3 [&_ol]:list-decimal [&_ol]:space-y-2 [&_ol]:ps-6
                           [&_strong]:font-semibold [&_strong]:text-[#2B1730]
                           [&_a]:font-medium [&_a]:text-[#935073] [&_a]:transition-colors [&_a:hover]:text-[#502D55]"
                >
                    @if ($sections)
                        {{-- The headings keep their numbers and full titles; the list above uses the short labels --}}
                        @foreach ($sections as $section)
                            <section id="section-{{ $loop->iteration }}" data-toc-section tabindex="-1" class="focus:outline-none">
                                <h2>{{ $section['heading'] }}</h2>
                                @foreach ($section['paragraphs'] as $paragraph)
                                    <p>{{ $paragraph }}</p>
                                @endforeach
                            </section>
                        @endforeach
                    @endif

                    @yield('content')
                </article>
            </div>
        @endif
    </main>

    <x-layout.footer />

    @if ($sections)
        <script>
            // "On this page": the section being read is highlighted (IntersectionObserver); a click scrolls to it
            (() => {
                const links = [...document.querySelectorAll('[data-toc-link]')];
                const sections = [...document.querySelectorAll('[data-toc-section]')];
                const mobile = document.querySelector('[data-toc-mobile]');
                const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
                const offset = 140; // header 64 + slim bar 44 + a little air

                const setActive = (id) => links.forEach((link) => {
                    if (link.hash === `#${id}`) {
                        link.setAttribute('aria-current', 'location');
                    } else {
                        link.removeAttribute('aria-current');
                    }
                });

                const pick = () => {
                    // At the very bottom the short last section can never reach the top: it is the one being read
                    if (window.innerHeight + window.scrollY >= document.documentElement.scrollHeight - 4) {
                        setActive(sections[sections.length - 1].id);

                        return;
                    }

                    let id = sections[0].id;
                    sections.forEach((section) => {
                        if (section.getBoundingClientRect().top <= offset) {
                            id = section.id;
                        }
                    });
                    setActive(id);
                };

                const observer = new IntersectionObserver(pick, { rootMargin: `-${offset}px 0px -55% 0px` });
                sections.forEach((section) => observer.observe(section));
                window.addEventListener('scrollend', pick, { passive: true });

                links.forEach((link) => link.addEventListener('click', (event) => {
                    const target = document.getElementById(link.hash.slice(1));

                    if (! target) {
                        return;
                    }

                    event.preventDefault();

                    // Close the mobile list first: it changes the page height, so scroll only after that
                    if (mobile) {
                        mobile.open = false;
                    }

                    target.scrollIntoView({ behavior: reduced ? 'auto' : 'smooth', block: 'start' });
                    target.focus({ preventScroll: true });
                    history.pushState(null, '', link.hash);
                    setActive(target.id);
                }));

                pick();
            })();
        </script>
    @endif
</body>

</html>
