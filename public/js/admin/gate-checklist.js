// The checklist at the end of the guide (views/admin/content/partials/gate-texts): add, move, remove its lines and put
// the original ones back. The lines are sent in the order they stand; the hidden field without a name holds them as JSON,
// so the editor counts the whole list as one unsaved change.

const box = document.querySelector('[data-gate-checklist]');

if (box) {
    start(box);
}

function start(root) {
    const form = root.closest('[data-stage-editor]');
    const list = root.querySelector('[data-checklist-lines]');
    const state = root.querySelector('[data-checklist-state]');
    const addButton = root.querySelector('[data-add-line]');
    const maxLines = Number(root.dataset.maxLines);
    let nextIndex = 100; // a new line's own number; the server reads the lines in their order
    const lines = () => [...list.children];
    const areaOf = (line, language) => line.querySelector(`textarea[lang="${language}"]`);

    function newLine(texts = { en: '', ar: '' }) {
        const holder = document.createElement('template');
        holder.innerHTML = document.getElementById('gate-line-template').innerHTML.replaceAll('__LINE__', nextIndex++).trim();
        const line = holder.content.firstElementChild;
        areaOf(line, 'en').value = texts.en;
        areaOf(line, 'ar').value = texts.ar;

        return line;
    }

    function render() {
        state.value = JSON.stringify(lines().map((line) => ({ en: areaOf(line, 'en').value.trim(), ar: areaOf(line, 'ar').value.trim() })));

        lines().forEach((line, index, all) => {
            line.querySelector('[data-move-line="-1"]').disabled = index === 0;
            line.querySelector('[data-move-line="1"]').disabled = index === all.length - 1;
            line.querySelector('[data-remove-line]').disabled = all.length === 1;
        });
        addButton.disabled = lines().length >= maxLines;

        const isOriginal = state.value === JSON.stringify(JSON.parse(root.dataset.original));
        root.querySelector('[data-restore-checklist]').classList.toggle('hidden', isOriginal);
        root.querySelector('[data-checklist-badge]').classList.toggle('hidden', isOriginal);
    }

    /* stage-editor.js counts the changes and fits the boxes on every input event */
    function save() {
        render();
        list.querySelectorAll('textarea').forEach((area) => area.dispatchEvent(new Event('input', { bubbles: true })));
    }

    function move(line, direction, button) {
        const all = lines();
        const neighbour = all[all.indexOf(line) + direction];

        /* The neighbour moves, not the line itself: the pressed button keeps the focus */
        if (direction < 0) {
            line.after(neighbour);
        } else {
            line.before(neighbour);
        }

        save();

        if (button.disabled) {
            line.querySelector(`[data-move-line="${-direction}"]`).focus();
        }

        form.querySelector('[data-announce]').textContent = form.dataset.movedText
            .replace(':position', lines().indexOf(line) + 1)
            .replace(':total', lines().length);
    }

    root.addEventListener('click', (event) => {
        const button = event.target.closest('button');
        const line = button?.closest('[data-checklist-line]');

        if (button?.matches('[data-add-line]')) {
            const added = newLine();
            list.append(added);
            save();
            areaOf(added, form.dataset.lang).focus();
        } else if (button?.matches('[data-move-line]')) {
            move(line, Number(button.dataset.moveLine), button);
        } else if (button?.matches('[data-remove-line]')) {
            const next = line.nextElementSibling ?? line.previousElementSibling;
            line.remove();
            save();
            areaOf(next, form.dataset.lang).focus();
        } else if (button?.matches('[data-restore-checklist]')) {
            list.replaceChildren(...JSON.parse(root.dataset.original).map(newLine));
            save();
            areaOf(list.firstElementChild, form.dataset.lang).focus();
        }
    });

    /* Before the form's own listener counts the changes */
    root.addEventListener('input', render);

    /* PHP and JavaScript write the same JSON differently (\/ and /) */
    state.dataset.saved = JSON.stringify(JSON.parse(state.dataset.saved));
    render();
}
