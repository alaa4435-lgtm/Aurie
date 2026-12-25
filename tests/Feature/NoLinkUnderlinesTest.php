<?php

use Symfony\Component\Finder\Finder;

/*
 * House rule: links are never underlined, not even on hover or while pressed.
 * Links show a colour change on hover instead.
 */

it('uses no underline classes anywhere in the views', function () {
    $offenders = [];

    foreach (Finder::create()->files()->in(resource_path('views'))->name('*.blade.php') as $file) {
        foreach (explode("\n", $file->getContents()) as $number => $line) {
            if (str_contains($line, '{{--') || str_contains($line, 'no-underline')) {
                continue;
            }

            if (preg_match('/(?<![\w-])(?:[\w:&\[\]_-]*:)?underline(?:-offset-\d+)?(?![\w-])/', $line)) {
                $offenders[] = $file->getRelativePathname().':'.($number + 1);
            }
        }
    }

    expect($offenders)->toBe([]);
});

it('renders no underline classes on the pages with the most links', function (string $routeName) {
    $html = $this->withoutVite()->get(route($routeName))->assertOk()->getContent();

    expect($html)->not->toMatch('/class="[^"]*(?<![\w-])(?:hover:)?underline(?![\w-])[^"]*"/')
        ->not->toContain('[&_a]:underline');
})->with(['login', 'register', 'password.request', 'terms', 'privacy', 'contact', 'welcome', 'guide', 'help-sheet']);

it('marks links inside paragraphs with colour only: mauve, plum on hover, no line and no highlight', function () {
    $prose = '[&_a]:font-medium [&_a]:text-[#935073] [&_a]:transition-colors [&_a:hover]:text-[#502D55]';

    $this->withoutVite()->get(route('terms'))->assertSee($prose, false);
    $this->withoutVite()->get(route('contact'))->assertSee($prose, false);

    $this->withoutVite()->get(route('register'))
        ->assertSee('class="font-medium text-[#935073] transition-colors hover:text-[#502D55]"', false)
        ->assertDontSee('hover:bg-[#F6DBC0]/60', false);
});
