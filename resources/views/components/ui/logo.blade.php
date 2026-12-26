@props(['href' => null])

@once
    @vite('resources/fonts/logo.css')
@endonce

<a
    href="{{ $href ?? url('/') }}"
    dir="ltr"
    {{ $attributes->merge(['class' => 'inline-flex items-center text-2xl leading-none tracking-tight']) }}
>
    <span style="font-family: 'Pacifico', cursive;">Aurie</span>
</a>
