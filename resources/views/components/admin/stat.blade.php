{{-- One number on the admin overview. Usage: <x-admin.stat :label="__('admin.dashboard.stats.projects')" :value="12" /> --}}
@props(['label', 'value'])

<div {{ $attributes->merge(['class' => 'rounded-2xl border border-[#ECE4DC] bg-white p-5 shadow-sm']) }}>
    <dt class="text-[11px] font-semibold uppercase tracking-[0.12em] text-[#6E5B70] rtl:tracking-normal">{{ $label }}</dt>
    <dd class="mt-2 font-serif text-4xl text-[#502D55]">{{ number_format($value) }}</dd>
</div>
