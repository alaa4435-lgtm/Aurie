/**
 * The admin stage editor (views/admin/content/edit): language switch, section tabs, resource list,
 * unsaved-changes counter. One normal form; nothing is sent before "Save all".
 */
(function () {
    const form = document.querySelector('[data-stage-editor]');

    if (!form) {
        return;
    }

    const LANGUAGE_KEY = 'admin.editor.language';
    const SECTION_KEY = 'admin.editor.section.' + form.dataset.stageEditor;
    const list = form.querySelector('[data-resource-list]');
    const unsavedLabel = form.querySelector('[data-unsaved]');
    const announcer = form.querySelector('[data-announce]');
    const unsavedForms = JSON.parse(form.dataset.unsavedForms);
    const pluralRules = new Intl.PluralRules(document.documentElement.lang);
    const isRtl = document.documentElement.dir === 'rtl';
    /* From the server: after a failed save the rows stand in the unsaved order */
    const savedOrder = JSON.parse(form.dataset.savedOrder).map(String);

    const rows = () => [...list.querySelectorAll('[data-resource-row]')];
    const isDeleted = (row) => row.hasAttribute('data-deleted');
    const keptRows = () => rows().filter((row) => !isDeleted(row));

    /* Storage may be blocked: the choice is then just not remembered */
    function remember(storage, key, value) {
        try { window[storage].setItem(key, value); } catch (error) { /* not remembered */ }
    }

    function recall(storage, key) {
        try { return window[storage].getItem(key); } catch (error) { return null; }
    }

    /* ---------- Text boxes as tall as their text ---------- */

    function fitTextareas() {
        const scroll = window.scrollY;

        form.querySelectorAll('[data-auto-height]').forEach((area) => {
            if (area.offsetParent === null) {
                return;
            }

            area.style.height = 'auto';
            area.style.height = area.scrollHeight + area.offsetHeight - area.clientHeight + 'px';
        });

        if (window.scrollY !== scroll) {
            window.scrollTo({ top: scroll, behavior: 'instant' });
        }
    }

    /* ---------- Language and section ---------- */

    const languageButtons = [...form.querySelectorAll('[data-set-lang]')];
    const sectionButtons = [...form.querySelectorAll('[data-set-section]')];

    function select(buttons, chosen, attribute) {
        buttons.forEach((button) => {
            button.setAttribute(attribute, String(button === chosen));
            button.tabIndex = button === chosen ? 0 : -1;
        });
    }

    function showLanguage(language) {
        const button = languageButtons.find((item) => item.dataset.setLang === language) ?? languageButtons[0];

        form.dataset.lang = button.dataset.setLang;
        select(languageButtons, button, 'aria-checked');
        rows().forEach(labelRow);
        fitTextareas();
    }

    function showSection(section) {
        const button = sectionButtons.find((item) => item.dataset.setSection === section) ?? sectionButtons[0];

        form.dataset.section = button.dataset.setSection;
        select(sectionButtons, button, 'aria-selected');
        fitTextareas();
    }

    /* ---------- Lessons tab: one lesson at a time ---------- */

    const LESSON_KEY = 'admin.editor.lesson.' + form.dataset.stageEditor;
    /* Asked each time: lesson-plan.js adds and moves lessons */
    const lessonButtons = () => [...form.querySelectorAll('[data-show-lesson]')];

    function showLesson(key) {
        const button = lessonButtons().find((item) => item.dataset.showLesson === key) ?? lessonButtons()[0];

        if (!button) {
            return;
        }

        lessonButtons().forEach((item) => item.setAttribute('aria-current', String(item === button)));
        form.querySelectorAll('[data-lesson-panel]').forEach((panel) => {
            showFlex(panel, panel.dataset.lessonPanel === button.dataset.showLesson);
        });
        fitTextareas();
    }

    function openLesson(key) {
        showLesson(key);
        remember('sessionStorage', LESSON_KEY, key);
    }

    form.addEventListener('click', (event) => {
        const button = event.target.closest('[data-show-lesson]');

        if (button) {
            openLesson(button.dataset.showLesson);
        }
    });

    /* From lesson-plan.js: a new lesson opens; a lesson was removed, restored, or lost or got its "Your turn" */
    form.addEventListener('lesson:open', (event) => openLesson(event.detail));
    form.addEventListener('lesson:changed', (event) => {
        markLesson(event.target);
        fitTextareas();
        refresh();
    });

    /* ---------- Workspace tab: one step, or the starter files, at a time ---------- */

    const WORKSPACE_KEY = 'admin.editor.workspace.' + form.dataset.stageEditor;
    const workspaceButtons = [...form.querySelectorAll('[data-show-workspace]')];

    function showWorkspace(key) {
        const button = workspaceButtons.find((item) => item.dataset.showWorkspace === key) ?? workspaceButtons[0];

        if (!button) {
            return;
        }

        workspaceButtons.forEach((item) => item.setAttribute('aria-current', String(item === button)));
        form.querySelectorAll('[data-workspace-panel]').forEach((panel) => {
            showFlex(panel, panel.dataset.workspacePanel === button.dataset.showWorkspace);
        });
        fitTextareas();
    }

    workspaceButtons.forEach((button) => button.addEventListener('click', () => {
        showWorkspace(button.dataset.showWorkspace);
        remember('sessionStorage', WORKSPACE_KEY, button.dataset.showWorkspace);
    }));

    /* "Restore original": the boxes are switched off (not sent), the section's name is sent instead */
    function restoreSection(box, isRestoring) {
        showFlex(box.querySelector('[data-restore-note]'), isRestoring);
        const body = box.querySelector('[data-restore-body]');
        showFlex(body, !isRestoring);

        /* The resources: their rows switch their own fields off when deleted, so the whole list is switched off around them */
        if (body.matches('fieldset')) {
            body.disabled = isRestoring;
        }

        box.querySelector('[data-restore-input]').disabled = !isRestoring;
        box.querySelectorAll('[data-restore-body] textarea, [data-restore-body] [data-added-input]').forEach((area) => { area.disabled = isRestoring; });
        fitTextareas();
        refresh();
        box.querySelector(isRestoring ? '[data-undo-section]' : '[data-restore-section]').focus();
    }

    form.addEventListener('click', (event) => {
        const button = event.target.closest('[data-restore-section], [data-undo-section]');

        if (button) {
            restoreSection(button.closest('[data-restore-box]'), button.matches('[data-restore-section]'));
        }
    });

    /* "Edited" and "Reset to default" follow the box: shown while its text is not the seeder's */
    function markEdited(area) {
        const block = area.closest('[data-text-block]');
        const edited = isEdited(area);

        /* A step the admin added has neither: there is no default to go back to */
        block.querySelector(`[data-edited-badge="${area.id}"]`)?.classList.toggle('hidden', !edited);
        block.querySelector(`[data-reset-text="${area.id}"]`)?.classList.toggle('hidden', !edited);

        /* The English text above the Arabic box is the one in the English box, saved or not */
        const reference = block.querySelector(`[data-reference-of="${area.id}"]`);

        if (reference) {
            reference.textContent = area.value;
        }

        if (area.dataset.titleOf) {
            form.querySelectorAll(`[data-lesson-title="${area.dataset.titleOf}"]`).forEach((title) => {
                title.textContent = area.value.trim() || area.dataset.default || form.dataset.untitled;
            });
        }

        const panel = area.closest('[data-lesson-panel]');

        if (panel) {
            markLesson(panel);
        }
    }

    function isEdited(area) {
        /* An empty stage name is the original one */
        const isOriginal = area.hasAttribute('data-empty-is-original') && area.value.trim() === '';

        return !isOriginal && clean(area.value) !== clean(area.dataset.default);
    }

    /* Empty, unless it may be: the hint of an added lesson is optional while it is empty in both languages */
    function isMissingText(area) {
        if (area.value.trim() !== '') {
            return false;
        }

        return !area.hasAttribute('data-optional-text')
            || [...area.closest('[data-text-block]').querySelectorAll('[data-optional-text]')].some((other) => other.value.trim() !== '');
    }

    /* The lesson's dot, per language (the same rule as ContentManagementController::lessonStates) */
    function markLesson(panel) {
        const areas = [...panel.querySelectorAll('[data-default]')].filter((area) => !area.matches(':disabled'));
        const steps = panel.querySelector('[data-steps-input]');
        const code = panel.querySelector('[data-code-input]');
        /* A lesson the admin added has no original: it is never "edited" */
        const hasEdits = !panel.hasAttribute('data-added-lesson') && (areas.some(isEdited) || (steps !== null && ![steps.dataset.original, 'original'].includes(steps.value))
            || (code !== null && !code.disabled && code.value !== ''));

        ['en', 'ar'].forEach((language) => {
            const isMissing = areas.some((area) => area.lang === language && isMissingText(area));
            const state = isMissing ? 'missing' : (hasEdits ? 'edited' : 'none');
            const dot = form.querySelector(`[data-lesson-dot="${panel.dataset.lessonPanel}-${language}"]`);

            dot.dataset.state = state;
            dot.firstElementChild.textContent = state === 'none' ? '' : form.querySelector(`[data-legend="${state}"]`).textContent;
        });
    }

    form.addEventListener('click', (event) => {
        const reset = event.target.closest('[data-reset-text]');

        if (!reset) {
            return;
        }

        const area = document.getElementById(reset.dataset.resetText);
        area.value = area.dataset.default;
        area.dispatchEvent(new Event('input', { bubbles: true }));
        area.focus();
    });

    function chooseLanguage(button) {
        showLanguage(button.dataset.setLang);
        remember('localStorage', LANGUAGE_KEY, button.dataset.setLang);
    }

    function chooseSection(button) {
        showSection(button.dataset.setSection);
        remember('sessionStorage', SECTION_KEY, button.dataset.setSection);
        button.scrollIntoView({ block: 'nearest', inline: 'nearest' });
    }

    /* Click, arrow keys (mirrored in Arabic), Home and End */
    function wireButtons(buttons, choose) {
        buttons.forEach((button, index) => {
            button.addEventListener('click', () => choose(button));
            button.addEventListener('keydown', (event) => {
                const target = {
                    [isRtl ? 'ArrowLeft' : 'ArrowRight']: (index + 1) % buttons.length,
                    [isRtl ? 'ArrowRight' : 'ArrowLeft']: (index - 1 + buttons.length) % buttons.length,
                    Home: 0,
                    End: buttons.length - 1,
                }[event.key];

                if (target === undefined) {
                    return;
                }

                event.preventDefault();
                choose(buttons[target]);
                buttons[target].focus();
            });
        });
    }

    /* ---------- The header gets a white background and a shadow once the page scrolls under it ---------- */

    const header = form.querySelector('[data-save-bar]');

    function markStuck() {
        header.dataset.stuck = String(window.scrollY > 0 && header.getBoundingClientRect().top <= parseFloat(getComputedStyle(header).top) + 1);
    }

    window.addEventListener('scroll', markStuck, { passive: true });
    markStuck();

    /* ---------- Unsaved changes and empty fields ---------- */

    const clean = (text) => (text ?? '').replace(/\r\n?/g, '\n');
    let isSubmitting = false;
    let unsavedCount = 0;

    /* Changed fields + added rows + deleted rows + 1 for a new order */
    function countUnsaved() {
        const isRestoringList = list.closest('fieldset').disabled;
        const added = isRestoringList ? 0 : keptRows().filter((row) => !row.dataset.resourceId).length;
        const deleted = isRestoringList ? 0 : rows().filter(isDeleted).length;
        const changed = [...form.querySelectorAll('[data-saved]')].filter((field) => {
            const row = field.closest('[data-resource-row]');

            /* A new lesson counts once, in the lesson plan */
            return !field.matches(':disabled') && !field.closest('[data-new-lesson]') && !(row && (isDeleted(row) || !row.dataset.resourceId)) && clean(field.value) !== clean(field.dataset.saved);
        }).length;
        const order = keptRows().map((row) => row.dataset.resourceId).filter(Boolean);
        const isMoved = !isRestoringList && savedOrder.filter((id) => order.includes(id)).join() !== order.join();

        return changed + added + deleted + (isMoved ? 1 : 0);
    }

    function refresh() {
        unsavedCount = countUnsaved();

        const text = unsavedCount === 0 ? '' : (unsavedForms[pluralRules.select(unsavedCount)] ?? unsavedForms.other).replace(':count', unsavedCount);

        if (unsavedLabel.textContent !== text) {
            unsavedLabel.textContent = text;
        }

        form.querySelectorAll('[data-preview-note]').forEach((note) => note.classList.toggle('hidden', unsavedCount === 0));

        ['en', 'ar'].forEach((language) => {
            const isEmpty = [...form.querySelectorAll(`textarea[lang="${language}"], [data-title-input="${language}"], [data-note-title="${language}"]`)]
                .some((field) => !field.matches(':disabled') && isMissingText(field));

            form.querySelector(`[data-empty-dot="${language}"]`).classList.toggle('hidden', !isEmpty);
        });

        const resources = list.closest('fieldset');
        form.querySelector('[data-resource-count]').textContent = resources.disabled ? resources.dataset.originalCount : keptRows().length;
        form.querySelector('[data-no-resources]').classList.toggle('hidden', rows().length > 0);
    }

    /* ---------- Resource rows ---------- */

    function titleOf(row, language) {
        return row.querySelector(`[data-title-input="${language}"]`).value.trim() || form.dataset.untitled;
    }

    /* The row's summary and button names follow its fields */
    function labelRow(row) {
        row.querySelectorAll('[data-row-title]').forEach((title) => {
            title.textContent = titleOf(row, title.dataset.rowTitle);
        });
        const url = row.querySelector('[data-row-url]');
        url.textContent = url.title = row.querySelector('[data-url-input]').value;
        row.querySelector('[data-row-type]').textContent = row.querySelector('[data-type-input]').selectedOptions[0].textContent;

        const title = titleOf(row, form.dataset.lang);
        row.querySelector('[data-drag-handle]').setAttribute('aria-label', form.dataset.moveLabel.replace(':title', () => title));
        row.querySelector('[data-ask-delete]').setAttribute('aria-label', form.dataset.deleteLabel.replace(':title', () => title));
    }

    /* hidden + flex are swapped together, so the two display classes never compete */
    function showFlex(element, isShown) {
        element.classList.toggle('hidden', !isShown);
        element.classList.toggle('flex', isShown);
    }

    function openRow(row, isOpen) {
        const fields = row.querySelector('[data-row-fields]');

        fields.classList.toggle('hidden', !isOpen);
        fields.classList.toggle('grid', isOpen);
        row.querySelector('[data-toggle-row]').setAttribute('aria-expanded', String(isOpen));
    }

    function askDelete(row, isAsking) {
        showFlex(row.querySelector('[data-delete-confirm]'), isAsking);
    }

    /* A deleted row stays in the list until the save; its fields are not sent, its id is */
    function markDeleted(row, deleted) {
        askDelete(row, false);
        openRow(row, false);
        row.toggleAttribute('data-deleted', deleted);
        row.querySelectorAll('[name^="resources["]').forEach((field) => { field.disabled = deleted; });
        showFlex(row.querySelector('[data-row-summary]'), !deleted);
        showFlex(row.querySelector('[data-deleted-note]'), deleted);
        row.querySelector('[name="deleted_resources[]"]')?.remove();

        if (deleted) {
            const input = document.createElement('input');
            input.type = 'hidden';
            input.name = 'deleted_resources[]';
            input.value = row.dataset.resourceId;
            row.append(input);
        }
    }

    function confirmDelete(row) {
        if (row.dataset.resourceId) {
            markDeleted(row, true);
            row.querySelector('[data-undo-delete]').focus();
        } else {
            row.remove();
            form.querySelector('[data-add-resource]').focus();
        }

        refresh();
    }

    function addRow() {
        let number = 1;

        while (list.querySelector(`[data-resource-row="new-${number}"]`)) {
            number++;
        }

        const template = document.createElement('template');
        template.innerHTML = document.getElementById('resource-row-template').innerHTML.replaceAll('__KEY__', 'new-' + number).trim();

        const row = template.content.firstElementChild;
        list.append(row);
        labelRow(row);
        openRow(row, true);
        refresh();
        row.querySelector(`[data-title-input="${form.dataset.lang}"]`).focus();
    }

    /* The neighbour moves, not the row itself: the row keeps the focus and the pointer */
    function swap(row, direction) {
        const neighbour = direction < 0 ? row.previousElementSibling : row.nextElementSibling;

        if (!neighbour) {
            return false;
        }

        if (direction < 0) {
            row.after(neighbour);
        } else {
            row.before(neighbour);
        }

        return true;
    }

    function moveRow(row, direction) {
        if (!swap(row, direction)) {
            return;
        }

        refresh();
        announcer.textContent = form.dataset.movedText
            .replace(':position', rows().indexOf(row) + 1)
            .replace(':total', rows().length);
    }

    function startDrag(event) {
        const handle = event.target.closest('[data-drag-handle]');

        if (!handle || event.button !== 0) {
            return;
        }

        const row = handle.closest('[data-resource-row]');
        handle.setPointerCapture(event.pointerId);
        row.classList.replace('bg-white', 'bg-[#F8F4E9]');

        /* Change places once the pointer is far enough into a neighbour that the row lands under it
           (a tall, open neighbour would otherwise jump back and forth) */
        const move = (pointer) => {
            const height = row.getBoundingClientRect().height;
            const previous = row.previousElementSibling?.getBoundingClientRect();
            const next = row.nextElementSibling?.getBoundingClientRect();

            if (previous && pointer.clientY < previous.top + Math.min(height, previous.height / 2)) {
                swap(row, -1);
            } else if (next && pointer.clientY > next.bottom - Math.min(height, next.height / 2)) {
                swap(row, 1);
            }
        };
        const stop = () => {
            handle.removeEventListener('pointermove', move);
            handle.removeEventListener('lostpointercapture', stop);
            row.classList.replace('bg-[#F8F4E9]', 'bg-white');
            refresh();
        };

        handle.addEventListener('pointermove', move);
        handle.addEventListener('lostpointercapture', stop);
    }

    list.addEventListener('pointerdown', startDrag);

    list.addEventListener('keydown', (event) => {
        const handle = event.target.closest('[data-drag-handle]');
        const direction = { ArrowUp: -1, ArrowDown: 1 }[event.key];

        if (handle && direction) {
            event.preventDefault();
            moveRow(handle.closest('[data-resource-row]'), direction);
        }
    });

    list.addEventListener('click', (event) => {
        const row = event.target.closest('[data-resource-row]');
        const button = event.target.closest('button');

        if (!row || !button) {
            return;
        }

        if (button.matches('[data-toggle-row]')) {
            openRow(row, button.getAttribute('aria-expanded') !== 'true');
        } else if (button.matches('[data-ask-delete]')) {
            askDelete(row, true);
            row.querySelector('[data-cancel-delete]').focus();
        } else if (button.matches('[data-cancel-delete]')) {
            askDelete(row, false);
            row.querySelector('[data-ask-delete]').focus();
        } else if (button.matches('[data-confirm-delete]')) {
            confirmDelete(row);
        } else if (button.matches('[data-undo-delete]')) {
            markDeleted(row, false);
            refresh();
            row.querySelector('[data-ask-delete]').focus();
        } else if (button.matches('[data-move]')) {
            moveRow(row, Number(button.dataset.move));
        }
    });

    form.querySelector('[data-add-resource]').addEventListener('click', addRow);

    form.addEventListener('input', (event) => {
        const row = event.target.closest('[data-resource-row]');

        if (row) {
            labelRow(row);
        }

        if (event.target.matches('[data-default]')) {
            markEdited(event.target);
        }

        /* The English text above an Arabic workspace box follows the English box */
        const workspaceReference = event.target.id && form.querySelector(`[data-workspace-reference="${event.target.id}"]`);

        if (workspaceReference) {
            workspaceReference.textContent = event.target.value;
        }

        /* A lesson's code or steps changed (lesson-steps.js) */
        if (event.target.matches('[data-steps-input], [data-code-input]')) {
            markLesson(event.target.closest('[data-lesson-panel]'));
        }

        fitTextareas();
        refresh();
    });

    /* ---------- Ctrl+S (Cmd+S on a Mac) presses "Save all" ---------- */

    document.addEventListener('keydown', (event) => {
        /* The key's place, not its letter: the same key types "س" on an Arabic keyboard */
        const isS = event.code === 'KeyS' || event.key?.toLowerCase() === 's';

        if (!isS || !(event.ctrlKey || event.metaKey) || event.shiftKey || event.altKey) {
            return;
        }

        event.preventDefault();

        if (!event.repeat && !isSubmitting) {
            form.requestSubmit(form.querySelector('[data-save-all]'));
        }
    });

    /* ---------- Leaving the page ---------- */

    /* Before a save: does it remove a name the workspace checks look for, or make a to-do required? Then ask first (a
       required to-do has to be confirmed; the server refuses it otherwise).
       Without an answer from the server (offline, an error in a field, a slow answer) the form is simply sent */
    const mismatch = document.querySelector('[data-mismatch-dialog]');
    const CHECK_TIMEOUT = 8000;
    let isChecked = false;
    let isChecking = false;

    async function review() {
        const stop = new AbortController();
        const timer = setTimeout(() => stop.abort(), CHECK_TIMEOUT);

        try {
            const response = await fetch(form.dataset.checkUrl, {
                method: 'POST',
                body: new FormData(form),
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                redirect: 'error',
                signal: stop.signal,
            });

            return response.ok ? await response.json() : { lost: [] };
        } catch (error) {
            return { lost: [] };
        } finally {
            clearTimeout(timer);
        }
    }

    const confirmBox = mismatch?.querySelector('[data-required-confirm]');
    const confirmed = form.querySelector('[data-confirmed-input]');

    function showQuestion({ lost, required }) {
        const copy = (id) => document.getElementById(id).content.firstElementChild.cloneNode(true);

        mismatch.querySelector('[data-mismatch-part]').classList.toggle('hidden', lost.length === 0);
        mismatch.querySelector('[data-required-part]').classList.toggle('hidden', !required);
        mismatch.setAttribute('aria-labelledby', required ? 'required-title' : 'mismatch-title');
        mismatch.toggleAttribute('aria-describedby', false);
        mismatch.querySelector('[data-mismatch-save]').disabled = Boolean(required);
        confirmBox.checked = false;
        confirmBox.value = required?.confirmation ?? '';

        if (required) {
            mismatch.querySelector('[data-required-learners]').textContent = required.learners;
            mismatch.querySelector('[data-required-list]').replaceChildren(...required.todos.map((todo) => {
                const item = copy('required-todo');
                const [text, untaught] = item.children;
                /* Escaped by the server (GuideText) */
                text.innerHTML = todo.html;
                untaught.innerHTML = todo.untaught ?? '';

                return item;
            }));
        }

        mismatch.querySelector('[data-mismatch-list]').replaceChildren(...lost.map(({ place, names }) => {
            const item = copy('mismatch-place');
            item.querySelector('dt').textContent = place;
            item.querySelector('dd').append(...names.map((name) => {
                const chip = copy('mismatch-name');
                chip.textContent = name;

                return chip;
            }));

            return item;
        }));
        mismatch.showModal();
    }

    confirmBox?.addEventListener('change', () => { mismatch.querySelector('[data-mismatch-save]').disabled = !confirmBox.checked; });

    function saveNow() {
        isChecked = true;
        form.requestSubmit(form.querySelector('[data-save-all]'));
    }

    mismatch?.querySelector('[data-mismatch-back]').addEventListener('click', () => mismatch.close());
    mismatch?.querySelector('[data-mismatch-save]').addEventListener('click', () => {
        confirmed.value = confirmBox.checked ? confirmBox.value : '';
        mismatch.close();
        saveNow();
    });

    form.addEventListener('submit', async (event) => {
        /* A stage without a workspace has no checks to match */
        if (isChecked || !mismatch || unsavedCount === 0) {
            isChecked = false;
            isSubmitting = true;

            return;
        }

        event.preventDefault();

        if (isChecking || mismatch.open) {
            return;
        }

        isChecking = true;
        const answer = await review();
        isChecking = false;

        if (answer.lost.length > 0 || answer.required) {
            showQuestion(answer);
        } else {
            saveNow();
        }
    });
    window.addEventListener('pageshow', () => { isSubmitting = false; });
    window.addEventListener('beforeunload', (event) => {
        if (unsavedCount > 0 && !isSubmitting) {
            event.preventDefault();
            event.returnValue = '';
        }
    });

    /* ---------- Start ---------- */

    wireButtons(languageButtons, chooseLanguage);
    wireButtons(sectionButtons, chooseSection);
    rows().filter(isDeleted).forEach((row) => markDeleted(row, true));
    showLanguage(recall('localStorage', LANGUAGE_KEY) ?? form.dataset.lang);
    showSection(recall('sessionStorage', SECTION_KEY) ?? 'objective');
    showLesson(recall('sessionStorage', LESSON_KEY));
    showWorkspace(recall('sessionStorage', WORKSPACE_KEY));
    refresh();

    /* After a failed save: go to the section and language of the first error */
    const firstError = form.querySelector('[aria-invalid="true"], [data-row-error]');

    if (firstError) {
        showSection(firstError.closest('[data-panel]').dataset.panel);

        if (firstError.closest('[data-lesson-panel]')) {
            showLesson(firstError.closest('[data-lesson-panel]').dataset.lessonPanel);
        }

        if (firstError.closest('[data-workspace-panel]')) {
            showWorkspace(firstError.closest('[data-workspace-panel]').dataset.workspacePanel);
        }

        if (firstError.lang) {
            showLanguage(firstError.lang);
        }

        if (firstError.matches('[aria-invalid]')) {
            firstError.focus();
        } else {
            firstError.scrollIntoView({ block: 'center' });
        }
    }

    window.addEventListener('resize', fitTextareas);
    document.fonts?.ready.then(fitTextareas);
})();
