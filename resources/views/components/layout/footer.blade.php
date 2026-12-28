
{{-- clearContentsButton: on legal and guide pages below 900px the floating Contents button sits over the bottom,
     so the dark footer grows to keep its last line (©) clear of it --}}
@props(['clearContentsButton' => false])

<footer @class([
    'mt-auto bg-[#2A1630] text-[#F8F4E9]/75',
    'max-md:pb-[calc(env(safe-area-inset-bottom)+0.5rem)]' => ! $clearContentsButton,
    'max-[899px]:pb-[calc(env(safe-area-inset-bottom)+2rem)]' => $clearContentsButton,
]) data-site-footer>
    <div class="mx-auto w-full max-w-6xl px-6 py-14 sm:px-10">

        <div class="grid gap-10 md:grid-cols-[2fr_1fr_1fr]">

            {{-- Brand --}}
            <div class="max-w-xs">
                <x-ui.logo class="text-[#F8F4E9]" />

                <p class="mt-4 text-sm leading-relaxed text-[#F8F4E9]/75">
                    {{ __('footer.description') }}
                </p>
            </div>

            {{-- Platform --}}
            <nav aria-label="{{ __('footer.platform') }}">
                <h2 class="text-sm font-semibold text-white">
                    {{ __('footer.platform') }}
                </h2>

                <ul class="mt-4 space-y-3 text-sm">
                    <li><a href="{{ url('/') }}" class="text-[#F8F4E9]/85 transition-colors hover:text-[#F6DBC0] focus-visible:rounded focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#F6DBC0]">{{ __('footer.home') }}</a></li>
                    @auth
                        <li><a href="{{ auth()->user()->dashboardUrl() }}" class="text-[#F8F4E9]/85 transition-colors hover:text-[#F6DBC0] focus-visible:rounded focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#F6DBC0]">{{ __('footer.dashboard') }}</a></li>
                    @else
                        <li><a href="{{ route('register') }}" class="text-[#F8F4E9]/85 transition-colors hover:text-[#F6DBC0] focus-visible:rounded focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#F6DBC0]">{{ __('footer.get_started') }}</a></li>
                        <li><a href="{{ route('login') }}" class="text-[#F8F4E9]/85 transition-colors hover:text-[#F6DBC0] focus-visible:rounded focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#F6DBC0]">{{ __('footer.log_in') }}</a></li>
                    @endauth
                    <li><a href="{{ route('contact') }}" class="text-[#F8F4E9]/85 transition-colors hover:text-[#F6DBC0] focus-visible:rounded focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#F6DBC0]">{{ __('footer.contact') }}</a></li>
                </ul>
            </nav>

            {{-- Legal --}}
            <nav aria-label="{{ __('footer.legal') }}">
                <h2 class="text-sm font-semibold text-white">
                    {{ __('footer.legal') }}
                </h2>

                <ul class="mt-4 space-y-3 text-sm">
                    <li><a href="{{ route('terms') }}" class="text-[#F8F4E9]/85 transition-colors hover:text-[#F6DBC0] focus-visible:rounded focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#F6DBC0]">{{ __('terms.terms_title') }}</a></li>
                    <li><a href="{{ route('privacy') }}" class="text-[#F8F4E9]/85 transition-colors hover:text-[#F6DBC0] focus-visible:rounded focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#F6DBC0]">{{ __('privacy.privacy_title') }}</a></li>
                    <li><a href="{{ \App\Support\UserGuide::urlFor(auth()->user()) }}" class="text-[#F8F4E9]/85 transition-colors hover:text-[#F6DBC0] focus-visible:rounded focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#F6DBC0]">{{ __('guide.footer_link') }}</a></li>
                </ul>
            </nav>

        </div>

        {{-- Bottom bar: © on the start side, the project's GitHub repository and the contact email (CONTACT_EMAIL, hidden when unset) on the end side --}}
        @php
            $iconLink = 'inline-flex h-9 w-9 items-center justify-center rounded-lg border border-white/15 text-[#F8F4E9]/85 transition-colors hover:border-[#F6DBC0]/50 hover:text-[#F6DBC0] focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#F6DBC0]';
        @endphp
        <div class="mt-12 flex items-center justify-between gap-4 border-t border-white/10 pt-6 text-xs">
            <p class="text-[#F8F4E9]/70">&copy; {{ date('Y') }} Aurie. {{ __('footer.rights') }}</p>

            <div class="flex shrink-0 items-center gap-2">
                <a href="https://github.com/alaa4435-lgtm/Aurie" target="_blank" rel="noopener noreferrer" aria-label="{{ __('footer.github') }}" title="{{ __('footer.github') }}" class="{{ $iconLink }}" data-footer-github>
                    <svg class="h-[18px] w-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 22v-4a4.8 4.8 0 0 0-1-3.5c3 0 6-2 6-5.5.08-1.25-.27-2.48-1-3.5.28-1.15.28-2.35 0-3.5 0 0-1 0-3 1.5-2.64-.5-5.36-.5-8 0C6 2 5 2 5 2c-.3 1.15-.3 2.35 0 3.5A5.403 5.403 0 0 0 4 9c0 3.5 3 5.5 6 5.5-.39.49-.68 1.05-.85 1.65-.17.6-.22 1.23-.15 1.85v4"/><path d="M9 18c-4.51 2-5-2-7-2"/></svg>
                </a>
                @if (config('app.contact_email'))
                <a href="mailto:{{ config('app.contact_email') }}" aria-label="{{ __('footer.email') }}" title="{{ __('footer.email') }}" class="{{ $iconLink }}" data-footer-email>
                    <svg class="h-[18px] w-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="2" y="4" width="20" height="16" rx="2"/><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/></svg>
                </a>
                @endif
            </div>
        </div>

    </div>
</footer>