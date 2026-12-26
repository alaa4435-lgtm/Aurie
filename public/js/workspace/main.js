// Workspace page wiring: the editor (Monaco, or textareas as a fallback), the file tabs (one step each),
// the to-do list, the one big button, the Code | Result switch (phones), autosave and verify.
// The browser never makes a step pass: ticks, unlocking and Complete follow what the server's
// verify endpoint returns. It can only hold a step back: while a mistake line shows (code-check.js),
// the file is not passed, so the learner never sees an error and "done" at the same time.

import { createPreview } from './preview.js';
import { CALM_OPTIONS, defineAurieTheme, fontReady } from '../editor/monaco-theme.js';
import { colorTextarea } from '../editor/colored-textarea.js';
import { createMentor } from './mentor.js';
import { chipState, ringOffset } from './todo-chip.js';
import { heldByMistake } from './mistake.js';
import { createPictures } from './pictures.js';
import { PHONE } from './robot-menu.js';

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
    problems: {}, // per tab: likely mistakes with their line (code-check.js); they only explain, never decide
    runtime: null, // the first JavaScript error of the preview: { tab, problem }
    todoOpenedBy: null, // 'learner' (stays open until they close it) or 'auto' (closes on the first keystroke)
};
const CodeCheck = window.CodeCheck;
let mentor = null; // the AI mentor of the bottom bar (mentor.js)
const checkTexts = labels.codeCheck ?? {};

const $ = (selector) => document.querySelector(selector);
const tabButtons = new Map(tabs.map((tab) => [tab, $(`[data-tab="${tab}"]`)]));
const panels = new Map(tabs.map((tab) => [tab, $(`[data-panel="${tab}"]`)]));
const saveStatus = $('[data-save-status]');
const saveButton = $('[data-save-now]');
const saveLabel = $('[data-save-label]');

/** The save button says where the code stands: "Save" (changes not stored yet), "Saving...", "Saved". */
function setSaveState(saveState) {
    saveButton.dataset.saveState = saveState;
    saveLabel.textContent = { unsaved: labels.save, saving: labels.saving, saved: labels.saved }[saveState];
}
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
const todoRing = $('[data-todo-ring]');
const todoFraction = $('[data-todo-fraction]');
const RING_LENGTH = 65.97; // 2πr, r = 9 (the ring in the to-do chip)
const todoCount = $('[data-todo-count]');
const todoSheetCount = $('[data-todo-sheet-count]');
const todoDim = $('[data-todo-dim]');
const todoTitle = $('#ws-todo-title');
const codeProblem = $('[data-code-problem]');
const completeText = $('[data-complete-text]');
const lockedNote = $('[data-locked-note]');

const ICONS = {
    locked: '<svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="currentColor"><path d="M17 8h-1V6a4 4 0 0 0-8 0v2H7a2 2 0 0 0-2 2v9a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2v-9a2 2 0 0 0-2-2zm-7-2a2 2 0 0 1 4 0v2h-4V6z"/></svg>',
    // Each language keeps its own soft colour (the same as its tab dot)
    open: (tab) => `<span class="h-2.5 w-2.5 rounded-full" style="background: var(--code-dot-${tab})"></span>`,
    passed: '<svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>',
    todo: '<span class="h-3.5 w-3.5 rounded-full border-2 border-[#935073]/60"></span>',
    stepDone: '<svg class="h-3 w-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>',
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

/** Phone turned sideways: smaller lines, so at least 8 lines of code fit next to the result. */
const COMPACT = window.matchMedia('(orientation: landscape) and (max-height: 500px) and (max-width: 1023px)');
const editorLabel = (tab) => `${labels.editor[tab]}. ${labels.leaveEditor}`;

/**
 * Leaving the code with the keyboard: Escape, then Tab (Shift+Tab goes back). Inside the code, Tab types 2 spaces.
 * Moves focus to the next (or previous) control outside the editor.
 */
function leaveEditor(backwards) {
    const host = $('[data-editor-host]');
    const controls = [...document.querySelectorAll('a[href], button:not([disabled]), input, select, textarea, iframe, [tabindex]:not([tabindex="-1"])')]
        .filter((element) => !host.contains(element) && element.getClientRects().length > 0);
    const after = controls.filter((element) => host.compareDocumentPosition(element) & Node.DOCUMENT_POSITION_FOLLOWING);
    const target = backwards ? controls.filter((element) => !after.includes(element)).pop() : after[0];

    target?.focus();
}

// The editor's focus ring shows for keyboard users only
document.addEventListener('keydown', (event) => {
    if (event.key === 'Tab') {
        document.documentElement.setAttribute('data-keyboard', '');
    }
}, true);
document.addEventListener('pointerdown', () => document.documentElement.removeAttribute('data-keyboard'), true);

/** A plain textarea per tab; used until Monaco loads, and for good if it cannot load. */
function textareaEditor() {
    const areas = new Map(tabs.map((tab) => [tab, $(`[data-fallback="${tab}"]`)]));
    // Coloured like Monaco while it loads, and for good if it cannot load
    const colors = new Map(tabs.map((tab) => [tab, colorTextarea(areas.get(tab), LANGUAGES[tab])]));

    areas.forEach((area, tab) => {
        area.addEventListener('input', () => onCodeChange(tab, area.value));
        area.setAttribute('aria-label', editorLabel(tab));
        ['select', 'keyup', 'mouseup'].forEach((type) => area.addEventListener(type, () => mentor?.selectionChanged()));

        // Tab types 2 spaces; after Escape it leaves the code (the browser's own Tab). Enter never indents.
        let escaped = false;
        area.addEventListener('keydown', (event) => {
            if (event.key === 'Escape') {
                escaped = true;

                return;
            }
            if (['Shift', 'Control', 'Alt', 'Meta'].includes(event.key)) {
                return;
            }
            if (event.key === 'Tab' && !escaped && !event.shiftKey) {
                event.preventDefault();
                area.setRangeText('  ', area.selectionStart, area.selectionEnd, 'end');
                area.dispatchEvent(new Event('input'));
            }
            escaped = false;
        });
    });

    return {
        show(tab) {
            panels.forEach((panel, name) => panel.classList.toggle('hidden', name !== tab));
        },
        setValue(tab, value) {
            areas.get(tab).value = value;
            colors.get(tab).refresh();
        },
        mark() {
            // A plain textarea cannot underline a line: the message under the code says which line
        },
        selection() {
            const area = areas.get(state.active);

            return area.value.slice(area.selectionStart, area.selectionEnd);
        },
        focus() {
            areas.get(state.active).focus();
        },
        highlight() {
            // The browser keeps a textarea's selection lit by itself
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
        ariaLabel: editorLabel(state.active),
    });
    monaco.editor.remeasureFonts();
    models.forEach((model) => model.updateOptions({ tabSize: 2, insertSpaces: true }));

    // Phone turned sideways: smaller lines and padding, so 8+ lines fit
    const compact = () => editor.updateOptions(COMPACT.matches
        ? { fontSize: 14, lineHeight: 22, padding: { top: 8, bottom: 8 } }
        : { fontSize: CALM_OPTIONS.fontSize, lineHeight: CALM_OPTIONS.lineHeight, padding: CALM_OPTIONS.padding });
    compact();
    COMPACT.addEventListener('change', compact);

    // Escape, then Tab leaves the code (Monaco keeps Tab for 2 spaces otherwise)
    let escaped = false;
    editor.onKeyDown((event) => {
        if (event.keyCode === monaco.KeyCode.Escape) {
            escaped = true;

            return;
        }
        if ([monaco.KeyCode.Shift, monaco.KeyCode.Ctrl, monaco.KeyCode.Alt, monaco.KeyCode.Meta].includes(event.keyCode)) {
            return;
        }
        if (event.keyCode === monaco.KeyCode.Tab && escaped) {
            event.preventDefault();
            event.stopPropagation();
            leaveEditor(event.shiftKey);
        }
        escaped = false;
    });

    models.forEach((model, tab) => model.onDidChangeContent(() => onCodeChange(tab, model.getValue())));
    editor.onDidChangeCursorSelection(() => mentor?.selectionChanged());
    const lit = editor.createDecorationsCollection();

    return {
        show(tab) {
            editor.setModel(models.get(tab));
            editor.updateOptions({ ariaLabel: editorLabel(tab) });
        },
        setValue(tab, value) {
            models.get(tab).setValue(value);
        },
        /** A wavy line under each line with a mistake; the message shows on hover. */
        mark(tab, problems) {
            const model = models.get(tab);
            monaco.editor.setModelMarkers(model, 'aurie', problems
                .filter((problem) => problem.line && problem.line <= model.getLineCount())
                .map((problem) => ({
                    severity: monaco.MarkerSeverity.Error,
                    message: CodeCheck.describe(problem, checkTexts),
                    startLineNumber: problem.line,
                    endLineNumber: problem.line,
                    startColumn: model.getLineFirstNonWhitespaceColumn(problem.line) || 1,
                    endColumn: model.getLineMaxColumn(problem.line),
                })));
        },
        selection() {
            const selection = editor.getSelection();

            return selection ? editor.getModel().getValueInRange(selection) : '';
        },
        focus() {
            editor.focus();
        },
        /** Keeps the explained code lit while its answer is open. */
        highlight(on) {
            const selection = editor.getSelection();
            lit.set(on && selection && !selection.isEmpty() ? [{ range: selection, options: { className: 'ws-ai-selection' } }] : []);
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

// ───────────────────────── Likely mistakes, with their line ─────────────────────────

const CHECK_LANGUAGE = { html: 'html', css: 'css', js: 'js' };

/** Every mistake of a file: the static ones (HTML, CSS) and the preview's JavaScript error. */
function problemsOf(tab) {
    const found = [...(state.problems[tab] ?? [])];

    if (state.runtime?.tab === tab) {
        found.push(state.runtime.problem);
    }

    return found.sort((a, b) => (a.line ?? Infinity) - (b.line ?? Infinity));
}

function findProblems() {
    if (!CodeCheck) {
        return;
    }

    tabs.forEach((tab) => {
        state.problems[tab] = CodeCheck.check(CHECK_LANGUAGE[tab], state.code[tab] ?? '');
    });
    renderProblems();
}

/** The first mistake of the open file shows under the code (never covered); every one gets a wavy line. */
function renderProblems() {
    if (!CodeCheck) {
        return;
    }

    tabs.forEach((tab) => editor.mark(tab, problemsOf(tab)));

    const first = problemsOf(state.active)[0];
    codeProblem.textContent = first ? CodeCheck.describe(first, checkTexts) : '';
    show(codeProblem, Boolean(first), 'flex');

    // A mistake line holds its file back (and a fixed one lets it go)
    if (state.result) {
        renderTabs();
        renderChecks(false);
        renderBar();
    }
}

/** The preview's JavaScript errors: the first one, traced back to its file and line. */
function onPreviewErrors(errors, page) {
    const error = errors[0];
    state.runtime = null;

    if (error && CodeCheck) {
        let tab = tabs.includes('js') ? 'js' : 'html';
        let line = error.line ? CodeCheck.learnerLine(state.code[tab], page, error.line) : null;

        // A <script> written inside the HTML file
        if (line === null && tab !== 'html' && error.line) {
            const htmlLine = CodeCheck.learnerLine(state.code.html, page, error.line);
            if (htmlLine !== null) {
                tab = 'html';
                line = htmlLine;
            }
        }

        state.runtime = { tab, problem: CodeCheck.explainJsError(error.message, line, state.code[tab]) };
    }

    jsError.textContent = state.runtime ? `${labels.files[state.runtime.tab]} · ${CodeCheck.describe(state.runtime.problem, checkTexts)}` : labels.jsError;
    jsError.classList.toggle('hidden', errors.length === 0);
    renderProblems();
}

// ───────────────────────── Steps: one file tab each ─────────────────────────

/** Passed = the server says so AND no mistake line shows for this file. */
function tabPassed(tab) {
    return Boolean(state.result?.tabs?.[tab]?.passed) && problemsOf(tab).length === 0;
}

/** Every file passed, on the server and without a mistake line. */
function allTabsPassed() {
    return state.result?.all_passed === true && tabs.every(tabPassed);
}

/** The first file is always open; each next file opens when every file before it passed. */
function isUnlocked(tab) {
    return tabs.slice(0, tabs.indexOf(tab)).every(tabPassed);
}

function selectTab(tab) {
    if (!tab) {
        return;
    }

    if (!isUnlocked(tab)) {
        showLockedNote(tab);

        return;
    }

    const changed = state.active !== tab;
    state.active = tab;
    hideLockedNote();

    // The goal line of this file stands out
    document.querySelectorAll('[data-goal-file]').forEach((line) => line.toggleAttribute('data-current', line.dataset.goalFile === tab));

    tabButtons.forEach((button, name) => button.setAttribute('aria-selected', String(name === tab)));
    editor.show(tab);

    const index = tabs.indexOf(tab);
    $('[data-step-label]').innerHTML = '';
    $('[data-step-label]').append(
        `${labels.stepOf.replace('__CURRENT__', index + 1).replace('__TOTAL__', tabs.length)} · `,
        Object.assign(document.createElement('span'), { dir: 'ltr', textContent: labels.files[tab] }),
    );

    renderTabs();
    renderProblems();
    renderBar();

    if (changed) {
        showView('code');
        autoOpenTodo(tab);
    }
}

let lockedTimer = null;

/** Clicking a locked file says why it is locked: which file comes first and how far it is. */
function showLockedNote(tab) {
    const blocking = tabs.slice(0, tabs.indexOf(tab)).find((name) => !tabPassed(name));
    const checks = state.result?.tabs?.[blocking]?.checks ?? [];

    if (!blocking || !lockedNote) {
        return;
    }

    lockedNote.textContent = labels.lockedNote
        .replace('__FILE__', labels.files[blocking])
        .replace('__DONE__', checks.filter((check) => check.passed).length)
        .replace('__TOTAL__', checks.length);
    show(lockedNote, true, 'flex');

    clearTimeout(lockedTimer);
    lockedTimer = setTimeout(hideLockedNote, 6000);
}

function hideLockedNote() {
    clearTimeout(lockedTimer);
    show(lockedNote, false, 'flex');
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

    // The optional "make it yours" steps of the open file sit under the list (never counted)
    document.querySelectorAll('[data-extras]').forEach((extras) => extras.classList.toggle('hidden', extras.dataset.extras !== state.active));

    if (!checks) {
        return;
    }

    if (checks.length === 0) {
        const item = document.createElement('li');
        item.className = 'rounded-xl bg-[#F6F0F1] px-3 py-2 text-[#6E5B70]';
        item.textContent = labels.noChecks;
        checksList.appendChild(item);

        return;
    }

    // Code of another language in this file comes first ("This looks like CSS. It goes in style.css.")
    const notice = state.result?.tabs?.[state.active]?.notice;
    if (notice) {
        const item = document.createElement('li');
        item.className = 'flex items-start gap-3 rounded-xl bg-white px-3 py-2 leading-6 text-[#B91C1C] ring-1 ring-[#B91C1C]/30';
        item.dataset.wrongFile = '';
        const body = Object.assign(document.createElement('span'), { dir: 'auto' });
        body.append(formatted(notice));
        item.append(body);
        checksList.appendChild(item);
    }

    // Where to look: the first likely mistake of this file, with its line
    const problem = CodeCheck ? problemsOf(state.active)[0] : null;
    if (problem) {
        const item = document.createElement('li');
        item.className = 'flex items-start gap-3 rounded-xl bg-white px-3 py-2 leading-6 text-[#B91C1C] ring-1 ring-[#B91C1C]/30';
        item.dataset.lookHere = '';
        const title = Object.assign(document.createElement('strong'), { className: 'block', textContent: checkTexts.look_here ?? '' });
        const text = Object.assign(document.createElement('span'), { dir: 'auto', textContent: CodeCheck.describe(problem, checkTexts) });
        const body = document.createElement('span');
        body.append(title, text);
        item.append(body);
        checksList.appendChild(item);
    }

    // A stepper: done, then the first unfinished item (bold), then the rest
    const current = checks.findIndex((check) => !check.passed);
    checks.forEach((check, index) => {
        const step = check.passed ? 'done' : (index === current ? 'current' : 'later');
        const item = document.createElement('li');
        item.className = 'ws-check ws-step flex items-start gap-3 py-1.5 leading-6 ' + (step === 'current' ? 'font-semibold text-[#2B1730]' : 'text-[#6E5B70]');
        item.dataset.step = step;

        const icon = document.createElement('span');
        icon.setAttribute('aria-hidden', 'true');
        icon.className = 'ws-step-dot';
        icon.innerHTML = check.passed ? ICONS.stepDone : '';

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
    updateTodoFade();
}

/** Marks the to-do list "more below" while rows sit under the fold, so the fade shows. */
function updateTodoFade() {
    const scroller = $('[data-todo-scroll]');
    scroller.toggleAttribute('data-more', scroller.scrollHeight - scroller.scrollTop - scroller.clientHeight > 2);
}

/**
 * The bottom bar: the to-do chip (ring, "done/total", then "Next: <first unfinished task>" or "All done")
 * and ONE button: Check my work, then "Next: style.css", then Complete.
 */
function renderBar() {
    const checks = state.result?.tabs?.[state.active]?.checks ?? [];
    const index = tabs.indexOf(state.active);
    const last = index === tabs.length - 1;
    const passedHere = tabPassed(state.active);
    const allPassed = allTabsPassed();

    // What to do next: code in the wrong file first, then the next unfinished item,
    // then a mistake line once every to-do is ticked (todo-chip.js)
    const notice = state.result?.tabs?.[state.active]?.notice ?? null;
    const problem = CodeCheck ? problemsOf(state.active)[0] : null;
    const chip = chipState({ checks, notice, problem: problem ? { message: CodeCheck.describe(problem, checkTexts) } : null });

    todoRing.setAttribute('stroke-dashoffset', String(ringOffset(chip.ratio, RING_LENGTH)));
    todoFraction.textContent = `${chip.done}/${chip.total}`;
    todoSheetCount.textContent = todoFraction.textContent;
    const countText = labels.todoCount.replace('__DONE__', chip.done).replace('__TOTAL__', chip.total);
    const nextCheck = chip.next;
    if (nextCheck) {
        const [before, after = ''] = labels.todoNext.split('__ITEM__');
        const lead = Object.assign(document.createElement('span'), { className: 'text-[#6E5B70]', textContent: before });
        todoCount.replaceChildren(lead, formatted(nextCheck), after);
        todoToggle.setAttribute('aria-label', `${labels.todoTitle}: ${countText}. ${before}${nextCheck.message}${after}`);
    } else if (chip.allDone) {
        todoCount.textContent = labels.allDone;
        todoToggle.setAttribute('aria-label', `${labels.todoTitle}: ${countText}. ${labels.allDone}`);
    } else {
        todoCount.textContent = labels.checking;
        todoToggle.setAttribute('aria-label', `${labels.todoTitle}: ${labels.checking}`);
    }
    todoToggle.title = todoCount.textContent;

    // ONE button
    const mode = last && allPassed ? 'finish' : (passedHere && !last ? 'next' : 'check');
    primary.dataset.mode = mode;
    show(primary, mode !== 'finish');
    show(finish, mode === 'finish', finish?.tagName === 'A' ? 'inline-flex' : 'block');
    primaryText.textContent = mode === 'next' ? (PHONE.matches ? labels.openFile : labels.next).replace('__FILE__', labels.files[tabs[index + 1]]) : labels.checkWork;
    $('[data-primary-icon]').classList.toggle('hidden', mode === 'next');

    // Complete: on as soon as saving and checking are done; while it waits, the button says why
    if (completeButton) {
        const waiting = allPassed && isWaiting();
        completeButton.disabled = !allPassed || waiting || saveBroken;
        completeButton.setAttribute('aria-busy', String(waiting));
        if (completeText) {
            completeText.textContent = waiting ? labels.savingWork : labels.complete;
        }
    }
}

// ───────────────────────── To-do drawer, Code | Result switch ─────────────────────────

/**
 * Opens or closes the to-do drawer; `moveFocus` takes keyboard users into it (or back to the toggle).
 * `by` says who opened it: the learner's own list stays open while they type, an automatic one closes.
 */
function setTodoOpen(open, moveFocus = false, by = 'learner') {
    if (open) {
        mentor?.closeCard(false); // one panel above the bar at a time
        mentor?.closeMenu();
    }
    state.todoOpenedBy = open ? by : null;
    todoPanel.classList.toggle('hidden', !open);
    todoDim.classList.toggle('hidden', !open);
    updateTodoFade();
    todoToggle.setAttribute('aria-expanded', String(open));

    if (moveFocus) {
        (open ? todoTitle : todoToggle).focus({ preventScroll: true });
    }
}

/** Files of this stage whose drawer already opened by itself (localStorage may be off: then it opens every time). */
function seenTabs() {
    try {
        return JSON.parse(window.localStorage.getItem(config.todoSeenKey) ?? '[]');
    } catch {
        return [];
    }
}

/** The first time a learner opens a file of this stage, the drawer opens by itself, without taking focus from the editor. */
function autoOpenTodo(tab) {
    const seen = seenTabs();

    if (seen.includes(tab)) {
        return;
    }

    setTodoOpen(true, false, 'auto');

    try {
        window.localStorage.setItem(config.todoSeenKey, JSON.stringify([...seen, tab]));
    } catch {
        // Private mode or full storage: it simply opens again next time
    }
}

function isTodoOpen() {
    return !todoPanel.classList.contains('hidden');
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
let saveBroken = false; // the save failed twice: Complete waits, the red line under the header says why
const SAVE_RETRY_MS = 2000;

/** True while a save or a check is still on its way (Complete waits for both). */
function isWaiting() {
    return saveTimer !== null || pendingSave !== null || verifyTimer !== null || verifying > 0;
}

/** Sends the code. A failed save tries once more by itself after a moment; a second failure is shown. */
function save(isRetry = false) {
    clearTimeout(saveTimer);
    saveTimer = null;
    setSaveState('saving');

    pendingSave = send('PUT', config.saveUrl)
        .then(() => {
            saveBroken = false;
            // A change made while this save was on its way is not stored yet: the button keeps saying "Save"
            setSaveState(saveTimer === null ? 'saved' : 'unsaved');
            saveStatus.textContent = labels.saved;
            saveError.classList.add('hidden');
        })
        .catch(() => {
            if (!isRetry) {
                // One automatic try again; the learner sees "Saving…" meanwhile
                saveTimer = setTimeout(() => save(true).catch(() => {}), SAVE_RETRY_MS);
            } else {
                // The code stays in the editor; the next change or the Save button tries again
                saveBroken = true;
                setSaveState('unsaved');
                saveStatus.textContent = '';
                saveError.textContent = labels.saveFailed;
                saveError.classList.remove('hidden');
            }
            throw new Error('save failed');
        })
        .finally(() => {
            pendingSave = null;
            renderBar();
        });

    return pendingSave;
}

let verifyTimer = null;
let verifying = 0; // checks on their way

function verify() {
    clearTimeout(verifyTimer);
    verifyTimer = null;
    verifying++;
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
                autoOpenTodo(state.active);
            }

            state.loaded = true;
        })
        .catch(() => {
            if (sequence === state.verifySequence) {
                // Tabs stay as they were
                verifyStatus.textContent = labels.verifyFailed;
            }
        })
        .finally(() => {
            verifying--;
            renderBar();
        });
}


// ───────────────────────── Changes ─────────────────────────

const iframe = $('[data-preview]');
const preview = createPreview(iframe, onPreviewErrors, config.previewPage);

/** The learner's <title>, shown like a browser tab above the preview. DOMParser never runs the page's scripts. */
function renderPageTitle() {
    const target = $('[data-page-title]');
    if (!target) {
        return;
    }
    const title = new DOMParser().parseFromString(state.code.html ?? '', 'text/html').title.trim();
    target.textContent = title || target.dataset.untitled;
    target.closest('[data-page-title-tab]').classList.toggle('text-[#6E5B70]', !title);
}

let problemTimer = null;

function onCodeChange(tab, value) {
    state.code[tab] = value;

    // A list that opened by itself steps aside once the learner types; one they opened stays
    if (isTodoOpen() && state.todoOpenedBy === 'auto') {
        setTodoOpen(false);
    }

    setSaveState('unsaved');
    preview.schedule(state.code);

    clearTimeout(problemTimer);
    problemTimer = setTimeout(findProblems, 600);

    if (tab === 'html') {
        renderPageTitle();
    }

    clearTimeout(saveTimer);
    saveTimer = setTimeout(save, 1500);

    clearTimeout(verifyTimer);
    verifyTimer = setTimeout(verify, 800);

    // Until the save and the check answer, Complete waits and says so
    renderBar();
}

tabButtons.forEach((button, tab) => button.addEventListener('click', () => selectTab(tab)));
document.querySelectorAll('[data-view]').forEach((button) => button.addEventListener('click', () => showView(button.dataset.view)));

todoToggle.addEventListener('click', () => setTodoOpen(!isTodoOpen(), true));
$('[data-todo-close]').addEventListener('click', () => setTodoOpen(false, true));

// Escape from inside the drawer (or on its button) closes it and returns to the button
[todoPanel, todoToggle].forEach((element) => element.addEventListener('keydown', (event) => {
    if (event.key === 'Escape' && isTodoOpen()) {
        setTodoOpen(false, true);
    }
}));

// Phones: the list is a sheet over a light dim. Esc closes it wherever the focus is (it also opens by itself), and
// the dim closes it on the whole tap, so the same tap never lands on the code behind it
todoDim.addEventListener('click', () => setTodoOpen(false, true));
document.addEventListener('keydown', (event) => {
    if (PHONE.matches && event.key === 'Escape' && isTodoOpen()) {
        setTodoOpen(false, true);
    }
});

/** On phones the to-do list is a dialog named "To do 0/2"; on wider screens it stays a region under its step label. */
function syncPhone() {
    todoPanel.setAttribute('role', PHONE.matches ? 'dialog' : 'region');
    todoPanel.setAttribute('aria-labelledby', PHONE.matches ? 'ws-todo-sheet-title' : 'ws-todo-title');
    renderBar();
}
PHONE.addEventListener('change', syncPhone);

// A click outside the popover and its chip closes it (not on the big button: a failed check opens it again)
document.addEventListener('pointerdown', (event) => {
    if (PHONE.matches && event.target.closest('[data-todo-dim], [data-mentor-toast]')) {
        return; // the dim closes the sheet itself; the toast sits above the sheet and must not move under the finger
    }
    if (isTodoOpen() && !todoPanel.contains(event.target) && !todoToggle.contains(event.target) && !event.target.closest('[data-primary]')) {
        setTodoOpen(false);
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

    checkWork();
});

/**
 * A file whose checks all pass but that still has a mistake line: opens it with its to-do list, where the mistake
 * stands first. True when it did; the mentor is not asked then (the server would call this file done).
 */
function showMistake() {
    findProblems();
    const tab = heldByMistake(tabs, state.result, (name) => problemsOf(name).length > 0);

    if (tab === null) {
        return false;
    }

    selectTab(tab);
    setTodoOpen(true, true, 'auto');

    return true;
}

/** The same before a hint, on a fresh check when the code just changed. */
async function mistakeShown() {
    if (verifyTimer !== null || verifying > 0) {
        await verify();
    }

    return showMistake();
}

/**
 * Check my work: the server's rule-based check decides, as always. When the open file fails and the AI mentor
 * can answer, it says in words what is missing (a card); otherwise the to-do list shows the rule-based result.
 */
function checkWork() {
    clearTimeout(verifyTimer);

    if (!mentor?.canCheck()) {
        if (!isTodoOpen()) {
            setTodoOpen(true, true, 'auto'); // shows the result of the check; typing puts it away
        }
        verify();

        return;
    }

    primary.disabled = true;
    verify().then(() => {
        if (showMistake()) {
            primary.disabled = false;

            return;
        }
        if (tabPassed(state.active)) {
            primary.disabled = false;
            setTodoOpen(true, true, 'auto');

            return;
        }
        mentor.check(primary).then((shown) => {
            if (!shown) {
                setTodoOpen(true, true, 'auto');
            }
        });
    });
}

$('[data-reset-tab]').addEventListener('click', () => {
    if (!window.confirm(labels.resetConfirm)) {
        return;
    }

    const tab = state.active;
    editor.setValue(tab, config.starter[tab] ?? '');
    onCodeChange(tab, config.starter[tab] ?? '');

    // The bar matches the fresh file at once: no ticks left over, then a real check right away
    const old = state.result?.tabs?.[tab];
    if (old) {
        state.result.tabs[tab] = { ...old, passed: false, notice: null, checks: old.checks.map((check) => ({ ...check, passed: false })) };
        state.result.all_passed = false;
        state.ticked[tab] = state.result.tabs[tab].checks.map(() => false);
    }
    clearTimeout(problemTimer);
    findProblems();
    verify();
});

// Touch screens: show the :hover styles in the preview (there is no mouse to hover with)
const hoverSwitch = $('[data-hover-switch]');
hoverSwitch?.addEventListener('click', () => {
    const on = hoverSwitch.getAttribute('aria-checked') !== 'true';
    hoverSwitch.setAttribute('aria-checked', String(on));
    $('[data-hover-state]').textContent = on ? labels.hoverOn : labels.hoverOff;
    preview.setHover(on);
});

$('[data-todo-scroll]').addEventListener('scroll', updateTodoFade, { passive: true });
window.addEventListener('resize', updateTodoFade);

// Save progress: send the code now instead of waiting for the autosave
// Save: send the code now instead of waiting for the autosave (Ctrl+S / ⌘S press this button too)
saveButton.addEventListener('click', () => {
    if (saveButton.dataset.saveState === 'saving') {
        return;
    }
    save().catch(() => {});
});

// Wider editor (desktop): the code takes the whole width, the preview and the to-do list step aside
function setExpanded(expanded) {
    const workspace = $('[data-workspace]');
    const expandButton = $('[data-expand]');
    workspace.toggleAttribute('data-expanded', expanded);
    expandButton.setAttribute('aria-pressed', String(expanded));
    expandButton.setAttribute('aria-label', expanded ? labels.collapse : labels.expand);
    expandButton.title = expanded ? labels.collapse : labels.expand;
    $('[data-expand-icon]').classList.toggle('hidden', expanded);
    $('[data-collapse-icon]').classList.toggle('hidden', !expanded);
}

$('[data-expand]').addEventListener('click', () => setExpanded(!$('[data-workspace]').hasAttribute('data-expanded')));

// Copy the open file; the icon turns into a tick for a moment
let copyTimer = null;
$('[data-copy]').addEventListener('click', () => {
    const done = (message, copied) => {
        $('[data-copy-status]').textContent = message;
        $('[data-copy-icon]').classList.toggle('hidden', copied);
        $('[data-copied-icon]').classList.toggle('hidden', !copied);
        clearTimeout(copyTimer);
        copyTimer = setTimeout(() => {
            $('[data-copy-icon]').classList.remove('hidden');
            $('[data-copied-icon]').classList.add('hidden');
            $('[data-copy-status]').textContent = '';
        }, 1500);
    };

    (navigator.clipboard?.writeText(state.code[state.active] ?? '') ?? Promise.reject(new Error('no clipboard')))
        .then(() => done(labels.copied, true), () => done(labels.copyFailed, false));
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

// My pictures: the preview learns which picture names to show (before the first drawing)
createPictures({ config: config.pictures, onMap: (map) => preview.setPictures(map) });

mentor = createMentor({
    config: config.mentor,
    csrfToken,
    payload,
    activeTab: () => state.active,
    selection: () => editor.selection?.() ?? '',
    openCode: () => state.code[state.active] ?? '',
    focusEditor: () => editor.focus?.(),
    highlight: (on) => editor.highlight?.(on),
    closeTodo: () => setTodoOpen(false),
    busy: (on) => { primary.disabled = on; },
    recheck: () => checkWork(),
    mistakeShown,
});

syncPhone();
preview.render(state.code);
renderPageTitle();
findProblems();
verify(); // restores the unlocked files from the saved code

Promise.all([loadMonaco(), fontReady()])
    .then(([monaco]) => {
        editor = monacoEditor(monaco);
        editor.show(state.active);
        renderProblems(); // the wavy lines need the real editor
    })
    .catch(() => {
        $('[data-editor-fallback-note]').classList.remove('hidden');
    });
