<?php

use Illuminate\Support\Facades\Process;

/**
 * The server knows only its own checks. When a file passes them but still has a mistake line (a missing </h1>, a
 * JavaScript error), Check my work and Hint show that line and do not ask the mentor, which would call the file done.
 */
it('finds the file that only a mistake line holds back', function () {
    $script = <<<'JS'
        import { heldByMistake } from './public/js/workspace/mistake.js';
        const tabs = ['html', 'css', 'js'];
        const result = (html, css, js) => ({ tabs: { html: { passed: html }, css: { passed: css }, js: { passed: js } } });
        const mistakes = (...names) => (tab) => names.includes(tab);
        process.stdout.write(JSON.stringify({
            missingEndTag: heldByMistake(tabs, result(true, false, false), mistakes('html')),
            scriptError: heldByMistake(tabs, result(true, true, true), mistakes('js')),
            earlierFile: heldByMistake(tabs, result(true, true, true), mistakes('html', 'js')),
            openCheck: heldByMistake(tabs, result(false, false, false), mistakes('html')),
            nextFileOpen: heldByMistake(tabs, result(true, false, false), mistakes()),
            allDone: heldByMistake(tabs, result(true, true, true), mistakes()),
            noAnswerYet: heldByMistake(tabs, null, mistakes('html')),
        }));
        JS;

    $run = Process::path(base_path())->run(['node', '--input-type=module', '-e', $script]);

    expect($run->successful())->toBeTrue($run->errorOutput())
        ->and(json_decode($run->output(), true))->toBe([
            'missingEndTag' => 'html', 'scriptError' => 'js', 'earlierFile' => 'html',
            'openCheck' => null, 'nextFileOpen' => null, 'allDone' => null, 'noAnswerYet' => null,
        ]);
});

it('asks for the mistake line before every check and every hint', function () {
    $main = str_replace("\r\n", "\n", file_get_contents(public_path('js/workspace/main.js')));
    $mentor = str_replace("\r\n", "\n", file_get_contents(public_path('js/workspace/mentor.js')));

    expect(strpos($main, 'if (showMistake()) {'))->toBeLessThan(strpos($main, 'mentor.check(primary)'))
        ->and($mentor)->toContain("hintButton.addEventListener('click', () => mistakeFirst(hint));")
        ->toContain('hint: () => mistakeFirst(hint), last')
        ->toContain('() => mistakeFirst(() => requestHint(another))')
        ->and(file_get_contents(resource_path('views/learner/workspace/show.blade.php')))->toContain("'js/workspace/mistake.js'");
});
