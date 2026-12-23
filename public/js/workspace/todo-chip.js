// The to-do chip of the workspace bottom bar: a progress ring, "done/total", then one line:
// "Next: <first unfinished task>", or "All done" once everything passes. Pure logic, no DOM, so it can be
// tested on its own (tests/Feature/Learner/WorkspaceBottomBarTest.php runs it in Node).

/**
 * @param {object} input
 *   checks: the open file's to-do items ({ passed, message, html? }), from the server's verify answer;
 *   notice: code in the wrong file ({ message, html? }) or null; problem: the first likely mistake
 *   ({ message }) or null.
 * @returns {{ done: number, total: number, ratio: number, next: object|null, allDone: boolean, checking: boolean }}
 *   checking = no answer from the server yet (no items): the line keeps "Checking your code...".
 */
export function chipState({ checks = [], notice = null, problem = null } = {}) {
    const total = checks.length;
    const done = checks.filter((check) => check.passed).length;

    // Same order as before the chip: code in the wrong file first, then the next unfinished item,
    // then a mistake line once every item is ticked
    const next = notice ?? checks.find((check) => !check.passed) ?? problem ?? null;
    const checking = total === 0 && next === null;

    return {
        done,
        total,
        ratio: total === 0 ? 0 : done / total,
        next,
        allDone: !checking && next === null,
        checking,
    };
}

/** The ring's dash offset for a circle of this circumference (0 = full ring). */
export function ringOffset(ratio, circumference) {
    return Number((circumference * (1 - Math.min(1, Math.max(0, ratio)))).toFixed(2));
}
