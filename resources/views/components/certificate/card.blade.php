{{--
    The stage-completion certificate (skill: aurie-certificate-design). One card for the stage complete dialog
    (size "preview") and the printable page (size "print"), so both look the same.
    Flat: double plum border, centred texts, footer row with the date and the code (mirrored in Arabic by the
    flex row itself). Always light, brand colours only.
--}}
@props(['certificate', 'size' => 'preview'])

@php
    $isPrint = $size === 'print';
@endphp

<div {{ $attributes->merge(['class' => 'certificate-card w-full rounded-[10px] border-[1.5px] border-[#502D55] bg-white p-[5px] text-center']) }} data-certificate>
    <div @class([
        'flex flex-col items-center rounded-[6px] border-[0.5px] border-[#502D55]',
        'px-5 pb-3 pt-5' => ! $isPrint,
        'px-10 pb-6 pt-12 sm:px-16' => $isPrint,
    ])>
        {{-- The Aurie logo, the same Pacifico word as the site header (x-ui.logo), Latin in both languages --}}
        @once
            <link href="https://fonts.googleapis.com/css2?family=Pacifico&display=swap" rel="stylesheet">
        @endonce
        <p dir="ltr" @class([
            'leading-tight text-[#502D55]',
            'text-[24px]' => ! $isPrint,
            'text-[44px]' => $isPrint,
        ]) style="font-family: 'Pacifico', cursive;" aria-hidden="true" data-certificate-logo>Aurie</p>

        <p @class([
            'font-semibold uppercase tracking-[0.18em] text-[#6E5B70] rtl:tracking-normal',
            'mt-3 text-[10px] rtl:text-xs' => ! $isPrint,
            'mt-6 text-xs rtl:text-sm' => $isPrint,
        ])>{{ __('certificate.label') }}</p>

        <p @class(['text-[#6E5B70]', 'mt-3 text-xs' => ! $isPrint, 'mt-8 text-base' => $isPrint])>{{ __('certificate.certifies') }}</p>

        <p @class([
            'break-words font-serif leading-tight text-[#2B1730]',
            'mt-1 text-2xl' => ! $isPrint,
            'mt-2 text-5xl' => $isPrint,
        ]) data-certificate-name>{{ $certificate->user->name }}</p>

        <p @class(['text-[#6E5B70]', 'mt-3 text-xs' => ! $isPrint, 'mt-8 text-base' => $isPrint])>{{ __('certificate.completed_stage') }}</p>

        <p @class(['font-medium text-[#2B1730]', 'mt-1 text-[15px]' => ! $isPrint, 'mt-2 text-2xl' => $isPrint]) data-certificate-stage>{{ $certificate->stageTitle() }}</p>

        @if ($projectName = $certificate->projectName())
            <p @class(['text-[#6E5B70]', 'mt-0.5 text-xs' => ! $isPrint, 'mt-1 text-base' => $isPrint]) data-certificate-project>{{ $projectName }}</p>
        @endif

        <div @class([
            'flex w-full items-center justify-between gap-3 border-t border-[#ECE4DC] text-[#6E5B70]',
            'mt-4 pt-2 text-[11px]' => ! $isPrint,
            'mt-12 pt-3 text-sm' => $isPrint,
        ]) data-certificate-footer>
            <span data-certificate-date>{{ __('certificate.issued_on', ['date' => $certificate->issuedOn()]) }}</span>
            <span dir="ltr" data-certificate-code>{{ $certificate->code }}</span>
        </div>
    </div>
</div>
