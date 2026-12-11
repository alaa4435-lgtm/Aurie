// Colours the guide's code: the read-only code blocks ([data-highlight]) and the "Try it yourself" editors.
// Colours: public/css/code-theme.css. Without JavaScript both stay plain text.
// The editors stay real textareas with their code coloured underneath (public/js/editor/colored-textarea.js);
// here they also get Tab = two spaces.

import { highlight } from '../editor/highlight.js';
import { colorTextarea } from '../editor/colored-textarea.js';

document.querySelectorAll('[data-highlight]').forEach((code) => {
    code.innerHTML = highlight(code.textContent, code.dataset.highlight);
});

document.querySelectorAll('textarea[data-try-code]').forEach((textarea) => {
    colorTextarea(textarea, textarea.dataset.language ?? 'html');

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
            // setRangeText fires no input event: recolour the code and redraw the result
            textarea.dispatchEvent(new Event('input'));
        }

        escaped = false;
    });
});
