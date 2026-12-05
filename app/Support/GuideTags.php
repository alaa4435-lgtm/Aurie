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

            'section' => [
                'label' => '<section>', 'kind' => 'tag',
                'name_en' => 'Section', 'name_ar' => 'القسم',
                'what_en' => 'Groups one part of the page, like the hero or the projects.',
                'what_ar' => 'يجمع جزء واحد من الصفحة، مثل الـ hero أو المشاريع.',
                'use_en' => 'Give it a class or an id so CSS and links can find it.',
                'use_ar' => 'أعطه class أو id عشان CSS والروابط يلقونه.',
                'sample' => '<section style="background:#F8F4E9;padding:8px"><h3 style="margin:0">My part</h3></section>',
            ],
            'nav' => [
                'label' => '<nav>', 'kind' => 'tag',
                'name_en' => 'Navigation', 'name_ar' => 'التنقل',
                'what_en' => 'Holds the main links of the page.',
                'what_ar' => 'يحمل الروابط الرئيسية للصفحة.',
                'use_en' => 'Put the menu links inside it.',
                'use_ar' => 'ضع روابط القائمة بداخله.',
                'sample' => '<nav><a href="#">Home</a> | <a href="#">About</a></nav>',
            ],
            'class' => [
                'label' => 'class', 'kind' => 'tag',
                'name_en' => 'Class', 'name_ar' => 'الكلاس',
                'what_en' => 'A name you give to elements so CSS can style them.',
                'what_ar' => 'اسم تعطيه للعناصر عشان CSS ينسقها.',
                'use_en' => 'Many elements can share the same class.',
                'use_ar' => 'عناصر كثيرة تقدر تشترك في نفس الـ class.',
                'sample' => '<style>.big{font-size:24px;color:#935073}</style><p class="big">Styled by its class</p>',
            ],
            'id' => [
                'label' => 'id', 'kind' => 'tag',
                'name_en' => 'ID', 'name_ar' => 'المعرّف',
                'what_en' => 'A unique name for one element in the page.',
                'what_ar' => 'اسم فريد لعنصر واحد في الصفحة.',
                'use_en' => 'Links like #about and JavaScript find the element by it.',
                'use_ar' => 'الروابط مثل #about وJavaScript تلقى العنصر بواسطته.',
                'sample' => '<p id="about">I am the element with id="about"</p>',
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
            'css-display-flex' => [
                'label' => 'display: flex', 'kind' => 'css',
                'name_en' => 'Flexbox', 'name_ar' => 'فليكس بوكس',
                'what_en' => 'Puts the children of an element in one row.',
                'what_ar' => 'يحط أبناء العنصر في صف واحد.',
                'use_en' => 'Write it on the parent, not on the children.',
                'use_ar' => 'اكتبه على الأب، مو على الأبناء.',
                'sample' => '<style>.r{display:flex;gap:8px}.r span{background:#F6DBC0;padding:6px}</style><div class="r"><span>1</span><span>2</span><span>3</span></div>',
            ],
            'css-justify-content' => [
                'label' => 'justify-content', 'kind' => 'css',
                'name_en' => 'Spread along the row', 'name_ar' => 'التوزيع على الصف',
                'what_en' => 'Decides where the free space goes in a flex row.',
                'what_ar' => 'يحدد وين تروح المساحة الفاضية في صف flex.',
                'use_en' => 'space-between sends the first and last items to the ends.',
                'use_ar' => 'space-between يرسل أول وآخر عنصر للطرفين.',
                'sample' => '<style>.r{display:flex;justify-content:space-between;border:1px dashed #935073}.r span{background:#F6DBC0;padding:6px}</style><div class="r"><span>A</span><span>B</span></div>',
            ],
            'css-align-items' => [
                'label' => 'align-items', 'kind' => 'css',
                'name_en' => 'Align across the row', 'name_ar' => 'المحاذاة عمودياً',
                'what_en' => 'Lines the items up vertically inside a flex row.',
                'what_ar' => 'يصف العناصر عمودياً داخل صف flex.',
                'use_en' => 'center puts them in the middle.',
                'use_ar' => 'center يحطهم في المنتصف.',
                'sample' => '<style>.r{display:flex;align-items:center;gap:8px}.r span{background:#F6DBC0;padding:4px}</style><div class="r"><span>Small</span><span style="padding:12px">Tall</span></div>',
            ],
            'css-gap' => [
                'label' => 'gap', 'kind' => 'css',
                'name_en' => 'Gap', 'name_ar' => 'المسافة بين العناصر',
                'what_en' => 'Space between the items of a flex or grid box.',
                'what_ar' => 'مسافة بين عناصر صندوق flex أو grid.',
                'use_en' => 'Easier than margins on every item.',
                'use_ar' => 'أسهل من وضع margin على كل عنصر.',
                'sample' => '<style>.r{display:flex;gap:24px}.r span{background:#F6DBC0;padding:6px}</style><div class="r"><span>1</span><span>2</span><span>3</span></div>',
            ],
            'css-list-style' => [
                'label' => 'list-style', 'kind' => 'css',
                'name_en' => 'List style', 'name_ar' => 'شكل اللائحة',
                'what_en' => 'Controls the bullets of a list.',
                'what_ar' => 'يتحكم في نقاط اللائحة.',
                'use_en' => 'none removes them.',
                'use_ar' => 'none يشيلها.',
                'sample' => '<style>ul{list-style:none;padding:0;margin:0}</style><ul><li>No bullet</li><li>No bullet</li></ul>',
            ],
            'css-padding' => [
                'label' => 'padding', 'kind' => 'css',
                'name_en' => 'Padding', 'name_ar' => 'المسافة الداخلية',
                'what_en' => 'Space inside the box, between the edge and the content.',
                'what_ar' => 'مسافة داخل الصندوق بين الحافة والمحتوى.',
                'use_en' => 'Two numbers mean top/bottom then left/right.',
                'use_ar' => 'رقمين معناها فوق/تحت ثم يمين/يسار.',
                'sample' => '<style>.b{background:#F6DBC0;padding:8px 40px;display:inline-block}</style><div class="b">Padding inside</div>',
            ],
            'css-text-decoration' => [
                'label' => 'text-decoration', 'kind' => 'css',
                'name_en' => 'Text decoration', 'name_ar' => 'زخرفة النص',
                'what_en' => 'Adds or removes lines on text, like the link underline.',
                'what_ar' => 'يضيف أو يشيل خطوط على النص، مثل خط الرابط.',
                'use_en' => 'none removes the underline.',
                'use_ar' => 'none يشيل الخط التحتي.',
                'sample' => '<style>.n{text-decoration:none}</style><a href="#">A normal link</a> <a class="n" href="#">No underline</a>',
            ],
            'css-text-align' => [
                'label' => 'text-align', 'kind' => 'css',
                'name_en' => 'Text align', 'name_ar' => 'محاذاة النص',
                'what_en' => 'Moves the text to the start, the middle or the end of its box.',
                'what_ar' => 'ينقل النص لبداية صندوقه أو وسطه أو نهايته.',
                'use_en' => 'Use center to put the text in the middle.',
                'use_ar' => 'استخدم center عشان النص يكون في الوسط.',
                'sample' => '<p style="text-align:center;background:#F8F4E9;padding:6px">In the middle</p>',
            ],
            'css-margin' => [
                'label' => 'margin', 'kind' => 'css',
                'name_en' => 'Margin', 'name_ar' => 'المسافة الخارجية',
                'what_en' => 'Space outside the box, between it and its neighbours.',
                'what_ar' => 'مسافة خارج الصندوق، بينه وبين اللي جنبه.',
                'use_en' => 'Three numbers mean top, left/right, then bottom.',
                'use_ar' => 'ثلاث أرقام معناها فوق، يمين/يسار، ثم تحت.',
                'sample' => '<style>.m{background:#F6DBC0;margin:0 0 16px;padding:4px}</style><div class="m">Box one</div><div class="m">Box two</div>',
            ],
            'css-border-radius' => [
                'label' => 'border-radius', 'kind' => 'css',
                'name_en' => 'Round corners', 'name_ar' => 'الزوايا المدورة',
                'what_en' => 'Rounds the corners of a box.',
                'what_ar' => 'يدوّر زوايا الصندوق.',
                'use_en' => 'A bigger number gives rounder corners.',
                'use_ar' => 'الرقم الأكبر يعطي زوايا أكثر استدارة.',
                'sample' => '<div style="display:inline-block;background:#502D55;color:white;padding:8px 20px;border-radius:8px">Rounded</div>',
            ],
            'css-hover' => [
                'label' => ':hover', 'kind' => 'css',
                'name_en' => 'Hover', 'name_ar' => 'عند مرور الفأرة',
                'what_en' => 'Styles an element only while the mouse is on it.',
                'what_ar' => 'ينسق العنصر فقط وقت ما تكون الفأرة عليه.',
                'use_en' => 'Write it after the selector, like a:hover.',
                'use_ar' => 'اكتبه بعد المحدد، مثل a:hover.',
                'sample' => '<style>.h{padding:6px 10px;background:#F8F4E9;display:inline-block}.h:hover{background:#935073;color:white}</style><div class="h">Move the mouse here</div>',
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
