// The full code of a guide lesson from its steps, shared by the stage editor (lesson-steps.js) and its test
// (tests/Feature/Admin/LessonStepsTest.php runs it in Node and compares it with the server's own result).
//
// A lesson's code is a list of lines, { step, text }: every line belongs to the one step that adds it.
// The full code is the lines in order, without spaces at their ends: App\Support\GuideLessonSteps::assemble().

/** @typedef {{ step: string, text: string }} Line */

/**
 * @param {Line[]} lines
 * @returns {string}
 */
export function assemble(lines) {
    return lines.map((line) => line.text.trimEnd()).join('\n');
}

/**
 * A step box's new text, line by line: what did not change at both ends keeps its place in the code,
 * an edited line stays where it is, a new line goes right after the line above it in the box.
 * Kept lines stay the same objects, so other references to them (the "Place in the code" list) still work.
 *
 * @param {Line[]} lines
 * @param {string} step
 * @param {string} value
 * @returns {Line[]}
 */
export function writeLines(lines, step, value) {
    const own = lines.filter((line) => line.step === step);
    const next = value.split('\n');
    let head = 0;
    let tail = 0;

    while (head < own.length && head < next.length && own[head].text === next[head]) {
        head++;
    }

    while (tail < own.length - head && tail < next.length - head && own[own.length - 1 - tail].text === next[next.length - 1 - tail]) {
        tail++;
    }

    const before = own.slice(head, own.length - tail);
    const after = next.slice(head, next.length - tail);
    const shared = Math.min(before.length, after.length);

    after.slice(0, shared).forEach((text, index) => { before[index].text = text; });

    const removed = new Set(before.slice(shared));
    const added = after.slice(shared).map((text) => ({ step, text }));
    const result = [...lines];

    if (added.length) {
        const above = own[head + shared - 1];
        result.splice(above ? result.indexOf(above) + 1 : result.indexOf(own[0]), 0, ...added);
    }

    return result.filter((line) => !removed.has(line));
}

/**
 * Puts a step's lines, as one piece, right after another line (null: at the start).
 *
 * @param {Line[]} lines
 * @param {string} step
 * @param {Line|null} above
 * @returns {Line[]}
 */
export function placeLines(lines, step, above) {
    const own = lines.filter((line) => line.step === step);
    const result = lines.filter((line) => line.step !== step);

    result.splice(above ? result.indexOf(above) + 1 : 0, 0, ...own);

    return result;
}
