/**
 * The admin overview charts (x-admin.area-chart): the bar's colour and a small tooltip on the day under the pointer
 * or with the keyboard focus. The tooltip goes away with the pointer, the focus, Escape or a scroll.
 */
(function () {
    const isRtl = document.documentElement.dir === 'rtl';

    document.querySelectorAll('[data-chart-plot]').forEach((plot) => {
        const days = [...plot.querySelectorAll('[data-day]')];
        const tooltip = plot.querySelector('[data-chart-tooltip]');

        if (days.length === 0) {
            return;
        }

        function hide() {
            days.forEach((day) => { day.dataset.active = 'false'; });
            tooltip.classList.add('hidden');
        }

        function show(day) {
            days.forEach((item) => { item.dataset.active = String(item === day); });
            tooltip.querySelector('[data-tooltip-value]').textContent = day.dataset.value;
            tooltip.querySelector('[data-tooltip-date]').textContent = day.dataset.date;
            tooltip.classList.remove('hidden');

            /* Centred above the bar, kept inside the chart's width */
            const x = day.offsetLeft + day.offsetWidth / 2;
            const left = Math.min(Math.max(x - tooltip.offsetWidth / 2, 0), plot.clientWidth - tooltip.offsetWidth);

            tooltip.style.transform = `translate(${left}px, ${day.querySelector('[data-bar]').offsetTop - tooltip.offsetHeight - 8}px)`;
        }

        function nearest(event) {
            const box = plot.getBoundingClientRect();
            const share = (isRtl ? box.right - event.clientX : event.clientX - box.left) / box.width;

            return days[Math.min(days.length - 1, Math.max(0, Math.floor(share * days.length)))];
        }

        plot.addEventListener('pointermove', (event) => show(nearest(event)));
        plot.addEventListener('pointerdown', (event) => show(nearest(event)));
        plot.addEventListener('pointercancel', hide);

        /* A finger "leaves" as soon as it lifts: after a tap the tooltip stays until the next touch elsewhere */
        plot.addEventListener('pointerleave', (event) => {
            if (event.pointerType !== 'touch') {
                hide();
            }
        });
        document.addEventListener('pointerdown', (event) => {
            if (!plot.contains(event.target)) {
                hide();
            }
        });
        window.addEventListener('scroll', hide, { passive: true });
        window.addEventListener('blur', hide);

        days.forEach((day, index) => {
            day.addEventListener('focus', () => {
                days.forEach((item) => { item.tabIndex = item === day ? 0 : -1; });
                show(day);
            });
            day.addEventListener('blur', hide);
            day.addEventListener('keydown', (event) => {
                const target = {
                    [isRtl ? 'ArrowLeft' : 'ArrowRight']: Math.min(index + 1, days.length - 1),
                    [isRtl ? 'ArrowRight' : 'ArrowLeft']: Math.max(index - 1, 0),
                    Home: 0,
                    End: days.length - 1,
                }[event.key];

                if (event.key === 'Escape') {
                    hide();
                } else if (target !== undefined) {
                    event.preventDefault();
                    days[target].focus();
                }
            });
        });
    });
})();
