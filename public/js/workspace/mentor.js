// The AI mentor in the workspace bottom bar: Explain (selected code), Hint (3 levels) and the words after a
// failed Check my work. Every answer comes from the server (AiMentorController); the browser never talks to
// the model and never decides pass or fail. Answers arrive as escaped HTML (only inline code), shown in a
// card above the bar (phones: a bottom sheet). The status line is the polite live region.

import { highlight } from '../editor/highlight.js';

const LANGUAGES = { html: 'html', css: 'css', js: 'js' };
const SHOWN_LINES = 6;

/**
 * @param {object} hooks
 *   config: the page's mentor config; csrfToken; payload(): the code of every file;
 *   activeTab(): the open file; selection(): the selected code; focusEditor(); highlight(on): keep the selection lit;
 *   closeTodo(); busy(on): the primary button follows the mentor while it asks
 */
export function createMentor(hooks) {
    const $ = (selector) => document.querySelector(selector);
    const root = $('[data-mentor]');
    if (!root) {
        return null;
    }

    const { config } = hooks;
    const labels = config.labels;
    const status = $('[data-mentor-status]');
    const alertIcon = $('[data-mentor-alert]');
    const retryButton = $('[data-mentor-retry]');
    const lastButton = $('[data-mentor-last]');
    const left = $('[data-mentor-left]');
    const announce = $('[data-mentor-announce]');
    const explainButton = $('[data-ai="explain"]');
    const hintButton = $('[data-ai="hint"]');
    const explainTip = $('[data-ai-explain-tip]');
    const card = $('[data-ai-card]');
    const cardTitle = $('[data-ai-title]');
    const cardChip = $('[data-ai-chip]');
    const cardBody = $('[data-ai-body]');

    const state = {
        available: config.available,
        remaining: config.remaining,
        hints: config.hints ?? [],
        busy: false,
        hasSelection: false,
        retry: null, // what "Try again" does
        retryTimer: null,
        last: null, // () => opens the last answer again
        opener: null, // the button that opened the card (focus goes back to it)
    };

    // ───────────────────────── Status line ─────────────────────────

    function setStatus(text, { alert = false, retry = null, retryAfter = 0 } = {}) {
        status.textContent = text;
        status.title = text;
        alertIcon.classList.toggle('hidden', !alert);
        clearTimeout(state.retryTimer);
        state.retry = retry;
        retryButton.classList.toggle('hidden', retry === null);
        retryButton.disabled = retryAfter > 0;
        if (retryAfter > 0) {
            state.retryTimer = setTimeout(() => { retryButton.disabled = false; }, retryAfter * 1000);
        }
        renderLast();
    }

    function idleStatus() {
        if (!state.available) {
            setStatus(labels.off, { alert: true });
        } else if (state.remaining === 0) {
            setStatus(labels.limited, { alert: true });
        } else {
            setStatus(labels.ready);
        }
    }

    function renderLeft() {
        left.classList.toggle('hidden', state.remaining === null || state.remaining === undefined);
        left.textContent = labels.leftToday.replace('__COUNT__', state.remaining ?? '');
    }

    function renderLast() {
        lastButton.classList.toggle('hidden', state.last === null || !card.classList.contains('hidden') || state.retry !== null);
    }

    // ───────────────────────── Buttons ─────────────────────────

    const blocked = () => !state.available || state.remaining === 0;

    function renderButtons() {
        const explainBlocked = blocked() || !state.hasSelection;
        explainButton.setAttribute('aria-disabled', String(explainBlocked));
        const explainTitle = !state.available ? labels.off : state.remaining === 0 ? labels.limited : !state.hasSelection ? labels.explainTooltip : labels.explain;
        explainButton.title = explainTitle;
        explainTip.textContent = explainBlocked ? explainTitle : '';

        // Hints already given can always be read again
        const hintBlocked = blocked() && state.hints.length === 0;
        hintButton.setAttribute('aria-disabled', String(hintBlocked));
        hintButton.title = !state.available ? labels.off : state.remaining === 0 && hintBlocked ? labels.limited : '';

        explainButton.disabled = state.busy;
        hintButton.disabled = state.busy;
    }

    function setBusy(button, on) {
        state.busy = on;
        root.setAttribute('aria-busy', String(on));
        document.querySelectorAll('[data-ai-spinner]').forEach((spinner) => spinner.classList.add('hidden'));
        document.querySelectorAll('[data-ai-icon]').forEach((icon) => icon.classList.remove('hidden'));
        if (on && button) {
            button.querySelector('[data-ai-spinner]')?.classList.remove('hidden');
            button.querySelector('[data-ai-icon]')?.classList.add('hidden');
        }
        hooks.busy(on);
        renderButtons();
        if (on) {
            setStatus(labels.thinking);
        }
    }

    // ───────────────────────── Server ─────────────────────────

    function ask(url, body) {
        return fetch(url, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                Accept: 'application/json',
                'X-CSRF-TOKEN': hooks.csrfToken,
                'X-Requested-With': 'XMLHttpRequest',
            },
            body: JSON.stringify({ ...hooks.payload(), ...body }),
        })
            .then((response) => response.json().catch(() => ({})).then((json) => ({ ok: response.ok, code: response.status, json })))
            .catch(() => ({ ok: false, code: 0, json: { status: 'error', retry_after: 3 } }));
    }

    function remember(answer) {
        if (answer && 'remaining' in answer) {
            state.remaining = answer.remaining;
            renderLeft();
        }
    }

    /** A status that is not "ok": the line says why; the error and the 3-second wait offer "Try again". */
    function failed(answer, retry) {
        const code = answer?.status ?? 'error';
        if (code === 'off') {
            state.available = false;
            setStatus(labels.off, { alert: true });
        } else if (code === 'limited') {
            state.remaining = 0;
            renderLeft();
            setStatus(labels.limited, { alert: true });
        } else if (code === 'throttled') {
            setStatus(labels.throttled, { alert: true, retry, retryAfter: answer.retry_after ?? 3 });
        } else {
            setStatus(labels.error, { alert: true, retry, retryAfter: answer?.retry_after ?? 0 });
        }
        renderButtons();
    }

    // ───────────────────────── The card ─────────────────────────

    function el(tag, className = '', text = null) {
        const node = document.createElement(tag);
        if (className) {
            node.className = className;
        }
        if (text !== null) {
            node.textContent = text;
        }

        return node;
    }

    /** Server HTML: already escaped, only <p>, <br> and <code>. */
    function answer(html) {
        const node = el('div', 'ws-ai-answer');
        node.innerHTML = html;

        return node;
    }

    function linkButton(text, onClick) {
        const button = el('button', 'mt-3 rounded font-semibold text-[#502D55] transition-colors hover:text-[#935073]', text);
        button.type = 'button';
        button.addEventListener('click', onClick);

        return button;
    }

    function openCard({ title, chip = null, nodes, spoken, opener }) {
        hooks.closeTodo();
        cardTitle.textContent = title;
        cardChip.textContent = chip ?? '';
        cardChip.classList.toggle('hidden', chip === null);
        cardBody.replaceChildren(...nodes);
        cardBody.scrollTop = 0;
        card.classList.remove('hidden');
        state.opener = opener ?? null;
        announce.textContent = spoken ?? '';
        renderLast();
        card.focus({ preventScroll: true });
    }

    function closeCard(returnFocus = true) {
        if (card.classList.contains('hidden')) {
            return;
        }
        card.classList.add('hidden');
        hooks.highlight(false);
        renderLast();
        if (returnFocus) {
            state.opener?.focus();
        }
    }

    const plain = (html) => {
        const node = document.createElement('div');
        node.innerHTML = html;

        return node.textContent;
    };

    // ───────────────────────── Explain ─────────────────────────

    function showExplain(code, tab, html, opener) {
        const lines = code.replace(/\n+$/, '').split('\n');
        const shown = lines.slice(0, SHOWN_LINES).join('\n') + (lines.length > SHOWN_LINES ? '\n…' : '');
        const box = el('pre', 'ws-ai-code code-font mb-3');
        box.dir = 'ltr';
        box.innerHTML = highlight(shown, LANGUAGES[tab] ?? 'html');
        const another = linkButton(labels.explainAnother, () => {
            closeCard(false);
            hooks.focusEditor();
        });
        hooks.highlight(true);
        openCard({ title: labels.explainTitle, nodes: [box, answer(html), another], spoken: plain(html), opener });
        state.last = () => showExplain(code, tab, html, lastButton);
    }

    function explain() {
        if (state.busy) {
            return;
        }
        if (explainButton.getAttribute('aria-disabled') === 'true') {
            if (state.available && state.remaining !== 0) {
                setStatus(labels.explainTooltip);
            }

            return;
        }
        const code = hooks.selection();
        if (code.trim() === '') {
            return;
        }
        if (code.length > config.maxSelection) {
            setStatus(labels.selectionTooLong, { alert: true });

            return;
        }

        const tab = hooks.activeTab();
        setBusy(explainButton, true);
        ask(config.urls.explain, { tab, selection: code }).then(({ json }) => {
            setBusy(null, false);
            remember(json);
            if (json.status !== 'ok') {
                failed(json, explain);

                return;
            }
            const lines = json.lines ?? 1;
            setStatus(lines === 1 ? labels.explainedOne : labels.explainedMany.replace('__COUNT__', lines));
            showExplain(code, tab, json.html, explainButton);
        });
    }

    // ───────────────────────── Hint ─────────────────────────

    function showHints(opener) {
        const latest = state.hints[state.hints.length - 1];
        const level = latest.level;
        const bar = el('div', 'mb-3 flex items-center gap-3');
        const segments = el('div', 'flex flex-1 gap-1');
        segments.setAttribute('aria-hidden', 'true');
        for (let index = 1; index <= 3; index++) {
            segments.append(el('span', `h-1.5 flex-1 rounded-full ${index <= level ? 'bg-[#502D55]' : 'bg-[#ECE4DC]'}`));
        }
        bar.append(segments, el('span', 'shrink-0 text-xs font-semibold text-[#6E5B70]', labels.level.replace('__LEVEL__', level)));

        const nodes = [bar, answer(latest.html)];

        if (state.hints.length > 1) {
            const earlier = el('details', 'mt-3 rounded-lg bg-[#F8F4E9] px-3 py-2 text-sm');
            earlier.append(el('summary', 'cursor-pointer font-semibold text-[#502D55]', labels.earlierHints));
            state.hints.slice(0, -1).forEach((hint) => {
                const item = el('div', 'mt-2 border-t border-[#ECE4DC] pt-2');
                item.append(el('p', 'text-xs font-semibold text-[#6E5B70]', labels.level.replace('__LEVEL__', hint.level)), answer(hint.html));
                earlier.append(item);
            });
            nodes.push(earlier);
        }

        if (level < 3) {
            const another = linkButton(labels.anotherHint, () => requestHint(another));
            another.disabled = blocked();
            nodes.push(another);
        }

        openCard({ title: labels.hintTitle, nodes, spoken: `${labels.hintStatus.replace('__LEVEL__', level)}. ${plain(latest.html)}`, opener });
        state.last = () => showHints(lastButton);
    }

    function requestHint(opener = hintButton) {
        if (state.busy) {
            return;
        }
        setBusy(hintButton, true);
        ask(config.urls.hint, {}).then(({ json }) => {
            setBusy(null, false);
            remember(json);
            if (Array.isArray(json.hints)) {
                state.hints = json.hints;
            }
            if (json.status === 'done') {
                setStatus(state.hints.length >= 3 ? labels.allHints : labels.done);
                if (state.hints.length) {
                    showHints(opener);
                }

                return;
            }
            if (json.status !== 'ok') {
                failed(json, () => requestHint(opener));

                return;
            }
            setStatus(labels.hintStatus.replace('__LEVEL__', json.level));
            showHints(hintButton);
        });
    }

    function hint() {
        if (state.busy || hintButton.getAttribute('aria-disabled') === 'true') {
            return;
        }
        // Hints already given open again without a new request; "Another hint" asks for the next one
        if (state.hints.length) {
            setStatus(labels.hintStatus.replace('__LEVEL__', state.hints[state.hints.length - 1].level));
            showHints(hintButton);

            return;
        }
        requestHint();
    }

    // ───────────────────────── Check my work ─────────────────────────

    function showCheck(json, opener) {
        const list = el('ul', 'mt-2 space-y-1.5 text-sm');
        json.unmet.forEach((item) => {
            const row = el('li', 'flex gap-2');
            const dot = el('span', 'ws-dot-todo mt-1.5 h-2 w-2 shrink-0 rounded-full');
            const text = el('span', 'min-w-0');
            text.innerHTML = item.html;
            row.append(dot, text);
            list.append(row);
        });
        const heading = el('h3', 'mt-4 text-xs font-semibold uppercase tracking-[0.08em] text-[#6E5B70] rtl:normal-case rtl:tracking-normal rtl:text-[13px]', labels.stillMissing);
        openCard({ title: labels.checkTitle, chip: labels.notComplete, nodes: [answer(json.ai.html), heading, list], spoken: plain(json.ai.html), opener });
        state.last = () => showCheck(json, lastButton);
    }

    /** The mentor can add words to Check my work (on, requests left, not asking already). */
    function canCheck() {
        return !state.busy && !blocked();
    }

    /**
     * After the rule-based check failed: ask for the words. True when the card opened; false means
     * the rule-based to-do list is all the learner gets (the AI is off, limited or failing).
     */
    function check(opener) {
        setBusy(opener, true);

        return ask(config.urls.check, {}).then(({ json }) => {
            setBusy(null, false);
            remember(json.ai ?? {});
            if (json.passed) {
                setStatus(labels.passed);

                return false;
            }
            if (!json.ai || json.ai.status !== 'ok') {
                failed(json.ai ?? { status: 'error' }, () => hooks.recheck());

                return false;
            }
            const count = json.unmet?.length ?? 0;
            setStatus(count === 1 ? labels.missingOne : labels.missingMany.replace('__COUNT__', count));
            showCheck(json, opener);

            return true;
        });
    }

    // ───────────────────────── Wiring ─────────────────────────

    explainButton.addEventListener('click', explain);
    hintButton.addEventListener('click', hint);
    retryButton.addEventListener('click', () => {
        const again = state.retry;
        if (again) {
            idleStatus();
            again();
        }
    });
    lastButton.addEventListener('click', () => state.last?.());
    $('[data-ai-close]').addEventListener('click', () => closeCard(true));

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && !card.classList.contains('hidden')) {
            closeCard(true);
        }
    });
    document.addEventListener('pointerdown', (event) => {
        if (!card.classList.contains('hidden') && !card.contains(event.target) && !event.target.closest('[data-ai], [data-mentor-last], [data-primary]')) {
            closeCard(false);
        }
    });

    // The last answer of the stage, from the server, opens again from the status line
    if (state.hints.length && config.last?.mode === 'hint') {
        state.last = () => showHints(lastButton);
    } else if (config.last) {
        const titles = { explain: labels.explainTitle, hint: labels.hintTitle, check: labels.checkTitle };
        state.last = () => openCard({ title: titles[config.last.mode] ?? labels.lastTitle, nodes: [answer(config.last.html)], spoken: plain(config.last.html), opener: lastButton });
    }

    renderLeft();
    renderButtons();
    idleStatus();

    return {
        canCheck,
        check,
        closeCard,
        selectionChanged() {
            const has = hooks.selection().trim() !== '';
            if (has !== state.hasSelection) {
                state.hasSelection = has;
                renderButtons();
            }
        },
    };
}
