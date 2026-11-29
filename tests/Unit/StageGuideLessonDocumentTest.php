<?php

use App\Models\StageGuide;
use Tests\TestCase;

uses(TestCase::class);

function cssLesson(): array
{
    return [
        'language' => 'css',
        'code' => "h1 {\n  color: #502D55;\n}",
        'preview_html' => "<h1>My Website</h1>\n<p>A paragraph.</p>",
    ];
}

test('a css lesson puts the code in a style tag in the head (after view)', function () {
    $document = (new StageGuide)->lessonDocument(cssLesson());

    expect($document)
        ->toStartWith('<!DOCTYPE html>')
        ->toContain(StageGuide::PREVIEW_BASE_STYLE)
        ->toContain("<style>\nh1 {\n  color: #502D55;\n}\n</style>")
        ->toContain("<body>\n<h1>My Website</h1>\n<p>A paragraph.</p>\n</body>")
        ->and(strpos($document, 'color: #502D55'))->toBeLessThan(strpos($document, '</head>'));
});

test('a css lesson without style is the before view', function () {
    $document = (new StageGuide)->lessonDocument(cssLesson(), withStyle: false);

    expect($document)
        ->not->toContain('color: #502D55')
        ->toContain(StageGuide::PREVIEW_BASE_STYLE)
        ->toContain('<h1>My Website</h1>');
});

test('an html fragment is wrapped in a minimal document', function () {
    $document = (new StageGuide)->lessonDocument([
        'language' => 'html',
        'code' => "<h1>My Website</h1>\n<h2>About me</h2>",
    ]);

    expect($document)
        ->toStartWith("<!DOCTYPE html>\n<html>\n<head>")
        ->toContain(StageGuide::PREVIEW_BASE_STYLE)
        ->toContain("<body>\n<h1>My Website</h1>\n<h2>About me</h2>\n</body>\n</html>");
});

test('a full html document gets the base style in its own head', function () {
    $document = (new StageGuide)->lessonDocument([
        'language' => 'html',
        'code' => "<!DOCTYPE html>\n<html>\n  <head>\n    <title>My first page</title>\n  </head>\n  <body>\n    <h1>Hello!</h1>\n  </body>\n</html>",
    ]);

    expect(substr_count($document, '<html'))->toBe(1)
        ->and(substr_count($document, '<head'))->toBe(1)
        ->and(substr_count($document, '<!DOCTYPE'))->toBe(1)
        ->and($document)->toContain('<title>My first page</title>')
        ->and(strpos($document, StageGuide::PREVIEW_BASE_STYLE))->toBeLessThan(strpos($document, '</head>'));
});

test('links to style.css and script.js are removed', function () {
    $document = (new StageGuide)->lessonDocument([
        'language' => 'html',
        'code' => "<head>\n  <link rel=\"stylesheet\" href=\"style.css\">\n</head>\n<body>\n  <h1>My page</h1>\n  <script src=\"script.js\"></script>\n</body>",
    ]);

    expect($document)
        ->not->toContain('style.css')
        ->not->toContain('script.js')
        ->toContain('<h1>My page</h1>')
        ->toStartWith('<!DOCTYPE html>')
        ->toContain(StageGuide::PREVIEW_BASE_STYLE)
        ->and(substr_count($document, '<head'))->toBe(1);
});

test('other link and script tags are kept', function () {
    $document = (new StageGuide)->lessonDocument([
        'language' => 'html',
        'code' => "<link rel=\"icon\" href=\"icon.png\">\n<script>console.log('hi')</script>",
    ]);

    expect($document)
        ->toContain('<link rel="icon" href="icon.png">')
        ->toContain("<script>console.log('hi')</script>");
});

test('a javascript lesson puts the code in a script before the end of body', function () {
    $document = (new StageGuide)->lessonDocument([
        'language' => 'javascript',
        'code' => "document.querySelector('h1').textContent = 'Hi';",
        'preview_html' => '<h1>Hello</h1>',
    ]);

    expect($document)
        ->toContain("<h1>Hello</h1>\n<script>\ndocument.querySelector('h1').textContent = 'Hi';\n</script>\n</body>")
        ->toContain(StageGuide::PREVIEW_BASE_STYLE);
});
