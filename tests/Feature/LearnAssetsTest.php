<?php

test('the sample pictures for lessons exist, are 600x400 SVGs and use only the Violet Dusk palette', function (string $name) {
    $path = public_path("learn-assets/{$name}.svg");

    expect($path)->toBeFile();

    $svg = file_get_contents($path);
    preg_match_all('/#[0-9A-Fa-f]{6}\b/', $svg, $colors);

    expect($svg)->toContain('width="600" height="400"')
        ->toContain('<title>')
        ->and(array_diff(array_map('strtoupper', $colors[0]), ['#502D55', '#935073', '#F6DBC0', '#F8F4E9', '#2B1730', '#ECE4DC', '#2A1630']))->toBe([]);
})->with(['laptop', 'plant', 'notebook', 'camera']);
