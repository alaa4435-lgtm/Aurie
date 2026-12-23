// The "Drop the picture to add it" layer over the code. It shows ONLY while a real file from the computer is
// dragged over the page (dataTransfer.types has "Files"); dragging text or code inside the page never shows it.
// A depth counter stops flicker between child elements; drop, dragend, Esc, leaving the window and losing focus
// all hide it, so it can never stay up.

export const PICTURE_TYPES = ['image/jpeg', 'image/png', 'image/webp'];
const PICTURE_EXTENSIONS = /\.(jpe?g|png|webp)$/i;

/** True only for a drag that carries files from outside the page. */
export function isFileDrag(event) {
    return Array.from(event?.dataTransfer?.types ?? []).includes('Files');
}

/**
 * What is being dragged: 'picture', 'other' (a file that is not JPG/PNG/WebP) or 'unknown' (the browser does not
 * say the type until the drop). During the drag only the type is known, not the name.
 */
export function dragKind(dataTransfer) {
    const files = Array.from(dataTransfer?.items ?? []).filter((item) => item.kind === 'file');
    const type = files[0]?.type ?? '';

    if (type === '') {
        return 'unknown';
    }

    return PICTURE_TYPES.includes(type) ? 'picture' : 'other';
}

/** A dropped file is a picture when its type, or else its name, says JPG, PNG or WebP. */
export function isPictureFile(file) {
    return Boolean(file) && (PICTURE_TYPES.includes(file.type) || (file.type === '' && PICTURE_EXTENSIONS.test(file.name ?? '')));
}

/**
 * @param {object} options
 * @param {Window|EventTarget} options.win       where drags are watched (the window)
 * @param {HTMLElement} options.overlay           the layer ([data-pictures-drop])
 * @param {HTMLElement} options.text              its line of text
 * @param {(el: EventTarget) => boolean} options.isZone   true where a drop adds the picture (the code, the panel)
 * @param {{drop: string, notPicture: string}} options.labels
 * @param {(file: File) => void} options.onPicture        called with a dropped picture
 * @param {(file: File) => void} [options.onRefused]      called with a dropped file that is not a picture
 */
export function createDropOverlay({ win, overlay, text, isZone, labels, onPicture, onRefused = () => {} }) {
    let depth = 0;

    function show(kind) {
        const refused = kind === 'other';
        text.textContent = refused ? labels.notPicture : labels.drop;
        overlay.dataset.state = refused ? 'refused' : 'picture';
        overlay.classList.remove('hidden');
    }

    function hide() {
        depth = 0;
        overlay.classList.add('hidden');
        delete overlay.dataset.state;
    }

    win.addEventListener('dragenter', (event) => {
        if (!isFileDrag(event)) {
            return;
        }
        event.preventDefault();
        depth++;
        show(dragKind(event.dataTransfer));
    });

    win.addEventListener('dragover', (event) => {
        if (!isFileDrag(event)) {
            return;
        }
        // Without this the browser opens the file in the tab on drop
        event.preventDefault();
        const refused = dragKind(event.dataTransfer) === 'other';
        if (event.dataTransfer) {
            event.dataTransfer.dropEffect = refused || !isZone(event.target) ? 'none' : 'copy';
        }
        if (overlay.classList.contains('hidden')) {
            show(dragKind(event.dataTransfer));
        }
    });

    win.addEventListener('dragleave', (event) => {
        if (!isFileDrag(event)) {
            return;
        }
        depth = Math.max(0, depth - 1);
        // relatedTarget null = the pointer left the window
        if (depth === 0 || event.relatedTarget === null) {
            hide();
        }
    });

    win.addEventListener('drop', (event) => {
        if (!isFileDrag(event)) {
            return;
        }
        event.preventDefault();
        const inZone = isZone(event.target);
        const file = event.dataTransfer?.files?.[0];
        hide();

        if (!inZone || !file) {
            return;
        }
        if (isPictureFile(file)) {
            onPicture(file);
        } else {
            onRefused(file);
        }
    });

    win.addEventListener('dragend', hide);
    win.addEventListener('blur', hide);
    win.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && !overlay.classList.contains('hidden')) {
            hide();
        }
    });

    hide();

    return { hide, isShown: () => !overlay.classList.contains('hidden') };
}
