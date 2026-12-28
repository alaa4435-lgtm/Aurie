<script>
    window.CODE_CHECK_TEXT = @json(__('code_check'));
</script>
<script src="{{ asset('js/code-check.js') }}?v={{ filemtime(public_path('js/code-check.js')) }}"></script>
<script>
    // Copy buttons on code blocks
    document.querySelectorAll('[data-copy]').forEach((button) => {
        button.addEventListener('click', async () => {
            const code = button.closest('[data-example]').querySelector('code').textContent;
            const label = button.querySelector('span');

            try {
                await navigator.clipboard.writeText(code);
                label.textContent = button.dataset.copied;
                setTimeout(() => { label.textContent = button.dataset.label; }, 2000);
            } catch (error) {
                // Clipboard blocked: the code stays selectable by hand.
            }
        });
    });

    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;
    const gate = document.querySelector('[data-gate]');

    // A browser window's tab shows the page name from <title>, like a real browser
    function updateTab(frame, html) {
        const tab = frame.closest('[data-browser]')?.querySelector('[data-browser-tab]');

        if (! tab) {
            return;
        }

        const match = /<title\b[^>]*>([\s\S]*?)<\/title>/i.exec(html);
        const name = match
            ? new DOMParser().parseFromString(match[1], 'text/html').body.textContent.replace(/\s+/g, ' ').trim()
            : '';
        const text = tab.querySelector('[data-browser-tab-text]');

        text.textContent = name || tab.dataset.untitled;
        text.classList.toggle('italic', ! name);
        text.classList.toggle('text-[#6E5B70]', ! name);
        text.classList.toggle('text-[#2B1730]', Boolean(name));

        // <link rel="icon">: only the sample files have a picture; any other name shows the plain page icon
        const link = new DOMParser().parseFromString(html, 'text/html').querySelector('link[rel~="icon" i]');
        const icons = JSON.parse(tab.dataset.icons || '{}');
        const href = link ? (link.getAttribute('href') || '').trim() : '';
        const src = Object.hasOwn(icons, href) ? icons[href] : '';
        const icon = tab.querySelector('[data-browser-tab-icon]');

        if (src) {
            icon.src = src;
        }

        icon.classList.toggle('hidden', ! src);
        tab.querySelector('[data-browser-tab-default-icon]').classList.toggle('hidden', Boolean(src));
    }

    // "Your turn" results fit their box: a one-line script inside the page (no line moves) reports its size,
    // and the frame is scaled down until the whole page shows, without an inner scrollbar (never below half size).
    const FIT_REPORTER = '<script>(function(){var t=0;function s(){t=0;var d=document.documentElement,b=document.body;'
        + 'parent.postMessage({aurieFit:1,w:Math.max(d.scrollWidth,b?b.scrollWidth:0),h:Math.max(d.scrollHeight,b?b.scrollHeight:0)},"*");}'
        + 'function q(){if(!t){t=requestAnimationFrame(s);}}addEventListener("load",q);addEventListener("resize",q);'
        + 'new MutationObserver(q).observe(d0(),{subtree:true,childList:true,attributes:true,characterData:true});'
        + 'function d0(){return document.documentElement;}q();setTimeout(q,400);})();<\/script>';
    const MIN_SCALE = 0.5;

    function unfit(frame) {
        frame.dataset.scale = '1';
        Object.assign(frame.style, { width: '', height: '', transform: '', transformOrigin: '' });
    }

    // A result in a code + result row (x-guide.panels) asks for the height its page needs at full size;
    // the row then grows to it, within the room above the bottom bar (--panels-max), so it rarely needs shrinking
    function growPanel(panel) {
        const row = panel?.closest('[data-panels]');

        if (! row) {
            return;
        }

        const room = parseFloat(row.style.getPropertyValue('--panels-max')) || 512;
        const frames = [...panel.querySelectorAll('iframe[data-fit]')];
        const wanted = frames.reduce((sum, item) => sum + (Number(item.dataset.want) || 0) + 42, 0) + 12 * (frames.length - 1);
        const height = `${Math.min(room, Math.max(160, wanted))}px`;

        if (panel.style.minHeight !== height) {
            panel.style.minHeight = height;
        }
    }

    function fitFrame(frame, width, height) {
        const box = frame.parentElement;
        const boxWidth = box.clientWidth;
        const boxHeight = box.clientHeight;
        const scale = Number(frame.dataset.scale || 1);

        if (! boxWidth || ! boxHeight) {
            return;
        }

        // Once per loaded page: a page as tall as its window (100vh) would otherwise grow with its panel, again and again
        if (scale === 1 && ! frame.dataset.want && frame.closest('[data-panel-result]')) {
            frame.dataset.want = String(Math.ceil(height));
            growPanel(frame.closest('[data-panel-result]'));
        }

        // Only ever shrink while a page is shown, so a wider page (fewer lines) cannot make it grow again and loop
        // Before and after share one panel, so each may shrink a little further
        const least = frame.closest('[data-panel-result]')?.querySelectorAll('[data-browser]').length > 1 ? 0.4 : MIN_SCALE;
        const next = Math.max(least, Math.min(scale, boxHeight / height, boxWidth / width));
        // Whether the whole page shows at this size (read by the layout checks)
        frame.dataset.fits = height * next <= boxHeight + 1 && width * next <= boxWidth + 1 ? '1' : '0';

        if (next >= scale - 0.005) {
            return;
        }

        frame.dataset.scale = String(next);
        Object.assign(frame.style, {
            width: `${boxWidth / next}px`,
            height: `${boxHeight / next}px`,
            transform: `scale(${next})`,
            transformOrigin: getComputedStyle(box).direction === 'rtl' ? 'top right' : 'top left',
        });
    }

    window.addEventListener('message', (event) => {
        if (! event.data || event.data.aurieFit !== 1) {
            return;
        }

        const frame = [...document.querySelectorAll('iframe[data-fit]')].find((item) => item.contentWindow === event.source);

        if (frame) {
            fitFrame(frame, Number(event.data.w) || 1, Number(event.data.h) || 1);
        }
    });

    // The first page of each result reports its size too (the lesson player loads it from data-srcdoc)
    document.querySelectorAll('iframe[data-fit]').forEach((frame) => {
        const attribute = frame.hasAttribute('data-srcdoc') ? 'data-srcdoc' : 'srcdoc';
        frame.setAttribute(attribute, withReporter(frame.getAttribute(attribute) || '', FIT_REPORTER));

        // A new box size (window, editor height): start again from full size, the page reports again.
        // Run swaps in a fresh iframe, so look it up in the box each time.
        const box = frame.parentElement;
        new ResizeObserver(() => {
            const current = box.querySelector('iframe[data-fit]');

            if (current) {
                unfit(current);
            }
        }).observe(box);
    });

    // Code + result rows (x-guide.panels): from lg, cap the row so the panels and the card under them fit above the
    // bottom bar. A long code block then scrolls inside and the result shrinks to fit; never below 10rem.
    function sizePanels() {
        const wide = window.matchMedia('(min-width: 1024px)').matches;
        const bar = [...document.querySelectorAll('[data-player-chrome]:not([hidden])')].find((item) => getComputedStyle(item).position === 'fixed');
        const barTop = bar ? bar.getBoundingClientRect().top : window.innerHeight;
        // The page ends at the player's bottom padding (room for the bar): stop there too, so the page never scrolls
        document.querySelectorAll('[data-panels]').forEach((row) => {
            const player = row.closest('[data-slides]')?.parentElement;
            const end = Math.min(barTop - 16, window.innerHeight - (player ? parseFloat(getComputedStyle(player).paddingBottom) : 0));

            if (! wide || ! row.offsetParent) {
                row.style.removeProperty('--panels-max');

                return;
            }

            const below = row.parentElement.querySelector('[data-below-panels]');
            const belowHeight = below ? below.getBoundingClientRect().height + parseFloat(getComputedStyle(below).marginTop) : 0;
            const top = row.getBoundingClientRect().top + window.scrollY;
            const room = Math.max(160, Math.floor(end - top - belowHeight));

            row.style.setProperty('--panels-max', `${room}px`);

            growPanel(row.querySelector('[data-panel-result]'));
        });
    }

    const panelsWatcher = new ResizeObserver(() => requestAnimationFrame(sizePanels));
    [document.body, ...document.querySelectorAll('[data-panels-block]')].forEach((element) => panelsWatcher.observe(element));
    window.addEventListener('resize', sizePanels);
    document.fonts?.ready.then(sizePanels);

    // Swap in a fresh iframe on every run, so the page always reloads (even with the same code).
    // `reporter` (a one-line script, so no line moves) sends the page's JavaScript errors back to us.
    function showDocument(frame, html, reporter = '') {
        updateTab(frame, html);
        const fresh = frame.cloneNode(false);
        fresh.removeAttribute('srcdoc');
        fresh.removeAttribute('data-srcdoc'); // loaded now: the lesson player must not overwrite it
        fresh.removeAttribute('data-want'); // a new page asks for its own height
        fresh.srcdoc = reporter ? withReporter(html, reporter) : html;

        if (fresh.hasAttribute('data-fit')) {
            unfit(fresh);
        }

        frame.replaceWith(fresh);

        return fresh;
    }

    function withReporter(html, reporter) {
        const head = /<head\b[^>]*>/i.exec(html);

        if (head) {
            return html.slice(0, head.index + head[0].length) + reporter + html.slice(head.index + head[0].length);
        }

        const doctype = /^\s*<!DOCTYPE[^>]*>/i.exec(html);

        return doctype ? doctype[0] + reporter + html.slice(doctype[0].length) : reporter + html;
    }

    // Update the workspace gate from the server's list of untried lessons
    function updateGate(missing) {
        if (! gate) {
            return;
        }

        gate.dataset.missing = String(missing.length);
        gate.dataset.firstMissing = missing.length ? String(missing[0]) : '';

        const total = document.querySelectorAll('[data-requires-try]').length;
        const done = total - missing.length;

        document.querySelectorAll('[data-gate-progress-text]').forEach((el) => {
            el.textContent = el.dataset.template.replace('__DONE__', done);
        });

        const bar = gate.querySelector('[data-gate-bar]');
        if (bar) {
            bar.style.width = (total ? Math.round(done / total * 100) : 100) + '%';
            bar.parentElement.setAttribute('aria-valuenow', String(done));
        }

        // Every challenge tried: the bar and the count give way to one "ready" line
        gate.querySelector('[data-gate-pending]')?.classList.toggle('hidden', missing.length === 0);
        gate.querySelector('[data-gate-ready]')?.classList.toggle('hidden', missing.length > 0);
    }

    function markTried(lesson) {
        lesson.dataset.tried = '1';

        const chip = lesson.querySelector('[data-try-status]');
        if (chip) {
            chip.className = 'ms-auto inline-flex shrink-0 items-center gap-1.5 rounded-full bg-[#F6DBC0]/60 px-2.5 py-0.5 text-xs font-semibold text-[#502D55]';
            chip.querySelector('span[aria-hidden]').className = 'h-1.5 w-1.5 rounded-full bg-[#502D55]';
            const text = chip.querySelector('[data-try-status-text]');
            text.textContent = text.dataset.doneLabel;
        }

        document.querySelector(`[data-rail-item="${lesson.dataset.lessonIndex}"] [data-rail-tick]`)?.classList.remove('hidden');

        // The lesson player turns "Skip for now" into "Continue"
        document.dispatchEvent(new CustomEvent('guide:tried', { detail: Number(lesson.dataset.lessonIndex) }));
    }

    function recordTry(lesson) {
        if (lesson.dataset.tried === '1' || ! lesson.dataset.tryUrl) {
            return;
        }

        fetch(lesson.dataset.tryUrl, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrfToken },
            body: JSON.stringify({ lesson: Number(lesson.dataset.lessonNumber) }),
        })
            .then((response) => (response.ok ? response.json() : null))
            .then((data) => {
                if (data) {
                    markTried(lesson);
                    updateGate(data.missing);
                }
            })
            .catch(() => {});
    }

    const ALERT_ICON = '<svg class="mt-0.5 h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>';
    const CHECK_ICON = '<svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="20 6 9 17 4 12"/></svg>';
    const INFO_ICON = '<svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>';

    // The editor holds only the lesson's own code. The result adds what a preview needs (charset + base style),
    // the same way App\Models\StageGuide::lessonDocument() does on the server.
    function previewOf(editor, code) {
        const { previewTemplate, previewCode, previewBase } = editor.dataset;

        // css / javascript lessons: the server's document with the learner's code in place
        if (previewTemplate) {
            return previewTemplate.replace(previewCode, () => code);
        }

        const head = /<head\b[^>]*>/i;
        const html = /<html\b[^>]*>/i;

        // A fragment (e.g. <h1>Hi</h1>): wrap it in a small document
        if (! head.test(code) && ! html.test(code) && ! /<body\b[^>]*>/i.test(code)) {
            return `<!DOCTYPE html>\n<html>\n<head>\n${previewBase}\n<\/head>\n<body>\n${code}\n<\/body>\n<\/html>`;
        }

        let page = code;

        if (head.test(page)) {
            page = page.replace(head, (tag) => `${tag}\n${previewBase}`);
        } else if (html.test(page)) {
            page = page.replace(html, (tag) => `${tag}\n<head>\n${previewBase}\n<\/head>`);
        } else {
            page = `<head>\n${previewBase}\n<\/head>\n${page}`;
        }

        if (! html.test(page)) {
            page = `<html>\n${page}\n<\/html>`;
        }

        return /^\s*<!DOCTYPE/i.test(page) ? page : `<!DOCTYPE html>\n${page}`;
    }

    // ───────────── "Your turn" goals (App\Support\GuideTryGoals) ─────────────

    const flat = (text) => text.replace(/\s+/g, ' ').trim();

    // The value a CSS property gets from the rules for one selector ("" when none sets it); the browser parses the CSS
    function cssValue(code, selector, property) {
        const sheet = new CSSStyleSheet();
        try {
            sheet.replaceSync(code);
        } catch {
            return '';
        }

        const wanted = flat(selector).toLowerCase();
        let value = '';

        for (const rule of sheet.cssRules) {
            if (rule instanceof CSSStyleRule && rule.selectorText.split(',').map((item) => flat(item).toLowerCase()).includes(wanted)) {
                value = rule.style.getPropertyValue(property).trim() || value;
            }
        }

        return value;
    }

    // A value written the way the browser writes it (0 → 0px), so two spellings of one value compare equal
    function cssNormal(property, value) {
        const probe = document.createElement('div');
        probe.style.setProperty(property, value);

        return probe.style.getPropertyValue(property).trim() || flat(value).toLowerCase();
    }

    // The message of the first part of the goal the code does not meet yet, or null when it does it all
    function goalMissed(lesson, code, original) {
        let goal;
        try {
            goal = JSON.parse(lesson.dataset.tryGoal || 'null');
        } catch {
            goal = null;
        }

        if (! Array.isArray(goal)) {
            return null;
        }

        const page = (source) => new DOMParser().parseFromString(source, 'text/html');
        const now = page(code);
        const before = page(original);
        const texts = (doc, selector) => [...doc.querySelectorAll(selector)].map((element) => flat(element.textContent));

        const met = (part) => {
            switch (part.type) {
                case 'css': {
                    const value = cssValue(code, part.selector, part.property);

                    if (value === '') {
                        return false;
                    }

                    return part.values
                        ? part.values.some((wanted) => cssNormal(part.property, wanted) === cssNormal(part.property, value))
                        : value !== cssValue(original, part.selector, part.property);
                }
                case 'css_absent':
                    return ['', 'none', 'initial'].includes(cssValue(code, part.selector, part.property));
                case 'text': {
                    const old = texts(before, part.selector);
                    const own = (text, index) => text !== '' && text !== old[index]
                        && (! part.values || part.values.some((wanted) => wanted.toLowerCase() === text.toLowerCase()))
                        && (! part.lacks || ! text.includes(part.lacks));
                    const found = texts(now, part.selector);

                    return part.mode === 'any' ? found.some(own) : found.length > 0 && found.every(own);
                }
                case 'count':
                    return now.querySelectorAll(part.selector).length >= part.min;
                case 'attr': {
                    const old = [...before.querySelectorAll(part.selector)].map((element) => element.getAttribute(part.attribute));

                    return [...now.querySelectorAll(part.selector)].some((element, index) => {
                        const value = (element.getAttribute(part.attribute) ?? '').trim();

                        return part.values
                            ? part.values.includes(value)
                            : new RegExp(part.pattern, 'i').test(value) && value !== old[index];
                    });
                }
                case 'code':
                    return new RegExp(part.pattern).test(code) && (! part.lacks || ! code.includes(part.lacks));
                default:
                    return true;
            }
        };

        return goal.find((part) => ! met(part))?.message ?? null;
    }

    // "Try it yourself": edit the lesson's code, Run shows it next to the editor and in the lesson result
    document.querySelectorAll('[data-lesson]').forEach((lesson) => {
        const editor = lesson.querySelector('[data-editor]');

        if (! editor) {
            return;
        }

        const textarea = editor.querySelector('textarea');
        const status = editor.querySelector('[data-run-status]');
        const language = editor.dataset.language === 'javascript' ? 'js' : editor.dataset.language;
        const texts = window.CODE_CHECK_TEXT || {};
        let run_ = { nonce: null, document: '', code: '', problem: false };

        // The editor is as tall as its code: 5 lines at least, at most what fits above the bottom bar
        // (then, and only then, it scrolls inside). The result next to it stretches to the same height.
        const footer = editor.querySelector('[data-editor-footer]');
        const sizeEditor = () => {
            if (! textarea.offsetParent) {
                return; // not on screen
            }

            const style = getComputedStyle(textarea);
            const line = parseFloat(style.lineHeight) || 24;
            const padding = parseFloat(style.paddingTop) + parseFloat(style.paddingBottom);
            const least = Math.round(line * 5 + padding);
            // The fixed bottom bar (the top bar holds [data-player-chrome] parts too, so pick the fixed one)
            const bar = [...document.querySelectorAll('[data-player-chrome]:not([hidden])')].find((item) => getComputedStyle(item).position === 'fixed');
            const barTop = bar ? bar.getBoundingClientRect().top : window.innerHeight;
            // Side by side (900px and wider): stop above the bottom bar. Stacked: the page scrolls, show all the code.
            const sideBySide = window.matchMedia('(min-width: 900px)').matches;
            const below = (footer?.getBoundingClientRect().height ?? 0) + 2; // the footer and the panel's border
            const room = sideBySide ? Math.floor(barTop - (textarea.getBoundingClientRect().top + window.scrollY) - below - 16) : Infinity;

            textarea.style.overflowY = 'hidden';
            textarea.style.height = `${least}px`;
            const wanted = Math.max(least, Math.ceil(textarea.scrollHeight));
            const height = Math.max(least, Math.min(wanted, room));
            textarea.style.height = `${height}px`;
            // A scrollbar only when the code really is taller than the box (never one next to the page's own)
            textarea.style.overflowY = wanted > height ? 'auto' : 'hidden';
        };

        textarea.addEventListener('input', sizeEditor);
        window.addEventListener('resize', sizeEditor);
        // The screen is shown, the page's bars appear, the goal card or hint above grows, or Run's message
        // changes the footer: measure again (the same size again changes nothing, so this settles at once)
        const resized = new ResizeObserver(sizeEditor);
        [footer, editor.closest('[data-part]'), document.body].filter(Boolean).forEach((element) => resized.observe(element));
        document.fonts?.ready.then(sizeEditor);

        // 'success' = a cheerful green message; 'unchanged' / 'empty' = a calm plum nudge; 'problem' = the line to fix
        const say = (kind, message = '') => {
            const calm = kind === 'unchanged' || kind === 'empty' || kind === 'notyet';
            const text = document.createElement('span');
            text.textContent = kind === 'success' ? status.dataset.message
                : (kind === 'unchanged' ? status.dataset.unchanged : (kind === 'empty' ? status.dataset.empty
                    // a "not yet" goal names code (.hero h1 { }, color): keep it left to right on Arabic pages
                    : (kind === 'notyet' && document.documentElement.dir === 'rtl' && window.CodeCheck ? CodeCheck.isolateCode(message) : message)));
            status.dataset.kind = kind;
            status.innerHTML = kind === 'success' ? CHECK_ICON : (calm ? INFO_ICON : ALERT_ICON);
            status.append(text);
            status.className = 'run-status flex min-w-0 flex-1 basis-[12rem] items-start gap-1.5 rounded-lg px-2.5 py-1 text-xs font-semibold leading-5 '
                + (kind === 'success' ? 'bg-[#F6DBC0]/60 text-[#502D55]'
                    : (calm ? 'bg-[#F8F4E9] text-[#502D55]' : 'bg-white text-[#B91C1C] ring-1 ring-[#B91C1C]/30'));
            status.classList.remove('is-popping');
            void status.offsetWidth; // restart the pop
            status.classList.add('is-popping');
            sizeEditor();
        };

        // A JavaScript error in this lesson's result (also later, e.g. when its button is clicked)
        window.addEventListener('message', (event) => {
            const live = lesson.querySelector('[data-live]');

            if (! event.data || event.data.codeCheck !== run_.nonce || ! live || event.source !== live.contentWindow || ! window.CodeCheck) {
                return;
            }

            const line = event.data.line ? CodeCheck.learnerLine(run_.code, run_.document, event.data.line) : null;
            run_.problem = true;
            say('problem', CodeCheck.describe(CodeCheck.explainJsError(event.data.message, line, run_.code), texts));
        });

        const run = () => {
            const code = textarea.value;
            const page = previewOf(editor, code);
            const nonce = Math.random().toString(36).slice(2);
            const live = lesson.querySelector('[data-live]');
            // Both reporters are one line each, so the learner's line numbers stay the same
            const reporter = (live?.hasAttribute('data-fit') ? FIT_REPORTER : '') + (window.CodeCheck ? CodeCheck.reporterScript(nonce) : '');
            run_ = { nonce, document: withReporter(page, reporter), code, problem: false };

            lesson.querySelectorAll('[data-result]').forEach((frame) => showDocument(frame, page, frame.hasAttribute('data-fit') ? FIT_REPORTER : ''));
            const fresh = live ? showDocument(live, page, reporter) : null;

            // An empty box (only spaces or comments) is never a try: nothing to praise, Done stays off
            const blank = window.CodeCheck ? CodeCheck.isBlank(language, code) : code.trim() === '';
            if (blank) {
                say('empty');

                return;
            }

            // A try only counts when the learner changed the code
            if (code.trim() === textarea.defaultValue.trim()) {
                say('unchanged');

                return;
            }

            // A mistake on a line comes first: "Nice!" only when the change really works
            const problems = window.CodeCheck ? CodeCheck.check(language, code) : [];

            if (problems.length) {
                run_.problem = true;
                say('problem', CodeCheck.describe(problems[0], texts));

                return;
            }

            // The challenge asks for something: say what is still missing, calmly, and count nothing yet
            const missed = goalMissed(lesson, code, textarea.defaultValue);
            if (missed) {
                say('notyet', missed);

                return;
            }

            recordTry(lesson);

            // Wait for the result to load, so a JavaScript error can speak first
            const done = () => setTimeout(() => {
                if (! run_.problem && run_.nonce === nonce) {
                    say('success');
                }
            }, 60);

            fresh ? fresh.addEventListener('load', done, { once: true }) : done();
        };

        editor.querySelector('[data-run]').addEventListener('click', run);

        // The page name on the tab follows the code while typing
        textarea.addEventListener('input', () => {
            lesson.querySelectorAll('[data-live]').forEach((frame) => updateTab(frame, textarea.value));
        });

        // Ctrl/Cmd + Enter runs too
        textarea.addEventListener('keydown', (event) => {
            if (event.key === 'Enter' && (event.ctrlKey || event.metaKey)) {
                event.preventDefault();
                run();
            }
        });

        editor.querySelector('[data-reset]').addEventListener('click', () => {
            textarea.value = textarea.defaultValue;
            textarea.dispatchEvent(new Event('input')); // recolour the code + page name
            run_ = { nonce: null, document: '', code: '', problem: false };
            lesson.querySelectorAll('[data-live], [data-result]').forEach((frame) => showDocument(frame, previewOf(editor, textarea.defaultValue), frame.hasAttribute('data-fit') ? FIT_REPORTER : ''));
            status.className = 'hidden';
            sizeEditor();
        });
    });

    // "Need a hint?" opens the hint under the goal card (closed until asked; without JavaScript it simply shows)
    document.querySelectorAll('[data-hint-toggle]').forEach((button) => {
        const panel = document.getElementById(button.getAttribute('aria-controls'));

        if (! panel) {
            return;
        }

        panel.hidden = true;
        button.addEventListener('click', () => {
            const open = button.getAttribute('aria-expanded') !== 'true';
            button.setAttribute('aria-expanded', String(open));
            panel.hidden = ! open;
            window.dispatchEvent(new Event('resize')); // the editor below moved: fit it again
        });
    });

</script>
<script type="module" src="{{ asset('js/guide/code-colors.js') }}"></script>
