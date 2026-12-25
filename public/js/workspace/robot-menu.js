// The phone workspace (640px and below): one media query for every script, and the small menu above the
// robot button. The styles are in resources/css/learner.css under the same query. A short phone turned
// sideways keeps its own layout (code and result side by side), so it is not part of it.

export const PHONE = window.matchMedia('(max-width: 640px) and (orientation: portrait), (max-width: 640px) and (min-height: 501px)');

/**
 * @param {object} parts
 *   button: the robot; panel: the box above it; menu: the role="menu" list inside it;
 *   onOpen(): puts the other panels away; onChoose(name): the item's data-robot-item
 * @returns {{ toggle: () => void, close: (returnFocus?: boolean) => void, isOpen: () => boolean }}
 */
export function createRobotMenu({ button, panel, menu, onOpen, onChoose }) {
    const items = [...menu.querySelectorAll('[role="menuitem"]')];
    const isOpen = () => !panel.classList.contains('hidden');

    /** The box starts where the robot starts, on both reading directions, and never leaves the screen. */
    function place() {
        const box = button.getBoundingClientRect();
        const width = document.documentElement.clientWidth;
        const start = document.documentElement.dir === 'rtl' ? width - box.right : box.left;
        panel.style.insetInlineStart = `${Math.max(8, Math.min(start, width - panel.offsetWidth - 8))}px`;
    }

    function open() {
        onOpen();
        panel.classList.remove('hidden');
        place();
        button.setAttribute('aria-expanded', 'true');
        items[0].focus({ preventScroll: true });
    }

    function close(returnFocus = true) {
        if (!isOpen()) {
            return;
        }
        panel.classList.add('hidden');
        syncButton();
        if (returnFocus) {
            button.focus({ preventScroll: true });
        }
    }

    /** On the desktop the robot opens the last answer itself, so it is no menu button there. */
    function syncButton() {
        if (PHONE.matches) {
            button.setAttribute('aria-haspopup', 'menu');
            button.setAttribute('aria-expanded', String(isOpen()));
            button.setAttribute('aria-controls', menu.id);
        } else {
            button.removeAttribute('aria-haspopup');
            button.removeAttribute('aria-expanded');
            button.setAttribute('aria-controls', 'ws-ai-card');
        }
    }

    menu.addEventListener('click', (event) => {
        const item = event.target.closest('[role="menuitem"]');
        if (item) {
            close();
            onChoose(item.dataset.robotItem);
        }
    });

    panel.addEventListener('keydown', (event) => {
        const index = items.indexOf(document.activeElement);
        const next = { ArrowDown: index + 1, ArrowUp: index - 1, Home: 0, End: items.length - 1 }[event.key];
        if (next !== undefined) {
            event.preventDefault();
            items[(next + items.length) % items.length].focus();
        } else if (event.key === 'Tab') {
            close();
        }
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            close();
        }
    });

    // A tap outside closes it. The focus goes back to the robot, unless the tap put it somewhere else (the code, say)
    document.addEventListener('pointerdown', (event) => {
        if (!isOpen() || panel.contains(event.target) || button.contains(event.target)) {
            return;
        }
        close(false);
        setTimeout(() => {
            // Nothing to focus under the finger: the browser leaves it on the page (or on its main wrapper)
            if (!document.activeElement || document.activeElement.contains(button)) {
                button.focus({ preventScroll: true });
            }
        }, 350);
    });

    window.addEventListener('resize', () => isOpen() && place());
    PHONE.addEventListener('change', () => {
        close(false);
        syncButton();
    });
    syncButton();

    return { toggle: () => (isOpen() ? close() : open()), close, isOpen };
}
