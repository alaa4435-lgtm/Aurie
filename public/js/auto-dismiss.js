// Flash messages with data-auto-dismiss="3000" fade out after that many milliseconds (no Alpine on learner pages).
document.querySelectorAll('[data-auto-dismiss]').forEach((message) => {
    const delay = Number(message.dataset.autoDismiss) || 3000;
    const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    setTimeout(() => {
        message.style.transition = reduceMotion ? 'none' : 'opacity 500ms ease';
        message.style.opacity = '0';
        setTimeout(() => message.classList.add('hidden'), reduceMotion ? 0 : 500);
    }, delay);
});
