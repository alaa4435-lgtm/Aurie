// Live preview of the workspace: builds the iframe's srcdoc and listens for runtime errors.
// The iframe is sandboxed with allow-scripts ONLY (never the same-origin flag), so the
// learner's code cannot reach this page. Errors are only used to show a warning.

const LINKED_STYLESHEET = /<link\b[^>]*\bhref\s*=\s*["']?(?:\.\/)?style\.css["']?[^>]*>/gi;
const LINKED_SCRIPT = /<script\b[^>]*\bsrc\s*=\s*["']?(?:\.\/)?script\.js["']?[^>]*>\s*<\/script\s*>/gi;

function randomNonce() {
    const bytes = new Uint8Array(16);
    crypto.getRandomValues(bytes);

    return Array.from(bytes, (byte) => byte.toString(16).padStart(2, '0')).join('');
}

function isFullDocument(html) {
    return /<!doctype\s|<html[\s>]/i.test(html);
}

/** Inserts `insert` before the first match of `tag` (e.g. </head>), or with `fallback()` when the tag is missing. */
function insertBefore(source, tag, insert, fallback) {
    const index = source.search(tag);

    return index === -1 ? fallback(source, insert) : source.slice(0, index) + insert + source.slice(index);
}

/**
 * The reporter runs before the learner's script, so errors in that script are caught too.
 * One line only (no newlines), so the learner's code keeps its line numbers in the page.
 */
function reporterScript(nonce) {
    return '<script>(function(){var nonce=' + JSON.stringify(nonce) + ';var errors=[];'
        + 'function report(message,line){errors.push({message:String(message||"Error"),line:line||null});'
        + 'parent.postMessage({nonce:nonce,errors:errors.slice()},"*");}'
        + 'window.addEventListener("error",function(e){report(e.message,e.lineno);});'
        + 'window.addEventListener("unhandledrejection",function(e){report(e.reason&&e.reason.message||e.reason,null);});'
        + '})();<\/script>';
}

/**
 * "Preview hover" (touch screens): every :hover becomes a pseudo-class that always matches,
 * with the same weight (specificity), so the hover styles show without a mouse. Lines stay where they are.
 */
export function showHoverStyles(css) {
    return (css || '').replace(/:hover\b/g, ':not(.aurie-never)');
}

/**
 * The page shown in the preview: the learner's HTML (wrapped when it is not a full document),
 * their CSS in a <style> before </head> and their JS in a <script> before </body>.
 * <link href="style.css"> and <script src="script.js"> tags they typed are removed.
 */
export function buildDocument(html, css, js, nonce, { hover = false } = {}) {
    let page = (html || '').replace(LINKED_STYLESHEET, '').replace(LINKED_SCRIPT, '');

    // TODO fragment mode: stack the completed earlier fragments before the current one.
    if (!isFullDocument(page)) {
        page = '<!DOCTYPE html><html><head></head><body>' + page + '</body></html>';
    }

    const style = '<style>' + (hover ? showHoverStyles(css) : (css || '')).replace(/<\/style/gi, '<\\/style') + '</style>';
    const script = '<script>' + (js || '').replace(/<\/script/gi, '<\\/script') + '<\/script>';
    page = insertBefore(page, /<\/head\s*>/i, style, (source, insert) =>
        insertBefore(source, /<body[\s>]/i, '<head>' + insert + '</head>', (rest, value) => value + rest));
    page = insertBefore(page, /<\/body\s*>/i, script, (source, insert) => source + insert);

    // The reporter goes first in <head>, before any script of the learner
    const reporter = reporterScript(nonce);
    const headOpen = /<head\b[^>]*>/i.exec(page);

    return headOpen
        ? page.slice(0, headOpen.index + headOpen[0].length) + reporter + page.slice(headOpen.index + headOpen[0].length)
        : reporter + page;
}

/**
 * @param {HTMLIFrameElement} iframe
 * @param {(errors: {message: string, line: number|null}[], page: string) => void} onErrors
 *        `page` is the whole preview page, so a line of it can be traced back to the learner's code
 */
export function createPreview(iframe, onErrors) {
    let nonce = null;
    let timer = null;
    let page = '';
    let hover = false;
    let last = null;

    window.addEventListener('message', (event) => {
        if (event.source !== iframe.contentWindow || !event.data || event.data.nonce !== nonce) {
            return;
        }

        onErrors(Array.isArray(event.data.errors) ? event.data.errors : [], page);
    });

    function render(code) {
        last = code;
        nonce = randomNonce();
        page = buildDocument(code.html, code.css, code.js, nonce, { hover });
        onErrors([], page);
        iframe.srcdoc = page;
    }

    return {
        render,
        /** Show the :hover styles (or not) and redraw at once. */
        setHover(on) {
            hover = on;
            if (last) {
                render(last);
            }
        },
        /** Rebuild 600 ms after the last change. */
        schedule(code) {
            clearTimeout(timer);
            timer = setTimeout(() => render(code), 600);
        },
    };
}
