{{--
    Document pages layout (Terms of Service / Privacy Policy / Contact): one base for all three.
    Child views provide:
        @section('title')
        @section('updated')   optional "Last updated" date
        @section('lead')      optional short hero line (pages without a date, e.g. Contact)
        $sections             optional: the page's sections (lang array of heading / toc / paragraphs):
                              a section may also hold intro / steps (numbered) / image + alt (public/images/guide) / faq
        $legalNav             optional: false hides the Terms / Privacy / Contact icon tabs (the User Guide page)
        @section('top')       optional: full-width block above the reading area (the guide's video)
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
    $legalNav = $legalNav ?? true;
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

    @vite('resources/css/learner.css')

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

        /* The side section list from 900px: a timeline. A thin line on the start side through one dot per item (centred on its
           row); the current item has a filled plum dot and darker, medium text; items already read are lighter */
        /* The list fills the column's height: the rows spread evenly (at least 0.75rem apart), the last one at the bottom */
        .legal-timeline {
            position: relative;
            display: flex;
            flex: 1;
            flex-direction: column;
            justify-content: space-between;
            gap: 0.75rem;
        }

        /* One line from the first dot to the last (half a row in from each end) */
        .legal-timeline::before {
            content: "";
            position: absolute;
            inset-block: 0.59rem;
            inset-inline-start: calc(0.375rem - 0.5px);
            width: 1px;
            background: rgba(110, 91, 112, 0.3);
        }

        .legal-timeline__link {
            position: relative;
            display: block;
            padding-inline-start: 1.5rem;
            font-size: 13px;
            line-height: 1.45;
            color: #6E5B70;
            transition: color 150ms ease;
        }

        .legal-timeline__link::before {
            content: "";
            position: absolute;
            top: 50%;
            inset-inline-start: 0;
            width: 0.75rem;
            height: 0.75rem;
            border: 1.5px solid rgba(110, 91, 112, 0.55);
            border-radius: 9999px;
            background: #fff;
            transform: translateY(-50%) scale(0.75);
            transition: background-color 150ms ease, border-color 150ms ease;
        }

        .legal-timeline__link[data-read] {
            color: rgba(110, 91, 112, 0.88); /* lighter, still 4.6:1 on white */
        }

        .legal-timeline__link[aria-current="location"] {
            font-weight: 500;
            color: #2B1730;
        }

        .legal-timeline__link[aria-current="location"]::before {
            border-color: #502D55;
            background: #502D55;
        }

        .legal-timeline__link:hover {
            color: #2B1730;
        }

        @media (prefers-reduced-motion: reduce) {
            .legal-timeline__link,
            .legal-timeline__link::before {
                transition: none;
            }
        }

        /* Narrow screens (under 900px): the section list opens as a bottom sheet from the floating "Contents" pill */
        .legal-sheet {
            margin: auto 0 0;
            width: 100%;
            max-width: 100%;
            max-height: min(75vh, 34rem);
            padding: 0;
            border: 0;
            border-radius: 1rem 1rem 0 0;
            background: #fff;
            color: #2B1730;
            box-shadow: 0 -10px 30px -12px rgba(43, 23, 48, 0.35);
        }

        .legal-sheet[open] {
            display: flex;
            flex-direction: column;
        }

        .legal-sheet::backdrop {
            background: rgba(43, 23, 48, 0.45);
        }

        @media (prefers-reduced-motion: no-preference) {
            .legal-sheet[open] {
                animation: legal-sheet-in 200ms ease-out;
            }

            @keyframes legal-sheet-in {
                from {
                    transform: translateY(100%);
                }
            }
        }

        @media (min-width: 900px) {
            .legal-sheet {
                display: none !important;
            }
        }
    </style>
</head>

<body class="min-h-screen flex flex-col bg-white text-[#2B1730] antialiased">
    <x-layout.skip-link />

    {{-- Solid dark header in the page header's colours: the top bar and the dark hero below it read as one block
         (solid, not see-through: the hero scrolling under a blurred header left a shape behind it) --}}
    <x-layout.header dark>
        <x-slot:end>
            <x-layout.language-switcher dark />

            @guest
                <a href="{{ route('login') }}" class="text-sm font-semibold text-[#F8F4E9] transition-colors hover:text-[#F6DBC0] focus-visible:rounded focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#F6DBC0]">
                    {{ __('welcome.nav.log_in') }}
                </a>
            @endguest

            <x-layout.user-menu dark />
        </x-slot:end>
    </x-layout.header>

    <main id="main-content" tabindex="-1" class="flex-1 focus:outline-none">

        {{-- Past ~80px of scroll the hero "collapses" into this slim sticky bar (takes no room, nothing jumps) --}}
        <x-legal.bar :origin="$origin" :title="$pageTitle" :tabs="$legalNav" />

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
            @if ($legalNav)
                <x-legal.nav :origin="$origin" />
            @endif
        </div>

        @hasSection('top')
            <div class="legal-container pt-10 lg:pt-12">
                @yield('top')
            </div>
        @endif

        @hasSection('body')
            {{-- Full-width body (e.g. the contact page's info + form columns) --}}
            <div class="legal-container pt-14 pb-12 lg:pt-16 lg:pb-16">
                @yield('body')
            </div>
        @else
            {{-- Reading area: the table of contents on the start side, the text next to it --}}
            <div @class([
                'legal-container pt-14 pb-12 lg:pt-16 lg:pb-16',
                'min-[900px]:grid min-[900px]:grid-cols-[13rem_minmax(0,1fr)] min-[900px]:gap-14' => $sections,
                // Below 900px the floating Contents button (60px from the bottom) never covers the last line
                'max-[899px]:pb-24' => $sections,
            ])>
                @if ($sections)
                    {{-- The column sticks under the slim bar and fills the screen height below it (2rem air at the bottom);
                         the list spreads over that height, and scrolls inside it on a very short screen --}}
                    <aside class="sticky top-[7.5rem] -mx-1 hidden h-[calc(100dvh-9.5rem)] self-start overflow-y-auto p-1 min-[900px]:block" data-toc-aside>
                        <nav aria-label="{{ __('terms.on_this_page') }}" class="flex h-full flex-col" data-toc>
                            <p class="text-[11px] font-medium text-[#6E5B70]">{{ __('terms.on_this_page') }}</p>
                            <ol class="legal-timeline mt-2" data-toc-timeline>
                                @foreach ($sections as $section)
                                    <li>
                                        <a href="#section-{{ $loop->iteration }}" data-toc-link class="legal-timeline__link"
                                            @if ($loop->first) aria-current="location" @endif>{{ $section['toc'] }}</a>
                                    </li>
                                @endforeach
                            </ol>
                        </nav>
                    </aside>

                    {{-- Narrow screens (under 900px): a floating "Contents" pill on the start side opens the same list as a bottom sheet --}}
                    <button type="button" data-toc-fab aria-haspopup="dialog" aria-expanded="false" aria-controls="toc-sheet"
                        class="fixed bottom-[calc(1rem+env(safe-area-inset-bottom))] start-4 z-40 inline-flex min-h-[44px] items-center gap-2 rounded-full bg-[#502D55] px-4 text-sm font-semibold text-white shadow-[0_8px_20px_-6px_rgba(43,23,48,0.5)] transition-colors hover:bg-[#3F2244] min-[900px]:hidden">
                        <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="9" y1="6" x2="20" y2="6"/><line x1="9" y1="12" x2="20" y2="12"/><line x1="9" y1="18" x2="20" y2="18"/><circle cx="4.5" cy="6" r="1"/><circle cx="4.5" cy="12" r="1"/><circle cx="4.5" cy="18" r="1"/></svg>
                        {{ __('terms.contents') }}
                    </button>

                    <dialog id="toc-sheet" class="legal-sheet" aria-labelledby="toc-sheet-title" data-toc-sheet>
                        <button type="button" data-toc-sheet-close aria-label="{{ __('terms.close_contents') }}"
                            class="flex h-11 w-full shrink-0 items-center justify-center">
                            <span class="h-1 w-10 rounded-full bg-[#D9CCC0]" aria-hidden="true"></span>
                        </button>
                        <p id="toc-sheet-title" class="shrink-0 px-5 text-[11px] font-medium text-[#6E5B70]">{{ __('terms.on_this_page') }}</p>
                        <ol class="mt-1 overflow-y-auto overscroll-contain px-3 pb-[calc(1rem+env(safe-area-inset-bottom))]">
                            @foreach ($sections as $section)
                                <li>
                                    <a href="#section-{{ $loop->iteration }}" data-toc-link
                                        class="flex min-h-[44px] items-center rounded-lg px-3 text-[15px] text-[#6E5B70] transition-colors hover:text-[#502D55] aria-[current=location]:bg-[#F8F4E9] aria-[current=location]:font-semibold aria-[current=location]:text-[#502D55]"
                                        @if ($loop->first) aria-current="location" @endif>{{ $section['toc'] }}</a>
                                </li>
                            @endforeach
                        </ol>
                    </dialog>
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
                                @foreach ($section['paragraphs'] ?? [] as $paragraph)
                                    <p>{{ $paragraph }}</p>
                                @endforeach
                                @include('legal.partials.guide-section', ['section' => $section])
                            </section>
                        @endforeach
                    @endif

                    @yield('content')
                </article>
            </div>
        @endif
    </main>

    <x-layout.footer :clear-contents-button="(bool) $sections" />

    @if ($sections)
        <script>
            // "On this page": the section being read is highlighted (IntersectionObserver); a click scrolls to it
            (() => {
                const links = [...document.querySelectorAll('[data-toc-link]')];
                const sections = [...document.querySelectorAll('[data-toc-section]')];
                const fab = document.querySelector('[data-toc-fab]');
                const sheet = document.querySelector('[data-toc-sheet]');
                let picking = false;
                const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
                const offset = 140; // header 64 + slim bar 48 + a little air

                const order = (hash) => sections.findIndex((section) => `#${section.id}` === hash);

                // The current item, and on the desktop timeline the items above it as "read"
                const setActive = (id) => {
                    const current = order(`#${id}`);

                    links.forEach((link) => {
                        if (link.hash === `#${id}`) {
                            link.setAttribute('aria-current', 'location');
                        } else {
                            link.removeAttribute('aria-current');
                        }

                        if (link.closest('[data-toc-timeline]')) {
                            link.toggleAttribute('data-read', order(link.hash) < current);
                        }
                    });
                };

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

                    // From the sheet: close it (and unlock the page) before scrolling; focus goes to the section, not the pill
                    if (sheet?.open) {
                        picking = true;
                        closeSheet();
                    }

                    target.scrollIntoView({ behavior: reduced ? 'auto' : 'smooth', block: 'start' });
                    target.focus({ preventScroll: true });
                    history.pushState(null, '', link.hash);
                    setActive(target.id);
                }));

                // The bottom sheet: open from the pill; Escape, the handle or a click outside it closes it
                function closeSheet() {
                    document.documentElement.style.overflow = '';
                    sheet.close();
                }

                if (fab && sheet) {
                    fab.addEventListener('click', () => {
                        document.documentElement.style.overflow = 'hidden'; // the page behind does not scroll
                        sheet.showModal();
                        fab.setAttribute('aria-expanded', 'true');
                        (sheet.querySelector('[data-toc-link][aria-current]') ?? sheet.querySelector('[data-toc-link]'))?.focus();
                    });

                    sheet.querySelector('[data-toc-sheet-close]').addEventListener('click', closeSheet);

                    sheet.addEventListener('click', (event) => {
                        const box = sheet.getBoundingClientRect();

                        if (event.target === sheet && event.clientY < box.top) {
                            closeSheet();
                        }
                    });

                    // Escape (native "cancel") and every other close: reset the pill, and give it focus back
                    sheet.addEventListener('close', () => {
                        document.documentElement.style.overflow = '';
                        fab.setAttribute('aria-expanded', 'false');

                        if (! picking) {
                            fab.focus();
                        }

                        picking = false;
                    });

                    // Widened past 900px while open: the sheet is hidden there, so close it
                    window.matchMedia('(min-width: 900px)').addEventListener('change', (query) => {
                        if (query.matches && sheet.open) {
                            closeSheet();
                        }
                    });
                }

                pick();
            })();
        </script>
    @endif
</body>

</html>
