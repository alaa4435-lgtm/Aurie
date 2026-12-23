/*
 * Ctrl+S (⌘S on a Mac) on every page of the site.
 *
 * - The browser's "Save page as" never opens.
 * - It presses the page's save button: the element marked [data-save-shortcut]. A button marked
 *   data-save-shortcut="focus" (a second form on the page, the project name) is pressed only while
 *   the learner is typing in its own form.
 * - A page that handles the keys itself (the admin lesson editor) calls preventDefault first, and is left alone.
 * - The key's place counts, not its letter: on an Arabic keyboard the same key types "س".
 */
(function () {
    const isMac = /Mac|iPhone|iPad/.test(navigator.platform || navigator.userAgent);

    function isSaveKeys(event) {
        const isS = event.code === 'KeyS' || (event.key || '').toLowerCase() === 's';

        return isS && (event.ctrlKey || event.metaKey) && !event.altKey && !event.shiftKey;
    }

    function isUsable(button) {
        return !button.disabled && button.getAttribute('aria-disabled') !== 'true';
    }

    /** The save button for this key press: the one in the form being typed in, else the page's own. */
    function target() {
        const form = document.activeElement && document.activeElement.closest ? document.activeElement.closest('form') : null;
        const inForm = form ? form.querySelector('[data-save-shortcut]') : null;

        if (inForm) {
            return inForm;
        }

        return Array.from(document.querySelectorAll('[data-save-shortcut]')).find((button) => button.dataset.saveShortcut !== 'focus') || null;
    }

    // On window, so a page's own handler on document runs first and can take the keys
    window.addEventListener('keydown', function (event) {
        if (!isSaveKeys(event) || event.defaultPrevented) {
            return;
        }

        event.preventDefault();

        const button = target();

        if (event.repeat || !button || !isUsable(button)) {
            return;
        }

        if (button.type === 'submit' && button.form) {
            button.form.requestSubmit(button);
        } else {
            button.click();
        }
    });

    // Tell people about the keys: tooltip and screen readers
    document.addEventListener('DOMContentLoaded', function () {
        const keys = isMac ? '⌘S' : 'Ctrl+S';

        document.querySelectorAll('[data-save-shortcut]').forEach(function (button) {
            button.setAttribute('aria-keyshortcuts', 'Control+S Meta+S');

            if (button.title && button.title.indexOf(keys) === -1) {
                button.title = button.title + ' (' + keys + ')';
            } else if (!button.title) {
                button.title = keys;
            }
        });
    });
})();
