<?php

namespace App\Support;

/**
 * Visual "tag cards" used inside the stage guides.
 * Each entry is shown as a small card: name, what it does, when to use it, and a live result.
 */
class GuideTags
{
    /**
     * @return array<string, array<string, mixed>>
     */
    public static function all(): array
    {
        return [
            // ───────── HTML structure ─────────
            'doctype' => [
                'label' => '<!DOCTYPE html>', 'kind' => 'tag',
                'name_en' => 'Document type', 'name_ar' => 'نوع المستند',
                'what_en' => 'Tells the browser this is a modern HTML page.',
                'what_ar' => 'يخبر المتصفح أن هذه صفحة HTML حديثة.',
                'use_en' => 'Always the very first line of the file.',
                'use_ar' => 'دائماً السطر الأول في الملف.',
                'sample' => null,
            ],
            'html' => [
                'label' => '<html>', 'kind' => 'tag',
                'name_en' => 'Root element', 'name_ar' => 'العنصر الجذر',
                'what_en' => 'Wraps the whole page.',
                'what_ar' => 'يحتوي الصفحة كلها.',
                'use_en' => 'Once per page, right after the doctype.',
                'use_ar' => 'مرة واحدة في الصفحة، بعد نوع المستند مباشرة.',
                'sample' => null,
            ],
            'head' => [
                'label' => '<head>', 'kind' => 'tag',
                'name_en' => 'Page information', 'name_ar' => 'معلومات الصفحة',
                'what_en' => 'Holds information about the page, like its title.',
                'what_ar' => 'يحمل معلومات عن الصفحة، مثل عنوانها.',
                'use_en' => 'Not shown on the page itself.',
                'use_ar' => 'لا يظهر داخل الصفحة نفسها.',
                'sample' => null,
            ],
            'title' => [
                'label' => '<title>', 'kind' => 'tag',
                'name_en' => 'Page title', 'name_ar' => 'عنوان الصفحة',
                'what_en' => 'The name shown on the browser tab.',
                'what_ar' => 'الاسم الذي يظهر على تبويب المتصفح.',
                'use_en' => 'Inside <head>, once per page.',
                'use_ar' => 'داخل <head>، مرة واحدة في الصفحة.',
                'sample' => null,
            ],
            'body' => [
                'label' => '<body>', 'kind' => 'tag',
                'name_en' => 'Page content', 'name_ar' => 'محتوى الصفحة',
                'what_en' => 'Everything people see on the page.',
                'what_ar' => 'كل ما يراه الناس في الصفحة.',
                'use_en' => 'Once per page, after <head>.',
                'use_ar' => 'مرة واحدة في الصفحة، بعد <head>.',
                'sample' => '<p>I am inside the body, so you can see me.</p>',
            ],

            // ───────── HTML content ─────────
            'h1' => [
                'label' => '<h1>', 'kind' => 'tag',
                'name_en' => 'Main heading', 'name_ar' => 'العنوان الرئيسي',
                'what_en' => 'The biggest and most important title of the page.',
                'what_ar' => 'أكبر عنوان في الصفحة وأهمه.',
                'use_en' => 'Once per page.',
                'use_ar' => 'مرة واحدة في الصفحة.',
                'sample' => '<h1>My Website</h1>',
            ],
            'h2' => [
                'label' => '<h2>', 'kind' => 'tag',
                'name_en' => 'Section heading', 'name_ar' => 'عنوان قسم',
                'what_en' => 'A smaller title for a section.',
                'what_ar' => 'عنوان أصغر لقسم من الصفحة.',
                'use_en' => 'For each section under the main title.',
                'use_ar' => 'لكل قسم تحت العنوان الرئيسي.',
                'sample' => '<h2>About me</h2>',
            ],
            'p' => [
                'label' => '<p>', 'kind' => 'tag',
                'name_en' => 'Paragraph', 'name_ar' => 'فقرة',
                'what_en' => 'A block of text.',
                'what_ar' => 'كتلة نص.',
                'use_en' => 'One <p> for each paragraph.',
                'use_ar' => 'وسم <p> لكل فقرة.',
                'sample' => '<p>This is a paragraph of text.</p>',
            ],
            'a' => [
                'label' => '<a>', 'kind' => 'tag',
                'name_en' => 'Link', 'name_ar' => 'رابط',
                'what_en' => 'Takes the visitor to another page when clicked.',
                'what_ar' => 'ينقل الزائر إلى صفحة أخرى عند الضغط عليه.',
                'use_en' => 'Needs an href attribute with the address.',
                'use_ar' => 'يحتاج خاصية href فيها العنوان.',
                'sample' => '<a href="#">Click me</a>',
            ],
            'img' => [
                'label' => '<img>', 'kind' => 'tag',
                'name_en' => 'Image', 'name_ar' => 'صورة',
                'what_en' => 'Shows a picture.',
                'what_ar' => 'يعرض صورة.',
                'use_en' => 'Always add alt text. It has no closing tag.',
                'use_ar' => 'أضف دائماً نصاً بديلاً alt. وليس له وسم إغلاق.',
                'sample' => '<img src="missing.jpg" alt="A picture goes here">',
            ],
            'ul' => [
                'label' => '<ul>', 'kind' => 'tag',
                'name_en' => 'Bulleted list', 'name_ar' => 'قائمة نقطية',
                'what_en' => 'A list with bullet points.',
                'what_ar' => 'قائمة بنقاط.',
                'use_en' => 'Holds <li> items.',
                'use_ar' => 'تحتوي عناصر <li>.',
                'sample' => '<ul><li>One</li><li>Two</li></ul>',
            ],
            'li' => [
                'label' => '<li>', 'kind' => 'tag',
                'name_en' => 'List item', 'name_ar' => 'عنصر قائمة',
                'what_en' => 'One row inside a list.',
                'what_ar' => 'سطر واحد داخل القائمة.',
                'use_en' => 'Always inside <ul> or <ol>.',
                'use_ar' => 'دائماً داخل <ul> أو <ol>.',
                'sample' => '<ul><li>I am one item</li></ul>',
            ],
            'button' => [
                'label' => '<button>', 'kind' => 'tag',
                'name_en' => 'Button', 'name_ar' => 'زر',
                'what_en' => 'A button people can press.',
                'what_ar' => 'زر يستطيع الناس الضغط عليه.',
                'use_en' => 'Often used together with JavaScript.',
                'use_ar' => 'يُستعمل كثيراً مع JavaScript.',
                'sample' => '<button>Press me</button>',
            ],
            'script' => [
                'label' => '<script>', 'kind' => 'tag',
                'name_en' => 'JavaScript', 'name_ar' => 'جافاسكربت',
                'what_en' => 'Holds or loads JavaScript code.',
                'what_ar' => 'يحمل كود JavaScript أو يستدعيه.',
                'use_en' => 'Usually at the end of <body>.',
                'use_ar' => 'غالباً في نهاية <body>.',
                'sample' => null,
            ],
            'link' => [
                'label' => '<link>', 'kind' => 'tag',
                'name_en' => 'File link', 'name_ar' => 'ربط ملف',
                'what_en' => 'Connects an outside file, like a CSS file, to the page.',
                'what_ar' => 'يربط ملفاً خارجياً، مثل ملف CSS، بالصفحة.',
                'use_en' => 'Inside <head>. It has no closing tag.',
                'use_ar' => 'داخل <head>. وليس له وسم إغلاق.',
                'sample' => null,
            ],

            // ───────── CSS ─────────
            'css-selector' => [
                'label' => 'h1 { }', 'kind' => 'css',
                'name_en' => 'Selector', 'name_ar' => 'المحدد',
                'what_en' => 'Chooses which elements to style.',
                'what_ar' => 'يختار أي العناصر نريد تنسيقها.',
                'use_en' => 'Written before the curly braces.',
                'use_ar' => 'يُكتب قبل الأقواس المعقوفة.',
                'sample' => '<style>h1{color:#502D55}</style><h1>Styled</h1><p>Not styled</p>',
            ],
            'css-property' => [
                'label' => 'color:', 'kind' => 'css',
                'name_en' => 'Property', 'name_ar' => 'الخاصية',
                'what_en' => 'What you want to change: color, size, spacing...',
                'what_ar' => 'ما تريد تغييره: اللون أو الحجم أو المسافة...',
                'use_en' => 'Written before the colon.',
                'use_ar' => 'تُكتب قبل النقطتين.',
                'sample' => '<style>p{font-size:22px}</style><p>I am bigger</p>',
            ],
            'css-color' => [
                'label' => 'color', 'kind' => 'css',
                'name_en' => 'Text color', 'name_ar' => 'لون النص',
                'what_en' => 'Sets the color of the text.',
                'what_ar' => 'يحدد لون النص.',
                'use_en' => 'Use a name like red or a code like #502D55.',
                'use_ar' => 'استخدم اسماً مثل red أو كوداً مثل #502D55.',
                'sample' => '<style>h1{color:#502D55}</style><h1>Purple title</h1>',
            ],
            'css-font-size' => [
                'label' => 'font-size', 'kind' => 'css',
                'name_en' => 'Text size', 'name_ar' => 'حجم النص',
                'what_en' => 'Sets how big the text is.',
                'what_ar' => 'يحدد حجم النص.',
                'use_en' => 'Usually in px (pixels).',
                'use_ar' => 'غالباً بوحدة px (بكسل).',
                'sample' => '<style>p{font-size:24px}</style><p>Bigger text</p>',
            ],
            'css-background' => [
                'label' => 'background', 'kind' => 'css',
                'name_en' => 'Background', 'name_ar' => 'الخلفية',
                'what_en' => 'Sets the color behind an element.',
                'what_ar' => 'يحدد اللون خلف العنصر.',
                'use_en' => 'Fills the element box, not the whole page.',
                'use_ar' => 'يملأ صندوق العنصر، مو الصفحة كلها.',
                'sample' => '<style>p{background:#F6DBC0}</style><p>Colored background</p>',
            ],
        ];
    }

    /**
     * One tag in the current language (falls back to English).
     *
     * @return array{key: string, label: string, kind: string, name: string, what: string, use: string, sample: ?string}|null
     */
    public static function forLocale(string $key, ?string $locale = null): ?array
    {
        $tag = self::all()[$key] ?? null;

        if ($tag === null) {
            return null;
        }

        $locale ??= app()->getLocale();

        $pick = static fn (string $field): string => filled($tag["{$field}_{$locale}"] ?? null)
            ? $tag["{$field}_{$locale}"]
            : $tag["{$field}_en"];

        return [
            'key' => $key,
            'label' => $tag['label'],
            'kind' => $tag['kind'],
            'name' => $pick('name'),
            'what' => $pick('what'),
            'use' => $pick('use'),
            'sample' => $tag['sample'],
        ];
    }
}
