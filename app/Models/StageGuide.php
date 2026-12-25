<?php

namespace App\Models;

use App\Support\GuideExamplePictures;
use App\Support\PictureRewriter;
use Database\Factories\StageGuideFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StageGuide extends Model
{
    /** @use HasFactory<StageGuideFactory> */
    use HasFactory;

    /**
     * Added to every preview so results look the same in every browser.
     */
    public const PREVIEW_BASE_STYLE = '<style>body{font-family:system-ui,sans-serif;padding:12px}</style>';

    /**
     * The base of a CSS or JavaScript lesson result in a template guide: the page as the website shows it, with the
     * starter's body rule (no margin, so a section with a background reaches the edges, and the same font).
     */
    /**
     * What a template guide's CSS or JavaScript result starts from: the "Ready for you" rules of the starter (no white
     * edge, a clean font, the brand name in the Aurie logo font), so the result looks like the learner's page. The font
     * comes from the same Google Fonts file the Aurie header uses: the embedded copy (App\Support\LogoFont) would be
     * repeated in every result of a guide page.
     */
    public const PAGE_BASE_STYLE = '<link href="https://fonts.googleapis.com/css2?family=Pacifico&display=swap" rel="stylesheet">'
        .'<style>body{margin:0;font-family:system-ui,"Segoe UI",Arial,sans-serif}'
        .'.logo,.brand{font-family:"Pacifico",system-ui,"Segoe UI",Arial,sans-serif;text-decoration:none}'
        .':where(a.logo,a.brand){color:inherit}</style>';

    /**
     * Stands for the learner's code in a preview template (see previewTemplate()).
     */
    public const PREVIEW_CODE = '__AURIE_LESSON_CODE__';

    /**
     * A drawn mouse pointer for lessons with a "pointer" selector (see pointerScript()). It moves from one
     * matching element to the next and, while it rests on one, applies the page's own :hover rules to it
     * (copied with [data-pointer-on] in place of :hover). The learner's real mouse stops it; reduced motion
     * shows it resting on the first element. __SELECTOR__ is replaced with the JSON-encoded selector.
     */
    private const POINTER_SCRIPT = <<<'JS'
<script>
(function () {
  var selector = __SELECTOR__;
  var reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  Array.prototype.forEach.call(document.styleSheets, function (sheet) {
    var rules;
    try { rules = Array.prototype.slice.call(sheet.cssRules); } catch (e) { return; }
    rules.forEach(function (rule) {
      if (rule.selectorText && rule.selectorText.indexOf(':hover') !== -1) {
        try { sheet.insertRule(rule.selectorText.replace(/:hover/g, '[data-pointer-on]') + '{' + rule.style.cssText + '}', sheet.cssRules.length); } catch (e) {}
      }
    });
  });
  var pointer = document.createElement('div');
  pointer.setAttribute('aria-hidden', 'true');
  pointer.style.cssText = 'position:fixed;left:0;top:0;z-index:2147483647;pointer-events:none;opacity:0;transition:' + (reduced ? 'none' : 'transform .7s ease-in-out, opacity .3s');
  pointer.innerHTML = '<svg width="20" height="24" viewBox="0 0 20 24"><path d="M2 2v17l4.5-4.2 3 6.7 3-1.4-3-6.6H16z" fill="#fff" stroke="#2B1730" stroke-width="1.6" stroke-linejoin="round"/></svg>';
  var index = 0, current = null, timer = null, paused = false;
  function release() { if (current) { current.removeAttribute('data-pointer-on'); current = null; } }
  function moveTo(x, y) { pointer.style.transform = 'translate(' + x + 'px,' + y + 'px)'; }
  function targets() { return Array.prototype.filter.call(document.querySelectorAll(selector), function (el) { return el.getClientRects().length > 0; }); }
  function next() {
    if (paused) { return; }
    var list = targets();
    if (list.length === 0) { timer = setTimeout(next, 1000); return; }
    release();
    pointer.style.opacity = '1';
    if (index >= list.length) {
      index = 0;
      moveTo(window.innerWidth * 0.5, window.innerHeight * 0.75);
      timer = setTimeout(next, 1600);
      return;
    }
    var el = list[index++];
    var box = el.getBoundingClientRect();
    moveTo(box.left + box.width * 0.55, box.top + box.height * 0.5);
    timer = setTimeout(function () {
      current = el;
      el.setAttribute('data-pointer-on', '');
      if (!reduced) { timer = setTimeout(next, 1400); }
    }, reduced ? 0 : 750);
  }
  function stop() { paused = true; clearTimeout(timer); release(); pointer.style.opacity = '0'; }
  function resume() { paused = false; clearTimeout(timer); timer = setTimeout(next, 1200); }
  function start() {
    document.body.appendChild(pointer);
    moveTo(window.innerWidth * 0.5, window.innerHeight * 0.75);
    timer = setTimeout(next, 400);
    document.addEventListener('mousemove', function () { if (!paused) { stop(); } });
    document.documentElement.addEventListener('mouseleave', resume);
    document.addEventListener('touchstart', function () { stop(); clearTimeout(timer); timer = setTimeout(resume, 4000); }, { passive: true });
  }
  if (document.readyState === 'complete') { start(); } else { window.addEventListener('load', start); }
})();
</script>
JS;

    protected $fillable = [
        'stage_id',
        'objective_en', 'objective_ar',
        'concepts_en', 'concepts_ar',
        'requirements_en', 'requirements_ar',
        'examples',
        'illustrations',
        'lessons',
        'estimated_minutes',
    ];

    protected $casts = [
        'concepts_en' => 'array',
        'concepts_ar' => 'array',
        'requirements_en' => 'array',
        'requirements_ar' => 'array',
        'examples' => 'array',
        'illustrations' => 'array',
        'lessons' => 'array',
        'estimated_minutes' => 'integer',
    ];

    public function stage(): BelongsTo
    {
        return $this->belongsTo(Stage::class);
    }

    /**
     * يعيد الحقل بلغة الواجهة، وإذا كان النص العربي فارغًا يعيد الإنجليزي.
     * مثال: $guide->localized('objective')
     */
    public function localized(string $field): mixed
    {
        $value = $this->{$field.'_'.app()->getLocale()} ?? null;

        return filled($value) ? $value : $this->{$field.'_en'};
    }

    public function hasLessons(): bool
    {
        return filled($this->lessons);
    }

    /**
     * A lesson field in the interface language, falling back to English.
     *
     * @param  array<string, mixed>  $lesson
     */
    public static function lessonText(array $lesson, string $field): mixed
    {
        $value = $lesson[$field.'_'.app()->getLocale()] ?? null;

        return filled($value) ? $value : ($lesson[$field.'_en'] ?? null);
    }

    /**
     * The code the learner edits in "Try it yourself": exactly the code the lesson shows, nothing added.
     * The preview's own lines (charset, base style, the wrapping document) are added only when the result
     * is drawn, so a beginner never sees code they did not write.
     *
     * @param  array<string, mixed>  $lesson
     */
    public static function editorCode(array $lesson): string
    {
        $code = (string) ($lesson['code'] ?? '');

        return ($lesson['language'] ?? 'html') === 'html' ? self::withoutLearnerFiles($code) : $code;
    }

    /**
     * The "step by step" screens of a lesson: each step adds some lines of the lesson's own code.
     * A step shows the code so far (only real lines of the lesson, in their order), which of them are new
     * (runs of [first line, count] in that snapshot), its note, and the result so far with the part the
     * new lines made outlined. The outline is added to the result only, never to the code.
     * A note the admin added ("note": true) is a screen of its own: a title and a text, no new lines.
     *
     * @param  array<string, mixed>  $lesson
     * @return list<array{code: string, new: list<array{0: int, 1: int}>, new_lines: list<string>, text: string, document: string, note: bool, title: string}>
     */
    public function lessonSteps(array $lesson): array
    {
        $lines = preg_split('/\R/u', (string) ($lesson['code'] ?? ''));
        $shown = [];
        $steps = [];

        foreach ($lesson['steps'] ?? [] as $step) {
            $shown = array_values(array_unique([...$shown, ...$step['lines']]));
            sort($shown);

            $new = [];
            foreach ($shown as $position => $lineNumber) {
                if (! in_array($lineNumber, $step['lines'], true)) {
                    continue;
                }

                $last = array_key_last($new);

                if ($last !== null && $new[$last][0] + $new[$last][1] === $position + 1) {
                    $new[$last][1]++;
                } else {
                    $new[] = [$position + 1, 1];
                }
            }

            $code = implode("\n", array_map(fn (int $lineNumber): string => $lines[$lineNumber - 1], $shown));
            $newLines = array_map(fn (int $lineNumber): string => trim($lines[$lineNumber - 1]), $step['lines']);
            $document = $this->lessonDocument([...$lesson, 'code' => $code]);

            if (filled($step['mark'] ?? null)) {
                $style = '<style>'.$step['mark'].'{outline:2px dashed #935073!important;outline-offset:3px;box-shadow:0 0 0 3px #F6DBC0;min-height:1.25em}</style>';
                // Before the page closes; a step of the page skeleton may not have </body> yet
                $document = match (true) {
                    str_contains($document, '</body>') => str_replace('</body>', $style."\n</body>", $document),
                    str_contains($document, '</html>') => str_replace('</html>', $style."\n</html>", $document),
                    default => $document.$style,
                };
            }

            $isNote = ($step['type'] ?? null) === 'note';
            $steps[] = [
                'code' => $code,
                'new' => $new,
                'new_lines' => array_values(array_filter($newLines, fn (string $line): bool => $line !== '')),
                'text' => (string) self::lessonText($step, 'text'),
                'document' => $isNote ? '' : $document,
                'note' => $isNote,
                'title' => $isNote ? (string) self::lessonText($step, 'title') : '',
            ];
        }

        return $steps;
    }

    /**
     * For css and javascript lessons: the result document with PREVIEW_CODE where the learner's code goes,
     * so the page can redraw the result from the editor. HTML lessons have no template: the page wraps
     * them itself (the learner may type a whole document).
     *
     * @param  array<string, mixed>  $lesson
     */
    public function previewTemplate(array $lesson): ?string
    {
        return in_array($lesson['language'] ?? 'html', ['css', 'javascript'], true)
            ? $this->lessonDocument([...$lesson, 'code' => self::PREVIEW_CODE])
            : null;
    }

    /**
     * The full HTML document shown in a lesson's result iframe.
     *
     *   html:       the code itself (a fragment is wrapped); <link href="style.css"> and <script src="script.js"> are removed
     *   css:        preview_html as the body, the code in a <style> (left out when $withStyle is false: the "Before" view)
     *   javascript: preview_html as the body, the code in a <script> before </body>
     *
     * @param  array<string, mixed>  $lesson
     */
    public function lessonDocument(array $lesson, bool $withStyle = true): string
    {
        $code = (string) ($lesson['code'] ?? '');
        $body = (string) ($lesson['preview_html'] ?? '');

        $document = match ($lesson['language'] ?? 'html') {
            'css' => self::previewDocument($body, $withStyle ? "<style>\n{$code}\n</style>" : '', $this->pageBaseStyle()),
            'javascript' => self::previewDocument("{$body}\n<script>\n{$code}\n</script>", '', $this->pageBaseStyle()),
            default => $this->htmlDocument($code),
        };

        // The picture lessons write names from My pictures (src="me.jpg"): the result shows a drawn picture for them
        $document = PictureRewriter::rewrite($document, GuideExamplePictures::map());

        if (! $withStyle || blank($lesson['pointer'] ?? null)) {
            return $document;
        }

        $script = self::pointerScript((string) $lesson['pointer']);

        return str_contains($document, '</body>')
            ? substr_replace($document, $script."\n</body>", strrpos($document, '</body>'), strlen('</body>'))
            : $document.$script;
    }

    /**
     * The drawn mouse pointer that shows a lesson's :hover rules on the elements $selector matches.
     */
    public static function pointerScript(string $selector): string
    {
        return str_replace('__SELECTOR__', json_encode($selector, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_THROW_ON_ERROR), self::POINTER_SCRIPT);
    }

    /**
     * Wrap a body fragment in a minimal document with the base preview style.
     */
    public static function previewDocument(string $body, string $head = '', string $base = self::PREVIEW_BASE_STYLE): string
    {
        return "<!DOCTYPE html>\n<html>\n<head>\n<meta charset=\"utf-8\">\n"
            .$base."\n{$head}\n</head>\n<body>\n{$body}\n</body>\n</html>";
    }

    /**
     * The base style of a CSS or JavaScript lesson result: the website page in a template guide, the framed page in Stage 0.
     */
    public function pageBaseStyle(): string
    {
        return $this->stage?->template_id === null ? self::PREVIEW_BASE_STYLE : self::PAGE_BASE_STYLE;
    }

    /**
     * The learner's own files (style.css, script.js) don't exist inside the preview or the editor.
     */
    private static function withoutLearnerFiles(string $code): string
    {
        return preg_replace([
            '/[ \t]*<link\b[^>]*\bhref\s*=\s*["\']style\.css["\'][^>]*>[ \t]*\R?/i',
            '/[ \t]*<script\b[^>]*\bsrc\s*=\s*["\']script\.js["\'][^>]*>\s*<\/script>[ \t]*\R?/i',
        ], '', $code);
    }

    private function htmlDocument(string $code): string
    {
        $code = self::withoutLearnerFiles($code);

        $hasHead = preg_match('/<head\b[^>]*>/i', $code) === 1;
        $hasHtml = preg_match('/<html\b[^>]*>/i', $code) === 1;
        $hasBody = preg_match('/<body\b[^>]*>/i', $code) === 1;

        if (! $hasHead && ! $hasHtml && ! $hasBody) {
            return self::previewDocument($code);
        }

        $base = "\n<meta charset=\"utf-8\">\n".self::PREVIEW_BASE_STYLE;

        if ($hasHead) {
            $code = preg_replace_callback('/<head\b[^>]*>/i', fn (array $m): string => $m[0].$base, $code, 1);
        } elseif ($hasHtml) {
            $code = preg_replace_callback('/<html\b[^>]*>/i', fn (array $m): string => $m[0]."\n<head>{$base}\n</head>", $code, 1);
        } else {
            $code = "<head>{$base}\n</head>\n{$code}";
        }

        if (! $hasHtml) {
            $code = "<html>\n{$code}\n</html>";
        }

        return preg_match('/^\s*<!DOCTYPE/i', $code) === 1 ? $code : "<!DOCTYPE html>\n{$code}";
    }
}
