{{--
    Language switcher used across the whole site: EN | عربي.
    Usage: <x-language-switcher />
--}}

@php
    $current = app()->getLocale();

    $languages = [
        'en' => 'EN',
        'ar' => 'عربي',
    ];
@endphp

<nav
    aria-label="{{ __('auth.language') }}"
    {{ $attributes->merge(['class' => 'flex items-center gap-2 text-xs']) }}
>
    @foreach ($languages as $locale => $label)
        @unless ($loop->first)
            <span class="text-slate-300" aria-hidden="true">|</span>
        @endunless

        <a
            href="{{ route('language.switch', ['locale' => $locale]) }}"
            lang="{{ $locale }}"
            hreflang="{{ $locale }}"
            @if ($current === $locale) aria-current="true" @endif
            class="{{ $current === $locale ? 'font-bold text-[#502D55]' : 'text-slate-400 hover:text-slate-600' }}"
        >
            {{ $label }}
        </a>
    @endforeach
</nav>
