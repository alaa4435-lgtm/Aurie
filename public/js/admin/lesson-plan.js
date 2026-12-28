// The lessons of the stage editor (views/admin/content/partials/lessons): add, move, remove and restore lessons, take
// "Your turn" out or put it back. Nothing is sent before "Save all": one hidden field (lesson_plan) holds the order, the
// hidden lessons, those without "Your turn" and the added ones as JSON (App\Support\GuideLessonPlan).
// A removed lesson keeps its place and its texts, switched off, until the save; stage-editor.js shows the chosen lesson.

const root = document.querySelector('[data-lesson-plan]');

if (root) {
    start(root.closest('[data-stage-editor]'));
}

function start(form) {
    const input = root.querySelector('[data-plan-input]');
    const list = root.querySelector('[data-lesson-list]');
    const hiddenList = root.querySelector('[data-hidden-list]');
    const panels = root.querySelector('[data-lesson-panels]');
    const addButton = root.querySelector('[data-add-lesson]');
    const restoreButton = root.querySelector('[data-restore-plan]');
    const dialog = document.querySelector('[data-restore-plan-dialog]');
    const count = form.querySelector('[data-lesson-count]');
    const originalOrder = JSON.parse(root.dataset.originalOrder).order;
    const maxLessons = Number(root.dataset.maxLessons);

    const items = () => [...root.querySelectorAll('[data-lesson-item]')];
    const isRemoved = (item) => item.hasAttribute('data-removed');
    const isAdded = (item) => item.hasAttribute('data-added');
    const isOptional = (item) => item.hasAttribute('data-optional');
    const keyOf = (item) => item.dataset.lessonItem;
    const shown = () => [...list.children].filter((item) => !isRemoved(item));
    const panelOf = (item) => panels.querySelector(`[data-lesson-panel="${keyOf(item)}"]`);
    const itemOf = (element) => {
        const panel = element.closest('[data-lesson-panel]');

        return panel ? items().find((item) => keyOf(item) === panel.dataset.lessonPanel) : element.closest('[data-lesson-item]');
    };

    /** hidden + flex are swapped together, so the two display classes never compete */
    function showFlex(element, isShown) {
        element.classList.toggle('hidden', !isShown);
        element.classList.toggle('flex', isShown);
    }

    function setDisabled(fields, isDisabled) {
        fields.disabled = isDisabled;
        showFlex(fields, !isDisabled);
    }

    const triesOf = (item) => panelOf(item).querySelector('[data-try-fields]');

    /* ---------- The plan ---------- */

    function plan() {
        const all = items();
        const added = all.filter((item) => isAdded(item) && !isRemoved(item));

        return {
            order: shown().map(keyOf),
            hidden: inOriginalOrder(all.filter((item) => !isAdded(item) && isRemoved(item))).map(keyOf),
            no_try: [...inOriginalOrder(all.filter((item) => !isAdded(item))), ...inSavedOrder(added)].filter((item) => triesOf(item)?.disabled).map(keyOf),
            added: inSavedOrder(added).map((item) => ({ key: keyOf(item), language: panelOf(item).querySelector('[data-lesson-language]').value })),
        };
    }

    /* The same order as the server's, so a plan put back as it was counts as unchanged */
    const inOriginalOrder = (chosen) => chosen.sort((a, b) => Number(a.dataset.originalIndex) - Number(b.dataset.originalIndex));
    const savedAdded = JSON.parse(input.dataset.saved).added.map((lesson) => lesson.key);

    function inSavedOrder(chosen) {
        const place = (item) => (savedAdded.includes(keyOf(item)) ? savedAdded.indexOf(keyOf(item)) : Infinity);

        return chosen.sort((a, b) => (place(a) === place(b) ? 0 : place(a) - place(b)));
    }

    function save() {
        render();
        input.value = JSON.stringify(plan());
        input.dispatchEvent(new Event('input', { bubbles: true }));
    }

    function render() {
        const lessons = shown();

        items().forEach((item) => {
            const place = lessons.indexOf(item);
            const name = place < 0 ? '' : root.dataset.lessonLabel.replace(':number', place + 1);

            item.querySelector('[data-lesson-number-label]').textContent = place < 0 ? '' : String(place + 1);
            item.querySelector('[data-lesson-name]').textContent = name === '' ? '' : `${name}: `;
            panelOf(item).querySelector('[data-lesson-place]').textContent = name;
            item.querySelector('[data-move-lesson="-1"]').disabled = !neighbourOf(item, -1);
            item.querySelector('[data-move-lesson="1"]').disabled = !neighbourOf(item, 1);
            item.querySelector('[data-remove-lesson]').disabled = lessons.length === 1;
        });

        count.textContent = String(lessons.length);
        addButton.disabled = lessons.length >= maxLessons;
        root.querySelector('[data-hidden-section]').classList.toggle('hidden', hiddenList.children.length === 0);
        restoreButton.classList.toggle('hidden', !isArranged());
    }

    /* Anything "Restore original" would change */
    function isArranged() {
        const now = plan();

        return now.added.length > 0 || now.hidden.length > 0 || now.no_try.length > 0 || now.order.join() !== originalOrder.join();
    }

    /* ---------- Moving, removing, restoring ---------- */

    /* Optional lessons stay last: a lesson changes places only with its own kind */
    function neighbourOf(item, direction) {
        const lessons = shown();
        const neighbour = lessons[lessons.indexOf(item) + direction];

        return !isRemoved(item) && neighbour && isOptional(neighbour) === isOptional(item) ? neighbour : null;
    }

    /* The neighbour moves, not the lesson itself: the pressed button keeps the focus */
    function move(item, direction, button) {
        const neighbour = neighbourOf(item, direction);

        if (!neighbour) {
            return;
        }

        if (direction < 0) {
            item.after(neighbour);
        } else {
            item.before(neighbour);
        }

        save();

        if (button.disabled) {
            item.querySelector(`[data-move-lesson="${-direction}"]`).focus();
        }

        form.querySelector('[data-announce]').textContent = form.dataset.movedText
            .replace(':position', shown().indexOf(item) + 1)
            .replace(':total', shown().length);
    }

    function setRemoved(item, removed) {
        const panel = panelOf(item);

        item.toggleAttribute('data-removed', removed);
        setDisabled(panel.querySelector('[data-lesson-fields]'), removed);
        showFlex(panel.querySelector('[data-lesson-removed]'), removed);

        if (!removed && item.hasAttribute('data-saved-hidden')) {
            /* Back from the hidden ones: from now on it is removed like any other lesson */
            item.removeAttribute('data-saved-hidden');
            panel.querySelector('[data-removed-note]').textContent = root.dataset.hiddenNote;
            panel.querySelector('[data-restore-lesson]').textContent = root.dataset.undoLabel;
            putBack(item);
        }
    }

    /* After the nearest original lesson before it, else first */
    function putBack(item) {
        const before = inOriginalOrder([...list.children].filter((other) => !isAdded(other) && other !== item
            && Number(other.dataset.originalIndex) < Number(item.dataset.originalIndex) && isOptional(other) === isOptional(item))).at(-1);
        const optional = [...list.children].find(isOptional);

        if (before) {
            before.after(item);
        } else if (isOptional(item) && optional) {
            optional.before(item);
        } else if (isOptional(item)) {
            list.append(item);
        } else {
            list.prepend(item);
        }
    }

    function setTry(item, hasTry) {
        const section = panelOf(item).querySelector('[data-try-section]');

        if (!section) {
            return;
        }

        setDisabled(section.querySelector('[data-try-fields]'), !hasTry);
        section.querySelector('[data-add-try]').classList.toggle('!hidden', hasTry);
        section.querySelector('[data-remove-try]').classList.toggle('!hidden', !hasTry);
    }

    /* Also redraws the lesson's dot (stage-editor.js) and fits the boxes that are shown again */
    const refresh = (item) => panelOf(item).dispatchEvent(new CustomEvent('lesson:changed', { bubbles: true }));

    /* ---------- A new lesson ---------- */

    function copy(template, key) {
        const holder = document.createElement('template');
        holder.innerHTML = document.getElementById(template).innerHTML.replaceAll('__LESSON__', key).trim();

        return holder.content.firstElementChild;
    }

    /* After the last lesson that is not optional */
    function add() {
        const key = 'added-lesson-' + Math.random().toString(36).slice(2, 10);
        const item = copy('lesson-tab-template', key);
        const panel = copy('lesson-panel-template', key);
        const last = [...list.children].filter((other) => !isOptional(other)).at(-1);
        item.querySelector('[data-show-lesson]').dataset.showLesson = key;

        if (last) {
            last.after(item);
        } else {
            list.prepend(item);
        }

        panels.append(panel);
        panel.dispatchEvent(new CustomEvent('lesson:added', { bubbles: true }));
        form.dispatchEvent(new CustomEvent('lesson:open', { detail: key }));
        save();
        item.scrollIntoView({ block: 'nearest', inline: 'nearest' });
        panel.querySelector(`textarea[lang="${form.dataset.lang}"]`)?.focus();
    }

    /* ---------- "Restore original" ---------- */

    function restore() {
        /* A lesson that was never saved leaves at once; a saved one is deleted on save and can be undone until then */
        items().filter(isAdded).forEach((item) => {
            if (savedAdded.includes(keyOf(item))) {
                setRemoved(item, true);
            } else {
                forget(item);
            }
        });
        items().filter((item) => !isAdded(item)).forEach((item) => {
            if (isRemoved(item)) {
                setRemoved(item, false);
            }

            setTry(item, true);
        });
        originalOrder.forEach((key) => list.append(items().find((item) => keyOf(item) === key)));
        save();
        items().forEach(refresh);

        if (!root.querySelector('[data-show-lesson][aria-current="true"]')) {
            form.dispatchEvent(new CustomEvent('lesson:open', { detail: keyOf(list.children[0]) }));
        }
    }

    function forget(item) {
        panelOf(item).remove();
        item.remove();
    }

    function askRestore() {
        const added = items().filter((item) => isAdded(item) && !isRemoved(item));

        if (added.length === 0) {
            restore();
            addButton.focus();

            return;
        }

        dialog.querySelector('[data-restore-plan-list]').replaceChildren(...added.map((item) => {
            const row = document.getElementById('restore-plan-item').content.firstElementChild.cloneNode(true);
            row.querySelector('bdi').textContent = item.querySelector(`[data-lesson-title="${keyOf(item)}-${form.dataset.lang}"]`).textContent;

            return row;
        }));
        dialog.showModal();
    }

    dialog.querySelector('[data-restore-plan-cancel]').addEventListener('click', () => dialog.close());
    dialog.querySelector('[data-restore-plan-confirm]').addEventListener('click', () => {
        dialog.close();
        restore();
        addButton.focus();
    });

    /* ---------- Clicks and the code language ---------- */

    root.addEventListener('click', (event) => {
        const button = event.target.closest('button');

        if (!button) {
            return;
        }

        if (button.matches('[data-add-lesson]')) {
            add();
        } else if (button.matches('[data-restore-plan]')) {
            askRestore();
        } else if (button.matches('[data-move-lesson]')) {
            move(itemOf(button), Number(button.dataset.moveLesson), button);
        } else if (button.matches('[data-remove-lesson], [data-restore-lesson]')) {
            const item = itemOf(button);
            const isRemoving = button.matches('[data-remove-lesson]');

            setRemoved(item, isRemoving);
            save();
            refresh(item);
            (isRemoving ? panelOf(item).querySelector('[data-restore-lesson]') : item.querySelector('[data-show-lesson]')).focus();
        } else if (button.matches('[data-add-try], [data-remove-try]')) {
            const item = itemOf(button);
            const isAdding = button.matches('[data-add-try]');

            setTry(item, isAdding);
            save();
            refresh(item);

            if (isAdding) {
                triesOf(item).querySelector(`textarea[lang="${form.dataset.lang}"]`)?.focus();
            } else {
                panelOf(item).querySelector('[data-add-try]').focus();
            }
        }
    });

    root.addEventListener('change', (event) => {
        if (event.target.matches('[data-lesson-language]')) {
            const panel = event.target.closest('[data-lesson-panel]');

            /* An HTML lesson is its own page */
            panel.querySelector('[data-preview-section]').classList.toggle('hidden', event.target.value === 'html');
            panel.dispatchEvent(new CustomEvent('lesson:language', { bubbles: true, detail: event.target.value }));
            save();
        }
    });

    render();
}
