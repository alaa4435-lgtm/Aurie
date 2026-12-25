{{-- The larger view of a guide screenshot (User Guide page and help sheet); the opening script fills in the picture and its label --}}
<dialog class="m-0 h-full max-h-none w-full max-w-none bg-transparent p-0 backdrop:bg-[#2A1630]/90" data-guide-lightbox>
    <div class="flex h-full w-full items-center justify-center p-4 pt-16 sm:p-8 sm:pt-16" data-guide-lightbox-frame>
        <img alt="" class="max-h-full max-w-full rounded-lg bg-[#F8F4E9] object-contain shadow-2xl" data-guide-lightbox-image>
    </div>
    <button type="button" aria-label="{{ __('guide.zoom_close') }}" data-guide-lightbox-close
        class="absolute end-4 top-4 inline-flex h-11 w-11 items-center justify-center rounded-lg bg-[#F8F4E9] text-[#502D55] transition-colors hover:bg-[#F6DBC0] focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#F6DBC0]">
        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" aria-hidden="true"><path d="M18 6 6 18M6 6l12 12"/></svg>
    </button>
</dialog>
