<?php

use App\Support\SmoothLine;

it('passes through every value and keeps empty days on the zero line', function () {
    expect(SmoothLine::path([0, 0, 4, 0], 4))
        ->toStartWith('M0 100')
        ->toContain(' 33.333 100 ')
        ->toContain(' 66.667 0 ')
        ->toEndWith(' 100 100');
});

it('never draws outside the box', function () {
    preg_match_all('/-?\d+(?:\.\d+)?/', SmoothLine::path([0, 9, 1, 0, 0, 7, 8, 9, 2, 0, 3, 3, 0, 1], 9), $numbers);

    expect(min(array_map(floatval(...), $numbers[0])))->toBeGreaterThanOrEqual(0.0)
        ->and(max(array_map(floatval(...), $numbers[0])))->toBeLessThanOrEqual(100.0);
});

it('draws a flat line for one value and nothing for none', function () {
    expect(SmoothLine::path([], 1))->toBe('')
        ->and(SmoothLine::path([0], 1))->toBe('M0 100 L100 100');
});
