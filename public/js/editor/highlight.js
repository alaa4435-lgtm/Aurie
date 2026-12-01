// Small syntax colouring for the guide's code (HTML with <style>/<script> inside, CSS, JavaScript).
// Returns escaped HTML with <span class="tok-*"> around tokens; the colours live in public/css/code-theme.css.
// It only colours text: it never runs or changes the learner's code.

const escape = (text) => text.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
const span = (kind, text) => (text === '' ? '' : `<span class="tok-${kind}">${escape(text)}</span>`);

const JS_KEYWORDS = new Set([
    'const', 'let', 'var', 'function', 'return', 'if', 'else', 'for', 'while', 'do', 'break', 'continue',
    'new', 'class', 'extends', 'this', 'true', 'false', 'null', 'undefined', 'typeof', 'instanceof',
    'switch', 'case', 'default', 'try', 'catch', 'finally', 'throw', 'async', 'await', 'of', 'in',
    'import', 'export', 'from',
]);

/** JavaScript: comments, strings, numbers, keywords, function names. */
export function highlightJs(code) {
    const pattern = /(\/\/[^\n]*|\/\*[\s\S]*?(?:\*\/|$))|("(?:\\.|[^"\\\n])*"?|'(?:\\.|[^'\\\n])*'?|`(?:\\.|[^`\\])*`?)|(\b\d+(?:\.\d+)?\b)|([A-Za-z_$][\w$]*)(\s*\()?|([{}()[\];,.=+\-*/<>!&|?:]+)/g;
    let out = '';
    let last = 0;

    for (const match of code.matchAll(pattern)) {
        out += escape(code.slice(last, match.index));
        const [whole, comment, string, number, word, call, punct] = match;

        if (comment) {
            out += span('comment', comment);
        } else if (string) {
            out += span('string', string);
        } else if (number) {
            out += span('number', number);
        } else if (word) {
            out += JS_KEYWORDS.has(word) ? span('keyword', word) : (call ? span('function', word) : escape(word));
            out += call ? escape(call.slice(0, -1)) + span('punct', '(') : '';
        } else if (punct) {
            out += span('punct', punct);
        }

        last = match.index + whole.length;
    }

    return out + escape(code.slice(last));
}

/** A CSS value: numbers with units, #colours, strings, function names. */
function cssValue(value) {
    const pattern = /("(?:\\.|[^"\\])*"?|'(?:\\.|[^'\\])*'?)|(#[0-9a-fA-F]{3,8}\b|-?\b\d+(?:\.\d+)?(?:[a-z%]+)?)|([a-zA-Z-]+)(\()|(!important)/g;
    let out = '';
    let last = 0;

    for (const match of value.matchAll(pattern)) {
        out += escape(value.slice(last, match.index));
        const [whole, string, number, fn, paren, important] = match;

        if (string) {
            out += span('string', string);
        } else if (number) {
            out += span('number', number);
        } else if (fn) {
            out += span('function', fn) + span('punct', paren);
        } else if (important) {
            out += span('keyword', important);
        }

        last = match.index + whole.length;
    }

    return out + escape(value.slice(last));
}

/** CSS: selectors, properties, values, comments, @rules. */
export function highlightCss(code) {
    let out = '';
    let i = 0;
    let depth = 0;

    while (i < code.length) {
        if (code.startsWith('/*', i)) {
            const end = code.indexOf('*/', i + 2);
            const stop = end === -1 ? code.length : end + 2;
            out += span('comment', code.slice(i, stop));
            i = stop;
            continue;
        }

        const char = code[i];

        if (char === '{' || char === '}' || char === ';') {
            depth += char === '{' ? 1 : (char === '}' ? -1 : 0);
            depth = Math.max(depth, 0);
            out += span('punct', char);
            i++;
            continue;
        }

        // Read up to the next { } ; or comment
        let end = i;
        while (end < code.length && !'{};'.includes(code[end]) && !code.startsWith('/*', end)) {
            end++;
        }
        const segment = code.slice(i, end);
        const opensBlock = code[end] === '{';

        if (opensBlock || depth === 0) {
            // A selector (or an @rule like @media)
            out += segment.replace(/(\s*)(@[\w-]+)?([\s\S]*?)(\s*)$/, (_, lead, at, rest, trail) =>
                escape(lead) + (at ? span('keyword', at) + escape(rest) : span('tag', rest)) + escape(trail));
        } else {
            const colon = segment.indexOf(':');
            if (colon === -1) {
                out += escape(segment);
            } else {
                const name = segment.slice(0, colon);
                const lead = name.match(/^\s*/)[0];
                out += escape(lead) + span('property', name.slice(lead.length)) + span('punct', ':') + cssValue(segment.slice(colon + 1));
            }
        }

        i = end;
    }

    return out;
}

/** Inside one tag: <name attr="value">. */
function htmlTag(tag) {
    const match = tag.match(/^(<\/?)([\w-]+)([\s\S]*?)(\/?>)?$/);

    if (!match) {
        return escape(tag);
    }

    const [, open, name, attributes, close = ''] = match;
    const coloured = attributes.replace(/([^\s=]+)(\s*=\s*)?("[^"]*"?|'[^']*'?|[^\s"'>]+)?/g, (whole, attr, equals, value) => {
        if (/^["']/.test(attr)) {
            return span('string', whole);
        }

        return span('attr', attr) + (equals ? span('punct', equals) : '') + (value ? span('string', value) : '');
    });

    // Anything the attribute pattern skips is whitespace or "=", both safe as they are
    return span('punct', open) + span('tag', name) + coloured + span('punct', close);
}

/** HTML, with the CSS of <style> and the JavaScript of <script> coloured too. */
export function highlightHtml(code) {
    const pattern = /(<!--[\s\S]*?(?:-->|$))|(<!DOCTYPE[^>]*>?)|(<\/?[\w-]+(?:"[^"]*"|'[^']*'|[^'">])*>?)/gi;
    let out = '';
    let last = 0;
    let rawUntil = null; // inside <style> or <script>
    let rawStart = 0;
    let rawKind = null;

    for (const match of code.matchAll(pattern)) {
        const [whole, comment, doctype, tag] = match;

        if (rawUntil) {
            if (!tag || !new RegExp(`^</${rawUntil}`, 'i').test(tag)) {
                continue; // still inside <style>/<script>
            }

            const inner = code.slice(rawStart, match.index);
            out += rawKind === 'css' ? highlightCss(inner) : highlightJs(inner);
            rawUntil = null;
        } else {
            out += escape(code.slice(last, match.index));
        }

        if (comment) {
            out += span('comment', comment);
        } else if (doctype) {
            out += span('keyword', doctype);
        } else if (tag) {
            out += htmlTag(tag);
            const name = tag.match(/^<([\w-]+)/)?.[1]?.toLowerCase();

            if ((name === 'style' || name === 'script') && !tag.endsWith('/>')) {
                rawUntil = name;
                rawKind = name === 'style' ? 'css' : 'js';
                rawStart = match.index + whole.length;
            }
        }

        last = match.index + whole.length;
    }

    if (rawUntil) {
        const inner = code.slice(rawStart);

        return out + (rawKind === 'css' ? highlightCss(inner) : highlightJs(inner));
    }

    return out + escape(code.slice(last));
}

export function highlight(code, language = 'html') {
    const lang = String(language).toLowerCase();

    if (lang === 'css') {
        return highlightCss(code);
    }

    if (lang === 'js' || lang === 'javascript') {
        return highlightJs(code);
    }

    return highlightHtml(code);
}
