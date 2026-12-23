<!DOCTYPE html>
{{--
    Auth screens (login, register, forgot / reset / confirm password, verify email).
    Desktop: dark brand panel | form. Below lg: a short brand band on top, then the form.
    Styles come from the Vite build (resources/css/learner.css, like every other page); no Alpine: the password
    buttons use public/js/site-ui.js. Brand palette only, no Tailwind grays.
--}}
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>{{ $title ? $title.' · ' : '' }}{{ config('app.name', 'Aurie') }}</title>
    <x-layout.favicons />
    {{-- Ctrl+S / ⌘S presses the page's save button, on every page --}}
    <script src="{{ asset('js/save-shortcut.js') }}" defer></script>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Newsreader:wght@400;500;600&family=Tajawal:wght@400;500;700&display=swap" rel="stylesheet">

    @vite('resources/css/learner.css')
    <script src="{{ asset('js/site-ui.js') }}" defer></script>

    <style>
        :root {
            --deep: #502D55;
            --mauve: #935073;
            --peach: #F6DBC0;
            --ivory: #F8F4E9;
            --darkBg: #2A1630;
            --cardBg: #3D2143;
        }

        body { font-family: 'Inter', 'Segoe UI', sans-serif; color: #2B1730; }
        .font-serif { font-family: 'Newsreader', Georgia, serif; }
        html[lang="ar"] body,
        html[lang="ar"] .font-serif { font-family: 'Tajawal', 'Segoe UI', sans-serif; }
        html[lang="ar"] .font-serif { font-weight: 700; }

        .panel-dark { background: radial-gradient(120% 120% at 0% 0%, var(--cardBg) 0%, var(--darkBg) 60%); }
        html[dir="rtl"] .panel-dark { background: radial-gradient(120% 120% at 100% 0%, var(--cardBg) 0%, var(--darkBg) 60%); }

        /* The code mockup in the brand panel stays LTR */
        .code-window { background: var(--darkBg); border-radius: 14px; direction: ltr; text-align: left; }
        .titlebar span { width: 9px; height: 9px; border-radius: 9999px; display: inline-block; }

        /* Auth fields: border 3.2:1 and placeholder 5:1 on white; mauve focus ring; red when invalid */
        .input-field { border: 1px solid #9C8A9E; transition: border-color .15s ease, box-shadow .15s ease; }
        .input-field:hover { border-color: #7A6A7D; }
        .input-field:focus-within { border-color: var(--mauve); box-shadow: 0 0 0 3px rgba(147, 80, 115, .28); }
        .input-field.is-invalid { border-color: #B91C1C; }
        .input-field.is-invalid:focus-within { box-shadow: 0 0 0 3px rgba(185, 28, 28, .2); }
        .auth-input::placeholder { color: #7A6A7D; opacity: 1; }

        @media (prefers-reduced-motion: reduce) {
            .input-field { transition: none; }
        }
    </style>
</head>

<body class="bg-white antialiased">
    <x-layout.skip-link />
    <div class="grid min-h-screen lg:grid-cols-2">
        {{-- Brand panel (desktop) --}}
        <div class="panel-dark hidden flex-col overflow-hidden px-12 py-7 lg:sticky lg:top-0 lg:flex lg:h-screen lg:self-start">
            <x-ui.logo class="self-start text-[#F8F4E9]" />

            <div class="mt-10 max-w-md">
                <p class="text-xs font-semibold uppercase tracking-wider text-[#F6DBC0]">{{ __('messages.learn_build') }}</p>
                <p class="mt-3 font-serif text-[2.25rem] leading-tight text-white">{{ __('messages.welcome') }}</p>
                <p class="mt-3 text-[15px] leading-7 text-[#F8F4E9]/75">{{ __('messages.platform_description') }}</p>

                <div class="code-window mt-8 overflow-hidden border border-white/10 {{ app()->getLocale() === 'ar' ? '-translate-x-20' : 'translate-x-20' }}" aria-hidden="true">
                    <x-home.code-workspace />
                </div>
            </div>
        </div>

        {{-- Form side --}}
        <div class="flex flex-col bg-white">
            {{-- Brand band (below lg): logo, language, one welcome line --}}
            <div class="panel-dark px-6 pb-6 pt-5 text-[#F8F4E9] sm:px-12 lg:hidden" data-mobile-brand>
                <div class="flex items-center justify-between gap-4">
                    <x-ui.logo class="text-[#F8F4E9]" />
                    <x-layout.language-switcher dark />
                </div>
                <p class="mt-4 text-[15px] leading-6 text-[#F8F4E9]/80">{{ __('messages.welcome') }} · {{ __('messages.learn_build') }}</p>
            </div>

            <div class="hidden justify-end px-20 pt-8 lg:flex">
                <x-layout.language-switcher />
            </div>

            <main id="main-content" tabindex="-1" class="flex flex-1 justify-center focus:outline-none px-6 py-10 sm:px-12 lg:items-center lg:px-20 lg:py-12">
                <div class="w-full max-w-sm">
                    {{ $slot }}
                </div>
            </main>

            {{-- Terms / Privacy / Contact; the legal breadcrumb then reads "Login / …".
                 Not on register: its terms checkbox already links Terms + Privacy (?from=register). --}}
            @unless (request()->routeIs('register'))
            @php $legalFrom = 'login'; @endphp
            <nav aria-label="{{ __('auth.legal_links') }}" class="flex flex-wrap justify-center gap-x-5 gap-y-1 px-6 pb-6 text-sm text-[#6E5B70]" data-auth-legal>
                <a href="{{ route('terms', ['from' => $legalFrom]) }}" class="inline-flex min-h-[36px] items-center transition-colors hover:text-[#502D55]">{{ __('terms.terms_title') }}</a>
                <a href="{{ route('privacy', ['from' => $legalFrom]) }}" class="inline-flex min-h-[36px] items-center transition-colors hover:text-[#502D55]">{{ __('privacy.privacy_title') }}</a>
                <a href="{{ route('contact', ['from' => $legalFrom]) }}" class="inline-flex min-h-[36px] items-center transition-colors hover:text-[#502D55]">{{ __('footer.contact') }}</a>
            </nav>
            @endunless
        </div>
    </div>
</body>

</html>
