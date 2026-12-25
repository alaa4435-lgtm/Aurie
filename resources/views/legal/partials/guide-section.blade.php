{{--
    The User Guide parts of one section (legal/layout renders it for every section; legal pages have none of these keys):
    intro, numbered steps with one screenshot each (App\Support\UserGuide), a note, and the FAQ's question and answer pairs.
    Each screenshot is a button that opens it larger in one shared <dialog> (plain JS: the layout loads no Alpine):
    dark overlay, the picture at the largest size that fits, closes with X, Esc or a click outside, focus goes back
    to the picture, and the dialog is labelled by the picture's alt text. The thumbnail stays lazy-loaded.
--}}
@isset($section['intro'])
    <p>{{ $section['intro'] }}</p>
@endisset

@isset($section['steps'])
    <ol class="!mt-6 !list-none !space-y-10 !ps-0" aria-label="{{ __('guide.steps_label') }}" data-guide-steps>
        @foreach ($section['steps'] as $key => $step)
            <li class="flex items-start gap-3" data-guide-step="{{ $key }}">
                <span class="mt-0.5 inline-flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-[#F6DBC0] text-xs font-bold text-[#502D55]" aria-hidden="true">{{ $loop->iteration }}</span>
                <div class="min-w-0 flex-1">
                    <p class="!mt-0">{{ \App\Support\UserGuide::text($step['text']) }}</p>

                    @if ($step['picture'])
                        <x-guide.shot :picture="$step['picture']" class="mt-4" data-guide-zoom />
                    @endif

                    @isset($step['legend'])
                        <x-guide.legend :lines="$step['legend']" />
                    @endisset
                </div>
            </li>
        @endforeach
    </ol>

    @once
        {{-- One lightbox for every screenshot; the picture and its label are filled in when it opens --}}
        <x-guide.lightbox />

        <script>
            document.addEventListener('DOMContentLoaded', () => {
                const dialog = document.querySelector('[data-guide-lightbox]');
                const frame = dialog?.querySelector('[data-guide-lightbox-frame]');
                let opener = null;

                if (! dialog || typeof dialog.showModal !== 'function') {
                    return; // very old browsers: the screenshot just stays in the page
                }

                document.querySelectorAll('[data-guide-zoom]').forEach((button) => {
                    button.addEventListener('click', () => {
                        const thumb = button.querySelector('[data-guide-image]');

                        opener = button;
                        frame.replaceChildren(button.querySelector('[data-guide-shot]').cloneNode(true)); // the picture with its rings
                        dialog.setAttribute('aria-label', thumb.alt); // the alt text is the dialog's name
                        dialog.showModal();
                        dialog.querySelector('[data-guide-lightbox-close]').focus();
                    });
                });

                const close = () => dialog.open && dialog.close();

                dialog.querySelector('[data-guide-lightbox-close]').addEventListener('click', close);

                // A click on the dark area (not on the picture or the X) closes it
                dialog.addEventListener('click', (event) => {
                    if (event.target === dialog || event.target === frame) {
                        close();
                    }
                });

                // Esc closes the dialog natively; either way focus goes back to the picture that opened it
                dialog.addEventListener('close', () => {
                    frame.replaceChildren();
                    opener?.focus();
                });
            });
        </script>
    @endonce
@endisset

@isset($section['note'])
    <p class="!mt-6 rounded-lg bg-[#F8F4E9] px-4 py-3 text-[15px]" data-guide-note>{{ $section['note'] }}</p>
@endisset

@isset($section['faq'])
    <div aria-label="{{ __('guide.faq_label') }}" role="group" data-guide-faq>
        @foreach ($section['faq'] as $item)
            <h3 @class(['!mt-6' => $loop->first])>{{ $item['q'] }}</h3>
            <p class="!mt-1">{{ $item['a'] }}</p>
        @endforeach
    </div>
@endisset
