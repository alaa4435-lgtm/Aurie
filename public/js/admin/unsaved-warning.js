/**
 * The browser's "leave this page?" question while a form holds unsaved changes (admin Settings), like the stage editor.
 * A field's data-saved is the stored value, so a refused save (the typed value comes back) still counts as unsaved.
 * Saving one form asks only when another form on the page is unsaved.
 */
(function () {
    let submitting = null;

    const valueOf = (field) => (field.type === 'checkbox' ? (field.checked ? '1' : '0') : field.value.trim());
    const isUnsaved = (form) => [...form.querySelectorAll('[data-saved]')].some((field) => valueOf(field) !== field.dataset.saved);

    document.addEventListener('submit', (event) => { submitting = event.target; });
    window.addEventListener('pageshow', () => { submitting = null; });
    window.addEventListener('beforeunload', (event) => {
        const saving = submitting;
        /* When the admin stays, the next attempt to leave asks again */
        submitting = null;

        if ([...document.forms].some((form) => form !== saving && isUnsaved(form))) {
            event.preventDefault();
            event.returnValue = '';
        }
    });
})();
