// The AI mentor in the workspace bottom bar: Explain (selected code), Hint (3 levels) and the words after a
// failed Check my work. Every answer comes from the server (AiMentorController); the browser never talks to
// the model and never decides pass or fail. Answers arrive as escaped HTML (only inline code), shown in a
// card above the bar (phones: a bottom sheet). Status, loading and errors show in a small toast above the bar;
// a hidden line that is always in the page reads them out. The robot button shows the requests left today and
// opens the last answer again; on phones it opens a small menu instead (robot-menu.js): Explain, Hint, Last answer.

import { highlight } from '../editor/highlight.js';
import { createRobotMenu, PHONE } from './robot-menu.js';

const LANGUAGES = { html: 'html', css: 'css', js: 'js' };
const SHOWN_LINES = 6;

/**
 * @param {object} hooks
 *   config: the page's mentor config; csrfToken; payload(): the code of every file;
 *   activeTab(): the open file; selection(): the selected code; focusEditor(); highlight(on): keep the selection lit;
 *   mistakeShown(): resolves to true when a mistake line is all that is left, and shows it (no request then);
 *   openCode(): the whole open file; closeTodo(); busy(on): the primary button follows the mentor while it asks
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
    const lastDot = $('[data-mentor-last-dot]');
    const left = $('[data-mentor-left]');
    const announce = $('[data-mentor-announce]');
    const live = $('[data-mentor-live]');
    const toast = $('[data-mentor-toast]');
    const toastSpinner = $('[data-mentor-toast-spinner]');
    const toastClose = $('[data-mentor-toast-close]');
    const TOAST_MS = 8000;
    const explainButton = $('[data-ai="explain"]');
    const hintButton = $('[data-ai="hint"]');
    const explainTip = $('[data-ai-explain-tip]');
    const card = $('[data-ai-card]');
    const cardTitle = $('[data-ai-title]');
    const cardChip = $('[data-ai-chip]');
    const cardBody = $('[data-ai-body]');
    const menuNew = $('[data-robot-new]');
    const menuLeft = $('[data-robot-left]');
    const menuItem = (name) => $('[data-robot-menu]').querySelector(`[data-robot-item="${name}"]`);

    // Phones: the toast is one line, so the long messages have a short twin (screen readers still get the long one)
    const shortText = new Map(Object.entries(labels.short).map(([key, text]) => [labels[key], text]));

    const state = {
        available: config.available,
        remaining: config.remaining,
        hints: config.hints ?? [],
        busy: false,
        hasSelection: false,
        retry: null, // what "Try again" does
        retryTimer: null,
        toastTimer: null,
        last: null, // () => opens the last answer again
        lastIsNew: false, // not opened again from the phone menu yet
        opener: null, // the button that opened the card (focus goes back to it)
    };

    // ───────────────────────── Toast (status, loading, errors) ─────────────────────────

    /**
     * Says something about the mentor. The hidden live line always reads it out; the toast shows it unless
     * a card opens with the same news (toast: false). Loading (spinner) stays until the answer comes;
     * everything else hides after about 8 seconds, or on ×.
     */
    function setStatus(text, { alert = false, retry = null, retryAfter = 0, spinner = false, toast: showToast = true } = {}) {
        live.textContent = text;
        clearTimeout(state.retryTimer);
        clearTimeout(state.toastTimer);
        state.retry = retry;
        retryButton.classList.toggle('hidden', retry === null);
        retryButton.disabled = retryAfter > 0;
        if (retryAfter > 0) {
            state.retryTimer = setTimeout(() => { retryButton.disabled = false; }, retryAfter * 1000);
        }

        if (!showToast) {
            hideToast();

            return;
        }
        status.textContent = (PHONE.matches && shortText.get(text)) || text;
        toast.title = text;
        alertIcon.classList.toggle('hidden', !alert);
        toastSpinner.classList.toggle('hidden', !spinner);
        toast.classList.remove('hidden');
        if (!spinner) {
            state.toastTimer = setTimeout(hideToast, TOAST_MS);
        }
    }

    function hideToast() {
        clearTimeout(state.toastTimer);
        toast.classList.add('hidden');
    }

    /** The robot: requests left in the badge; "Last answer · 30 left today" as its name and tooltip. */
    function renderRobot() {
        const hasLimit = state.remaining !== null && state.remaining !== undefined;
        left.classList.toggle('hidden', !hasLimit);
        left.textContent = hasLimit ? String(state.remaining) : '';

        const hasLast = state.last !== null;
        lastDot.classList.toggle('hidden', !hasLast);

        const leftText = hasLimit ? labels.leftToday.replace('__COUNT__', state.remaining) : null;
        menuNew.classList.toggle('hidden', !hasLast || !state.lastIsNew);
        menuItem('last').setAttribute('aria-disabled', String(!hasLast));
        menuLeft.textContent = state.available ? leftText ?? '' : labels.off;

        const phoneLabel = [labels.mentor, state.available ? leftText : labels.off].filter(Boolean).join(' · ');
        const label = PHONE.matches ? phoneLabel : [hasLast ? labels.lastAnswer : null, state.available ? leftText : labels.off].filter(Boolean).join(' · ') || labels.mentor;
        lastButton.setAttribute('aria-label', label);
        lastButton.title = label;
    }

    // ───────────────────────── Buttons ─────────────────────────

    const blocked = () => !state.available || state.remaining === 0;

    /** A blocked Explain or Hint says why in the toast (touch screens have no tooltips). */
    function blockedStatus() {
        setStatus(state.available ? labels.limited : labels.off, { alert: true });
    }

    function renderButtons() {
        const explainBlocked = blocked() || !state.hasSelection;
        explainButton.setAttribute('aria-disabled', String(explainBlocked));
        const explainTitle = !state.available ? labels.off : state.remaining === 0 ? labels.limited : !state.hasSelection ? labels.explainTooltip : labels.explain;
        explainButton.title = explainTitle;
        explainTip.textContent = explainBlocked ? explainTitle : '';

        // Hints already given can always be read again
        const hintBlocked = blocked() && state.hints.length === 0;
        hintButton.setAttribute('aria-disabled', String(hintBlocked));
        hintButton.title = !state.available ? labels.off : state.remaining === 0 && hintBlocked ? labels.limited : labels.hint;

        menuItem('explain').setAttribute('aria-disabled', String(blocked() || state.busy));
        menuItem('hint').setAttribute('aria-disabled', String(hintBlocked || state.busy));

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
            setStatus(labels.thinking, { spinner: true });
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
            renderRobot();
        }
    }

    /** A status that is not "ok": the line says why; the error and the 3-second wait offer "Try again". */
    function failed(answer, retry) {
        const code = answer?.status ?? 'error';
        if (code === 'off') {
            state.available = false;
            setStatus(labels.off, { alert: true });
            renderRobot();
        } else if (code === 'limited') {
            state.remaining = 0;
            renderRobot();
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
        hideToast(); // the card and the toast share the corner above the bar
        card.focus({ preventScroll: true });
    }

    function closeCard(returnFocus = true) {
        if (card.classList.contains('hidden')) {
            return;
        }
        card.classList.add('hidden');
        hooks.highlight(false);
        if (returnFocus) {
            // Phones hide Explain and Hint: the focus goes to the robot, which opened them
            (state.opener?.offsetParent ? state.opener : lastButton).focus();
        }
    }

    const plain = (html) => {
        const node = document.createElement('div');
        node.innerHTML = html;

        return node.textContent;
    };

    /** A new answer: the robot (and the phone menu) can open it again. */
    function setLast(show) {
        state.last = show;
        state.lastIsNew = true;
        renderRobot();
    }

    function openLast() {
        if (!state.last) {
            return;
        }
        state.last();
        state.lastIsNew = false;
        renderRobot();
    }

    // ───────────────────────── Explain ─────────────────────────

    /** The start of the open file, whole lines only, as much as one question may hold. */
    function startOfFile() {
        const code = hooks.openCode().trimEnd();
        if (code.length <= config.maxSelection) {
            return code;
        }
        const start = code.slice(0, config.maxSelection);

        return start.slice(0, Math.max(start.lastIndexOf('\n'), 0)) || start;
    }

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
        setLast(() => showExplain(code, tab, html, lastButton));
    }

    /** `orFile` (the phone menu): with nothing selected, explain the open file, since selecting by touch is hard. */
    function explain({ orFile = false } = {}) {
        if (state.busy) {
            return;
        }
        const selected = hooks.selection();
        const code = selected.trim() === '' && orFile ? startOfFile() : selected;
        if (blocked()) {
            blockedStatus();

            return;
        }
        if (code.trim() === '') {
            setStatus(labels.explainTooltip);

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
                failed(json, () => explain({ orFile }));

                return;
            }
            const lines = json.lines ?? 1;
            setStatus(lines === 1 ? labels.explainedOne : labels.explainedMany.replace('__COUNT__', lines), { toast: false });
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
            const another = linkButton(labels.anotherHint, () => mistakeFirst(() => requestHint(another)));
            another.disabled = blocked();
            nodes.push(another);
        }

        openCard({ title: labels.hintTitle, nodes, spoken: `${labels.hintStatus.replace('__LEVEL__', level)}. ${plain(latest.html)}`, opener });
        setLast(() => showHints(lastButton));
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
                setStatus(state.hints.length >= 3 ? labels.allHints : labels.done, { toast: state.hints.length === 0 });
                if (state.hints.length) {
                    showHints(opener);
                }

                return;
            }
            if (json.status !== 'ok') {
                failed(json, () => requestHint(opener));

                return;
            }
            setStatus(labels.hintStatus.replace('__LEVEL__', json.level), { toast: false });
            showHints(hintButton);
        });
    }

    /** A mistake line comes before any hint: the server does not know it and would call the file done. */
    function mistakeFirst(otherwise) {
        if (state.busy) {
            return;
        }
        hooks.mistakeShown().then((shown) => {
            if (!shown) {
                otherwise();
            }
        });
    }

    function hint() {
        if (state.busy) {
            return;
        }
        if (hintButton.getAttribute('aria-disabled') === 'true') {
            blockedStatus();

            return;
        }
        // Hints already given open again without a new request; "Another hint" asks for the next one
        if (state.hints.length) {
            setStatus(labels.hintStatus.replace('__LEVEL__', state.hints[state.hints.length - 1].level), { toast: false });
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
        setLast(() => showCheck(json, lastButton));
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
            setStatus(count === 1 ? labels.missingOne : labels.missingMany.replace('__COUNT__', count), { toast: false });
            showCheck(json, opener);

            return true;
        });
    }

    // ───────────────────────── Wiring ─────────────────────────

    explainButton.addEventListener('click', () => explain());
    hintButton.addEventListener('click', () => mistakeFirst(hint));
    retryButton.addEventListener('click', () => {
        const again = state.retry;
        if (again) {
            hideToast();
            again();
        }
    });
    toastClose.addEventListener('click', hideToast);
    // Without a last answer the robot only shows its tooltip
    lastButton.addEventListener('click', () => (PHONE.matches ? menu.toggle() : openLast()));
    const menu = createRobotMenu({
        button: lastButton,
        panel: $('[data-robot-panel]'),
        menu: $('[data-robot-menu]'),
        onOpen: () => {
            hooks.closeTodo();
            closeCard(false);
            if (!state.busy) {
                hideToast(); // the menu and the toast share the space above the bar; "Thinking..." stays
            }
        },
        onChoose: (name) => ({ explain: () => explain({ orFile: true }), hint: () => mistakeFirst(hint), last: openLast })[name](),
    });
    PHONE.addEventListener('change', renderRobot);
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

    state.lastIsNew = state.last !== null;
    renderRobot();
    renderButtons();

    return {
        canCheck,
        check,
        closeCard,
        closeMenu: () => menu.close(false),
        selectionChanged() {
            const has = hooks.selection().trim() !== '';
            if (has !== state.hasSelection) {
                state.hasSelection = has;
                renderButtons();
            }
        },
    };
}
