// The code shown as a placeholder in "A short example that passes this check": one ready example for each check, built
// from the fields the admin already filled when that is simple, else a fixed one. A placeholder only: never sent or saved.

const WORDS = ['One', 'Two', 'Three', 'Four'];
const EMPTY_TAGS = ['area', 'br', 'col', 'embed', 'hr', 'img', 'input', 'link', 'meta', 'source', 'track', 'wbr'];

/** "h2", ".card", "a.btn" or "#top" as an element; null for a longer selector */
function elementOf(selector) {
    const [, tag = '', id = '', classes = ''] = selector.match(/^([a-z][a-z0-9]*)?(#[\w-]+)?((?:\.[\w-]+)*)$/i) ?? [];

    if (!tag && !id && !classes) {
        return null;
    }

    const name = tag.toLowerCase() || 'div';
    const open = `<${name}${id && ` id="${id.slice(1)}"`}${classes && ` class="${classes.slice(1).replaceAll('.', ' ')}"`}>`;

    return { isEmpty: EMPTY_TAGS.includes(name), write: (text) => (EMPTY_TAGS.includes(name) ? open : `${open}${text}</${name}>`) };
}

/**
 * @param {string} type title, count, text, link or css
 * @param {{ selector?: string, min?: string, href?: string, property?: string, value?: string }} fields
 */
export function exampleHint(type, fields = {}) {
    const filled = (name) => (fields[name] ?? '').trim();
    const element = elementOf(filled('selector'));

    switch (type) {
        case 'title':
            return '<title>My page</title>';
        case 'count': {
            const min = filled('selector') ? Math.max(1, parseInt(filled('min'), 10) || 1) : 2;
            const { write } = element ?? elementOf('h2');

            return WORDS.slice(0, min).map(write).join(' ') + (min > WORDS.length ? ' …' : '');
        }
        case 'text':
            return (element && !element.isEmpty ? element : elementOf('h1')).write('Hello');
        case 'link': {
            const href = filled('href');

            return href && !href.includes('"') ? `<a href="${href}">My link</a>` : '<a href="about.html">About</a>';
        }
        case 'css': {
            const property = filled('property');

            return `${filled('selector') || 'h1'} { ${property || 'color'}: ${filled('value') || (property && property !== 'color' ? '…' : 'red')}; }`;
        }
        default:
            return '';
    }
}
