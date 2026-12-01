// Workspace page wiring: editor (Monaco, or textareas as a fallback), tabs, autosave and verify.
// The browser never decides whether a tab passes: ticks, unlocking and the Complete button
// only follow what the server's verify endpoint returns.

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

const ICONS = {
    locked: '<svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="currentColor"><path d="M17 8h-1V6a4 4 0 0 0-8 0v2H7a2 2 0 0 0-2 2v9a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2v-9a2 2 0 0 0-2-2zm-7-2a2 2 0 0 1 4 0v2h-4V6z"/></svg>',
    // Each language keeps its own soft colour (the same as its tab dot)
    open: (tab) => `<span class="h-2.5 w-2.5 rounded-full" style="background: var(--code-dot-${tab})"></span>`,
    passed: '<svg class="h-4 w-4 text-emerald-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>',
};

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
    const editor = monaco.editor.create(mount, { ...CALM_OPTIONS, model: models.get(state.active) });
    monaco.editor.remeasureFonts();

    models.forEach((model, tab) => model.onDidChangeContent(() => onCodeChange(tab, model.getValue())));

    return {
        show(tab) {
            editor.setModel(models.get(tab));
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

// ───────────────────────── Tabs ─────────────────────────

function tabPassed(tab) {
    return Boolean(state.result?.tabs?.[tab]?.passed);
}

/** The first tab is always open; each next tab opens when every tab before it passed. */
function isUnlocked(tab) {
    const index = tabs.indexOf(tab);

    return tabs.slice(0, index).every(tabPassed);
}

function selectTab(tab) {
    if (!isUnlocked(tab)) {
        return;
    }

    state.active = tab;
    tabButtons.forEach((button, name) => button.setAttribute('aria-selected', String(name === tab)));
    editor.show(tab);
    renderChecks();
}

function renderTabs() {
    tabButtons.forEach((button, tab) => {
        const unlocked = isUnlocked(tab);
        const passed = unlocked && tabPassed(tab);

        button.setAttribute('aria-disabled', String(!unlocked));
        button.title = unlocked ? '' : labels.tabLocked;
        button.querySelector('[data-tab-icon]').innerHTML = !unlocked ? ICONS.locked : (passed ? ICONS.passed : ICONS.open(tab));
        button.querySelector('[data-tab-status]').textContent = !unlocked ? labels.tabLocked : (passed ? labels.tabPassed : labels.tabNotPassed);
    });
}

function renderChecks() {
    checksList.replaceChildren();
    const checks = state.result?.tabs?.[state.active]?.checks;

    if (!checks) {
        return;
    }

    if (checks.length === 0) {
        const item = document.createElement('li');
        item.className = 'text-[#6E5B70]';
        item.textContent = labels.noChecks;
        checksList.appendChild(item);

        return;
    }

    checks.forEach((check) => {
        const item = document.createElement('li');
        item.className = 'flex items-start gap-3 rounded-xl px-3 py-2.5 leading-6 ' + (check.passed ? 'bg-emerald-50/70 text-emerald-800' : 'bg-[#F8F4E9] text-[#2B1730]');

        const icon = document.createElement('span');
        icon.setAttribute('aria-hidden', 'true');
        icon.className = 'mt-1 flex h-4 w-4 shrink-0 items-center justify-center';
        icon.innerHTML = check.passed ? ICONS.passed : '<span class="h-3 w-3 rounded-full border-2 border-[#935073]/60"></span>';

        const text = document.createElement('span');
        text.textContent = check.message;

        item.append(icon, text);
        checksList.appendChild(item);
    });
}

function renderProgress() {
    const done = tabs.filter(tabPassed).length;
    $('[data-progress-text]').textContent = labels.tabsPassed.replace('__DONE__', done).replace('__TOTAL__', tabs.length);
    $('[data-progress-bar]').style.width = `${Math.round((done / tabs.length) * 100)}%`;

    if (completeButton) {
        completeButton.disabled = state.result?.all_passed !== true;
    }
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
            renderChecks();
            renderProgress();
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
    saveStatus.textContent = '';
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
    (pendingSave ?? save()).then(() => completeForm.submit(), () => renderProgress());
});

// ───────────────────────── Start ─────────────────────────

preview.render(state.code);
verify(); // restores the unlocked tabs from the saved code

Promise.all([loadMonaco(), fontReady()])
    .then(([monaco]) => {
        editor = monacoEditor(monaco);
        selectTab(state.active);
    })
    .catch(() => {
        $('[data-editor-fallback-note]').classList.remove('hidden');
    });
