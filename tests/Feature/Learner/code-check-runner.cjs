// Runs public/js/code-check.js outside a browser for the Pest tests (CodeCheckRunsTest, UsabilityFixesTest).
// Input on stdin: {"dir": "ltr"|"rtl", "calls": [{"fn": "checkHtml", "args": [...]}, ...]}
// Output on stdout: a JSON list with one result per call.
// Without a browser there is no CSS.supports or computed style, so the CSS property checks stay quiet here.
const fs = require('fs');
const path = require('path');
const vm = require('vm');

const input = JSON.parse(fs.readFileSync(0, 'utf8'));
const window = { getComputedStyle: () => ({ length: 0 }) };
const sandbox = { window, document: { documentElement: { dir: input.dir || 'ltr' } } };

vm.createContext(sandbox);
vm.runInContext(fs.readFileSync(path.join(__dirname, '../../../public/js/code-check.js'), 'utf8'), sandbox);

const results = input.calls.map(({ fn, args }) => window.CodeCheck[fn](...args));
process.stdout.write(JSON.stringify(results));
