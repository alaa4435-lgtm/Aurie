{{--
    The User Guide parts of one section (legal/layout renders it for every section; legal pages have none of these keys):
    intro, numbered steps, one screenshot (public/images/guide/{image}-{locale}.webp, shown only once the file exists)
    and the FAQ's question and answer pairs.
    Each screenshot is a button that opens it larger in one shared <dialog> (plain JS: the layout loads no Alpine):
    dark overlay, the picture at the largest size that fits, closes with X, Esc or a click outside, focus goes back
    to the picture, and the dialog is labelled by the picture's alt text. The thumbnail stays lazy-loaded.
--}}
@php
    $picture = null;

    if (isset($section['image'])) {
        $file = 'images/guide/'.$section['image'].'-'.app()->getLocale().'.webp';
        $size = is_file(public_path($file)) ? getimagesize(public_path($file)) : false;
        $picture = $size ? ['src' => asset($file), 'width' => $size[0], 'height' => $size[1]] : null;
    }
@endphp

@isset($section['intro'])
    <p>{{ $section['intro'] }}</p>
@endisset

@isset($section['steps'])
    <ol class="!mt-5 !list-none !space-y-4 !ps-0" aria-label="{{ __('guide.steps_label') }}" data-guide-steps>
        @foreach ($section['steps'] as $step)
            <li class="flex items-start gap-3">
                <span class="mt-0.5 inline-flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-[#F6DBC0] text-xs font-bold text-[#502D55]" aria-hidden="true">{{ $loop->iteration }}</span>
                <span class="min-w-0 flex-1">{{ $step }}</span>
            </li>
        @endforeach
    </ol>
@endisset

@if ($picture)
    <figure class="mt-6 overflow-hidden rounded-xl border border-[#ECE4DC] bg-[#F8F4E9]">
        <button type="button" aria-haspopup="dialog" title="{{ __('guide.zoom_label') }}" data-guide-zoom
            class="block w-full cursor-zoom-in rounded-xl focus-visible:outline focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-[#935073]">
            <img src="{{ $picture['src'] }}" width="{{ $picture['width'] }}" height="{{ $picture['height'] }}"
                alt="{{ $section['alt'] }}" loading="lazy" decoding="async" class="block h-auto w-full" data-guide-image>
            <span class="sr-only">{{ __('guide.zoom_label') }}</span>
        </button>
    </figure>

    @once
        {{-- One lightbox for every screenshot; the picture and its label are filled in when it opens --}}
        <dialog class="m-0 h-full max-h-none w-full max-w-none bg-transparent p-0 backdrop:bg-[#2A1630]/90" data-guide-lightbox>
            <div class="flex h-full w-full items-center justify-center p-4 pt-16 sm:p-8 sm:pt-16" data-guide-lightbox-frame>
                <img alt="" class="max-h-full max-w-full rounded-lg bg-[#F8F4E9] object-contain shadow-2xl" data-guide-lightbox-image>
            </div>
            <button type="button" aria-label="{{ __('guide.zoom_close') }}" data-guide-lightbox-close
                class="absolute end-4 top-4 inline-flex h-11 w-11 items-center justify-center rounded-lg bg-[#F8F4E9] text-[#502D55] transition-colors hover:bg-[#F6DBC0] focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#F6DBC0]">
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" aria-hidden="true"><path d="M18 6 6 18M6 6l12 12"/></svg>
            </button>
        </dialog>

        <script>
            document.addEventListener('DOMContentLoaded', () => {
                const dialog = document.querySelector('[data-guide-lightbox]');
                const image = dialog?.querySelector('[data-guide-lightbox-image]');
                let opener = null;

                if (! dialog || typeof dialog.showModal !== 'function') {
                    return; // very old browsers: the screenshot just stays in the page
                }

                document.querySelectorAll('[data-guide-zoom]').forEach((button) => {
                    button.addEventListener('click', () => {
                        const thumb = button.querySelector('[data-guide-image]');

                        opener = button;
                        image.src = thumb.currentSrc || thumb.src;
                        image.alt = thumb.alt;
                        dialog.setAttribute('aria-label', thumb.alt); // the alt text is the dialog's name
                        dialog.showModal();
                        dialog.querySelector('[data-guide-lightbox-close]').focus();
                    });
                });

                const close = () => dialog.open && dialog.close();

                dialog.querySelector('[data-guide-lightbox-close]').addEventListener('click', close);

                // A click on the dark area (not on the picture or the X) closes it
                dialog.addEventListener('click', (event) => {
                    if (event.target === dialog || event.target.matches('[data-guide-lightbox-frame]')) {
                        close();
                    }
                });

                // Esc closes the dialog natively; either way focus goes back to the picture that opened it
                dialog.addEventListener('close', () => {
                    image.removeAttribute('src');
                    opener?.focus();
                });
            });
        </script>
    @endonce
@endif

@isset($section['faq'])
    <div aria-label="{{ __('guide.faq_label') }}" role="group" data-guide-faq>
        @foreach ($section['faq'] as $item)
            <h3 @class(['!mt-6' => $loop->first])>{{ $item['q'] }}</h3>
            <p class="!mt-1">{{ $item['a'] }}</p>
        @endforeach
    </div>
@endisset
