// Colours the code of a plain <textarea> (the guide's "Try it yourself" editors, the workspace while Monaco loads).
// The textarea stays the real editor: it keeps the cursor, the selection, typing and screen readers. Its letters
// are made see-through and a coloured copy of the same code is drawn exactly under them.
//
// The copy must wrap and scroll exactly like the textarea, or the cursor drifts off the letters (the reason an
// earlier coloured layer was removed: its <code> got another font). So the copy takes every text and box style
// from the textarea's own computed style, is as wide as the textarea's text area (without its scrollbar),
// and follows its scroll position.

import { highlight } from './highlight.js';

const COPIED = [
    'fontFamily', 'fontSize', 'fontWeight', 'fontStyle', 'fontStretch', 'fontVariantLigatures', 'fontFeatureSettings',
    'fontKerning', 'lineHeight', 'letterSpacing', 'wordSpacing', 'textTransform', 'textIndent', 'textRendering',
    'tabSize', 'whiteSpace', 'overflowWrap', 'wordBreak', 'hyphens',
    'paddingTop', 'paddingRight', 'paddingBottom', 'paddingLeft',
    'borderTopWidth', 'borderRightWidth', 'borderBottomWidth', 'borderLeftWidth', 'borderStyle',
];

const px = (value) => parseFloat(value) || 0;

/** The editors are dark plum: a light caret, the same as the code text (--code-text in code-theme.css). */
const CARET_FALLBACK = '#F3ECE4';

/**
 * @param {HTMLTextAreaElement} textarea
 * @param {string} language html, css, js or javascript
 * @returns {{ refresh(): void, setLanguage(language: string): void }}
 */
export function colorTextarea(textarea, language) {
    if (textarea.coloredCode) {
        return textarea.coloredCode;
    }

    // getComputedStyle is live: read every value we need BEFORE the letters are made see-through below,
    // or the caret would take the new "transparent" colour and disappear
    const style = getComputedStyle(textarea);
    const background = style.backgroundColor;
    const textColor = style.color;
    const paddingEnd = px(style.paddingRight);

    const layer = document.createElement('div');
    layer.setAttribute('aria-hidden', 'true');
    layer.dataset.codeLayer = '';
    layer.dir = 'ltr';
    Object.assign(layer.style, {
        position: 'absolute',
        overflow: 'hidden',
        pointerEvents: 'none',
        background,
        borderRadius: style.borderRadius,
    });

    const pre = document.createElement('pre');
    Object.assign(pre.style, {
        margin: '0',
        boxSizing: 'border-box',
        borderColor: 'transparent',
        color: textColor,
        textAlign: 'left',
        minHeight: '100%',
        willChange: 'transform',
    });
    layer.appendChild(pre);

    const parent = textarea.parentElement;
    if (getComputedStyle(parent).position === 'static') {
        parent.style.position = 'relative';
    }
    parent.insertBefore(layer, textarea);

    // The textarea on top: see-through letters and background, a visible cursor
    textarea.style.position = 'relative';
    textarea.style.background = 'transparent';
    textarea.style.color = 'transparent';
    textarea.style.webkitTextFillColor = 'transparent';
    // The caret keeps the editor's light text colour (--code-text on the dark plum editor), never the see-through one
    textarea.style.caretColor = `var(--code-text, ${CARET_FALLBACK})`;
    textarea.dataset.colored = '';

    // The textarea measures a line as one run of text, the copy as many coloured pieces, which can round a
    // fraction of a pixel differently. A line exactly as wide as the text area could then wrap in one and not
    // in the other. So the text width is made a whole number of letters plus half a letter: in a monospace
    // font no line can end near the edge, and the two always wrap at the same place.
    const probe = document.createElement('span');
    probe.textContent = '0'.repeat(50);

    function letterWidth() {
        pre.appendChild(probe);
        const width = probe.getBoundingClientRect().width / 50;
        probe.remove();

        return width;
    }

    function place() {
        // On a hidden screen there is nothing to measure: the ResizeObserver below calls this again once it is shown
        if (!textarea.offsetParent) {
            pre.style.width = '0'; // as wide as the hidden textarea: letterWidth() starts from it when it is shown

            return;
        }

        textarea.style.paddingRight = `${paddingEnd}px`;
        const now = getComputedStyle(textarea);
        COPIED.forEach((name) => {
            pre.style[name] = now[name];
        });

        const letter = letterWidth();
        const text = textarea.clientWidth - px(now.paddingLeft) - paddingEnd;
        if (letter > 0 && text > letter) {
            const extra = text - (Math.floor(text / letter - 0.5) + 0.5) * letter;
            textarea.style.paddingRight = `${paddingEnd + extra}px`;
            pre.style.paddingRight = textarea.style.paddingRight;
        }

        Object.assign(layer.style, {
            left: `${textarea.offsetLeft}px`,
            top: `${textarea.offsetTop}px`,
            width: `${textarea.offsetWidth}px`,
            height: `${textarea.offsetHeight}px`,
        });

        // The text wraps at the textarea's text width: its full width minus a scrollbar, if it shows one
        pre.style.width = `${textarea.clientWidth + px(now.borderLeftWidth) + px(now.borderRightWidth)}px`;
        follow();
    }

    function follow() {
        pre.style.transform = `translate(${-textarea.scrollLeft}px, ${-textarea.scrollTop}px)`;
    }

    function paint() {
        // A last empty line has no height in a <pre>: the space keeps it, so the cursor's line is drawn too
        pre.innerHTML = highlight(textarea.value, language) + '\n ';
        place(); // a new line can bring in a scrollbar, which narrows the text
    }

    textarea.addEventListener('input', paint);
    textarea.addEventListener('scroll', follow);

    const resized = new ResizeObserver(place);
    resized.observe(textarea);
    resized.observe(parent);
    document.fonts?.ready.then(place);

    paint();

    textarea.coloredCode = {
        refresh: paint,
        setLanguage(name) {
            language = name;
            paint();
        },
    };

    return textarea.coloredCode;
}
