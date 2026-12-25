// The help sheet behind the "?" icon (x-layout.help-link). The sheet is fetched on the first open and kept for the next ones.
// Native <dialog>: Esc, the top layer and an inert page behind come from the browser.
(() => {
    const phone = window.matchMedia('(max-width: 639px)');
    let sheet = null;
    let lightbox = null;
    let opener = null;
    let loading = false;

    const load = async (url) => {
        // The header keeps this request out of the session's "previous page"
        const response = await fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' });
        const holder = document.createElement('template');
        holder.innerHTML = response.ok ? await response.text() : '';

        const dialog = holder.content.querySelector('[data-help-sheet]');
        if (!dialog) {
            throw new Error('The help sheet did not load');
        }

        const zoom = holder.content.querySelector('[data-guide-lightbox]');
        document.body.append(dialog, zoom);
        sheet = dialog;
        lightbox = zoom;
        setUpSheet();
        setUpLightbox();
    };

    const open = () => {
        const root = document.documentElement;
        root.classList.toggle('help-keeps-gutter', window.innerWidth > root.clientWidth); // no sideways jump on desktop
        root.classList.add('help-open');
        sheet.querySelector('[data-help-guide]').href = opener.href; // keeps ?from=dashboard
        sheet.showModal();
    };

    document.querySelectorAll('[data-help-link]').forEach((link) => {
        link.addEventListener('click', async (event) => {
            const newTab = event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey;
            if (newTab || typeof HTMLDialogElement !== 'function') {
                return; // still a link to the User Guide
            }

            event.preventDefault();
            if (loading) {
                return;
            }

            opener = link;
            loading = true;
            link.setAttribute('aria-busy', 'true');

            try {
                if (!sheet) {
                    await load(link.dataset.helpSheetUrl);
                }
                open();
            } catch {
                window.location.href = link.href;
            } finally {
                loading = false;
                link.removeAttribute('aria-busy');
            }
        });
    });

    function setUpSheet() {
        const items = [...sheet.querySelectorAll('[data-help-item]')];
        const chips = [...sheet.querySelectorAll('[data-help-topic]')];
        const body = sheet.querySelector('[data-help-body]');
        const close = () => sheet.open && sheet.close();

        const expand = (chosen) => items.forEach((item) => {
            item.querySelector('[data-help-question]').setAttribute('aria-expanded', String(item === chosen));
            item.querySelector('.help-answer').classList.toggle('hidden', item !== chosen);
        });

        items.forEach((item) => {
            const question = item.querySelector('[data-help-question]');
            question.addEventListener('click', () => {
                expand(question.getAttribute('aria-expanded') === 'true' ? null : item);

                // A longer answer that closed above may have moved the question out of view
                if (question.getBoundingClientRect().top < body.getBoundingClientRect().top) {
                    question.scrollIntoView({ block: 'start' });
                }
            });
        });

        chips.forEach((chip) => chip.addEventListener('click', () => {
            const topic = chip.dataset.helpTopic;
            chips.forEach((other) => other.setAttribute('aria-pressed', String(other === chip)));
            items.forEach((item) => item.classList.toggle('hidden', topic !== 'all' && item.dataset.helpItem !== topic));
            expand(items.find((item) => !item.classList.contains('hidden')));
            body.scrollTop = 0;
        }));

        sheet.querySelector('[data-help-close]').addEventListener('click', close);

        // The panel fills the dialog, so a press on the dialog itself is a press on the backdrop
        let pressedBackdrop = false;
        sheet.addEventListener('pointerdown', (event) => { pressedBackdrop = event.target === sheet; });
        sheet.addEventListener('click', (event) => {
            if (pressedBackdrop && event.target === sheet) {
                close();
            }
        });

        // Tab stays inside the sheet instead of leaving for the browser's own buttons
        sheet.addEventListener('keydown', (event) => {
            if (event.key !== 'Tab') {
                return;
            }

            const stops = [...sheet.querySelectorAll('button, a[href]')].filter((stop) => stop.getClientRects().length > 0);
            const edge = event.shiftKey ? stops[0] : stops.at(-1);
            if (document.activeElement === edge || !stops.includes(document.activeElement)) {
                event.preventDefault();
                (event.shiftKey ? stops.at(-1) : stops[0]).focus();
            }
        });

        sheet.addEventListener('close', () => {
            document.documentElement.classList.remove('help-open', 'help-keeps-gutter');
            sheet.style.transform = '';
            opener?.focus({ preventScroll: true });
        });

        setUpDrag(sheet.querySelector('[data-help-drag]'), close);
    }

    // Phones: pull the top of the sheet down to close it
    function setUpDrag(handle, close) {
        let start = null;

        handle.addEventListener('pointerdown', (event) => {
            if (phone.matches && event.isPrimary && !event.target.closest('button')) {
                start = event.clientY;
                handle.setPointerCapture(event.pointerId);
            }
        });

        handle.addEventListener('pointermove', (event) => {
            if (start !== null) {
                sheet.style.transform = `translateY(${Math.max(0, event.clientY - start)}px)`;
            }
        });

        const release = (event) => {
            if (start === null) {
                return;
            }

            const pulled = event.clientY - start;
            start = null;
            sheet.style.transform = '';
            if (event.type === 'pointerup' && pulled > 90) {
                close();
            }
        };

        handle.addEventListener('pointerup', release);
        handle.addEventListener('pointercancel', release);
    }

    function setUpLightbox() {
        const image = lightbox.querySelector('[data-guide-lightbox-image]');
        let thumbnail = null;

        sheet.querySelectorAll('[data-help-zoom]').forEach((button) => button.addEventListener('click', () => {
            const picture = button.querySelector('img');
            thumbnail = button;
            image.src = picture.currentSrc || picture.src;
            image.alt = picture.alt;
            lightbox.setAttribute('aria-label', picture.alt);
            lightbox.showModal();
        }));

        lightbox.addEventListener('click', (event) => {
            if (event.target === lightbox || event.target.closest('[data-guide-lightbox-close]') || event.target.matches('[data-guide-lightbox-frame]')) {
                lightbox.close();
            }
        });

        lightbox.addEventListener('close', () => {
            image.removeAttribute('src');
            thumbnail?.focus();
        });
    }
})();
