{{--
    Slim footer for the signed-in learner pages (dashboard, projects, roadmap, profile): logo + © + Terms · Privacy · Contact.
    Same colours as the site's main footer (<x-layout.footer>): plum #2A1630, peach text, ivory on hover, peach focus ring.
    Not on the stage guide or workspace (full-screen working pages; they set @section('no_footer')).
    The dark background runs under a phone's home indicator (below md: padding-bottom env(safe-area-inset-bottom) + 0.5rem), never a light gap.
    Links carry ?from= so the legal breadcrumb reads "Dashboard / …" or "Profile settings / …".
--}}
@props(['from' => 'dashboard'])

@php
    $linkClass = 'inline-flex min-h-[36px] items-center text-[#F8F4E9]/85 transition-colors hover:text-[#F6DBC0] focus-visible:rounded focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#F6DBC0]';
@endphp

<footer {{ $attributes->merge(['class' => 'mt-auto bg-[#2A1630] max-md:pb-[calc(env(safe-area-inset-bottom)+0.5rem)] text-[#F8F4E9]/70']) }} data-app-footer>
    <div class="mx-auto flex max-w-7xl flex-col items-center gap-3 px-6 py-5 text-sm sm:flex-row sm:justify-between lg:px-10">
        <div class="flex items-center gap-3">
            <x-ui.logo class="text-lg text-[#F8F4E9]" />
            <span class="h-4 w-px bg-[#F6DBC0]/25" aria-hidden="true"></span>
            <p>&copy; {{ now()->year }} Aurie. {{ __('footer.rights') }}</p>
        </div>

        <nav aria-label="{{ __('auth.legal_links') }}" class="flex flex-wrap items-center justify-center gap-x-6">
            <a href="{{ route('terms', ['from' => $from]) }}" class="{{ $linkClass }}">{{ __('terms.terms_title') }}</a>
            <a href="{{ route('privacy', ['from' => $from]) }}" class="{{ $linkClass }}">{{ __('privacy.privacy_title') }}</a>
            <a href="{{ \App\Support\UserGuide::urlFor(auth()->user(), ['from' => $from]) }}" class="{{ $linkClass }}">{{ __('guide.footer_link') }}</a>
            <a href="{{ route('contact', ['from' => $from]) }}" class="{{ $linkClass }}">{{ __('footer.contact') }}</a>
        </nav>
    </div>
</footer>
