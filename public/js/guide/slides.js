// Stage guide lesson player. One lesson per slide, and each lesson split into parts
// (the idea, see it work, step by step, your turn), then the "Ready to build" slide.
// Every slide and part is already in the page; this file only shows one part at a time.
// Without JavaScript everything stays one under the other, like a long page.
//
// - ← Previous | Next → walk part by part; the part tabs and the lessons list jump
// - arrow keys (ArrowRight = next in LTR, ArrowLeft = next in RTL) and swipe
// - the URL hash (#lesson-3, #lesson-3-2, #workspace) and localStorage remember the place
// - iframes load the first time their part is shown (data-srcdoc → srcdoc)
// - inactive slides are hidden + inert; focus moves to the lesson title or the part tab

const player = document.querySelector('[data-guide-player]');

if (player) {
    start(player);
}

function start(player) {
    const slides = [...player.querySelectorAll('[data-slide]')];
    const lessonCount = slides.length - 1;
    const isRtl = document.documentElement.dir === 'rtl';
    const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
    const storageKey = `${player.dataset.storageKey}.parts`;

    // Every step = one part of one slide (the final slide is a single step)
    const steps = slides.flatMap((slide, slideIndex) => {
        const parts = [...slide.querySelectorAll('[data-part]')];

        return parts.length
            ? parts.map((part, partIndex) => ({ slide, slideIndex, part, partIndex, partCount: parts.length }))
            : [{ slide, slideIndex, part: null, partIndex: 0, partCount: 1 }];
    });
    const total = steps.length;

    const status = player.querySelector('[data-slide-status]');
    const upNext = player.querySelector('[data-up-next]');
    const ticks = [...player.querySelectorAll('[data-tick]')];
    const select = player.querySelector('[data-lesson-select]');
    const prevButton = player.querySelector('[data-prev]');
    const nextButton = player.querySelector('[data-next]');
    const railLinks = [...document.querySelectorAll('[data-goto]')];
    const railCount = document.querySelector('[data-rail-count]');
    const railProgress = document.querySelector('[data-rail-progress]');

    const saved = readStorage();
    const visited = new Set(saved.visited.filter((index) => Number.isInteger(index) && index >= 0 && index < total));
    let current = -1;

    function readStorage() {
        try {
            const value = JSON.parse(localStorage.getItem(storageKey) || '{}');

            return {
                step: Number.isInteger(value.step) ? value.step : null,
                visited: Array.isArray(value.visited) ? value.visited : [],
            };
        } catch (error) {
            return { step: null, visited: [] };
        }
    }

    function writeStorage() {
        try {
            localStorage.setItem(storageKey, JSON.stringify({ step: current, visited: [...visited] }));
        } catch (error) {
            // Private mode or storage full: the hash still keeps the place
        }
    }

    const firstStepOf = (slideIndex) => steps.findIndex((step) => step.slideIndex === slideIndex);
    const stepsOf = (slideIndex) => steps.filter((step) => step.slideIndex === slideIndex);
    const lessonSeen = (slideIndex) => stepsOf(slideIndex).every((step) => visited.has(steps.indexOf(step)));
    const titleOf = (step) => step.part?.dataset.partTitle ?? step.slide.dataset.title;

    function practiceStepOf(slideIndex) {
        const practice = steps.findIndex((step) => step.slideIndex === slideIndex && step.part?.dataset.part === 'practice');

        return practice >= 0 ? practice : firstStepOf(slideIndex);
    }

    function hashFor(index) {
        const step = steps[index];

        if (step.slideIndex >= lessonCount) {
            return '#workspace';
        }

        return step.partIndex === 0 ? `#lesson-${step.slideIndex + 1}` : `#lesson-${step.slideIndex + 1}-${step.partIndex + 1}`;
    }

    /** #lesson-3, #lesson-3-2, #workspace or the id of anything inside a slide. */
    function indexFromHash(hash, { toChallenge = false } = {}) {
        const id = decodeURIComponent((hash || '').replace(/^#/, ''));
        const lessonMatch = /^lesson-(\d+)(?:-(\d+))?$/.exec(id);

        if (lessonMatch) {
            const slideIndex = Number(lessonMatch[1]) - 1;

            if (slideIndex < 0 || slideIndex >= lessonCount) {
                return null;
            }

            if (lessonMatch[2]) {
                const part = Number(lessonMatch[2]) - 1;

                return Math.min(firstStepOf(slideIndex) + Math.max(0, part), firstStepOf(slideIndex) + stepsOf(slideIndex).length - 1);
            }

            return toChallenge ? practiceStepOf(slideIndex) : firstStepOf(slideIndex);
        }

        const target = id ? document.getElementById(id) : null;
        const slide = target?.closest('[data-slide]');

        if (!slide) {
            return null;
        }

        const part = target.closest('[data-part]');
        const index = steps.findIndex((step) => step.slide === slide && (part ? step.part === part : true));

        return index >= 0 ? index : null;
    }

    function loadFrames(element) {
        element.querySelectorAll('iframe[data-srcdoc]').forEach((frame) => {
            frame.srcdoc = frame.dataset.srcdoc;
            frame.removeAttribute('data-srcdoc');
        });
    }

    function show(index, { focus = true, scroll = true } = {}) {
        index = Math.max(0, Math.min(total - 1, index));

        if (index === current) {
            return;
        }

        const previous = steps[current];
        const step = steps[index];

        slides.forEach((slide) => {
            const active = slide === step.slide;
            slide.hidden = !active;
            slide.inert = !active;
            slide.toggleAttribute('data-active', active);
        });

        step.slide.querySelectorAll('[data-part]').forEach((part) => {
            part.hidden = part !== step.part;
            part.toggleAttribute('data-active', part === step.part);
        });

        current = index;
        visited.add(index);
        loadFrames(step.part ?? step.slide);
        writeStorage();
        history.replaceState(null, '', hashFor(index));
        render();

        if (scroll && player.getBoundingClientRect().top < 0) {
            player.scrollIntoView({ block: 'start', behavior: reduceMotion.matches ? 'auto' : 'smooth' });
        }

        if (focus) {
            // A new lesson: its title. The next part of the same lesson: that part's tab.
            const sameLesson = previous && previous.slide === step.slide;
            const target = sameLesson && step.part
                ? step.slide.querySelector(`[data-part-tab="${step.part.dataset.part}"]`)
                : step.slide.querySelector('[data-slide-heading]');
            target?.focus({ preventScroll: true });
        }
    }

    function render() {
        const step = steps[current];
        const next = steps[current + 1];

        status.textContent = step.part ? `${step.slide.dataset.title}, ${titleOf(step)}` : step.slide.dataset.title;
        upNext.textContent = next ? player.dataset.upNext.replace('__TITLE__', next.slide === step.slide ? titleOf(next) : next.slide.dataset.title) : '';

        // One bar per lesson, filled part by part
        ticks.forEach((tick, slideIndex) => {
            const fill = tick.querySelector('[data-tick-fill]');
            const share = slideIndex < step.slideIndex ? 1 : (slideIndex === step.slideIndex ? (step.partIndex + 1) / step.partCount : 0);
            fill.style.width = `${share * 100}%`;
        });

        // Part tabs of the shown lesson
        step.slide.querySelectorAll('[data-part-tab]').forEach((tab) => {
            const name = tab.dataset.partTab;
            const active = step.part?.dataset.part === name;
            tab.setAttribute('aria-current', active ? 'step' : 'false');
            tab.toggleAttribute('data-seen', steps.some((s, i) => s.slide === step.slide && s.part?.dataset.part === name && visited.has(i)));
        });

        // Lessons list: current lesson, seen lessons, how many lessons were seen
        railLinks.forEach((link) => {
            const slideIndex = Number(link.dataset.goto);
            const seen = lessonSeen(slideIndex);
            link.setAttribute('aria-current', String(slideIndex === step.slideIndex));
            link.toggleAttribute('data-visited', seen);
            const label = link.querySelector('[data-visited-label]');

            if (label) {
                label.hidden = !seen;
            }
        });

        const seenLessons = slides.slice(0, lessonCount).filter((slide, slideIndex) => lessonSeen(slideIndex)).length;

        if (railCount) {
            railCount.textContent = String(seenLessons);
        }

        if (railProgress) {
            railProgress.style.width = `${(seenLessons / Math.max(1, lessonCount)) * 100}%`;
        }

        if (select) {
            select.value = String(step.slideIndex);
        }

        prevButton.disabled = current === 0;
        nextButton.disabled = current === total - 1;
    }

    // ───────────── Controls ─────────────

    prevButton.addEventListener('click', () => show(current - 1));
    nextButton.addEventListener('click', () => show(current + 1));
    select?.addEventListener('change', () => show(firstStepOf(Number(select.value))));

    railLinks.forEach((link) => link.addEventListener('click', (event) => {
        event.preventDefault();
        show(firstStepOf(Number(link.dataset.goto)));
    }));

    player.querySelectorAll('[data-part-tab]').forEach((tab) => tab.addEventListener('click', () => {
        const slide = tab.closest('[data-slide]');
        const index = steps.findIndex((step) => step.slide === slide && step.part?.dataset.part === tab.dataset.partTab);

        if (index >= 0) {
            show(index);
        }
    }));

    // Any other in-page link to a lesson or to the gate (e.g. the challenge counter in the hero)
    document.addEventListener('click', (event) => {
        const link = event.target.closest('a[href^="#"]');

        if (!link || link.hasAttribute('data-goto')) {
            return;
        }

        const index = indexFromHash(link.getAttribute('href'));

        if (index !== null) {
            event.preventDefault();
            show(index);
        }
    });

    document.addEventListener('keydown', (event) => {
        const typing = event.target.closest?.('input, textarea, select, [contenteditable="true"]');

        if (event.defaultPrevented || typing || event.altKey || event.ctrlKey || event.metaKey || event.shiftKey) {
            return;
        }

        const nextKey = isRtl ? 'ArrowLeft' : 'ArrowRight';
        const prevKey = isRtl ? 'ArrowRight' : 'ArrowLeft';

        if (event.key === nextKey) {
            event.preventDefault();
            show(current + 1);
        } else if (event.key === prevKey) {
            event.preventDefault();
            show(current - 1);
        }
    });

    // Swipe towards the reading direction = next
    let touch = null;
    const viewport = player.querySelector('[data-slides]');

    viewport.addEventListener('touchstart', (event) => {
        const inCode = event.target.closest('textarea, pre, input, select');
        touch = inCode || event.touches.length !== 1 ? null : { x: event.touches[0].clientX, y: event.touches[0].clientY };
    }, { passive: true });

    viewport.addEventListener('touchend', (event) => {
        if (!touch) {
            return;
        }

        const dx = event.changedTouches[0].clientX - touch.x;
        const dy = event.changedTouches[0].clientY - touch.y;
        touch = null;

        if (Math.abs(dx) < 60 || Math.abs(dx) < Math.abs(dy) * 1.5) {
            return;
        }

        show(current + ((isRtl ? dx > 0 : dx < 0) ? 1 : -1));
    }, { passive: true });

    window.addEventListener('hashchange', () => {
        const index = indexFromHash(location.hash);

        if (index !== null) {
            show(index);
        }
    });

    // The workspace gate sends the learner to the first untried challenge
    document.addEventListener('guide:show-lesson', (event) => show(practiceStepOf(Number(event.detail) - 1), { focus: false }));

    // ───────────── Start ─────────────

    // After "Try the challenge in lesson N first", #lesson-N opens that lesson's challenge
    const fromHash = indexFromHash(location.hash, { toChallenge: Boolean(document.querySelector('[data-guide-error]')) });
    const initial = fromHash ?? (saved.step !== null && saved.step < total ? saved.step : 0);

    player.classList.add('is-ready');
    document.querySelectorAll('[data-player-chrome]').forEach((element) => { element.hidden = false; });

    // On a fresh visit keep the hero in view; a link or redirect goes straight to the lesson
    show(initial, { focus: fromHash !== null, scroll: false });

    if (fromHash !== null) {
        player.scrollIntoView({ block: 'start' });
    }
}
