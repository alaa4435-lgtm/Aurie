@props(['href' => null])

@once
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Pacifico&display=swap" rel="stylesheet">
@endonce

<a
    href="{{ $href ?? url('/') }}"
    dir="ltr"
    {{ $attributes->merge(['class' => 'inline-flex items-center text-2xl leading-none tracking-tight']) }}
>
    <span style="font-family: 'Pacifico', cursive;">Aurie</span>
</a>
