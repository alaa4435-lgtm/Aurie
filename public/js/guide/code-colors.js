// Colours the guide's code: read-only code blocks ([data-highlight]) and the "Try it yourself"
// editors ([data-code-editor]: a coloured <pre> under a textarea with transparent text).
// Without JavaScript both stay plain and readable. Colours: public/css/code-theme.css.

import { highlight } from '../editor/highlight.js';

document.querySelectorAll('[data-highlight]').forEach((code) => {
    code.innerHTML = highlight(code.textContent, code.dataset.highlight);
});

document.querySelectorAll('[data-code-editor]').forEach((wrapper) => {
    const textarea = wrapper.querySelector('textarea');
    const pre = wrapper.querySelector('pre');
    const target = pre.querySelector('[data-code-colours]');

    const paint = () => {
        // A trailing newline needs a character after it, or the last empty line has no height
        target.innerHTML = highlight(textarea.value) + (textarea.value.endsWith('\n') ? ' ' : '');
        pre.scrollTop = textarea.scrollTop;
    };

    textarea.addEventListener('input', paint);
    textarea.addEventListener('scroll', () => {
        pre.scrollTop = textarea.scrollTop;
        pre.scrollLeft = textarea.scrollLeft;
    });

    // Tab inserts two spaces instead of leaving the editor (Esc then Tab still moves on)
    let escaped = false;
    textarea.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            escaped = true;

            return;
        }

        if (event.key === 'Tab' && !event.shiftKey && !escaped) {
            event.preventDefault();
            const { selectionStart: start, selectionEnd: end } = textarea;
            textarea.setRangeText('  ', start, end, 'end');
            paint();
        }

        escaped = false;
    });

    paint();
    wrapper.classList.add('is-coloured');
});
