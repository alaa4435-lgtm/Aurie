// Colours the guide's read-only code blocks ([data-highlight]); without JavaScript they stay plain.
// Colours: public/css/code-theme.css.
// The "Try it yourself" editors are plain textareas (no coloured layer), so the cursor and the
// selection always sit on the letters you see; here they only get Tab = two spaces.

import { highlight } from '../editor/highlight.js';

document.querySelectorAll('[data-highlight]').forEach((code) => {
    code.innerHTML = highlight(code.textContent, code.dataset.highlight);
});

document.querySelectorAll('textarea[data-try-code]').forEach((textarea) => {
    // Tab inserts two spaces instead of leaving the editor (Esc then Tab still moves on)
    let escaped = false;

    textarea.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            escaped = true;

            return;
        }

        if (event.key === 'Tab' && !event.shiftKey && !escaped) {
            event.preventDefault();
            textarea.setRangeText('  ', textarea.selectionStart, textarea.selectionEnd, 'end');
        }

        escaped = false;
    });
});
