// Workspace page wiring: the editor (Monaco, or textareas as a fallback), the file tabs (one step each),
// the to-do list, the one big button, the Code | Result switch (phones), autosave and verify.
// The browser never decides whether a step passes: ticks, unlocking and Complete only follow
// what the server's verify endpoint returns.

import { createPreview } from './preview.js';
import { CALM_OPTIONS, defineAurieTheme, fontReady } from '../editor/monaco-theme.js';

const config = JSON.parse(document.getElementById('workspace-config').textContent);
const labels = config.labels;
const tabs = config.tabs;
const csrfToken = document.querySelector('meta[name="csrf-token"]').content;
const LANGUAGES = { html: 'html', css: 'css', js: 'javascript' };
const MONACO_TIMEOUT_MS = 10000;

const state = {
    code: { html: '', css: '', js: '', ...config.code },
    active: tabs[0],
    result: null, // last verify response from the server
    verifySequence: 0,
    loaded: false, // false until the first verify answer: no pops for what was already done
    ticked: {}, // per tab: which to-do lines were true last time
};

const $ = (selector) => document.querySelector(selector);
const tabButtons = new Map(tabs.map((tab) => [tab, $(`[data-tab="${tab}"]`)]));
const panels = new Map(tabs.map((tab) => [tab, $(`[data-panel="${tab}"]`)]));
const saveStatus = $('[data-save-status]');
const saveError = $('[data-save-error]');
const verifyStatus = $('[data-verify-status]');
const checksList = $('[data-checks]');
const jsError = $('[data-js-error]');
const completeButton = $('[data-complete]');
const completeForm = $('[data-complete-form]');
const primary = $('[data-primary]');
const primaryText = $('[data-primary-text]');
const finish = $('[data-finish]');
const todoPanel = $('[data-todo-panel]');
const todoToggle = $('[data-todo-toggle]');
const todoMessage = $('[data-todo-message]');
const todoDots = $('[data-todo-dots]');
const todoCount = $('[data-todo-count]');
const todoTitle = $('#ws-todo-title');

const ICONS = {
    locked: '<svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="currentColor"><path d="M17 8h-1V6a4 4 0 0 0-8 0v2H7a2 2 0 0 0-2 2v9a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2v-9a2 2 0 0 0-2-2zm-7-2a2 2 0 0 1 4 0v2h-4V6z"/></svg>',
    // Each language keeps its own soft colour (the same as its tab dot)
    open: (tab) => `<span class="h-2.5 w-2.5 rounded-full" style="background: var(--code-dot-${tab})"></span>`,
    passed: '<svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>',
    todo: '<span class="h-3.5 w-3.5 rounded-full border-2 border-[#935073]/60"></span>',
};

/** Plays a small pop on an element (the CSS keeps it still with reduced motion). */
function pop(element) {
    element.classList.remove('ws-pop');
    void element.offsetWidth;
    element.classList.add('ws-pop');
}

/**
 * A check message as nodes. `html` comes from the server (GuideText: escaped, code snippets in
 * <code dir="ltr"> so they read correctly on Arabic pages); plain text is the fallback.
 */
function formatted(check) {
    if (typeof check.html !== 'string') {
        return document.createTextNode(check.message);
    }

    const template = document.createElement('template');
    template.innerHTML = check.html;

    return template.content;
}

function show(element, visible, display = 'inline-flex') {
    element?.classList.toggle('hidden', !visible);
    element?.classList.toggle(display, visible);
}

// ───────────────────────── Editor ─────────────────────────

/** A plain textarea per tab; used until Monaco loads, and for good if it cannot load. */
function textareaEditor() {
    const areas = new Map(tabs.map((tab) => [tab, $(`[data-fallback="${tab}"]`)]));

    areas.forEach((area, tab) => area.addEventListener('input', () => onCodeChange(tab, area.value)));

    return {
        show(tab) {
            panels.forEach((panel, name) => panel.classList.toggle('hidden', name !== tab));
        },
        setValue(tab, value) {
            areas.get(tab).value = value;
        },
    };
}

/** One Monaco editor with one model per tab. */
function monacoEditor(monaco) {
    const host = $('[data-editor-host]');
    panels.forEach((panel) => panel.classList.add('hidden'));

    const mount = document.createElement('div');
    mount.className = 'h-full w-full';
    host.appendChild(mount);

    const models = new Map(tabs.map((tab) => [tab, monaco.editor.createModel(state.code[tab], LANGUAGES[tab])]));
    defineAurieTheme(monaco);
    const editor = monaco.editor.create(mount, {
        ...CALM_OPTIONS,
        model: models.get(state.active),
        automaticLayout: true,
        ariaLabel: labels.editor[state.active],
    });
    monaco.editor.remeasureFonts();

    models.forEach((model, tab) => model.onDidChangeContent(() => onCodeChange(tab, model.getValue())));

    return {
        show(tab) {
            editor.setModel(models.get(tab));
            editor.updateOptions({ ariaLabel: labels.editor[tab] });
        },
        setValue(tab, value) {
            models.get(tab).setValue(value);
        },
    };
}

function loadMonaco() {
    return new Promise((resolve, reject) => {
        const base = config.monacoBase;
        const timer = setTimeout(() => reject(new Error('Monaco timed out')), MONACO_TIMEOUT_MS);

        // Monaco's web workers come from the CDN, so they start through a small data: URL
        window.MonacoEnvironment = {
            getWorkerUrl: () => 'data:text/javascript;charset=utf-8,' + encodeURIComponent(
                `self.MonacoEnvironment = { baseUrl: '${base}/' }; importScripts('${base}/vs/base/worker/workerMain.js');`,
            ),
        };

        const loader = document.createElement('script');
        loader.src = `${base}/vs/loader.js`;
        loader.onerror = () => {
            clearTimeout(timer);
            reject(new Error('Monaco loader failed'));
        };
        loader.onload = () => {
            window.require.config({ paths: { vs: `${base}/vs` } });
            window.require(['vs/editor/editor.main'], () => {
                clearTimeout(timer);
                resolve(window.monaco);
            }, (error) => {
                clearTimeout(timer);
                reject(error);
            });
        };
        document.head.appendChild(loader);
    });
}

let editor = textareaEditor();

// ───────────────────────── Steps: one file tab each ─────────────────────────

function tabPassed(tab) {
    return Boolean(state.result?.tabs?.[tab]?.passed);
}

/** The first file is always open; each next file opens when every file before it passed. */
function isUnlocked(tab) {
    return tabs.slice(0, tabs.indexOf(tab)).every(tabPassed);
}

function selectTab(tab) {
    if (!tab || !isUnlocked(tab)) {
        return;
    }

    const changed = state.active !== tab;
    state.active = tab;

    tabButtons.forEach((button, name) => button.setAttribute('aria-selected', String(name === tab)));
    editor.show(tab);

    const index = tabs.indexOf(tab);
    $('[data-step-label]').innerHTML = '';
    $('[data-step-label]').append(
        `${labels.stepOf.replace('__CURRENT__', index + 1).replace('__TOTAL__', tabs.length)} · `,
        Object.assign(document.createElement('span'), { dir: 'ltr', textContent: labels.files[tab] }),
    );
    document.querySelectorAll('[data-step-text]').forEach((text) => text.classList.toggle('hidden', text.dataset.stepText !== tab));

    renderTabs();
    renderChecks(false);
    renderBar();

    if (changed) {
        showView('code');
        setTodoOpen(!tabPassed(tab));
    }
}

function renderTabs() {
    tabButtons.forEach((button, tab) => {
        const unlocked = isUnlocked(tab);
        const passed = unlocked && tabPassed(tab);
        const icon = button.querySelector('[data-tab-icon]');
        const wasPassed = button.hasAttribute('data-passed');

        button.setAttribute('aria-disabled', String(!unlocked));
        button.tabIndex = tab === state.active ? 0 : -1;
        button.toggleAttribute('data-passed', passed);
        button.title = unlocked ? '' : labels.tabLocked;
        icon.innerHTML = !unlocked ? ICONS.locked : (passed ? ICONS.passed : ICONS.open(tab));
        button.querySelector('[data-tab-status]').textContent = !unlocked ? labels.tabLocked : (passed ? labels.tabPassed : labels.tabNotPassed);

        // Step-passed moment: the file's dot turns into a tick with a pop
        if (passed && !wasPassed && state.loaded) {
            pop(icon);
        }
    });
}

/** The to-do list of the open file; a line that becomes true ticks itself with a pop. */
function renderChecks(animate = true) {
    const checks = state.result?.tabs?.[state.active]?.checks;
    const before = state.ticked[state.active] ?? [];
    checksList.replaceChildren();

    if (!checks) {
        return;
    }

    if (checks.length === 0) {
        const item = document.createElement('li');
        item.className = 'rounded-xl bg-[#F8F4E9] px-3 py-2 text-[#6E5B70]';
        item.textContent = labels.noChecks;
        checksList.appendChild(item);

        return;
    }

    checks.forEach((check, index) => {
        const item = document.createElement('li');
        item.className = 'ws-check flex items-start gap-3 rounded-xl px-3 py-2 leading-6 ' + (check.passed ? 'bg-[#F6DBC0]/60' : 'bg-[#F8F4E9]') + ' text-[#2B1730]';

        const icon = document.createElement('span');
        icon.setAttribute('aria-hidden', 'true');
        icon.className = 'mt-1 flex h-4 w-4 shrink-0 items-center justify-center text-[#502D55]';
        icon.innerHTML = check.passed ? ICONS.passed : ICONS.todo;

        const status = document.createElement('span');
        status.className = 'sr-only';
        status.textContent = `${check.passed ? labels.tabPassed : labels.tabNotPassed}: `;

        const text = document.createElement('span');
        text.append(status, formatted(check));

        item.append(icon, text);
        checksList.appendChild(item);

        if (animate && check.passed && before[index] === false) {
            pop(icon);
        }
    });

    state.ticked[state.active] = checks.map((check) => check.passed);
}

/**
 * The bottom bar: one dot per to-do line, the next thing to do (or "Step done!"),
 * and ONE button: Check My Work, then "Next: style.css", then Complete.
 */
function renderBar() {
    const checks = state.result?.tabs?.[state.active]?.checks ?? [];
    const index = tabs.indexOf(state.active);
    const last = index === tabs.length - 1;
    const passedHere = tabPassed(state.active);
    const allPassed = state.result?.all_passed === true;
    const done = checks.filter((check) => check.passed).length;

    // Dots + "2 of 4 done"
    todoDots.replaceChildren(...checks.map((check) => Object.assign(document.createElement('span'), {
        className: `h-2 w-2 rounded-full ${check.passed ? 'ws-dot-done' : 'ws-dot-todo'}`,
    })));
    const countText = labels.todoCount.replace('__DONE__', done).replace('__TOTAL__', checks.length);
    todoToggle.setAttribute('aria-label', `${$('[data-todo-heading]').textContent}: ${countText}`);

    const previous = todoMessage.textContent;
    let summary = countText;

    if (last && allPassed) {
        summary = labels.allDone;
        todoMessage.textContent = summary;
    } else if (passedHere) {
        summary = labels.stepDone.replace('__FILE__', labels.files[tabs[index + 1]] ?? '');
        todoMessage.textContent = summary;
    } else if (checks.length > 0) {
        const [before, after] = labels.todoNext.split('__ITEM__');
        todoMessage.replaceChildren(before, formatted(checks.find((check) => !check.passed)), after ?? '');
    }

    // Shown while the list is open (it already shows the lines) and on phones
    todoCount.textContent = summary;

    if (state.loaded && previous !== todoMessage.textContent && passedHere) {
        pop(todoMessage);
    }

    // ONE button
    const mode = last && allPassed ? 'finish' : (passedHere && !last ? 'next' : 'check');
    primary.dataset.mode = mode;
    show(primary, mode !== 'finish');
    show(finish, mode === 'finish', finish?.tagName === 'A' ? 'inline-flex' : 'block');
    primaryText.textContent = mode === 'next' ? labels.next.replace('__FILE__', labels.files[tabs[index + 1]]) : labels.checkWork;
    $('[data-primary-icon]').classList.toggle('hidden', mode === 'next');

    if (completeButton) {
        completeButton.disabled = !allPassed;
    }
}

// ───────────────────────── To-do panel, Code | Result switch ─────────────────────────

/** Opens or closes the to-do list; `moveFocus` takes keyboard users into it (or back to the toggle). */
function setTodoOpen(open, moveFocus = false) {
    todoPanel.classList.toggle('hidden', !open);
    todoToggle.setAttribute('aria-expanded', String(open));

    if (moveFocus) {
        (open ? todoTitle : todoToggle).focus();
    }
}

function showView(view) {
    document.querySelectorAll('[data-view]').forEach((button) => button.setAttribute('aria-pressed', String(button.dataset.view === view)));
    document.querySelectorAll('[data-pane]').forEach((pane) => {
        pane.classList.toggle('hidden', pane.dataset.pane !== view);
        pane.classList.toggle('flex', pane.dataset.pane === view);
    });
}

// ───────────────────────── Server calls ─────────────────────────

function payload() {
    return Object.fromEntries(['html', 'css', 'js'].map((tab) => [tab, tabs.includes(tab) ? state.code[tab] : null]));
}

function send(method, url) {
    return fetch(url, {
        method,
        headers: {
            'Content-Type': 'application/json',
            Accept: 'application/json',
            'X-CSRF-TOKEN': csrfToken,
            'X-Requested-With': 'XMLHttpRequest',
        },
        body: JSON.stringify(payload()),
    }).then((response) => {
        if (!response.ok) {
            throw new Error(`HTTP ${response.status}`);
        }

        return response.json();
    });
}

let saveTimer = null;
let pendingSave = null;

function save() {
    clearTimeout(saveTimer);
    saveTimer = null;
    saveStatus.textContent = labels.saving;

    pendingSave = send('PUT', config.saveUrl)
        .then(() => {
            saveStatus.textContent = labels.saved;
            saveError.classList.add('hidden');
        })
        .catch(() => {
            // The code stays in the editor; the next change tries again
            saveStatus.textContent = '';
            saveError.textContent = labels.saveFailed;
            saveError.classList.remove('hidden');
            throw new Error('save failed');
        })
        .finally(() => {
            pendingSave = null;
        });

    return pendingSave;
}

let verifyTimer = null;

function verify() {
    const sequence = ++state.verifySequence;
    verifyStatus.textContent = labels.checking;

    return send('POST', config.verifyUrl)
        .then((result) => {
            if (sequence !== state.verifySequence) {
                return; // an older answer: a newer check is on its way
            }

            state.result = result;
            verifyStatus.textContent = '';
            renderTabs();
            renderChecks(state.loaded);
            renderBar();

            // Coming back: open the first step that is not finished yet, with its to-do list
            if (!state.loaded) {
                selectTab(tabs.find((tab) => !tabPassed(tab)) ?? tabs[tabs.length - 1]);
                setTodoOpen(!tabPassed(state.active));
            }

            state.loaded = true;
        })
        .catch(() => {
            if (sequence === state.verifySequence) {
                // Tabs stay as they were
                verifyStatus.textContent = labels.verifyFailed;
            }
        });
}


// ───────────────────────── Changes ─────────────────────────

const iframe = $('[data-preview]');
const preview = createPreview(iframe, (errors) => jsError.classList.toggle('hidden', errors.length === 0));

function onCodeChange(tab, value) {
    state.code[tab] = value;
    saveStatus.textContent = labels.saving;
    preview.schedule(state.code);

    clearTimeout(saveTimer);
    saveTimer = setTimeout(save, 1500);

    clearTimeout(verifyTimer);
    verifyTimer = setTimeout(verify, 800);

    // Until the server answers, Complete waits
    if (completeButton) {
        completeButton.disabled = true;
    }
}

tabButtons.forEach((button, tab) => button.addEventListener('click', () => selectTab(tab)));
document.querySelectorAll('[data-view]').forEach((button) => button.addEventListener('click', () => showView(button.dataset.view)));

todoToggle.addEventListener('click', () => setTodoOpen(todoPanel.classList.contains('hidden'), true));
$('[data-todo-close]').addEventListener('click', () => setTodoOpen(false, true));
todoPanel.addEventListener('keydown', (event) => {
    if (event.key === 'Escape') {
        setTodoOpen(false, true);
    }
});

// File tabs: arrow keys move between them (flipped on right-to-left pages), Home / End jump to the ends
$('[role="tablist"]').addEventListener('keydown', (event) => {
    const keys = { ArrowRight: 1, ArrowLeft: -1, Home: 'first', End: 'last' };

    if (!(event.key in keys)) {
        return;
    }

    event.preventDefault();
    const current = tabs.indexOf(event.target.dataset.tab);
    const rtl = document.documentElement.dir === 'rtl';
    const step = keys[event.key];
    const next = step === 'first' ? 0 : step === 'last' ? tabs.length - 1
        : (current + (rtl ? -step : step) + tabs.length) % tabs.length;
    const button = tabButtons.get(tabs[next]);

    tabButtons.forEach((other) => { other.tabIndex = other === button ? 0 : -1; });
    button.focus();
    selectTab(tabs[next]); // opens it when it is unlocked; a locked tab only takes focus
});

// The one button: check now (and show the list), or open the next file
primary.addEventListener('click', () => {
    if (primary.dataset.mode === 'next') {
        selectTab(tabs[tabs.indexOf(state.active) + 1]);

        return;
    }

    clearTimeout(verifyTimer);
    setTodoOpen(true);
    verify();
});

$('[data-reset-tab]').addEventListener('click', () => {
    if (window.confirm(labels.resetConfirm)) {
        editor.setValue(state.active, config.starter[state.active] ?? '');
        onCodeChange(state.active, config.starter[state.active] ?? '');
    }
});

// The server completes from the SAVED code, so any waiting save is sent first
completeForm?.addEventListener('submit', (event) => {
    if (saveTimer === null && pendingSave === null) {
        return;
    }

    event.preventDefault();
    completeButton.disabled = true;
    (pendingSave ?? save()).then(() => completeForm.submit(), () => renderBar());
});

// ───────────────────────── Start ─────────────────────────

preview.render(state.code);
verify(); // restores the unlocked files from the saved code

Promise.all([loadMonaco(), fontReady()])
    .then(([monaco]) => {
        editor = monacoEditor(monaco);
        editor.show(state.active);
    })
    .catch(() => {
        $('[data-editor-fallback-note]').classList.remove('hidden');
    });
