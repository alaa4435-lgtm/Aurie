<?php

use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

/**
 * public/.htaccess: a year of cache only for an address that changes with its file, compressed text, and nothing
 * that can break a server without the optional Apache modules.
 */
beforeEach(function () {
    $this->rules = file_get_contents(public_path('.htaccess'));
});

it('gives a year of cache only to build files and to css and js with a version', function () {
    preg_match_all('/<If "([^\n]+)">\s*Header set Cache-Control "public, max-age=31536000, immutable"/', $this->rules, $matches);

    expect($matches[1])->toBe([
        '%{REQUEST_URI} =~ m#^/build/assets/#',
        '%{REQUEST_URI} =~ m#^/(css|js)/.+\.(css|js)$# && %{QUERY_STRING} =~ /^v=[0-9]+$/',
    ])->and(substr_count($this->rules, 'Cache-Control'))->toBe(2);
});

it('keeps every optional rule inside its module, so a server without it still works', function (string $directive, string $module) {
    $before = Str::before($this->rules, $directive);

    expect($this->rules)->toContain($directive)
        ->and(strrpos($before, "<IfModule {$module}>"))->toBeInt()
        ->and(substr_count($before, '<IfModule'))->toBeGreaterThan(substr_count($before, '</IfModule>'));
})->with([
    'cache' => ['Header set', 'mod_headers.c'],
    'compression' => ['AddOutputFilterByType DEFLATE', 'mod_filter.c'],
    'etag' => ['FileETag None', 'mod_deflate.c'],
    'front controller' => ['RewriteRule ^ index.php [L]', 'mod_rewrite.c'],
]);

it('versions a css or js file only with its own file time', function () {
    $versioned = collect(File::allFiles(resource_path('views')))
        ->flatMap(fn (SplFileInfo $file): array => preg_match_all("/asset\('((?:css|js)\/[^']+)'\) \}\}\?v=\{\{ ([^}]+) \}\}/", $file->getContents(), $matches, PREG_SET_ORDER) ? $matches : []);

    expect($versioned)->not->toBeEmpty();

    foreach ($versioned as [, $path, $version]) {
        expect($version)->toBe("filemtime(public_path('{$path}'))")
            ->and(public_path($path))->toBeFile();
    }
});
