{{--
    Language switcher used across the whole site: EN | عربي.
    Usage: <x-layout.language-switcher />  (on a dark background: <x-layout.language-switcher dark />)
--}}
@props(['dark' => false])

@php
    $current = app()->getLocale();

    $languages = [
        'en' => 'EN',
        'ar' => 'عربي',
    ];
@endphp

<nav
    aria-label="{{ __('auth.language') }}"
    {{ $attributes->merge(['class' => 'flex items-center text-xs']) }}
>
    @foreach ($languages as $locale => $label)
        @unless ($loop->first)
            <span class="{{ $dark ? 'text-[#F8F4E9]/60' : 'text-[#6E5B70]' }}" aria-hidden="true">|</span>
        @endunless

        <a
            href="{{ route('language.switch', ['locale' => $locale]) }}"
            lang="{{ $locale }}"
            hreflang="{{ $locale }}"
            @if ($current === $locale) aria-current="true" @endif
            @class([
                'inline-flex min-h-[44px] min-w-[44px] items-center justify-center rounded focus-visible:outline focus-visible:outline-2',
                'focus-visible:outline-[#935073]' => ! $dark,
                'focus-visible:outline-[#F6DBC0]' => $dark,
                'font-bold text-[#502D55]' => $current === $locale && ! $dark,
                'text-[#6E5B70] hover:text-[#502D55]' => $current !== $locale && ! $dark,
                'font-bold text-[#F6DBC0]' => $current === $locale && $dark,
                'text-[#F8F4E9]/75 hover:text-white' => $current !== $locale && $dark,
            ])
        >
            {{ $label }}
        </a>
    @endforeach
</nav>
