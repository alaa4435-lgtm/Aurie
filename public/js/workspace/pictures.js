// "My pictures" in the workspace: the icon in the file row opens a small panel with the learner's pictures
// and the starter pictures. Upload with + or by dropping a picture on the panel or on the code.
// It never writes code: the learner types the clean name (url("sunset.jpg")) themselves.
// The preview gets the name => address map, so those names show (only the learner's own and the starter pictures).

import { createDropOverlay } from './drop-overlay.js';

const $ = (selector) => document.querySelector(selector);
const TOAST_MS = 3500;

export function createPictures({ config, onMap }) {
    const toggle = $('[data-pictures-toggle]');
    const panel = $('[data-pictures-panel]');

    if (!config?.enabled || !toggle || !panel) {
        onMap(config?.starters ?? {});

        return null;
    }

    const labels = config.labels;
    const grid = $('[data-pictures-grid]');
    const addTile = $('[data-pictures-add]');
    const input = $('[data-pictures-input]');
    const count = $('[data-pictures-count]');
    const nameLine = $('[data-pictures-name]');
    const copyButton = $('[data-pictures-copy]');
    const deleteButton = $('[data-pictures-delete]');
    const confirmBox = $('[data-pictures-confirm]');
    const confirmText = $('[data-pictures-confirm-text]');
    const error = $('[data-pictures-error]');
    const errorText = $('[data-pictures-error-text]');
    const retryButton = $('[data-pictures-retry]');
    const zoom = $('[data-pictures-zoom]');
    const toast = $('[data-pictures-toast]');
    const live = $('[data-pictures-live]');
    const drop = $('[data-pictures-drop]');
    const codePane = $('[data-pane="code"]');
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content ?? '';

    const state = {
        own: [...config.own],
        starters: Object.entries(config.starters).map(([name, url]) => ({ name, url, starter: true })),
        selected: null,
        uploading: null, // { name, progress, preview }
        retry: null,
        toastTimer: null,
    };
    state.selected = state.own[0]?.name ?? state.starters[0]?.name ?? null;

    const fill = (text, values) => Object.entries(values).reduce((out, [key, value]) => out.replaceAll(`__${key}__`, value), text);
    const all = () => [...state.own, ...state.starters];
    const map = () => Object.fromEntries(all().map((picture) => [picture.name, picture.url]));
    const megabytes = (bytes) => String(Math.round((bytes / 1024 / 1024) * 10) / 10);

    // ───────── Panel open / close ─────────

    function place() {
        const box = toggle.getBoundingClientRect();
        const rtl = document.documentElement.dir === 'rtl';
        panel.style.top = `${Math.round(box.bottom + 6)}px`;
        panel.style.left = rtl ? `${Math.max(8, Math.round(box.left))}px` : '';
        panel.style.right = rtl ? '' : `${Math.max(8, Math.round(window.innerWidth - box.right))}px`;
    }

    const isOpen = () => !panel.classList.contains('hidden');

    function setOpen(open, returnFocus = false) {
        if (open) {
            place();
        }
        panel.classList.toggle('hidden', !open);
        loadTiles();
        toggle.setAttribute('aria-expanded', String(open));
        if (!open) {
            hideConfirm();
            zoom.classList.add('hidden');
            if (returnFocus) {
                toggle.focus();
            }
        } else {
            (grid.querySelector('[aria-pressed="true"]') ?? addTile).focus();
        }
    }

    toggle.addEventListener('click', () => setOpen(!isOpen()));
    document.addEventListener('pointerdown', (event) => {
        if (isOpen() && !panel.contains(event.target) && !toggle.contains(event.target)) {
            setOpen(false);
        }
    });
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && isOpen()) {
            event.stopPropagation();
            setOpen(false, true);
        }
    });
    window.addEventListener('resize', () => isOpen() && place());

    // ───────── Grid ─────────

    // A tile gets its picture when the panel is open: loading="lazy" alone lets some browsers fetch every picture
    // of the closed panel each time a workspace opens
    function loadTiles() {
        if (isOpen()) {
            grid.querySelectorAll('img[data-src]').forEach((picture) => {
                picture.src = picture.dataset.src;
                picture.removeAttribute('data-src');
            });
        }
    }

    function render() {
        grid.querySelectorAll('.ws-pic').forEach((tile) => tile.remove());

        if (state.uploading) {
            const tile = document.createElement('div');
            tile.className = 'ws-pic';
            tile.setAttribute('aria-hidden', 'true');
            if (state.uploading.preview) {
                tile.append(Object.assign(document.createElement('img'), { src: state.uploading.preview, alt: '' }));
            }
            const bar = Object.assign(document.createElement('span'), { className: 'ws-pic-progress' });
            bar.append(Object.assign(document.createElement('span'), { style: `width: ${Math.round(state.uploading.progress * 100)}%` }));
            tile.append(bar);
            grid.append(tile);
        }

        all().forEach((picture) => {
            const tile = document.createElement('button');
            tile.type = 'button';
            tile.className = 'ws-pic';
            tile.dataset.picture = picture.name;
            tile.setAttribute('aria-pressed', String(picture.name === state.selected));
            tile.setAttribute('aria-label', picture.starter ? `${picture.name} (${labels.starter})` : picture.name);
            tile.title = picture.starter ? `${picture.name} · ${labels.starter}` : picture.name;
            const image = Object.assign(document.createElement('img'), { alt: '', loading: 'lazy', decoding: 'async' });
            image.dataset.src = picture.url;
            tile.append(image);
            if (picture.starter) {
                tile.append(Object.assign(document.createElement('span'), { className: 'ws-pic-starter' }));
            }
            tile.addEventListener('click', () => select(picture.name));
            tile.addEventListener('pointerenter', () => showZoom(picture.url));
            tile.addEventListener('pointerleave', () => zoom.classList.add('hidden'));
            grid.append(tile);
        });
        loadTiles();

        const own = state.own.length;
        count.textContent = String(own);
        count.classList.toggle('hidden', own === 0);
        renderSelected();
    }

    function renderSelected() {
        const picture = all().find((item) => item.name === state.selected);
        nameLine.textContent = picture?.name ?? '';
        copyButton.disabled = !picture;
        deleteButton.classList.toggle('hidden', !picture || Boolean(picture.starter));
    }

    function select(name) {
        state.selected = name;
        hideConfirm();
        grid.querySelectorAll('.ws-pic[data-picture]').forEach((tile) => tile.setAttribute('aria-pressed', String(tile.dataset.picture === name)));
        renderSelected();
    }

    function showZoom(url) {
        zoom.src = url;
        zoom.classList.remove('hidden');
    }

    // ───────── Messages ─────────

    function showError(message, retry = null) {
        errorText.textContent = message;
        error.classList.remove('hidden');
        state.retry = retry;
        retryButton.classList.toggle('hidden', retry === null);
        live.textContent = message;
    }

    function hideError() {
        error.classList.add('hidden');
        state.retry = null;
    }

    retryButton.addEventListener('click', () => {
        const again = state.retry;
        hideError();
        again?.();
    });

    function showToast(message) {
        const box = (isOpen() ? panel : toggle).getBoundingClientRect();
        toast.textContent = message;
        toast.style.top = `${Math.round(box.bottom + 8)}px`;
        toast.style.insetInlineEnd = `${Math.max(8, Math.round(document.documentElement.dir === 'rtl' ? box.left : window.innerWidth - box.right))}px`;
        toast.classList.remove('hidden');
        live.textContent = message;
        clearTimeout(state.toastTimer);
        state.toastTimer = setTimeout(() => toast.classList.add('hidden'), TOAST_MS);
    }

    // ───────── Upload ─────────

    const TYPES = ['image/jpeg', 'image/png', 'image/webp'];

    /** Quick checks before sending (the server checks the real content again). */
    function precheck(file) {
        if (file.size > config.maxBytes) {
            return fill(labels.tooBig, { NAME: file.name, SIZE: megabytes(file.size), MAX: config.maxMb });
        }
        if (file.type && !TYPES.includes(file.type)) {
            return fill(labels.wrongType, { NAME: file.name });
        }
        if (state.own.length >= config.maxCount) {
            return fill(labels.tooMany, { COUNT: state.own.length });
        }

        return null;
    }

    function upload(file) {
        if (!file || state.uploading) {
            return;
        }
        hideError();
        setOpen(true);

        const problem = precheck(file);
        if (problem) {
            showError(problem);

            return;
        }

        const data = new FormData();
        data.append('picture', file);
        const request = new XMLHttpRequest();
        state.uploading = { name: file.name, progress: 0, preview: URL.createObjectURL(file) };
        live.textContent = fill(labels.uploading, { NAME: file.name });
        render();

        const finish = () => {
            URL.revokeObjectURL(state.uploading?.preview ?? '');
            state.uploading = null;
        };

        request.upload.addEventListener('progress', (event) => {
            if (event.lengthComputable && state.uploading) {
                state.uploading.progress = event.loaded / event.total;
                const bar = grid.querySelector('.ws-pic-progress > span');
                if (bar) {
                    bar.style.width = `${Math.round(state.uploading.progress * 100)}%`;
                }
            }
        });
        request.addEventListener('load', () => {
            finish();
            let json = {};
            try {
                json = JSON.parse(request.responseText || '{}');
            } catch {
                json = {};
            }

            if (request.status === 201 && json.picture) {
                state.own.unshift(json.picture);
                state.selected = json.picture.name;
                render();
                onMap(map());
                showToast(json.message ?? fill(labels.added, { NAME: json.picture.name }));
            } else if (request.status >= 500) {
                render();
                showError(labels.server, () => upload(file));
            } else {
                render();
                showError(json.message ?? (json.errors ? Object.values(json.errors)[0][0] : labels.server), request.status === 429 ? () => upload(file) : null);
            }
        });
        request.addEventListener('error', () => {
            finish();
            render();
            showError(labels.offline, () => upload(file));
        });

        request.open('POST', config.urls.store);
        request.setRequestHeader('X-CSRF-TOKEN', csrf);
        request.setRequestHeader('Accept', 'application/json');
        request.send(data);
    }

    addTile.addEventListener('click', () => input.click());
    input.addEventListener('change', () => {
        upload(input.files?.[0]);
        input.value = '';
    });

    // Drop a picture on the code or on the panel: the layer shows only while a real file is dragged in
    if (drop) {
        createDropOverlay({
            win: window,
            overlay: drop,
            text: $('[data-pictures-drop-text]'),
            isZone: (target) => target instanceof Node && (codePane?.contains(target) || panel.contains(target)),
            labels: { drop: labels.drop, notPicture: labels.notPicture },
            onPicture: (file) => upload(file),
            onRefused: (file) => {
                setOpen(true);
                showError(fill(labels.wrongType, { NAME: file.name }));
            },
        });
    }

    // ───────── Copy and delete ─────────

    copyButton.addEventListener('click', () => {
        const name = state.selected;
        if (!name) {
            return;
        }
        (navigator.clipboard?.writeText(name) ?? Promise.reject(new Error('no clipboard')))
            .then(() => showToast(labels.copied), () => {
                const range = document.createRange();
                range.selectNodeContents(nameLine);
                getSelection().removeAllRanges();
                getSelection().addRange(range);
            });
    });

    function hideConfirm() {
        confirmBox.classList.add('hidden');
    }

    deleteButton.addEventListener('click', () => {
        const picture = state.own.find((item) => item.name === state.selected);
        if (!picture) {
            return;
        }
        confirmText.textContent = fill(labels.deleteConfirm, { NAME: picture.name });
        confirmBox.classList.remove('hidden');
        $('[data-pictures-keep]').focus();
    });
    $('[data-pictures-keep]').addEventListener('click', () => {
        hideConfirm();
        deleteButton.focus();
    });
    $('[data-pictures-delete-yes]').addEventListener('click', () => {
        const picture = state.own.find((item) => item.name === state.selected);
        if (!picture) {
            return;
        }
        hideConfirm();
        fetch(config.urls.destroy.replace('__ID__', picture.id), {
            method: 'DELETE',
            headers: { 'X-CSRF-TOKEN': csrf, Accept: 'application/json' },
        }).then((response) => {
            if (!response.ok) {
                throw new Error(String(response.status));
            }
            state.own = state.own.filter((item) => item.id !== picture.id);
            state.selected = state.own[0]?.name ?? state.starters[0]?.name ?? null;
            render();
            onMap(map());
            showToast(fill(labels.deleted, { NAME: picture.name }));
            addTile.focus();
        }).catch(() => showError(labels.server));
    });

    render();
    onMap(map());

    return { isOpen, close: () => setOpen(false) };
}
