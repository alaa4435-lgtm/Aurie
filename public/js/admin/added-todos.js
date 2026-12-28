// The admin's own to-dos in the "Workspace" tab (views/admin/content/partials/added-todos): add and remove them, guidance
// or required, and the fields of the chosen check. The hidden field of each file holds its list as JSON: it is what is
// sent, and the editor counts it as one unsaved change. "Restore original" asks first when it also deletes added to-dos.

import { colorTextarea } from '../editor/colored-textarea.js';
import { exampleHint } from './example-hint.js';

const form = document.querySelector('[data-stage-editor]');

if (form) {
    form.querySelectorAll('[data-added-todos]').forEach(start);
    askBeforeRestore();
}

function start(root) {
    const file = root.dataset.addedTodos;
    const list = root.querySelector('[data-added-list]');
    const state = root.querySelector('[data-added-input]');
    const addButton = root.querySelector('[data-add-todo]');
    const requiredRoom = Number(root.dataset.requiredRoom);
    const guidanceRoom = Number(root.dataset.guidanceRoom);
    const items = () => [...list.children];
    const fieldOf = (item, name) => item.querySelector(`[data-todo-field="${name}"]`);
    const isRequired = (item) => item.querySelector('[data-kind="required"]')?.checked ?? false;
    let nextIndex = 100; // a new to-do's own number, for the ids of its boxes only

    /* The same fields in the same order as App\Support\AddedTodos::clean */
    function read(item) {
        const text = (name) => fieldOf(item, name).value.trim();
        const todo = { id: item.dataset.todoId, en: text('en'), ar: text('ar'), required: isRequired(item) };

        if (!todo.required) {
            return todo;
        }

        todo.type = fieldOf(item, 'type').value;
        wantedFields(item).forEach((name) => { todo[name] = name === 'min' ? parseInt(text(name), 10) || 0 : text(name); });
        todo.example = text('example');

        return todo;
    }

    function wantedFields(item) {
        return fieldOf(item, 'type').selectedOptions[0].dataset.fields.split(' ').filter(Boolean);
    }

    function render() {
        const all = items();
        const required = all.filter(isRequired).length;
        const guidance = all.length - required;
        const isRequiredFull = required >= requiredRoom;
        const isGuidanceFull = guidance >= guidanceRoom;

        state.value = JSON.stringify(all.map(read));

        all.forEach((item, index) => {
            item.querySelectorAll('[data-todo-number]').forEach((number) => { number.textContent = Number(root.dataset.firstNumber) + index; });
            const kind = isRequired(item) ? 'required' : 'guidance';

            item.querySelectorAll('[data-kind-note]').forEach((note) => note.classList.toggle('hidden', note.dataset.kindNote !== kind));
            const toggle = item.querySelector('[data-kind="required"]');

            if (toggle) {
                toggle.disabled = toggle.checked ? isGuidanceFull : isRequiredFull;
                toggle.setAttribute('aria-describedby', item.querySelector(`[data-kind-note="${kind}"]`).id);
                toggle.closest('[data-required-switch]').title = toggle.disabled ? root.querySelector(toggle.checked ? '[data-guidance-full]' : '[data-required-full]').textContent.trim() : '';
            }

            const check = item.querySelector('[data-check-fields]');

            if (check) {
                const wanted = wantedFields(item);
                check.classList.toggle('hidden', kind !== 'required');
                check.querySelectorAll('[data-check-field]').forEach((box) => box.classList.toggle('hidden', !wanted.includes(box.dataset.checkField)));
                hint(item, wanted);
            }
        });

        root.querySelector('[data-required-full]')?.classList.toggle('hidden', !isRequiredFull);
        root.querySelector('[data-guidance-full]').classList.toggle('hidden', !isGuidanceFull);
        addButton.disabled = isGuidanceFull;
    }

    /* The empty example box: what to write, then a ready example of the chosen check */
    function hint(item, wanted) {
        const example = fieldOf(item, 'example');
        example.dataset.sentence ??= example.placeholder;
        const fields = Object.fromEntries(wanted.map((name) => [name, fieldOf(item, name).value]));
        // The marks (first strong isolate) keep the full stop of an Arabic sentence at its end in this left-to-right box
        example.placeholder = `\u2068${example.dataset.sentence}\u2069\n${exampleHint(fieldOf(item, 'type').value, fields)}`;
    }

    /* stage-editor.js counts the changes and fits the boxes on every input event */
    function save() {
        render();
        state.dispatchEvent(new Event('input', { bubbles: true }));
    }

    function add() {
        const holder = document.createElement('template');
        holder.innerHTML = document.getElementById(`added-todo-template-${file}`).innerHTML.replaceAll('__TODO__', nextIndex++).trim();
        const item = holder.content.firstElementChild;
        item.dataset.todoId = 'added-' + Math.random().toString(36).slice(2, 12);
        list.append(item);
        color(item);
        save();
        fieldOf(item, form.dataset.lang).focus({ preventScroll: true });
        showUnderHeader(item);
    }

    /* The whole new to-do, under the sticky header of the editor; it stays where it is when it already shows */
    function showUnderHeader(item) {
        const bar = form.querySelector('[data-save-bar]');
        const isReduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        item.style.scrollMarginTop = `${parseFloat(getComputedStyle(bar).top) + bar.offsetHeight + 16}px`;
        item.style.scrollMarginBottom = '16px';
        item.scrollIntoView({ block: 'nearest', behavior: isReduced ? 'auto' : 'smooth' });
    }

    function remove(item) {
        const next = item.nextElementSibling ?? item.previousElementSibling;
        item.remove();
        save();
        (next ? fieldOf(next, form.dataset.lang) : addButton).focus();
    }

    function color(item) {
        const example = fieldOf(item, 'example');

        if (example) {
            colorTextarea(example, file);
        }
    }

    root.addEventListener('click', (event) => {
        const button = event.target.closest('button');

        if (button?.matches('[data-add-todo]')) {
            add();
        } else if (button?.matches('[data-remove-todo]')) {
            remove(button.closest('[data-added-todo]'));
        }
    });

    /* Space works by itself; Enter in a checkbox would save the whole form */
    root.addEventListener('keydown', (event) => {
        if (event.key === 'Enter' && event.target.matches('[data-kind="required"]')) {
            event.preventDefault();

            if (!event.repeat) {
                event.target.click();
            }
        }
    });

    /* Before the form's own listener counts the changes */
    root.addEventListener('input', render);

    /* PHP and JavaScript write the same JSON differently (\/ and /) */
    state.dataset.saved = JSON.stringify(JSON.parse(state.dataset.saved));
    items().forEach(color);
    save();
}

function askBeforeRestore() {
    const dialog = document.querySelector('[data-restore-todos-dialog]');
    let button = null;
    let isConfirmed = false;

    /* On the way down, before stage-editor.js switches the section off */
    form.addEventListener('click', (event) => {
        const pressed = event.target.closest('[data-restore-section]');
        const added = pressed ? [...pressed.closest('[data-restore-box]').querySelectorAll('[data-added-todo]')] : [];

        if (isConfirmed || added.length === 0) {
            return;
        }

        event.stopPropagation();
        button = pressed;
        dialog.querySelector('[data-restore-todos-list]').replaceChildren(...added.map((item) => {
            const row = document.createElement('li');
            const text = document.createElement('bdi');
            text.textContent = item.querySelector(`[data-todo-field="${form.dataset.lang}"]`).value.trim() || form.dataset.untitled;
            row.append(text);

            return row;
        }));
        dialog.showModal();
    }, true);

    dialog?.querySelector('[data-restore-todos-cancel]').addEventListener('click', () => dialog.close());
    dialog?.querySelector('[data-restore-todos-confirm]').addEventListener('click', () => {
        dialog.close();
        isConfirmed = true;
        button.click();
        isConfirmed = false;
    });
}
