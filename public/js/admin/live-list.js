/**
 * Admin lists with filters (users, activity log): a changed filter loads the page again in the background and
 * replaces only its [data-swap] parts, so the search box keeps its focus. Also "Load more" and the details of a log row.
 * Without this script the form, the links and "Load more" are normal page loads.
 */
(function () {
    const form = document.querySelector('[data-live-filters]');

    if (!form) {
        return;
    }

    const range = form.querySelector('[data-range]');
    const customRange = form.querySelector('[data-custom-range]');
    let request = null;
    let typing = null;

    function urlFromForm() {
        const url = new URL(form.action);

        new FormData(form).forEach((value, name) => {
            if (value.trim() !== '') {
                url.searchParams.set(name, value.trim());
            }
        });

        return url;
    }

    async function fetchPage(url, signal) {
        const response = await fetch(url, { signal, headers: { Accept: 'text/html' } });
        const page = new DOMParser().parseFromString(await response.text(), 'text/html');

        /* Logged out, a refused filter, or an error page */
        if (!response.ok || response.redirected || !page.querySelector('[data-swap="results"]')) {
            throw new Error('Not the list that was asked for');
        }

        return page;
    }

    async function apply() {
        const url = urlFromForm();

        clearTimeout(typing);
        request?.abort();
        request = new AbortController();

        try {
            const page = await fetchPage(url, request.signal);

            document.querySelectorAll('[data-swap]').forEach((part) => {
                const fresh = page.querySelector(`[data-swap="${part.dataset.swap}"]`);

                part.replaceChildren(...(fresh ? [...fresh.childNodes].map((node) => document.importNode(node, true)) : []));
            });
            history.replaceState(null, '', url);
        } catch (error) {
            if (error.name !== 'AbortError') {
                window.location.assign(url);
            }
        }
    }

    /* The two dates belong to "Custom" only; choosing it waits for a date */
    function toggleCustomRange() {
        const isCustom = range.value === 'custom';

        customRange.classList.toggle('hidden', !isCustom);
        customRange.classList.toggle('flex', isCustom);
        customRange.querySelectorAll('input').forEach((input) => { input.disabled = !isCustom; });

        if (isCustom) {
            customRange.querySelector('input').focus();
        }
    }

    /* "To" before "From": the browser says so at the field and the list stays as it is */
    function areDatesInOrder() {
        const { from, to } = form.elements;

        if (!from || from.disabled) {
            return true;
        }

        to.min = from.value;

        return to.reportValidity();
    }

    form.addEventListener('submit', (event) => {
        event.preventDefault();

        if (areDatesInOrder()) {
            apply();
        }
    });

    form.addEventListener('input', (event) => {
        if (event.target.type === 'search') {
            clearTimeout(typing);
            typing = setTimeout(() => form.requestSubmit(), 350);
        }
    });

    form.addEventListener('change', (event) => {
        if (event.target === range) {
            toggleCustomRange();

            if (range.value !== 'custom') {
                apply();
            }
        } else if (event.target.type === 'date' && areDatesInOrder()) {
            apply();
        }
    });

    /* ---------- "Load more": the next page's days go under the ones already there ---------- */

    async function loadMore(link) {
        if (link.getAttribute('aria-busy') === 'true') {
            return;
        }

        link.setAttribute('aria-busy', 'true');

        try {
            const page = await fetchPage(link.href);
            const days = document.querySelector('[data-log-days]');
            let firstNew = null;

            /* The filters changed the list while the next page was loading */
            if (!link.isConnected) {
                return;
            }

            page.querySelectorAll('[data-log-day]').forEach((day) => {
                /* New events push older ones to the next page: leave out the rows already shown */
                const added = [...day.querySelectorAll('[data-log-id]')]
                    .filter((row) => !days.querySelector(`[data-log-id="${row.dataset.logId}"]`));
                const sameDay = days.querySelector(`[data-log-day="${day.dataset.logDay}"]`);

                if (added.length === 0) {
                    return;
                }

                firstNew ??= added[0];
                day.querySelector('ul').replaceChildren(...added);

                if (sameDay) {
                    sameDay.querySelector('ul').append(...added);
                } else {
                    days.append(day);
                }
            });

            const next = page.querySelector('[data-load-more]');

            if (next) {
                link.href = next.href;
                link.removeAttribute('aria-busy');
            } else {
                link.remove();
                document.querySelector('[data-oldest]')?.remove();
                firstNew?.querySelector('a, [data-log-toggle]').focus({ preventScroll: true });
            }
        } catch (error) {
            window.location.assign(link.href);
        }
    }

    /* ---------- Details of one log row: the button (keyboard) or a click on the time ---------- */

    function toggleDetails(row) {
        const button = row.querySelector('[data-log-toggle]');
        const details = row.querySelector('[data-log-details]');
        const isOpen = button.getAttribute('aria-expanded') === 'true';

        button.setAttribute('aria-expanded', String(!isOpen));
        details.classList.toggle('hidden', isOpen);
        details.classList.toggle('flex', !isOpen);
    }

    document.addEventListener('click', (event) => {
        const more = event.target.closest('[data-load-more]');

        if (more && !event.ctrlKey && !event.metaKey && !event.shiftKey) {
            event.preventDefault();
            loadMore(more);
        } else if (event.target.closest('[data-log-toggle], [data-log-time]')) {
            toggleDetails(event.target.closest('[data-log-row]'));
        }
    });
})();
