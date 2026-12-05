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
    }

    // Swap in a fresh iframe on every run, so the page always reloads (even with the same code)
    function showDocument(frame, html) {
        updateTab(frame, html);
        const fresh = frame.cloneNode(false);
        fresh.removeAttribute('srcdoc');
        fresh.removeAttribute('data-srcdoc'); // loaded now: the lesson player must not overwrite it
        fresh.srcdoc = html;
        frame.replaceWith(fresh);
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

        if (! missing.length) {
            gate.querySelector('[data-gate-message]')?.classList.add('hidden');
        }
    }

    function markTried(lesson) {
        lesson.dataset.tried = '1';

        const chip = lesson.querySelector('[data-try-status]');
        if (chip) {
            chip.className = 'mt-1 inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-3 py-1 text-xs font-semibold text-emerald-700';
            chip.querySelector('span[aria-hidden]').className = 'h-1.5 w-1.5 rounded-full bg-emerald-500';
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
            body: JSON.stringify({ lesson: Number(lesson.dataset.lessonIndex) }),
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

    // "Try it yourself": edit the lesson's code, Run shows it next to the editor and in the lesson result
    document.querySelectorAll('[data-lesson]').forEach((lesson) => {
        const editor = lesson.querySelector('[data-editor]');

        if (! editor) {
            return;
        }

        const textarea = editor.querySelector('textarea');
        const status = editor.querySelector('[data-run-status]');
        const hint = editor.querySelector('[data-try-hint]');

        // success = a cheerful green message; otherwise a calm plum nudge
        const say = (success) => {
            const text = document.createElement('span');
            text.textContent = success ? status.dataset.message : status.dataset.unchanged;
            status.innerHTML = success ? CHECK_ICON : INFO_ICON;
            status.append(text);
            status.className = 'run-status flex items-center gap-2 rounded-full px-4 py-2 text-sm font-semibold '
                + (success ? 'bg-emerald-50 text-emerald-800' : 'bg-[#F8F4E9] text-[#502D55]');
            hint?.classList.add('hidden');
            status.classList.remove('is-popping');
            void status.offsetWidth; // restart the pop
            status.classList.add('is-popping');
        };

        const run = () => {
            lesson.querySelectorAll('[data-live], [data-result]').forEach((frame) => showDocument(frame, previewOf(editor, textarea.value)));

            // A try only counts when the learner changed the code
            if (textarea.value.trim() === textarea.defaultValue.trim()) {
                say(false);

                return;
            }

            say(true);
            recordTry(lesson);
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
            lesson.querySelectorAll('[data-live], [data-result]').forEach((frame) => showDocument(frame, previewOf(editor, textarea.defaultValue)));
            status.className = 'hidden';
            hint?.classList.remove('hidden');
        });
    });

    // The workspace button explains what is missing instead of being silently disabled
    document.querySelector('[data-gate-form]')?.addEventListener('submit', (event) => {
        const untried = [...document.querySelectorAll('[data-requires-try]')].find((lesson) => lesson.dataset.tried !== '1');

        if (! untried) {
            return;
        }

        event.preventDefault();

        const number = Number(untried.dataset.lessonIndex) + 1;
        const message = gate.querySelector('[data-gate-message]');
        message.textContent = gate.dataset.missingTemplate.replace('__NUMBER__', number);
        message.classList.remove('hidden');

        // Turn to that lesson's challenge (slides.js), then put the cursor in its editor
        document.dispatchEvent(new CustomEvent('guide:show-lesson', { detail: number }));
        untried.querySelector('[data-challenge]')?.scrollIntoView({ block: 'start' });
        untried.querySelector('[data-try-code]')?.focus({ preventScroll: true });
    });
</script>
<script type="module" src="{{ asset('js/guide/code-colors.js') }}"></script>
