@extends('layouts.project')

{{--
    The printable certificate (skill: aurie-certificate-design). Owner only (CertificatePolicy).
    "Print or save as PDF" calls window.print(): no PDF library, the browser prints the page with the print CSS
    below (A4 landscape, only the card, exact colours). "?print=1" (the link in the stage complete dialog)
    opens the print dialog once the page has loaded.
--}}

@section('title', $certificate->stageTitle().' | '.__('certificate.page_title'))
@section('back', $backUrl)

@section('content')
<div class="certificate-page bg-[#F8F4E9]">
    <div class="mx-auto flex w-full max-w-[880px] flex-col items-center gap-6 px-4 py-10 sm:py-14">
        <div class="flex w-full items-center justify-between gap-4" data-certificate-actions>
            <h1 class="font-serif text-2xl text-[#2B1730] sm:text-3xl">{{ __('certificate.page_title') }}</h1>
            <button type="button"
                class="inline-flex min-h-[44px] shrink-0 items-center justify-center gap-2 rounded-lg bg-[#502D55] px-4 text-[15px] font-semibold text-white transition-colors hover:bg-[#3D2143] focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#935073] sm:px-5"
                data-certificate-print>
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/></svg>
                {{ __('certificate.print') }}
            </button>
        </div>

        <x-certificate.card :certificate="$certificate" size="print" />
    </div>
</div>

<style>
    .certificate-card { -webkit-print-color-adjust: exact; print-color-adjust: exact; }

    @media print {
        @page { size: A4 landscape; margin: 14mm; }

        html, body { background: #fff !important; min-height: 0 !important; }
        body > header, body > footer, [data-app-footer], [data-certificate-actions] { display: none !important; }
        main { display: flex !important; align-items: center; justify-content: center; min-height: 180mm; }
        .certificate-page { background: #fff !important; width: 100%; }
        .certificate-page > div { max-width: 250mm !important; padding: 0 !important; }
        .certificate-card { break-inside: avoid; page-break-inside: avoid; }
    }
</style>

<script>
    (() => {
        const button = document.querySelector('[data-certificate-print]');

        button?.addEventListener('click', () => window.print());

        if (new URLSearchParams(window.location.search).get('print') === '1') {
            // Once only: a reload or Back does not open the print dialog again
            history.replaceState(null, '', window.location.pathname);
            // Wait for the fonts, so the printed card uses Newsreader / Tajawal
            (document.fonts?.ready ?? Promise.resolve()).then(() => window.print());
        }
    })();
</script>
@endsection
