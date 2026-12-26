// Finds the most likely beginner mistakes in HTML and CSS, and explains JavaScript errors,
// in plain words with a line number. Used by the guide's "Your turn" boxes and the workspace.
// Plain script (no modules): learner pages load no app.js. Exposes window.CodeCheck.
// It never blocks anything: it only explains. The server still decides what passes.
(function () {
    'use strict';

    /** Tags beginners write that must be closed with </tag>. Void tags (img, br, input…) are left out. */
    const CLOSED_TAGS = ['html', 'head', 'body', 'title', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'p', 'a', 'ul', 'ol', 'li',
        'nav', 'span', 'div', 'button', 'section', 'header', 'footer', 'main', 'article', 'strong', 'em', 'label',
        'form', 'textarea', 'script', 'style', 'small', 'figure', 'figcaption', 'blockquote', 'table', 'tr', 'td', 'th'];
    const KNOWN_TAGS = CLOSED_TAGS.concat(['img', 'br', 'hr', 'input', 'meta', 'link']);

    /** Every real HTML tag (and the SVG ones a page may hold): a tag outside this list is misspelled. */
    const HTML_TAGS = KNOWN_TAGS.concat(['a', 'abbr', 'address', 'area', 'aside', 'audio', 'b', 'base', 'bdi', 'bdo', 'canvas',
        'caption', 'cite', 'code', 'col', 'colgroup', 'data', 'datalist', 'dd', 'del', 'details', 'dfn', 'dialog', 'dl', 'dt',
        'embed', 'fieldset', 'hgroup', 'i', 'iframe', 'ins', 'kbd', 'legend', 'map', 'mark', 'menu', 'meter', 'noscript',
        'object', 'optgroup', 'option', 'output', 'param', 'picture', 'pre', 'progress', 'q', 'rp', 'rt', 'ruby', 's', 'samp',
        'search', 'select', 'slot', 'source', 'sub', 'summary', 'sup', 'tbody', 'template', 'tfoot', 'thead', 'time', 'track',
        'u', 'var', 'video', 'wbr', 'svg', 'path', 'circle', 'rect', 'g', 'line', 'polyline', 'polygon', 'ellipse', 'defs',
        'use', 'text', 'symbol', 'title', 'desc', 'lineargradient', 'radialgradient', 'stop', 'clippath', 'mask', 'tspan']);

    /** Words a value can be, used to guess what a misspelled value meant (darkblu → darkblue). */
    const VALUE_WORDS = ['black', 'white', 'red', 'green', 'blue', 'yellow', 'orange', 'purple', 'pink', 'brown', 'gray',
        'grey', 'navy', 'gold', 'silver', 'teal', 'olive', 'maroon', 'lime', 'aqua', 'coral', 'crimson', 'darkblue',
        'darkred', 'darkgreen', 'lightblue', 'lightgreen', 'lightgray', 'skyblue', 'tomato', 'violet', 'indigo', 'beige',
        'transparent', 'none', 'block', 'inline', 'inline-block', 'flex', 'grid', 'center', 'left', 'right', 'bold',
        'normal', 'italic', 'underline', 'space-between', 'space-around', 'flex-start', 'flex-end', 'wrap', 'column',
        'row', 'auto', 'solid', 'dashed', 'dotted', 'pointer', 'uppercase', 'sticky', 'relative', 'absolute', 'fixed'];

    // ───────────────────────── helpers ─────────────────────────

    function lineAt(text, index) {
        let line = 1;
        for (let i = 0; i < index && i < text.length; i++) {
            if (text.charCodeAt(i) === 10) {
                line++;
            }
        }

        return line;
    }

    /** Replaces a region with spaces but keeps the newlines, so line numbers stay right. */
    function blank(text) {
        return text.replace(/[^\n]/g, ' ');
    }

    function distance(a, b) {
        const rows = Array.from({ length: a.length + 1 }, (_, i) => [i]);
        for (let j = 1; j <= b.length; j++) {
            rows[0][j] = j;
        }
        for (let i = 1; i <= a.length; i++) {
            for (let j = 1; j <= b.length; j++) {
                rows[i][j] = Math.min(rows[i - 1][j] + 1, rows[i][j - 1] + 1, rows[i - 1][j - 1] + (a[i - 1] === b[j - 1] ? 0 : 1));
                // Two letters swapped (sectoin → section) is one mistake, not two
                if (i > 1 && j > 1 && a[i - 1] === b[j - 2] && a[i - 2] === b[j - 1]) {
                    rows[i][j] = Math.min(rows[i][j], rows[i - 2][j - 2] + 1);
                }
            }
        }

        return rows[a.length][b.length];
    }

    /** The closest word in the list, when it is close enough to be a typo. */
    function closest(word, list) {
        let best = null;
        let bestDistance = Infinity;
        const lower = word.toLowerCase();
        list.forEach((candidate) => {
            const d = distance(lower, candidate);
            if (d < bestDistance) {
                best = candidate;
                bestDistance = d;
            }
        });

        return best && bestDistance > 0 && bestDistance <= Math.max(1, Math.floor(lower.length / 3)) ? best : null;
    }

    let cssProperties = null;
    function knownCssProperties() {
        if (!cssProperties) {
            const style = window.getComputedStyle(document.documentElement);
            cssProperties = Array.from({ length: style.length }, (_, i) => style[i]).filter((name) => !name.startsWith('-'));
            ['background', 'border', 'margin', 'padding', 'font', 'list-style', 'gap', 'flex', 'grid-template-columns', 'inset', 'outline', 'transition', 'border-radius', 'text-decoration'].forEach((name) => {
                if (!cssProperties.includes(name)) {
                    cssProperties.push(name);
                }
            });
        }

        return cssProperties;
    }

    function supports(property, value) {
        try {
            return window.CSS && typeof CSS.supports === 'function' ? CSS.supports(property, value) : true;
        } catch (error) {
            return true;
        }
    }

    // ───────────────────────── HTML ─────────────────────────

    /**
     * @param {string} source
     * @returns {{line: number, key: string, params: Object}[]}
     */
    function checkHtml(source) {
        const problems = [];
        // Comments, <script> and <style> content are not HTML to check
        let text = String(source || '').replace(/<!--[\s\S]*?(-->|$)/g, blank).replace(/<![^>]*>/g, blank);
        text = text.replace(/(<script\b[^>]*>)([\s\S]*?)(<\/script\s*>|$)/gi, (all, open, body, close) => open + blank(body) + close);
        text = text.replace(/(<style\b[^>]*>)([\s\S]*?)(<\/style\s*>|$)/gi, (all, open, body, close) => open + blank(body) + close);

        // 1. Quotes inside a tag come in pairs: <a href="#projects> is missing one
        const tagPattern = /<\/?([a-zA-Z][a-zA-Z0-9-]*)\b[^<>]*>/g;
        let match;
        while ((match = tagPattern.exec(text)) !== null) {
            const quotes = (match[0].match(/"/g) || []).length;
            if (quotes % 2 === 1) {
                problems.push({ line: lineAt(text, match.index), key: 'html_quote', params: { tag: match[1].toLowerCase() } });
            }
        }

        // 2a. A space after the "<": < section> (the browser shows it as text)
        const spaced = /<[ \t]+(\/?)([a-zA-Z][a-zA-Z0-9-]*)[^<>\n]*>/g;
        const spacedAt = new Set();
        while ((match = spaced.exec(text)) !== null) {
            spacedAt.add(match.index + match[0].indexOf(match[1] + match[2]));
            problems.push({ line: lineAt(text, match.index), key: 'html_space_after_lt', params: { tag: match[1] + match[2].toLowerCase() } });
        }

        // 2b. A tag written without its "<": h1>Sami</h1> (not the ones above: their "<" is there)
        const withoutTags = text.replace(/<\/?[a-zA-Z][^<>]*>/g, blank);
        const bare = new RegExp('(^|[^\\w<\\/-])(\\/?)(' + KNOWN_TAGS.join('|') + ')(\\s[^<>\\n]*)?>', 'gi');
        while ((match = bare.exec(withoutTags)) !== null) {
            const index = match.index + match[1].length;
            if (spacedAt.has(index)) {
                continue;
            }
            problems.push({ line: lineAt(withoutTags, index), key: 'html_missing_lt', params: { tag: match[2] + match[3].toLowerCase() } });
        }

        // 2c. A misspelled tag name: <sectoin> → "Did you mean <section>?" (once per word)
        const named = /<\/?([a-zA-Z][a-zA-Z0-9]*)\b[^<>]*>/g;
        const misspelled = new Set();
        while ((match = named.exec(text)) !== null) {
            const word = match[1].toLowerCase();
            if (HTML_TAGS.includes(word) || misspelled.has(word)) {
                continue;
            }
            const suggestion = closest(word, HTML_TAGS);
            if (suggestion) {
                misspelled.add(word);
                problems.push({ line: lineAt(text, match.index), key: 'html_unknown_tag_suggest', params: { word, suggestion } });
            }
        }

        // 3. Every <tag> needs its </tag>, and every </tag> needs a <tag> before it
        const stack = [];
        const pairPattern = /<(\/?)([a-zA-Z][a-zA-Z0-9]*)\b[^<>]*>/g;
        while ((match = pairPattern.exec(text)) !== null) {
            const tag = match[2].toLowerCase();
            if (!CLOSED_TAGS.includes(tag)) {
                continue;
            }
            const line = lineAt(text, match.index);
            if (match[1] === '') {
                stack.push({ tag, line });
                continue;
            }
            const openIndex = stack.map((item) => item.tag).lastIndexOf(tag);
            if (openIndex === -1) {
                problems.push({ line, key: 'html_extra_close', params: { tag } });
                continue;
            }
            // Anything opened after it and not closed is reported below
            stack.splice(openIndex).slice(1).forEach((item) => problems.push({ line: item.line, key: 'html_not_closed', params: { tag: item.tag } }));
        }
        stack.forEach((item) => problems.push({ line: item.line, key: 'html_not_closed', params: { tag: item.tag } }));

        // A missing "<" also makes its </tag> look extra: say only the first, real mistake
        const missing = problems.filter((problem) => problem.key === 'html_missing_lt').map((problem) => problem.line + problem.params.tag);
        // "< section>" … "</section>": the closing tag is fine once the space is gone
        const spacedTags = problems.filter((problem) => problem.key === 'html_space_after_lt').map((problem) => problem.params.tag);

        return sortProblems(problems.filter((problem) => problem.key !== 'html_extra_close'
            || !(missing.includes(problem.line + problem.params.tag) || spacedTags.includes(problem.params.tag))));
    }

    // ───────────────────────── CSS ─────────────────────────

    function checkCss(source) {
        const problems = [];
        const text = String(source || '').replace(/\/\*[\s\S]*?(\*\/|$)/g, blank);
        // A ; { or } inside quotes or url(…) belongs to the value: @import url('…wght@500;600')
        const structure = text.replace(/"(?:\\.|[^"\\\n])*"|'(?:\\.|[^'\\\n])*'|\burl\(\s*[^'"\s)][^)\n]*\)/gi, blank);
        const blocks = []; // open blocks: { kind: 'rule' | 'at', line }
        let chunkStart = 0;

        const declaration = (start, end) => {
            const raw = text.slice(start, end);
            const trimmed = raw.trim();
            if (trimmed === '') {
                return;
            }
            const line = lineAt(text, start + raw.indexOf(trimmed[0]));
            const colon = trimmed.indexOf(':');

            // Outside any { }: a style without its braces (an @import line is fine)
            if (blocks.length === 0 && trimmed.startsWith('@')) {
                return;
            }
            if (blocks.length === 0) {
                problems.push({ line, key: 'css_missing_braces', params: {} });

                return;
            }
            if (blocks[blocks.length - 1].kind !== 'rule') {
                return;
            }
            if (colon === -1) {
                const words = trimmed.split(/\s+/);
                problems.push({ line, key: 'css_missing_colon', params: { example: words.length > 1 ? `${words[0]}: ${words.slice(1).join(' ')};` : `${words[0]}: …;` } });

                return;
            }
            const property = trimmed.slice(0, colon).trim().toLowerCase();
            let value = trimmed.slice(colon + 1).trim().replace(/\s*!important\s*$/i, '');

            if (property.startsWith('--')) {
                return;
            }
            // "color: red" then a new line without ";": the next property ended up in this value
            if (/\n/.test(trimmed) && /^[^\n]*\n[\s\S]*:/.test(trimmed.slice(colon + 1))) {
                problems.push({ line, key: 'css_missing_semicolon', params: {} });

                return;
            }
            if (!/^[a-z-]+$/.test(property) || !supports(property, 'inherit')) {
                const suggestion = closest(property, knownCssProperties());
                problems.push({ line, key: suggestion ? 'css_unknown_property_suggest' : 'css_unknown_property', params: { word: property, suggestion } });

                return;
            }
            if (value === '') {
                problems.push({ line, key: 'css_empty_value', params: { property } });

                return;
            }
            if (!supports(property, value)) {
                const words = value.split(/\s+/);
                const wrong = words.find((word) => !supports(property, word) && /^[a-z-]+$/i.test(word) && !supports('color', word)) ?? value;
                const suggestion = /^[a-z-]+$/i.test(wrong) ? closest(wrong, VALUE_WORDS) : null;
                problems.push({ line, key: suggestion ? 'css_bad_value_suggest' : 'css_bad_value', params: { value: wrong, property, suggestion } });
            }
        };

        for (let i = 0; i < text.length; i++) {
            const char = structure[i];
            if (char === '{') {
                const prelude = text.slice(chunkStart, i).trim();
                blocks.push({ kind: prelude.startsWith('@') ? 'at' : 'rule', line: lineAt(text, i) });
                chunkStart = i + 1;
            } else if (char === ';') {
                declaration(chunkStart, i);
                chunkStart = i + 1;
            } else if (char === '}') {
                if (blocks.length === 0) {
                    problems.push({ line: lineAt(text, i), key: 'css_extra_brace', params: {} });
                } else {
                    declaration(chunkStart, i);
                    blocks.pop();
                }
                chunkStart = i + 1;
            }
        }

        const rest = text.slice(chunkStart);
        if (blocks.length > 0) {
            declaration(chunkStart, text.length);
            problems.push({ line: blocks[blocks.length - 1].line, key: 'css_not_closed', params: {} });
        } else if (rest.trim() !== '') {
            problems.push({ line: lineAt(text, chunkStart + rest.indexOf(rest.trim()[0])), key: /:/.test(rest) ? 'css_missing_braces' : 'css_missing_open', params: {} });
        }

        return sortProblems(problems);
    }

    // ───────────────────────── JavaScript errors ─────────────────────────

    /**
     * The learner's line for an error the preview reported. `documentLine` is the line of the
     * whole preview page; we find the same text in the learner's code (robust to any wrapping).
     */
    function learnerLine(code, documentText, documentLine) {
        const lines = String(code || '').split('\n');
        const target = (String(documentText || '').split('\n')[documentLine - 1] || '').trim();
        if (target === '') {
            return null;
        }
        let index = lines.findIndex((line) => line.trim() === target);

        // The last line of a file shares its page line with the closing tags (title.textContent = 'Hi';</script></body>),
        // the first line with the opening tag (<script>const a = 1;)
        if (index === -1) {
            index = lines.findIndex((line) => line.trim() !== '' && target.startsWith(line.trim()));
        }
        if (index === -1) {
            index = lines.findIndex((line) => line.trim() !== '' && target.endsWith(line.trim()));
        }

        return index === -1 ? null : index + 1;
    }

    /**
     * @param {string} message the browser's error message
     * @param {number|null} line the learner's line, when known
     * @param {string} code the learner's code (to read the line)
     */
    function explainJsError(message, line, code) {
        const text = String(message || '');
        const source = line ? (String(code || '').split('\n')[line - 1] || '') : '';
        let match;

        // Reading or changing something that was never found: querySelector / getElementById gave null
        if (/of null|is null|null \(|properties of undefined|undefined \(reading/i.test(text)) {
            let lookupLine = line;
            let lookup = source;

            // title.textContent = …: go back to the line that looked for "title"
            const variable = /([A-Za-z_$][\w$]*)\s*\.\s*[\w$]+/.exec(source);
            if (variable && !/document\s*\.\s*(getElementById|querySelector)/.test(source)) {
                const lines = String(code || '').split('\n');
                const name = variable[1].replace(/\$/g, '\\$');
                const pattern = new RegExp('(?:const|let|var)\\s+' + name + '\\s*=\\s*document\\s*\\.\\s*(?:getElementById|querySelector(?:All)?)\\(');
                const found = lines.findIndex((text) => pattern.test(text));
                if (found !== -1) {
                    lookupLine = found + 1;
                    lookup = lines[found];
                }
            }

            const byId = /getElementById\(\s*['"`]([^'"`]+)['"`]/.exec(lookup);
            const bySelector = /querySelector(?:All)?\(\s*['"`]([^'"`]+)['"`]/.exec(lookup);
            if (byId) {
                return { line: lookupLine, key: 'js_no_element_id', params: { name: byId[1] } };
            }
            if (bySelector) {
                return { line: lookupLine, key: 'js_no_element_selector', params: { name: bySelector[1] } };
            }

            return { line, key: 'js_no_element', params: {} };
        }
        if ((match = /^(?:Uncaught )?ReferenceError: ([\w$]+) is not defined/.exec(text) || /([\w$]+) is not defined/.exec(text))) {
            return { line, key: 'js_not_defined', params: { word: match[1] } };
        }
        if ((match = /([\w$.]+) is not a function/.exec(text))) {
            const word = match[1].split('.').pop();

            return { line, key: 'js_not_function', params: { word } };
        }
        if (/SyntaxError|Unexpected|Invalid or unexpected token|missing \)|Unterminated|expected/i.test(text)) {
            // A ' inside text between ' quotes: 'I'm here'
            const singles = (source.match(/'/g) || []).length;
            if (singles >= 3 || (singles % 2 === 1 && /\w'\w/.test(source))) {
                return { line, key: 'js_apostrophe', params: {} };
            }
            if (((source.match(/"/g) || []).length % 2 === 1) || singles % 2 === 1) {
                return { line, key: 'js_quote', params: {} };
            }

            return { line, key: 'js_syntax', params: {} };
        }

        return { line, key: 'js_other', params: {} };
    }

    // ───────────────────────── messages ─────────────────────────

    function sortProblems(problems) {
        const seen = new Set();

        return problems
            .sort((a, b) => (a.line ?? Infinity) - (b.line ?? Infinity))
            .filter((problem) => {
                const id = problem.line + problem.key;
                if (seen.has(id)) {
                    return false;
                }
                seen.add(id);

                return true;
            });
    }

    /**
     * The problem as plain text in the page's language. `texts` comes from resources/lang/{en,ar}/code_check.php.
     */
    function describe(problem, texts) {
        const template = texts[problem.key] || texts.js_other || '';
        let body = template;
        Object.entries(problem.params || {}).forEach(([name, value]) => {
            body = body.split(':' + name).join(value == null ? '' : String(value));
        });

        const message = problem.line ? (texts.line || 'Line :line').replace(':line', problem.line) + ': ' + body : body;

        return document.documentElement.dir === 'rtl' ? isolateCode(message) : message;
    }

    /**
     * In a right-to-left sentence, code like id="title" shows scrambled ("id="title). Each run of
     * Latin text and symbols is isolated left to right (U+2066 … U+2069, the text form of
     * dir="ltr" with unicode-bidi: isolate); a full stop, comma or colon at its end stays outside,
     * in the sentence, while a semicolon is part of the code.
     */
    function isolateCode(text) {
        return text.replace(/[\x21-\x7E](?:[\x20-\x7E]*[\x21-\x7E])?/g, (run) => {
            const end = /[.,:!?]+$/.exec(run);
            const code = end && end.index > 0 ? run.slice(0, end.index) : run;

            return String.fromCharCode(0x2066) + code + String.fromCharCode(0x2069) + run.slice(code.length);
        });
    }

    /**
     * True when a file holds nothing real: only spaces, or only comments
     * (HTML comments in HTML; block comments in CSS and JavaScript; line comments in JavaScript).
     */
    function isBlank(language, source) {
        let text = String(source || '');
        if (language === 'html') {
            text = text.replace(/<!--[\s\S]*?(-->|$)/g, '');
        } else {
            text = text.replace(/\/\*[\s\S]*?(\*\/|$)/g, '');
            if (language === 'js' || language === 'javascript') {
                text = text.replace(/(^|[^:])\/\/[^\n]*/g, '$1');
            }
        }

        return text.trim() === '';
    }

    /** Checks one file by its language: 'html', 'css' or anything else (no static check). */
    function check(language, source) {
        if (language === 'html') {
            return checkHtml(source);
        }
        if (language === 'css') {
            return checkCss(source);
        }

        return [];
    }

    /**
     * A one-line script for the preview page that sends every error to the parent page.
     * No newlines in it, so it never moves the learner's line numbers.
     */
    function reporterScript(nonce) {
        return '<script>(function(){var n=' + JSON.stringify(nonce) + ';'
            + 'function s(m,l){parent.postMessage({codeCheck:n,message:String(m||"Error"),line:l||null},"*");}'
            + 'window.addEventListener("error",function(e){s(e.message,e.lineno);});'
            + 'window.addEventListener("unhandledrejection",function(e){s(e.reason&&e.reason.message||e.reason,null);});'
            + '})();<\/script>';
    }

    window.CodeCheck = { check, checkHtml, checkCss, isBlank, explainJsError, learnerLine, describe, isolateCode, reporterScript };
})();
