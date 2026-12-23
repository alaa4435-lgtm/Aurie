// The learner profile (/u/{username}): copy the profile link, close the "..." menu and the heatmap tooltip. Plain JS (layouts/project has no Alpine).
(() => {
    const root = document.querySelector('[data-profile]');
    if (!root) {
        return;
    }

    const toast = root.querySelector('[data-profile-toast]');
    const menu = root.querySelector('[data-profile-menu]');
    let toastTimer;

    function showToast() {
        if (!toast) {
            return;
        }
        toast.classList.remove('hidden');
        clearTimeout(toastTimer);
        toastTimer = setTimeout(() => toast.classList.add('hidden'), 2500);
    }

    async function copy(text) {
        try {
            await navigator.clipboard.writeText(text);
        } catch {
            const field = document.createElement('textarea');
            field.value = text;
            field.setAttribute('readonly', '');
            field.className = 'fixed -top-full';
            document.body.append(field);
            field.select();
            document.execCommand('copy');
            field.remove();
        }
        showToast();
    }

    root.querySelectorAll('[data-copy-link]').forEach((button) => {
        button.addEventListener('click', () => {
            menu?.removeAttribute('open');
            copy(root.dataset.profileUrl);
        });
    });

    // The "..." menu closes on Esc and on a click outside it
    if (menu) {
        document.addEventListener('pointerdown', (event) => {
            if (menu.open && !menu.contains(event.target)) {
                menu.removeAttribute('open');
            }
        });
        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && menu.open) {
                menu.removeAttribute('open');
                menu.querySelector('summary')?.focus();
            }
        });
    }

    // Heatmap: one tooltip, placed over the day under the pointer
    const heatmap = root.querySelector('[data-heatmap]');
    const tip = heatmap?.querySelector('[data-heatmap-tip]');
    // Open the heatmap on the current months when it scrolls (phones): the end of the year side
    if (heatmap && heatmap.scrollWidth > heatmap.clientWidth) {
        const rtl = getComputedStyle(heatmap).direction === 'rtl';
        heatmap.scrollLeft = rtl ? -heatmap.scrollWidth : heatmap.scrollWidth;
    }
    if (heatmap && tip) {
        heatmap.addEventListener('pointerover', (event) => {
            const day = event.target.closest('[data-tip]');
            if (!day) {
                tip.classList.add('hidden');
                return;
            }
            tip.textContent = day.dataset.tip;
            tip.classList.remove('hidden');
            const box = heatmap.getBoundingClientRect();
            const cell = day.getBoundingClientRect();
            const left = cell.left - box.left + heatmap.scrollLeft + cell.width / 2 - tip.offsetWidth / 2;
            tip.style.left = `${Math.max(0, Math.min(left, heatmap.scrollWidth - tip.offsetWidth))}px`;
            // Above the day; below it when there is no room above (the first rows)
            const above = cell.top - box.top - tip.offsetHeight - 6;
            tip.style.top = `${above >= 0 ? above : cell.bottom - box.top + 6}px`;
        });
        heatmap.addEventListener('pointerleave', () => tip.classList.add('hidden'));
    }
})();
