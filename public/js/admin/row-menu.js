/**
 * The "⋯" menu of a row (admin users): one open at a time, arrow keys, Escape, and the questions before
 * suspending, reactivating or deleting inside the same panel. Works on rows that arrive later (live-list.js).
 */
(function () {
    const MENU = '[data-menu]';
    let open = null;

    const items = (menu) => [...menu.querySelectorAll('[role="menuitem"]')];

    /* Above the button when there is no room below it */
    function place(menu) {
        const panel = menu.querySelector('[data-menu-panel]');
        const button = menu.querySelector('[data-menu-button]').getBoundingClientRect();
        const height = panel.offsetHeight + 8;

        panel.dataset.above = String(button.bottom + height > window.innerHeight && button.top - height > 64);
    }

    /* name: the question to show, or null for the list of actions */
    function showView(menu, name) {
        menu.querySelector('[data-menu-items]').classList.toggle('hidden', name !== null);
        menu.querySelectorAll('[data-menu-confirm]').forEach((question) => {
            question.classList.toggle('hidden', question.dataset.menuConfirm !== name);
        });
        place(menu);
    }

    function close(returnFocus = false) {
        if (!open) {
            return;
        }

        const menu = open;
        const button = menu.querySelector('[data-menu-button]');

        open = null;
        menu.dataset.open = 'false';
        menu.querySelector('[data-menu-panel]').classList.add('hidden');
        button.setAttribute('aria-expanded', 'false');

        if (returnFocus) {
            button.focus();
        }
    }

    function show(menu) {
        close();
        open = menu;
        menu.dataset.open = 'true';
        menu.querySelector('[data-menu-panel]').classList.remove('hidden');
        menu.querySelector('[data-menu-button]').setAttribute('aria-expanded', 'true');
        showView(menu, null);
        items(menu)[0].focus();
    }

    document.addEventListener('click', (event) => {
        const menu = event.target.closest(MENU);

        if (!menu) {
            close();

            return;
        }

        const ask = event.target.closest('[data-menu-ask]');

        if (event.target.closest('[data-menu-button]')) {
            if (menu === open) {
                close(true);
            } else {
                show(menu);
            }
        } else if (ask) {
            showView(menu, ask.dataset.menuAsk);
            menu.querySelector(`[data-menu-confirm="${ask.dataset.menuAsk}"] [data-menu-cancel]`).focus();
        } else if (event.target.closest('[data-menu-cancel]')) {
            close(true);
        }
    });

    document.addEventListener('keydown', (event) => {
        const button = event.target.closest('[data-menu-button]');

        if (button && event.key === 'ArrowDown') {
            event.preventDefault();
            show(button.closest(MENU));

            return;
        }

        if (!open) {
            return;
        }

        if (event.key === 'Escape') {
            event.preventDefault();
            close(true);

            return;
        }

        const all = items(open);
        const index = all.indexOf(event.target);

        if (index === -1) {
            return;
        }

        const target = {
            ArrowDown: (index + 1) % all.length,
            ArrowUp: (index - 1 + all.length) % all.length,
            Home: 0,
            End: all.length - 1,
        }[event.key];

        if (target !== undefined) {
            event.preventDefault();
            all[target].focus();
        }
    });

    /* Tab out of the panel closes it */
    document.addEventListener('focusin', (event) => {
        if (open && !open.contains(event.target)) {
            close();
        }
    });
})();
