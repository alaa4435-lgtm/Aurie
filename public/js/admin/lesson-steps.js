// The steps of a guide lesson in the stage editor (views/admin/content/partials/lessons): edit a step's code,
// add (from the "Add" menu: a step with code or a note), place, move and delete steps and notes. Nothing is sent before "Save all": each lesson keeps one hidden field with
// its steps and lines as JSON (App\Support\GuideLessonSteps), and stage-editor.js counts it like any other field.
//
// Every line of the lesson's code belongs to one step. A step's box shows its own lines; the full code is all
// lines in order. An edited line stays where it is; a new line goes right after the line above it in the box.
//
// "The full code" (partials/full-code): Locked = rebuilt from the steps as they change (at once, or 150ms after
// typing stops), the changed step's lines lit up for a moment, the change announced. Unlocked = a code box the
// admin writes (lesson_code[lesson]); the steps no longer change it until "Re-sync from steps" or Locked again.

import { highlight } from '../editor/highlight.js';
import { colorTextarea } from '../editor/colored-textarea.js';
import { assemble, placeLines, writeLines } from './full-code.js';

const MAX_STEPS = 20;
const TYPING_DELAY = 150;
const LIT_FOR = 1200;
const form = document.querySelector('[data-stage-editor]');
const templates = { step: document.getElementById('lesson-step-template'), note: document.getElementById('lesson-note-template') };
const isNote = (key) => key.startsWith('added-note-');

form?.querySelectorAll('[data-lesson-steps]').forEach(start);

// A lesson the admin adds (lesson-plan.js): the same editor, with one empty step to begin with
form?.addEventListener('lesson:added', (event) => {
    const root = event.target.querySelector('[data-lesson-steps]');

    start(root);
    root.querySelector('[data-add-step]').click();
    colorTextarea(event.target.querySelector('[data-preview-editor]'), 'html');
});

if (form) {
    window.dispatchEvent(new Event('resize')); // the coloured boxes have their final padding: fit their height again
}

/** hidden + flex are swapped together, so the two display classes never compete */
function showFlex(element, isShown) {
    element.classList.toggle('hidden', !isShown);
    element.classList.toggle('flex', isShown);
}

const indentOf = (line) => /^\s*/.exec(line?.text ?? '')[0];

function start(root) {
    const input = root.querySelector('[data-steps-input]');
    const list = root.querySelector('[data-step-list]');
    const addButton = root.querySelector('[data-add-toggle]');
    const panel = root.closest('[data-lesson-panel]');
    const full = {
        section: panel.querySelector('[data-full-code-section]'),
        code: panel.querySelector('[data-full-code] [data-highlight]'),
        marks: panel.querySelector('[data-full-marks]'),
        auto: panel.querySelector('[data-full-auto]'),
        manual: panel.querySelector('[data-full-manual]'),
        editor: panel.querySelector('[data-full-editor]'),
        input: panel.querySelector('[data-code-input]'),
        chip: panel.querySelector('[data-code-chip]'),
        modes: [...panel.querySelectorAll('[data-code-mode]')],
        warning: panel.querySelector('[data-manual-warning]'),
        confirm: panel.querySelector('[data-code-confirm]'),
        dot: form.querySelector(`[data-manual-dot="${root.dataset.lessonSteps}"]`),
    };
    const { lessonSteps: lessonKey } = root.dataset;
    let { language, file } = root.dataset; // an added lesson can change its language
    const deleted = new Set();
    let lines = JSON.parse(root.dataset.state).lines.map(([step, text]) => ({ step, text }));
    let isRestoring = input.value === 'original';
    let isManual = full.input.value !== '';
    let drawn = full.code.textContent;
    let typingTimer = 0;
    let pendingReplace = null;

    const blocks = () => [...list.children];
    const keptBlocks = () => blocks().filter((block) => !deleted.has(block.dataset.step));
    const keptLines = () => lines.filter((line) => !deleted.has(line.step));
    const codeBlocks = () => keptBlocks().filter((block) => !isNote(block.dataset.step));
    const linesOf = (step) => lines.filter((line) => line.step === step);

    /* ---------- The code ---------- */

    /** The box's new text, and a step's lines moved as one piece (full-code.js, shared with the test) */
    function writeCode(step, value) {
        lines = writeLines(lines, step, value);
    }

    function placeAfter(step, above) {
        lines = placeLines(lines, step, above);
    }

    /** An empty new step starts as deep as the code around it */
    function indentEmpty(block) {
        const own = linesOf(block.dataset.step);

        if (own.length !== 1 || own[0].text.trim() !== '') {
            return;
        }

        const all = keptLines();
        const index = all.indexOf(own[0]);
        const [above, below] = [indentOf(all[index - 1]), indentOf(all[index + 1])];
        own[0].text = below.length > above.length ? below : above;
        block.querySelector('[data-step-code]').value = own[0].text;
        block.querySelector('[data-step-code]').coloredCode?.refresh();
    }

    /* ---------- What the page shows ---------- */

    function fillPlaces(block) {
        const select = block.querySelector('[data-step-place]');

        if (!select) {
            return;
        }

        const all = keptLines();
        const first = all.findIndex((line) => line.step === block.dataset.step);
        const others = all.filter((line) => line.step !== block.dataset.step);

        select.replaceChildren(new Option(form.dataset.placeStart, ''), ...others
            .map((line, index) => [line, index])
            .filter(([line]) => line.text.trim() !== '' || all[first - 1] === line)
            .map(([line, index]) => new Option(form.dataset.placeAfter.replace(':code', () => line.text.trim()), String(index))));
        select.value = first > 0 ? String(others.indexOf(all[first - 1])) : '';
        select.placedLines = others;
    }

    function render() {
        const kept = keptBlocks();

        blocks().forEach((block) => {
            const isDeleted = deleted.has(block.dataset.step);

            block.querySelector('[data-block-body]').classList.toggle('hidden', isDeleted);
            showFlex(block.querySelector('[data-step-deleted]'), isDeleted);
            block.querySelectorAll('[name]').forEach((field) => { field.disabled = isDeleted || isRestoring; });
        });

        /* Numbered like the learner's screens; the lesson keeps at least one step with code */
        kept.forEach((block, index) => {
            block.querySelectorAll('[data-step-label]').forEach((label) => {
                label.textContent = form.dataset.stepLabel.replace(':number', index + 1);
            });
            block.querySelector('[data-move-step="-1"]').disabled = index === 0;
            block.querySelector('[data-move-step="1"]').disabled = index === kept.length - 1;
            block.querySelector('[data-delete-step]').disabled = !isNote(block.dataset.step) && codeBlocks().length === 1;
            fillPlaces(block);
        });

        addButton.disabled = kept.length >= MAX_STEPS;

        if (addButton.disabled) {
            closeMenu(false);
        }
        root.querySelector('[data-steps-body]').classList.toggle('hidden', isRestoring);
        showFlex(root.querySelector('[data-restore-note]'), isRestoring);
        showMode();
    }

    /**
     * The steps changed: send them, redraw the page, rebuild the full code (after a typing pause when typed).
     * changed: the step whose lines light up in the full code.
     */
    function save({ changed = null, typing = false } = {}) {
        input.value = isRestoring ? 'original' : JSON.stringify({
            steps: keptBlocks().map((block) => block.dataset.step),
            lines: keptLines().map((line) => [line.step, line.text]),
        });
        render();
        input.dispatchEvent(new Event('input', { bubbles: true }));

        clearTimeout(typingTimer);

        if (typing) {
            typingTimer = setTimeout(() => drawFull(changed), TYPING_DELAY);
        } else {
            drawFull(changed);
        }
    }

    /* ---------- The full code ---------- */

    const builtCode = () => (isRestoring
        ? assemble(JSON.parse(input.dataset.original).lines.map(([step, text]) => ({ step, text })))
        : assemble(keptLines()));

    /** Locked: the code from the steps, the changed step's lines lit up, and a polite "updated" */
    function drawFull(changed) {
        if (isManual && !isRestoring) {
            return;
        }

        const code = builtCode();

        if (code === drawn) {
            return;
        }

        drawn = code;
        full.code.innerHTML = highlight(code, language);
        light(changed);
        form.querySelector('[data-announce]').textContent = form.dataset.fullCodeUpdated;
    }

    function light(step) {
        full.marks.replaceChildren();

        if (!step || isRestoring) {
            return;
        }

        const style = getComputedStyle(full.code.parentElement);
        const top = parseFloat(style.paddingTop);
        const height = parseFloat(style.lineHeight);

        keptLines().forEach((line, index) => {
            if (line.step !== step) {
                return;
            }

            const mark = document.createElement('span');
            mark.className = 'absolute inset-x-0 block bg-[#935073]/40 transition-opacity duration-700 ease-out motion-reduce:transition-none';
            mark.style.top = `${top + index * height}px`;
            mark.style.height = `${height}px`;
            full.marks.append(mark);
        });

        requestAnimationFrame(() => setTimeout(() => {
            full.marks.querySelectorAll('span').forEach((mark) => { mark.style.opacity = '0'; });
        }, LIT_FOR));
    }

    /** The switch, the chip, the box and the warning follow the mode; "Restore original steps" shows the original code */
    function showMode() {
        const manual = isManual && !isRestoring;

        full.modes.forEach((button) => {
            button.setAttribute('aria-pressed', String((button.dataset.codeMode === 'unlocked') === manual));
            button.disabled = isRestoring;
        });
        full.chip.dataset.mode = manual ? 'manual' : 'auto';
        full.chip.textContent = full.chip.dataset[manual ? 'manual' : 'auto'];
        full.auto.classList.toggle('hidden', manual);
        full.manual.classList.toggle('hidden', !manual);
        showFlex(full.warning, manual);
        full.input.disabled = isRestoring;
        full.dot?.classList.toggle('hidden', !manual);

        if (!manual) {
            showFlex(full.confirm, false);
        }
    }

    function setManual(manual, code = '') {
        isManual = manual;
        full.input.value = manual ? code : '';

        if (manual) {
            full.editor.value = code;
            colorTextarea(full.editor, language).refresh();
        } else {
            drawn = null;
            drawFull(null);
        }

        showMode();
        full.input.dispatchEvent(new Event('input', { bubbles: true }));
    }

    function askReplace(action, returnTo) {
        pendingReplace = { action, returnTo };
        showFlex(full.confirm, true);
        full.confirm.querySelector('[data-confirm-replace]').focus();
    }

    full.section.addEventListener('click', (event) => {
        const button = event.target.closest('button');

        if (button?.matches('[data-code-mode="unlocked"]') && !isManual) {
            setManual(true, builtCode());
        } else if (button?.matches('[data-code-mode="locked"]') && isManual) {
            /* Nothing to lose when the manual code is still the steps' code */
            if (full.editor.value === builtCode()) {
                setManual(false);
            } else {
                askReplace('lock', button);
            }
        } else if (button?.matches('[data-resync]')) {
            askReplace('resync', button);
        } else if (button?.matches('[data-cancel-replace]')) {
            showFlex(full.confirm, false);
            pendingReplace?.returnTo.focus();
        } else if (button?.matches('[data-confirm-replace]')) {
            showFlex(full.confirm, false);

            if (pendingReplace?.action === 'lock') {
                setManual(false);
                full.modes[0].focus();
            } else {
                setManual(true, builtCode());
                full.editor.focus();
                form.querySelector('[data-announce]').textContent = form.dataset.fullCodeUpdated;
            }
        }
    });

    full.editor.addEventListener('input', () => {
        full.input.value = full.editor.value;
        full.input.dispatchEvent(new Event('input', { bubbles: true }));
    });

    /* ---------- The steps ---------- */

    /** A new step or note from its template, after the last block */
    function newBlock(kind, key) {
        const holder = document.createElement('template');

        holder.innerHTML = templates[kind].innerHTML.replaceAll('__LESSON__', lessonKey).replaceAll('__KEY__', key).trim();

        const block = holder.content.firstElementChild;
        const last = keptBlocks().at(-1);

        if (last) {
            last.after(block);
        } else {
            list.append(block);
        }

        return block;
    }

    /* Its code starts after the last line of the step above it (a note above has none: the one above that) */
    function addStep() {
        const above = keptBlocks().reverse().map((block) => linesOf(block.dataset.step).at(-1)).find(Boolean) ?? keptLines().at(-1);
        const step = 'added-' + Math.random().toString(36).slice(2, 10);
        const block = newBlock('step', step);

        block.querySelector('[data-step-file]').textContent = file;
        lines.push({ step, text: '' });
        placeAfter(step, above ?? null);
        indentEmpty(block);
        colorTextarea(block.querySelector('[data-step-code]'), language);
        save({ changed: step });
        block.querySelector('[data-step-code]').focus();
    }

    /* A note goes at the end; the arrows move it */
    function addNote() {
        const block = newBlock('note', 'added-note-' + Math.random().toString(36).slice(2, 10));

        save();
        block.querySelector(`[data-note-title="${form.dataset.lang || 'en'}"]`)?.focus();
    }

    /* ---------- The "Add" menu: Enter, Space or the arrows open it, the arrows move, Escape closes ---------- */

    const menu = root.querySelector('[data-add-menu]');
    const menuList = menu.querySelector('[data-add-list]');
    const menuItems = [...menuList.querySelectorAll('[role="menuitem"]')];

    function openMenu(focusIndex = 0) {
        menuList.classList.remove('hidden');
        addButton.setAttribute('aria-expanded', 'true');
        menuItems.at(focusIndex).focus();
    }

    function closeMenu(returnFocus = true) {
        if (menuList.classList.contains('hidden')) {
            return;
        }

        menuList.classList.add('hidden');
        addButton.setAttribute('aria-expanded', 'false');

        if (returnFocus) {
            addButton.focus();
        }
    }

    addButton.addEventListener('keydown', (event) => {
        if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
            event.preventDefault();
            openMenu(event.key === 'ArrowUp' ? -1 : 0);
        }
    });

    menuList.addEventListener('keydown', (event) => {
        const index = menuItems.indexOf(document.activeElement);
        const moves = { ArrowDown: index + 1, ArrowUp: index - 1, Home: 0, End: menuItems.length - 1 };

        if (event.key in moves) {
            event.preventDefault();
            menuItems.at(moves[event.key] % menuItems.length).focus();
        } else if (event.key === 'Escape') {
            event.preventDefault();
            closeMenu();
        } else if (event.key === 'Tab') {
            closeMenu(false);
        }
    });

    document.addEventListener('click', (event) => {
        if (!menu.contains(event.target)) {
            closeMenu(false);
        }
    });

    /* The neighbour moves, not the block itself: the pressed button keeps the focus */
    function moveStep(block, direction, button) {
        const kept = keptBlocks();
        const neighbour = kept[kept.indexOf(block) + direction];

        if (!neighbour) {
            return;
        }

        if (direction < 0) {
            block.after(neighbour);
        } else {
            block.before(neighbour);
        }

        save();

        if (button.disabled) {
            block.querySelector(`[data-move-step="${-direction}"]`).focus();
        }

        form.querySelector('[data-announce]').textContent = form.dataset.movedText
            .replace(':position', keptBlocks().indexOf(block) + 1)
            .replace(':total', kept.length);
    }

    root.addEventListener('input', (event) => {
        if (event.target.matches('[data-step-code]')) {
            const step = event.target.closest('[data-step]').dataset.step;

            writeCode(step, event.target.value);
            save({ changed: step, typing: true });
        }
    });

    root.addEventListener('change', (event) => {
        if (event.target.matches('[data-step-place]')) {
            const block = event.target.closest('[data-step]');

            placeAfter(block.dataset.step, event.target.value === '' ? null : event.target.placedLines[Number(event.target.value)]);
            indentEmpty(block);
            save({ changed: block.dataset.step });
        }
    });

    root.addEventListener('click', (event) => {
        const button = event.target.closest('button');
        const block = button?.closest('[data-step]');

        if (!button) {
            return;
        }

        if (button.matches('[data-add-toggle]')) {
            if (addButton.getAttribute('aria-expanded') === 'true') {
                closeMenu();
            } else {
                openMenu();
            }
        } else if (button.matches('[data-add-step], [data-add-note]')) {
            closeMenu(false);

            if (button.matches('[data-add-step]')) {
                addStep();
            } else {
                addNote();
            }
        } else if (button.matches('[data-move-step]')) {
            moveStep(block, Number(button.dataset.moveStep), button);
        } else if (button.matches('[data-delete-step]')) {
            deleted.add(block.dataset.step);
            save();
            block.querySelector('[data-undo-step]').focus();
        } else if (button.matches('[data-undo-step]')) {
            deleted.delete(block.dataset.step);
            save({ changed: block.dataset.step });
            block.querySelector('[data-delete-step]').focus();
        } else if (button.matches('[data-restore-steps]')) {
            isRestoring = true;
            save();
            root.querySelector('[data-undo-restore]').focus();
        } else if (button.matches('[data-undo-restore]')) {
            isRestoring = false;
            save();
            root.querySelector('[data-restore-steps]').focus();
        }
    });

    panel.addEventListener('lesson:language', (event) => {
        language = event.detail;
        file = { css: 'style.css', javascript: 'script.js' }[language] ?? 'index.html';
        panel.querySelectorAll('[data-step-file], [data-full-file]').forEach((label) => { label.textContent = file; });
        list.querySelectorAll('[data-step-code]').forEach((area) => area.coloredCode?.setLanguage(language));
        full.editor.coloredCode?.setLanguage(language);
        drawn = null;
        drawFull(null);
    });

    blocks().filter((block) => !isNote(block.dataset.step)).forEach((block) => colorTextarea(block.querySelector('[data-step-code]'), language));

    if (isManual) {
        colorTextarea(full.editor, language);
    }

    render();
}

// The result page HTML of CSS and JavaScript lessons (lessons.blade.php): coloured like every code box
document.querySelectorAll('[data-preview-editor]').forEach((area) => colorTextarea(area, 'html'));

/* The starter files of the Workspace tab */
document.querySelectorAll('[data-starter-editor]').forEach((area) => colorTextarea(area, area.dataset.starterEditor));
