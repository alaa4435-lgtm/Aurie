<?php

namespace App\Models;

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
     * يرجع الحقل بلغة الواجهة، وإذا العربية فاضية يرجع الإنجليزية.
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

        return match ($lesson['language'] ?? 'html') {
            'css' => self::previewDocument($body, $withStyle ? "<style>\n{$code}\n</style>" : ''),
            'javascript' => self::previewDocument("{$body}\n<script>\n{$code}\n</script>"),
            default => $this->htmlDocument($code),
        };
    }

    /**
     * Wrap a body fragment in a minimal document with the base preview style.
     */
    public static function previewDocument(string $body, string $head = ''): string
    {
        return "<!DOCTYPE html>\n<html>\n<head>\n<meta charset=\"utf-8\">\n"
            .self::PREVIEW_BASE_STYLE."\n{$head}\n</head>\n<body>\n{$body}\n</body>\n</html>";
    }

    private function htmlDocument(string $code): string
    {
        // The learner's own files don't exist inside the preview
        $code = preg_replace([
            '/[ \t]*<link\b[^>]*\bhref\s*=\s*["\']style\.css["\'][^>]*>[ \t]*\R?/i',
            '/[ \t]*<script\b[^>]*\bsrc\s*=\s*["\']script\.js["\'][^>]*>\s*<\/script>[ \t]*\R?/i',
        ], '', $code);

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
