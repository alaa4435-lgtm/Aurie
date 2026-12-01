{{--
    Auth text field with an optional leading icon (email | password | lock | user).
    - Wires itself to its error: aria-invalid + aria-describedby="{id}-error" when $errors has the field
      (pair it with <x-form.error id="{id}-error">). Extra described-by ids go in `describedby` (e.g. a hint).
    - Password fields get a Show / Hide button (Alpine; hidden until Alpine starts, x-cloak).
    Colours: border #9C8A9E (3.2:1 on white), placeholder #7A6A7D (5:1), icons #8F7D92 (3.8:1).
--}}
@props([
    'icon' => null,
    'disabled' => false,
    'describedby' => null,
])

@php
    $name = $attributes->get('name');
    $id = $attributes->get('id', $name);
    $hasError = $name && isset($errors) && $errors->has($name);
    $isPassword = $attributes->get('type') === 'password';
    $icon = $icon === 'lock' ? 'password' : $icon;
    $describedBy = trim(($describedby ?? '').($hasError ? ' '.$id.'-error' : ''));
@endphp

<div @if ($isPassword) x-data="{ shown: false }" @endif
    @class(['input-field flex min-h-[48px] items-center gap-2.5 rounded-xl bg-white px-3.5', 'is-invalid' => $hasError])>

    @if ($icon)
        <svg class="h-4 w-4 shrink-0 text-[#8F7D92]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            @if ($icon === 'email')
                <path d="m22 6-10 7L2 6"/><rect x="2" y="4" width="20" height="16" rx="2"/>
            @elseif ($icon === 'password')
                <rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/>
            @elseif ($icon === 'user')
                <circle cx="12" cy="7" r="4"/><path d="M5.5 21a6.5 6.5 0 0 1 13 0"/>
            @endif
        </svg>
    @endif

    <input
        @disabled($disabled)
        @if ($hasError) aria-invalid="true" @endif
        @if ($describedBy !== '') aria-describedby="{{ $describedBy }}" @endif
        @if ($isPassword) x-bind:type="shown ? 'text' : 'password'" @endif
        {{ $attributes->merge(['class' => 'auth-input w-full min-w-0 border-0 bg-transparent px-0 py-3 text-[15px] text-[#2B1730] focus:ring-0']) }}
    >

    @if ($isPassword)
        <button type="button" x-cloak x-on:click="shown = ! shown" x-bind:aria-pressed="shown.toString()"
            aria-controls="{{ $id }}" data-password-toggle
            class="-me-2 flex h-10 w-10 shrink-0 items-center justify-center rounded-lg text-[#6E5B70] hover:bg-[#F8F4E9] hover:text-[#502D55] focus-visible:outline focus-visible:outline-2 focus-visible:outline-[#935073]">
            <span class="sr-only" x-text="shown ? @js(__('auth.hide_password')) : @js(__('auth.show_password'))">{{ __('auth.show_password') }}</span>
            <svg x-show="! shown" class="h-[18px] w-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg>
            <svg x-show="shown" class="h-[18px] w-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M17.9 17.9A10.4 10.4 0 0 1 12 19c-6.5 0-10-7-10-7a18.5 18.5 0 0 1 5.1-5.9"/><path d="M9.9 4.2A9.7 9.7 0 0 1 12 4c6.5 0 10 7 10 7a18.6 18.6 0 0 1-2.2 3.2"/><path d="M14.1 14.1a3 3 0 1 1-4.2-4.2"/><path d="m2 2 20 20"/></svg>
        </button>
    @endif
</div>
