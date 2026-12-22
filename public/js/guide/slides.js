// Stage guide focus player: ONE small idea per screen and one big button at the bottom.
// Screens, in order: welcome → for each lesson (learn → your turn) → ready to build.
// Every screen is already in the page; this file only shows one at a time.
// Without JavaScript everything stays one under the other, like a long page.
//
// - Back / the big button walk screen by screen; its label says what it does
//   (Start, Skip for now, Next lesson, Continue)
// - the lessons list (a <dialog> opened from the top bar) jumps to a lesson
// - arrow keys (ArrowRight = next in LTR, ArrowLeft = next in RTL) and swipe
// - the URL hash (#lesson-3, #lesson-3-2, #workspace) and localStorage remember the place
// - iframes load the first time their screen is shown (data-srcdoc → srcdoc)

const player = document.querySelector('[data-guide-player]');

if (player) {
    start(player);
}

function start(player) {
    const slides = [...player.querySelectorAll('.guide-slide')];
    const lessonSlides = slides.filter((slide) => /^\d+$/.test(slide.dataset.slide ?? '') && !slide.hasAttribute('data-slide-finish'));
    const lessonCount = lessonSlides.length;
    const isRtl = document.documentElement.dir === 'rtl';
    const storageKey = `${player.dataset.storageKey}.focus`;

    // Every step = one screen.
    const steps = [];
    slides.forEach((slide) => {
        const lesson = lessonSlides.indexOf(slide);
        const kind = slide.hasAttribute('data-slide-finish') ? 'finish' : (lesson < 0 ? 'welcome' : null);
        const parts = [...slide.querySelectorAll('[data-part]')];

        if (kind || !parts.length) {
            steps.push({ slide, lesson, part: null, kind: kind ?? 'welcome', partIndex: 0 });

            return;
        }

        parts.forEach((part, partIndex) => steps.push({ slide, lesson, part, kind: part.dataset.part, partIndex }));
    });
    const total = steps.length;

    const status = player.querySelector('[data-slide-status]');
    const prevButton = player.querySelector('[data-prev]');
    const nextButton = player.querySelector('[data-next]');
    const finishActions = player.querySelector('[data-finish-actions]');
    const progress = document.querySelector('[data-progress]');
    const progressFill = document.querySelector('[data-progress-fill]');
    const lessonCountLabel = document.querySelector('[data-lesson-count]');
    const dialog = document.querySelector('[data-lessons-dialog]');
    const railLinks = [...document.querySelectorAll('[data-goto]')];
    const railSummary = document.querySelector('[data-rail-summary]');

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

    const firstStepOfLesson = (lesson) => steps.findIndex((step) => step.lesson === lesson);
    const finishStep = () => steps.findIndex((step) => step.kind === 'finish');
    const lastStepOfLesson = (lesson) => steps.findLastIndex((step) => step.lesson === lesson);
    // A lesson counts as seen once its last screen (usually "Your turn") was shown
    const lessonDone = (lesson) => visited.has(lastStepOfLesson(lesson));

    function practiceStepOf(lesson) {
        const practice = steps.findIndex((step) => step.lesson === lesson && step.kind === 'practice');

        return practice >= 0 ? practice : firstStepOfLesson(lesson);
    }

    function hashFor(step) {
        if (step.kind === 'finish') {
            return '#workspace';
        }

        if (step.kind === 'welcome') {
            return location.pathname + location.search;
        }

        return step.partIndex === 0 ? `#lesson-${step.lesson + 1}` : `#lesson-${step.lesson + 1}-${step.partIndex + 1}`;
    }

    /** #lesson-3, #lesson-3-2, #workspace or the id of anything inside a screen. */
    function indexFromHash(hash, { toChallenge = false } = {}) {
        const id = decodeURIComponent((hash || '').replace(/^#/, ''));
        const lessonMatch = /^lesson-(\d+)(?:-(\d+))?$/.exec(id);

        if (lessonMatch) {
            const lesson = Number(lessonMatch[1]) - 1;

            if (lesson < 0 || lesson >= lessonCount) {
                return null;
            }

            if (lessonMatch[2]) {
                const partIndex = Number(lessonMatch[2]) - 1;
                // The lesson may have fewer screens now (the admin removed one): its nearest screen before that place
                const index = steps.findLastIndex((step) => step.lesson === lesson && step.partIndex <= partIndex);

                return index >= 0 ? index : firstStepOfLesson(lesson);
            }

            return toChallenge ? practiceStepOf(lesson) : firstStepOfLesson(lesson);
        }

        const target = id ? document.getElementById(id) : null;
        const slide = target?.closest('.guide-slide');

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

        const step = steps[index];

        slides.forEach((slide) => {
            const active = slide === step.slide;
            slide.hidden = !active;
            slide.inert = !active;
            slide.toggleAttribute('data-active-screen', active && !step.part);
        });

        step.slide.querySelectorAll('[data-part]').forEach((part) => {
            part.hidden = part !== step.part;
            part.toggleAttribute('data-active-screen', part === step.part);
        });

        current = index;
        visited.add(index);
        // The welcome screen fills exactly one screen: header + card + bottom bar = 100dvh
        document.documentElement.toggleAttribute('data-guide-welcome', step.kind === 'welcome');
        loadFrames(step.part ?? step.slide);
        writeStorage();
        history.replaceState(null, '', hashFor(step));
        render();
        fitBlueprint();

        if (scroll) {
            window.scrollTo({ top: 0, behavior: 'auto' });
        }

        if (focus) {
            (step.part ?? step.slide).querySelector('[data-slide-heading]')?.focus({ preventScroll: true });
        }
    }

    function nextLabel(step) {
        const labels = nextButton.dataset;
        const lesson = step.lesson >= 0 ? lessonSlides[step.lesson].querySelector('[data-lesson]') : null;
        const untried = lesson?.hasAttribute('data-requires-try') && lesson.dataset.tried !== '1';

        if (step.kind === 'welcome') {
            return { text: labels.labelStart, quiet: false };
        }

        if (step.kind === 'practice' && untried) {
            return { text: labels.labelSkip, quiet: true };
        }

        if (current === lastStepOfLesson(step.lesson) && step.lesson < lessonCount - 1) {
            return { text: labels.labelLesson, quiet: false };
        }

        return { text: labels.labelContinue, quiet: false };
    }

    function render() {
        const step = steps[current];

        const part = step.part?.dataset.partTitle;
        status.textContent = part ? `${step.slide.dataset.title}, ${part}` : step.slide.dataset.title;

        // One progress bar for the whole guide
        const percent = Math.round((current / Math.max(1, total - 1)) * 100);
        progressFill.style.width = `${percent}%`;
        progress.setAttribute('aria-valuenow', String(percent));

        const shownLesson = step.kind === 'finish' ? lessonCount : Math.max(0, step.lesson + 1);
        lessonCountLabel.textContent = `${shownLesson}/${lessonCount}`;

        // The big button: hidden on the last screen (the workspace button takes its place), quiet for "Skip for now"
        const isLast = current === total - 1;
        nextButton.classList.toggle('hidden', isLast); // a class: the hidden attribute loses to inline-flex
        finishActions?.classList.toggle('hidden', !isLast);
        finishActions?.classList.toggle('flex', isLast);

        if (!isLast) {
            const label = nextLabel(step);
            nextButton.textContent = label.text;
            // The button is a soft mauve tile with plum text (like "Start building");
            // "Skip for now" is a quiet text link; once the challenge is tried it becomes the tile again
            nextButton.classList.toggle('bg-[#935073]/20', !label.quiet);
            nextButton.classList.toggle('hover:bg-[#935073]/30', !label.quiet);
            nextButton.classList.toggle('min-w-[9rem]', !label.quiet);
            nextButton.classList.toggle('sm:min-w-[12rem]', !label.quiet);
            nextButton.classList.toggle('bg-transparent', label.quiet);
            nextButton.classList.toggle('hover:text-[#935073]', label.quiet);
            nextButton.classList.toggle('is-quiet', label.quiet);
        }

        prevButton.disabled = current === 0;

        // Lessons list: current lesson, finished lessons, how many are done
        railLinks.forEach((link) => {
            const lesson = Number(link.dataset.goto);
            const done = lesson < lessonCount && lessonDone(lesson);
            const isCurrent = lesson < lessonCount ? lesson === step.lesson : step.kind === 'finish';
            link.setAttribute('aria-current', String(isCurrent));
            link.toggleAttribute('data-visited', done);
            const label = link.querySelector('[data-visited-label]');

            if (label) {
                label.hidden = !done;
            }
        });

        if (railSummary) {
            const done = lessonSlides.filter((slide, lesson) => lessonDone(lesson)).length;
            railSummary.textContent = railSummary.dataset.template.replace('__DONE__', done);
        }
    }

    // ───────────── Controls ─────────────

    prevButton.addEventListener('click', () => show(current - 1));
    nextButton.addEventListener('click', () => show(current + 1));

    document.querySelector('[data-lessons-open]')?.addEventListener('click', () => dialog?.showModal());
    document.querySelector('[data-lessons-close]')?.addEventListener('click', () => dialog?.close());
    dialog?.addEventListener('click', (event) => {
        if (event.target === dialog) {
            dialog.close(); // a click on the backdrop
        }
    });

    railLinks.forEach((link) => link.addEventListener('click', (event) => {
        event.preventDefault();
        dialog?.close();
        const lesson = Number(link.dataset.goto);
        show(lesson >= lessonCount ? finishStep() : firstStepOfLesson(lesson));
    }));

    // Any other in-page link to a lesson or to the gate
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

    // Welcome card: shrink the blueprint until the card fits the screen (no scrollbar inside the card)
    function fitBlueprint() {
        const blueprint = player.querySelector('.welcome-blueprint');
        const card = blueprint?.closest('.guide-band');

        if (!blueprint || !document.documentElement.hasAttribute('data-guide-welcome')) {
            return;
        }

        let zoom = 1;
        blueprint.style.zoom = '';

        // A few passes: zoom changes the layout, so measure again after each step
        for (let pass = 0; pass < 6 && zoom > 0.5; pass++) {
            const overflow = card.scrollHeight - card.clientHeight;

            if (overflow <= 0) {
                break;
            }

            const height = blueprint.getBoundingClientRect().height;
            zoom = Math.max(0.5, zoom * (height - overflow - 2) / height);
            blueprint.style.zoom = zoom.toFixed(3);
        }
    }

    window.addEventListener('resize', fitBlueprint);

    document.addEventListener('keydown', (event) => {
        const typing = event.target.closest?.('input, textarea, select, summary, [contenteditable="true"]');

        if (event.defaultPrevented || typing || dialog?.open || event.altKey || event.ctrlKey || event.metaKey || event.shiftKey) {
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
        const inCode = event.target.closest('textarea, pre, input, select, iframe');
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
    document.addEventListener('guide:show-lesson', (event) => show(practiceStepOf(Number(event.detail) - 1), { focus: false, scroll: false }));
    // A tried challenge turns "Skip for now" into "Continue"
    document.addEventListener('guide:tried', () => render());

    // ───────────── Start ─────────────

    // After "Try the challenge in lesson N first", #lesson-N opens that lesson's challenge
    const fromHash = indexFromHash(location.hash, { toChallenge: Boolean(document.querySelector('[data-guide-error]')) });
    // A saved place past the end (the guide has fewer screens now) opens its last screen
    const initial = fromHash ?? (saved.step !== null && saved.step >= 0 ? Math.min(saved.step, total - 1) : 0);

    player.classList.add('is-ready');
    document.querySelectorAll('[data-player-chrome]').forEach((element) => { element.hidden = false; });
    document.querySelectorAll('[data-player-fallback]').forEach((element) => { element.hidden = true; });

    show(initial, { focus: fromHash !== null, scroll: false });
}
