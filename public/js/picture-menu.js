// Edit profile: the cover and profile picture menus (Upload / Remove) and the "removed, Undo" state.
// Plain JS module, no Alpine. createRemoval() holds the state and is tested in Node (PictureMenuTest).

/**
 * Remove marks the hidden field (remove_cover / remove_avatar = 1, read by ProfileController) and shows the
 * fallback preview; Undo and a new upload put it back to 0.
 */
export function createRemoval({ field, line, showFallback, restore }) {
    let removed = false;

    return {
        remove() {
            removed = true;
            field.value = '1';
            line.classList.remove('hidden');
            showFallback();
        },
        undo() {
            if (!removed) {
                return;
            }
            removed = false;
            field.value = '0';
            line.classList.add('hidden');
            restore();
        },
        // A new file chosen after Remove cancels the removal (the new file's preview is shown by the caller)
        cancel() {
            removed = false;
            field.value = '0';
            line.classList.add('hidden');
        },
        isRemoved: () => removed,
    };
}

/**
 * A small menu button: Enter/Space/ArrowDown open it, arrows move, Esc / outside click / choosing close it.
 */
export function wireMenu(trigger, menu) {
    const items = () => Array.from(menu.querySelectorAll('[role="menuitem"]'));

    function open(focusLast = false) {
        menu.classList.remove('hidden');
        trigger.setAttribute('aria-expanded', 'true');
        const list = items();
        (focusLast ? list[list.length - 1] : list[0])?.focus();
    }

    function close(returnFocus = true) {
        if (menu.classList.contains('hidden')) {
            return;
        }
        menu.classList.add('hidden');
        trigger.setAttribute('aria-expanded', 'false');
        if (returnFocus) {
            trigger.focus();
        }
    }

    trigger.addEventListener('click', () => (menu.classList.contains('hidden') ? open() : close()));
    trigger.addEventListener('keydown', (event) => {
        if (['ArrowDown', 'ArrowUp'].includes(event.key)) {
            event.preventDefault();
            open(event.key === 'ArrowUp');
        }
    });
    menu.addEventListener('keydown', (event) => {
        const list = items();
        const index = list.indexOf(document.activeElement);
        if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
            event.preventDefault();
            const step = event.key === 'ArrowDown' ? 1 : -1;
            list[(index + step + list.length) % list.length]?.focus();
        } else if (event.key === 'Home' || event.key === 'End') {
            event.preventDefault();
            list[event.key === 'Home' ? 0 : list.length - 1]?.focus();
        } else if (event.key === 'Escape') {
            event.preventDefault();
            close();
        } else if (event.key === 'Tab') {
            close(false);
        }
    });
    menu.addEventListener('click', (event) => {
        if (event.target.closest('[role="menuitem"]')) {
            close();
        }
    });
    document.addEventListener('pointerdown', (event) => {
        if (!menu.contains(event.target) && !trigger.contains(event.target)) {
            close(false);
        }
    });

    return { open, close };
}

/**
 * Wires one picture area: [data-picture="cover"|"avatar"] with its file input, preview, menu, hidden field and line.
 */
export function wirePicture(root) {
    const input = root.querySelector('[data-picture-input]');
    const preview = root.querySelector('[data-picture-preview]');
    const trigger = root.querySelector('[data-picture-menu-button]');
    const menu = root.querySelector('[data-picture-menu]');
    const field = root.querySelector('[data-picture-remove-field]');
    // The cover's "removed" line sits under the avatar, outside the cover box, so it is found by id
    const line = root.querySelector('[data-picture-removed]')
        ?? (root.dataset?.removedLine ? document.getElementById(root.dataset.removedLine) : null);
    const saved = { html: preview.innerHTML, className: preview.className };

    const removal = field && line
        ? createRemoval({
            field,
            line,
            showFallback() {
                input.value = '';
                preview.className = preview.dataset.fallbackClass;
                preview.innerHTML = preview.dataset.fallbackHtml ?? '';
            },
            restore() {
                preview.className = saved.className;
                preview.innerHTML = saved.html;
            },
        })
        : null;

    if (trigger && menu) {
        wireMenu(trigger, menu);
        menu.querySelector('[data-picture-upload]')?.addEventListener('click', () => input.click());
        menu.querySelector('[data-picture-remove]')?.addEventListener('click', () => removal?.remove());
    }
    line?.querySelector('[data-picture-undo]')?.addEventListener('click', () => removal?.undo());

    input.addEventListener('change', () => {
        const file = input.files?.[0];
        if (!file) {
            return;
        }
        removal?.cancel();
        const img = document.createElement('img');
        img.className = 'h-full w-full object-cover';
        img.alt = '';
        img.src = URL.createObjectURL(file);
        preview.replaceChildren(img);
    });
}

if (typeof document !== 'undefined') {
    document.querySelectorAll('[data-picture]').forEach(wirePicture);
}
