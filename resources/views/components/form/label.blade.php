@props([
    'value' => '',
])

<label
    {{ $attributes->merge([
        'class' => 'block text-sm font-semibold text-[#2B1730]'
    ]) }}
>
    {{ $value ?: $slot }}
</label>