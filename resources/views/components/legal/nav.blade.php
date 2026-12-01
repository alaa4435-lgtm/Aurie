{{--
    Legal pages nav (Terms / Privacy / Contact): an icon-only TAB that hangs down from the purple hero.
    The bar is the hero's own colour (#2A1630, the hero's bottom edge), straight on top and flush with the hero,
    rounded at the bottom, with small curved corners where it meets the hero, so the hero seems to continue into it.
    The active tab is a plum circle (peach icon, white ring) hanging from a notch in the bar's bottom edge onto the
    white page; its icon drops into the circle. Inactive icons are ivory on the purple.
    - Tabs come from ONE array below (route, lang key, icon). Adding a page = adding one item.
    - Position = CSS variables: --legal-i (active index, registered with @property so it can animate),
      --legal-count, equal --legal-tab widths, calc(). --legal-dir flips the slide in RTL.
    - Full page loads: a click stores the current index in sessionStorage; the next page starts the bubble there
      and slides it to its own tab (350ms ease). No stored value, reduced motion or no JS: no animation.
    Usage (right after the hero, so the bar touches it): <x-legal.nav :origin="$origin" />
--}}
@props(['origin'])

@php
    $tabs = [
        ['route' => 'terms', 'label' => 'terms.terms_title', 'icon' => '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="8" y1="13" x2="16" y2="13"/><line x1="8" y1="17" x2="13" y2="17"/>'],
        ['route' => 'privacy', 'label' => 'privacy.privacy_title', 'icon' => '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><polyline points="9 12 11 14 15 10"/>'],
        ['route' => 'contact', 'label' => 'contact.contact_title', 'icon' => '<rect x="2" y="4" width="20" height="16" rx="2"/><path d="m22 6-10 7L2 6"/>'],
    ];

    $activeIndex = collect($tabs)->search(fn (array $tab) => request()->routeIs($tab['route']));
    $activeIndex = $activeIndex === false ? -1 : $activeIndex;
@endphp

@once
    <style>
        @property --legal-i {
            syntax: '<number>';
            inherits: true;
            initial-value: 0;
        }

        .legal-nav {
            --legal-tab: 5rem;          /* equal tab width (touch target 80 x 56) */
            --legal-pad: 0.75rem;       /* bar padding on each end */
            --legal-bar: 3.5rem;        /* bar height */
            --legal-bubble: 3.25rem;    /* circle diameter */
            --legal-sink: 0.25rem;      /* circle centre sits this far BELOW the bar's bottom edge */
            --legal-fillet: 1rem;       /* curved corners joining the bar to the hero */
            --legal-hero: #2A1630;      /* the hero's colour along its bottom edge */
            --legal-dir: 1;
            position: relative;
            display: inline-flex;
            height: var(--legal-bar);
            padding-inline: var(--legal-pad);
            filter: drop-shadow(0 10px 12px rgba(43, 23, 48, 0.16));
        }

        [dir="rtl"] .legal-nav {
            --legal-dir: -1;
        }

        /* Concave corners where the tab meets the hero (symmetric, so physical left/right is fine in RTL) */
        .legal-nav::before,
        .legal-nav::after {
            content: '';
            position: absolute;
            top: 0;
            width: var(--legal-fillet);
            height: var(--legal-fillet);
            pointer-events: none;
        }

        .legal-nav::before {
            left: calc(-1 * var(--legal-fillet));
            background: radial-gradient(circle at 0 100%, transparent calc(var(--legal-fillet) - 0.5px), var(--legal-hero) var(--legal-fillet));
        }

        .legal-nav::after {
            right: calc(-1 * var(--legal-fillet));
            background: radial-gradient(circle at 100% 100%, transparent calc(var(--legal-fillet) - 0.5px), var(--legal-hero) var(--legal-fillet));
        }

        /* Centre of the active tab, measured from the bar's LEFT edge (mirrored in RTL) */
        .legal-nav__bar {
            --legal-x: calc(50% + var(--legal-dir) * (var(--legal-pad) + (var(--legal-i) + 0.5) * var(--legal-tab) - 50%));
            position: absolute;
            inset: 0;
            border-radius: 0 0 1.75rem 1.75rem;
            background: var(--legal-hero);
            /* Notch behind the circle: an ellipse cut out of the bottom edge (the white page shows through) */
            -webkit-mask: radial-gradient(ellipse calc(var(--legal-bubble) / 2 + 0.9rem) calc(var(--legal-bubble) / 2 + 0.55rem) at var(--legal-x) calc(100% + var(--legal-sink)), transparent 97%, #000 100%);
            mask: radial-gradient(ellipse calc(var(--legal-bubble) / 2 + 0.9rem) calc(var(--legal-bubble) / 2 + 0.55rem) at var(--legal-x) calc(100% + var(--legal-sink)), transparent 97%, #000 100%);
        }

        .legal-nav__bubble {
            position: absolute;
            inset-inline-start: calc(var(--legal-pad) + var(--legal-tab) / 2 - var(--legal-bubble) / 2);
            top: calc(var(--legal-bar) + var(--legal-sink) - var(--legal-bubble) / 2);
            width: var(--legal-bubble);
            height: var(--legal-bubble);
            border-radius: 9999px;
            background: #502D55;
            box-shadow:
                0 0 0 4px #FFFFFF,
                0 6px 16px -4px rgba(80, 45, 85, 0.45);
            transform: translateX(calc(var(--legal-i) * var(--legal-tab) * var(--legal-dir)));
            pointer-events: none;
        }

        .legal-nav__tab {
            position: relative;
            display: flex;
            align-items: center;
            justify-content: center;
            width: var(--legal-tab);
            height: var(--legal-bar);
            border-radius: 9999px;
            color: rgba(248, 244, 233, 0.75);
            transition: color 0.15s ease, background-color 0.15s ease;
        }

        .legal-nav__tab:not([aria-current="page"]):hover {
            color: #FFFFFF;
            background: rgba(255, 255, 255, 0.06);
        }

        /* Round peach focus ring inside the bar (beats the layout's generic a:focus-visible radius) */
        .legal-nav__tab:focus-visible {
            outline: 2px solid #F6DBC0;
            outline-offset: -4px;
            border-radius: 9999px;
            color: #FFFFFF;
        }

        /* The active icon drops into the circle */
        .legal-nav__tab[aria-current="page"] svg {
            color: #F6DBC0;
            transform: translateY(calc(var(--legal-bar) / 2 + var(--legal-sink)));
            transition: opacity 0.15s ease;
        }

        .legal-nav.is-sliding .legal-nav__tab[aria-current="page"] svg {
            opacity: 0;
        }

        .legal-nav.is-animating {
            transition: --legal-i 350ms ease;
        }

        @media (prefers-reduced-motion: reduce) {
            .legal-nav.is-animating,
            .legal-nav__tab,
            .legal-nav__tab svg {
                transition: none;
            }
        }
    </style>
@endonce

<nav aria-label="{{ __('terms.legal_nav') }}" class="legal-nav" data-legal-nav data-active="{{ $activeIndex }}"
    style="--legal-i: {{ max($activeIndex, 0) }}; --legal-count: {{ count($tabs) }};">
    <span class="legal-nav__bar" aria-hidden="true"></span>
    @if ($activeIndex >= 0)
        <span class="legal-nav__bubble" aria-hidden="true" data-legal-bubble></span>
    @endif

    @foreach ($tabs as $index => $tab)
        <a href="{{ route($tab['route'], $origin->query()) }}" class="legal-nav__tab"
            data-legal-tab="{{ $index }}"
            aria-label="{{ __($tab['label']) }}" title="{{ __($tab['label']) }}"
            @if ($index === $activeIndex) aria-current="page" @endif>
            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $tab['icon'] !!}</svg>
        </a>
    @endforeach
</nav>
<script>
    (() => {
        const nav = document.currentScript.previousElementSibling;
        const key = 'aurie.legalNav.previous';
        const current = Number(nav.dataset.active);
        const count = nav.querySelectorAll('[data-legal-tab]').length;
        let previous = null;

        try {
            previous = sessionStorage.getItem(key);
            sessionStorage.removeItem(key);
        } catch (error) {
            // storage blocked: no animation, links still work
        }

        nav.querySelectorAll('[data-legal-tab]').forEach((link) => link.addEventListener('click', () => {
            try {
                sessionStorage.setItem(key, String(current));
            } catch (error) {
                // ignore
            }
        }));

        const from = previous === null ? NaN : Number(previous);
        const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

        if (reduced || current < 0 || ! Number.isInteger(from) || from < 0 || from >= count || from === current) {
            return;
        }

        // Start on the previous tab (before the first paint), then slide to this page's tab
        nav.style.setProperty('--legal-i', String(from));
        nav.classList.add('is-sliding');
        nav.getBoundingClientRect();

        const finish = () => nav.classList.remove('is-sliding', 'is-animating');

        requestAnimationFrame(() => requestAnimationFrame(() => {
            nav.classList.add('is-animating');
            nav.style.setProperty('--legal-i', String(current));
            setTimeout(finish, 380);
        }));
    })();
</script>
