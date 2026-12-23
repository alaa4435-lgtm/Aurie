// Welcome and auth pages (no Alpine): the mobile menu and the Show / Hide password buttons.
(() => {
    // ───── Mobile menu: [data-menu-toggle] opens the panel named by aria-controls ─────
    document.querySelectorAll('[data-menu-toggle]').forEach((toggle) => {
        const panel = document.getElementById(toggle.getAttribute('aria-controls'));
        const label = toggle.querySelector('[data-menu-label]');

        if (!panel) {
            return;
        }

        const setOpen = (open, { focusToggle = false } = {}) => {
            panel.classList.toggle('hidden', !open);
            toggle.setAttribute('aria-expanded', String(open));
            toggle.querySelector('[data-menu-icon="open"]')?.classList.toggle('hidden', open);
            toggle.querySelector('[data-menu-icon="close"]')?.classList.toggle('hidden', !open);
            if (label) {
                label.textContent = open ? toggle.dataset.closeLabel : toggle.dataset.openLabel;
            }
            if (focusToggle) {
                toggle.focus();
            }
        };

        const isOpen = () => toggle.getAttribute('aria-expanded') === 'true';

        toggle.addEventListener('click', () => setOpen(!isOpen()));
        panel.querySelectorAll('a').forEach((link) => link.addEventListener('click', () => setOpen(false)));

        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && isOpen()) {
                setOpen(false, { focusToggle: true });
            }
        });

        document.addEventListener('click', (event) => {
            if (isOpen() && !panel.contains(event.target) && !toggle.contains(event.target)) {
                setOpen(false);
            }
        });
    });

    // ───── Password fields: [data-password-toggle] shows or hides the field named by aria-controls ─────
    document.querySelectorAll('[data-password-toggle]').forEach((button) => {
        const input = document.getElementById(button.getAttribute('aria-controls'));
        const label = button.querySelector('[data-password-label]');

        if (!input) {
            return;
        }

        button.addEventListener('click', () => {
            const shown = input.type === 'password';
            input.type = shown ? 'text' : 'password';
            button.setAttribute('aria-pressed', String(shown));
            button.querySelector('[data-password-icon="show"]')?.classList.toggle('hidden', shown);
            button.querySelector('[data-password-icon="hide"]')?.classList.toggle('hidden', !shown);
            if (label) {
                label.textContent = shown ? button.dataset.hideLabel : button.dataset.showLabel;
            }
        });
    });
})();
