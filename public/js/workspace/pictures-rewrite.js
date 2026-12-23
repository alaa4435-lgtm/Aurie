// Bare picture names in the learner's code become the pictures' addresses, for the live preview.
// The same rules as App\Support\PictureRewriter (PHP), which does the finished parts and the published site.
// The map (name => address) comes from the server: only the learner's own pictures and the starter pictures.
// Nothing adds a line, so error line numbers stay right.

export function rewritePictures(code, map) {
    if (!code || !map || Object.keys(map).length === 0) {
        return code || '';
    }

    const resolve = (value) => {
        const name = String(value).trim().replace(/^\.\//, '');

        return Object.prototype.hasOwnProperty.call(map, name) ? map[name] : null;
    };

    return code
        // url(name), url('name'), url("name")
        .replace(/url\(\s*(['"]?)([^'")\s]+)\1\s*\)/gi, (match, quote, value) => {
            const address = resolve(value);

            return address === null ? match : `url("${address}")`;
        })
        // src="name", poster="name" (quoted or not)
        .replace(/(\b(?:src|poster)\s*=\s*)(?:"([^"]*)"|'([^']*)'|([^\s"'>]+))/gi, (match, lead, double, single, bare) => {
            const address = resolve(double ?? single ?? bare ?? '');

            return address === null ? match : `${lead}"${address}"`;
        })
        // srcset="name 1x, other.jpg 2x"
        .replace(/(\bsrcset\s*=\s*)(["'])([\s\S]*?)\2/gi, (match, lead, quote, list) => {
            const candidates = list.split(',').map((candidate) => {
                const [first, ...rest] = candidate.trim().split(/\s+/);
                const address = resolve(first ?? '');

                return address === null ? candidate : ' ' + [address, ...rest].join(' ');
            });

            return lead + quote + candidates.join(',').trim() + quote;
        });
}
