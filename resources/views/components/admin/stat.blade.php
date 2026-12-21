{{--
    One compact number card on the admin overview, inside a <dl>.
    Usage: <x-admin.stat :label="__('admin.dashboard.stats.projects')" :value="12" :detail="'3 completed'" />
--}}
@props(['label', 'value', 'detail'])

<div {{ $attributes->merge(['class' => 'flex min-h-[88px] flex-col justify-center rounded-xl border border-[#ECE4DC] bg-white px-4 py-2.5']) }} data-stat>
    <dt class="text-[11px] font-semibold uppercase leading-4 tracking-[0.08em] text-[#6E5B70] rtl:text-xs rtl:tracking-normal">{{ $label }}</dt>
    <dd class="font-serif text-[28px] leading-8 text-[#502D55]">{{ number_format($value) }}</dd>
    <dd class="text-xs leading-4 text-[#6E5B70]">{{ $detail }}</dd>
</div>
