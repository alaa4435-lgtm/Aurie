// Which file is held back by a mistake line alone. The server only knows its own checks, so for such a file it answers
// "passed" (or talks about the next, locked file): the mistake line has to speak instead. Pure logic, no DOM, so it can
// be tested on its own (tests/Feature/Learner/MistakeFirstTest.php runs it in Node).

/**
 * @param {string[]} tabs the files in their order
 * @param {{ tabs?: Object<string, { passed: boolean }> }|null} result the server's last verify answer
 * @param {(tab: string) => boolean} hasMistake whether a mistake line shows for a file
 * @returns {string|null} the first unfinished file, when only a mistake line holds it back
 */
export function heldByMistake(tabs, result, hasMistake) {
    const first = tabs.find((tab) => !result?.tabs?.[tab]?.passed || hasMistake(tab));

    return first && result?.tabs?.[first]?.passed ? first : null;
}
