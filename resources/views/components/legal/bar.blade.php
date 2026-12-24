{{--
    The slim purple bar of the legal pages: once the reader scrolls past ~80px, the hero "collapses" into it.
    44px tall, sticky right under the (sticky, 64px) site header: page title on the start side, the three page icons
    on the end side, the current one in peach. It sits in a 0-height sticky wrapper, so it takes no room in the page
    and nothing below it jumps when it appears. Hidden (visibility + inert) until scrolled, so its links are not
    tabbable while invisible. Plain JS: a passive, rAF-throttled scroll listener.
    Usage (first thing in <main>): <x-legal.bar :origin="$origin" :title="$title" />
--}}
@props(['origin', 'title', 'tabs' => true])

@php
    $showTabs = $tabs;
    $tabs = $showTabs ? \App\Support\LegalPages::tabs($origin) : [];
@endphp

@once
    <style>
        .legal-bar-slot {
            position: sticky;
            top: 4rem;              /* right under the sticky 64px site header */
            z-index: 40;
            height: 0;              /* takes no room: the content never jumps */
        }

        .legal-bar {
            position: absolute;
            inset-inline: 0;
            top: 0;
            height: 3rem;           /* 48px, one row; no shadow under it */
            /* Same colours as the dark page header (.doc-band) along its top edge: lighter at the start side */
            background: linear-gradient(90deg, #3D2143 0%, #2A1630 72%);
            opacity: 0;
            visibility: hidden;
            transform: translateY(-0.375rem);
            transition: opacity 150ms ease, transform 150ms ease, visibility 0s linear 150ms;
        }

        [dir="rtl"] .legal-bar {
            background: linear-gradient(270deg, #3D2143 0%, #2A1630 72%);
        }

        .legal-bar.is-shown {
            opacity: 1;
            visibility: visible;
            transform: none;
            transition: opacity 150ms ease, transform 150ms ease, visibility 0s;
        }

        .legal-bar__link {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 2.25rem;
            height: 2.25rem;
            border-radius: 0.5rem;
            color: rgba(248, 244, 233, 0.75);
            transition: color 150ms ease, background-color 150ms ease;
        }

        .legal-bar__link:hover {
            color: #FFFFFF;
            background: rgba(255, 255, 255, 0.08);
        }

        .legal-bar__link[aria-current="page"] {
            color: #F6DBC0;
            background: rgba(246, 219, 192, 0.14);
        }

        .legal-bar__link:focus-visible {
            outline: 2px solid #F6DBC0;
            outline-offset: -2px;
        }

        @media (prefers-reduced-motion: reduce) {
            .legal-bar,
            .legal-bar.is-shown,
            .legal-bar__link {
                transition: none;
                transform: none;
            }
        }
    </style>
@endonce

<div class="legal-bar-slot">
    <div class="legal-bar" data-legal-bar inert>
        <div class="legal-container flex h-full items-center justify-between gap-4">
            <p class="truncate text-sm font-medium text-[#F8F4E9]">{{ $title }}</p>
            @if ($showTabs)
            <nav aria-label="{{ __('terms.legal_nav') }}" class="flex shrink-0 items-center gap-1">
                @foreach ($tabs as $index => $tab)
                    <a href="{{ $tab['url'] }}" class="legal-bar__link" data-legal-bar-link="{{ $index }}"
                        aria-label="{{ $tab['label'] }}" title="{{ $tab['label'] }}"
                        @if ($tab['current']) aria-current="page" @endif>
                        <svg class="h-[18px] w-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $tab['icon'] !!}</svg>
                    </a>
                @endforeach
            </nav>
            @endif
        </div>
    </div>
</div>
<script>
    (() => {
        const bar = document.currentScript.previousElementSibling.querySelector('[data-legal-bar]');
        const current = {{ (int) collect($tabs)->search(fn (array $tab) => $tab['current']) }};
        let ticking = false;
        let shown = false;

        const update = () => {
            ticking = false;
            // One bar at a time: show only once the hero and its hanging tab (with the bubble) are fully behind the bar
            const slot = document.querySelector('[data-legal-nav-slot]');
            const bubble = slot?.querySelector('[data-legal-bubble]');
            const hangBottom = Math.max(slot?.getBoundingClientRect().bottom ?? Infinity, bubble?.getBoundingClientRect().bottom ?? -Infinity);
            const show = hangBottom <= bar.parentElement.getBoundingClientRect().top + bar.offsetHeight;

            if (show === shown) {
                return;
            }

            shown = show;
            bar.classList.toggle('is-shown', show);
            bar.inert = ! show;
        };

        window.addEventListener('scroll', () => {
            if (! ticking) {
                ticking = true;
                requestAnimationFrame(update);
            }
        }, { passive: true });

        // A prerendered page has no scroll yet: check again when it is shown
        document.addEventListener('prerenderingchange', update, { once: true });
        // The hero is parsed after this script: check once the page is ready (and on resize, the hero height changes)
        document.addEventListener('DOMContentLoaded', update, { once: true });
        window.addEventListener('resize', update, { passive: true });

        // Same hand-off as the hero tabs: the next page slides its tab from this one
        bar.querySelectorAll('[data-legal-bar-link]').forEach((link) => link.addEventListener('click', () => {
            try {
                sessionStorage.setItem('aurie.legalNav.previous', String(current));
            } catch (error) {
                // storage blocked: no animation, links still work
            }
        }));
    })();
</script>
