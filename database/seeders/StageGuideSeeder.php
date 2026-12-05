<?php

namespace Database\Seeders;

use App\Models\Stage;
use App\Models\StageGuide;
use App\Models\StageResource;
use App\Models\Template;
use Illuminate\Database\Seeder;

/**
 * Guide content for every guide step (Stage 0 + each template part).
 * Run after StageSeeder. Idempotent: guides by stage_id, resources by stage_id + url.
 */
class StageGuideSeeder extends Seeder
{
    private const MDN = 'https://developer.mozilla.org/en-US/docs/';

    /** The navbar the CSS lessons of the portfolio navbar guide style in their result. */
    private const NAVBAR_HTML = <<<'HTML'
<nav>
  <span class="logo">Sara</span>
  <ul>
    <li><a href="#about">About</a></li>
    <li><a href="#projects">Projects</a></li>
    <li><a href="#contact">Contact</a></li>
  </ul>
</nav>
HTML;

    private const HERO_HTML = <<<'HTML'
<section class="hero">
  <h1>Hi, I am Sara</h1>
  <p>I design simple websites.</p>
  <a class="btn" href="#projects">See my work</a>
</section>
HTML;

    public function run(): void
    {
        $stageZero = Stage::query()
            ->whereNull('template_id')
            ->where('slug', 'intro-web-dev-guide')
            ->firstOrFail();

        $this->seedGuide($stageZero, $this->stageZero());

        foreach ($this->templateGuides() as $templateSlug => $parts) {
            $template = Template::where('slug', $templateSlug)->firstOrFail();

            foreach ($parts as $part => $content) {
                $stage = Stage::query()
                    ->where('template_id', $template->id)
                    ->where('slug', "{$part}-guide")
                    ->firstOrFail();

                $this->seedGuide($stage, $content);
            }
        }
    }

    /**
     * @param  array{guide: array<string, mixed>, resources: list<array{title_en: string, title_ar: string, url: string, type: string}>}  $content
     */
    private function seedGuide(Stage $stage, array $content): void
    {
        StageGuide::updateOrCreate(['stage_id' => $stage->id], $content['guide']);

        foreach ($content['resources'] as $index => $resource) {
            StageResource::updateOrCreate(
                ['stage_id' => $stage->id, 'url' => $resource['url']],
                $resource + ['sort_order' => $index + 1],
            );
        }
    }

    /**
     * @return array{guide: array<string, mixed>, resources: list<array<string, string>>}
     */
    private function stageZero(): array
    {
        return [
            'guide' => [
                'objective_en' => 'Understand what HTML, CSS and JavaScript do, and build your first web page.',
                'objective_ar' => 'تفهم وش يسوي HTML وCSS وJavaScript، وتبني أول صفحة ويب لك.',
                'concepts_en' => [
                    'HTML is the structure of the page.',
                    'CSS is the style of the page.',
                    'JavaScript is the behavior of the page.',
                    'Three files work together: index.html, style.css and script.js.',
                ],
                'concepts_ar' => [
                    'HTML هو هيكل الصفحة.',
                    'CSS هو شكل الصفحة.',
                    'JavaScript هو سلوك الصفحة.',
                    'ثلاثة ملفات تشتغل معاً: index.html وstyle.css وscript.js.',
                ],
                'requirements_en' => [
                    'In the HTML tab, write a page with a <title>, one <h1> and one <p>.',
                    'In the CSS tab, give the h1 a color.',
                    'In the JavaScript tab, use code to change the text of the h1.',
                    'Check all three changes in the preview.',
                ],
                'requirements_ar' => [
                    'في تبويب HTML اكتب صفحة فيها <title> وعنوان <h1> واحد وفقرة <p>.',
                    'في تبويب CSS أعطِ الـ h1 لوناً.',
                    'في تبويب JavaScript غيّر نص الـ h1 بالكود.',
                    'تأكد من التغييرات الثلاثة في المعاينة.',
                ],
                'examples' => null,
                'illustrations' => ['element-anatomy', 'html-css-js'],
                'lessons' => [
                    // 1
                    $this->lesson(
                        title: ['The skeleton of a web page', 'هيكل صفحة الويب'],
                        intro: [
                            'Every web page starts with the same skeleton. You write it once, then fill it with your content.',
                            'كل صفحة ويب تبدأ بنفس الهيكل. تكتبه مرة وحدة وبعدين تملاه بمحتواك.',
                        ],
                        tags: ['doctype', 'html', 'head', 'title', 'body'],
                        language: 'html',
                        code: "<!DOCTYPE html>\n<html>\n  <head>\n    <title>My first page</title>\n  </head>\n  <body>\n    <h1>Hello!</h1>\n  </body>\n</html>",
                        explain: [
                            ['<!DOCTYPE html>', 'Tells the browser: "this is a modern HTML page".', 'يخبر المتصفح: "هذه صفحة HTML حديثة".'],
                            ['<html> ... </html>', 'Wraps everything. The whole page lives inside it.', 'يحتوي كل شي. الصفحة كلها داخله.'],
                            ['<head> ... </head>', 'Information about the page. People do not see it on the page.', 'معلومات عن الصفحة. الناس ما يشوفونها داخل الصفحة.'],
                            ['<title>', 'The name shown on the browser tab.', 'الاسم اللي يظهر على تبويب المتصفح.'],
                            ['<body> ... </body>', 'Everything people see on the page goes here.', 'كل شي يشوفه الناس في الصفحة يكون هنا.'],
                        ],
                        logic: [
                            'Think of the page as a house. <html> is the whole building. <head> is the paperwork about the house (its name and settings). <body> is the rooms people actually walk into. The browser reads from the top and builds the page from what is inside <body>.',
                            'تخيّل الصفحة بيت. <html> هو المبنى كله. <head> هو أوراق البيت (اسمه وإعداداته). <body> هو الغرف اللي يدخلها الناس فعلاً. المتصفح يقرأ من فوق، ويبني الصفحة من اللي داخل <body>.',
                        ],
                        try: [
                            'In your own file, change the text inside <title> and look at the browser tab. Then change the text inside <h1>.',
                            'في ملفك أنت، غيّر النص داخل <title> وشوف تبويب المتصفح. وبعدها غيّر النص داخل <h1>.',
                        ],
                    ),

                    // 2
                    $this->lesson(
                        title: ['Your first heading', 'أول عنوان لك'],
                        intro: [
                            'A heading is the title of a page or a section. HTML has six sizes, from <h1> (biggest) to <h6> (smallest).',
                            'العنوان هو اسم الصفحة أو القسم. في HTML ست أحجام، من <h1> (الأكبر) إلى <h6> (الأصغر).',
                        ],
                        tags: ['h1', 'h2'],
                        language: 'html',
                        code: "<h1>My Website</h1>\n<h2>About me</h2>",
                        explain: [
                            ['<h1>', 'The opening tag. It tells the browser: "a big title starts here".', 'وسم البداية. يقول للمتصفح: "هنا يبدأ عنوان كبير".'],
                            ['My Website', 'The content: the text people will read.', 'المحتوى: النص اللي بيقراه الناس.'],
                            ['</h1>', 'The closing tag. The slash / means "the title ends here".', 'وسم النهاية. العلامة / تعني "هنا ينتهي العنوان".'],
                            ['<h2>', 'A smaller title, used for a section under the main title.', 'عنوان أصغر، نستعمله لقسم تحت العنوان الرئيسي.'],
                        ],
                        logic: [
                            'The browser reads your file from top to bottom, one tag at a time. When it meets <h1> it starts a big title, and everything after it belongs to that title until it meets </h1>. Then it moves on to the next line.',
                            'المتصفح يقرأ ملفك من فوق لتحت، وسماً وسماً. لما يشوف <h1> يبدأ عنوان كبير، وكل شي بعده يعتبر جزء من العنوان لين يوصل </h1>. وبعدين ينتقل للسطر اللي بعده.',
                        ],
                        try: [
                            'Change "My Website" to your name and look at the result.',
                            'بدّل "My Website" باسمك وشوف النتيجة.',
                        ],
                    ),

                    // 3
                    $this->lesson(
                        title: ['Paragraphs', 'الفقرات'],
                        intro: [
                            'Use <p> for normal text. Each paragraph gets its own <p>.',
                            'استعمل <p> للنص العادي. كل فقرة لها <p> خاص بها.',
                        ],
                        tags: ['p'],
                        language: 'html',
                        code: "<h1>My Website</h1>\n<p>Welcome! This is my first paragraph.</p>\n<p>A second paragraph starts on a new line.</p>",
                        explain: [
                            ['<p>', 'Starts a paragraph.', 'يبدأ فقرة.'],
                            ['Welcome! This is my first paragraph.', 'The text people read.', 'النص اللي يقراه الناس.'],
                            ['</p>', 'Ends the paragraph.', 'ينهي الفقرة.'],
                            ['second <p>', 'A new paragraph. The browser adds a small gap before it.', 'فقرة جديدة. المتصفح يضيف مسافة صغيرة قبلها.'],
                        ],
                        logic: [
                            'Each <p> is one block of text. The browser ignores extra spaces and empty lines you type in the code, so pressing Enter twice does not make a new paragraph. To start a new paragraph you need a new <p>.',
                            'كل <p> كتلة نص وحدة. المتصفح يتجاهل المسافات الزايدة والأسطر الفاضية اللي تكتبها في الكود، فلو ضغطت Enter مرتين ما تصير فقرة جديدة. لازم تكتب <p> جديد.',
                        ],
                        try: [
                            'Add a third paragraph about your hobby.',
                            'أضف فقرة ثالثة عن هوايتك.',
                        ],
                    ),

                    // 4
                    $this->lesson(
                        title: ['Links and attributes', 'الروابط والخصائص'],
                        intro: [
                            'A link takes the visitor to another page. It is the first tag we meet that needs an attribute.',
                            'الرابط ينقل الزائر لصفحة ثانية. وهو أول وسم نقابله يحتاج خاصية (Attribute).',
                        ],
                        tags: ['a'],
                        language: 'html',
                        code: '<a href="https://developer.mozilla.org">Visit MDN</a>',
                        explain: [
                            ['<a', 'The link tag (a is short for "anchor").', 'وسم الرابط (حرف a اختصار anchor أي "مرساة").'],
                            ['href="..."', 'An attribute. It says where the link goes.', 'خاصية (Attribute). تحدد وين يودّي الرابط.'],
                            ['Visit MDN', 'The text people see and click.', 'النص اللي يشوفه الناس ويضغطون عليه.'],
                            ['</a>', 'Ends the link.', 'ينهي الرابط.'],
                        ],
                        logic: [
                            'An attribute is extra information inside the opening tag, written as name="value". Here the name is href, which means "where to go", and the value is the address. The text between the tags is what people see and click.',
                            'الخاصية (Attribute) معلومة إضافية داخل وسم البداية، وتُكتب هكذا name="value". هنا الاسم href ومعناها "وين نروح"، والقيمة هي العنوان. والنص بين الوسمين هو اللي يشوفه الناس ويضغطون عليه.',
                        ],
                        try: [
                            'Change the address to a website you like, and the text to match.',
                            'غيّر العنوان لموقع تحبه، وغيّر النص ليناسبه.',
                        ],
                    ),

                    // 6
                    $this->lesson(
                        title: ['Your first style with CSS', 'أول تنسيق لك بـ CSS'],
                        intro: [
                            'CSS changes how things look. A CSS rule has three parts: who to style, what to change, and how.',
                            'CSS يغيّر شكل الأشياء. قاعدة CSS لها ثلاثة أجزاء: من نريد تنسيقه، وما الذي نغيّره، وكيف.',
                        ],
                        tags: ['css-selector', 'css-property', 'css-color'],
                        language: 'css',
                        code: "h1 {\n  color: #502D55;\n}",
                        explain: [
                            ['h1', 'The selector: which elements to style.', 'المحدد (Selector): أي العناصر نريد تنسيقها.'],
                            ['{ }', 'The curly braces hold the style rules.', 'الأقواس المعقوفة تحمل قواعد التنسيق.'],
                            ['color', 'The property: what to change.', 'الخاصية (Property): ما الذي نغيّره.'],
                            ['#502D55', 'The value: how to change it. This is a purple color code.', 'القيمة (Value): كيف نغيّره. هذا كود لون بنفسجي.'],
                            [';', 'Ends this line of style.', 'ينهي سطر التنسيق.'],
                        ],
                        logic: [
                            'CSS reads like a sentence: "For every h1, make the color purple." The selector chooses who, the property chooses what to change, and the value chooses how. The paragraph did not change, because the selector only picked h1.',
                            'CSS يُقرأ كجملة: "لكل h1، خلّي اللون بنفسجي". المحدد يختار مين، والخاصية تختار شنو نغيّر، والقيمة تختار كيف. الفقرة ما تغيّرت لأن المحدد اختار h1 بس.',
                        ],
                        try: [
                            'Change #502D55 to red, then to blue.',
                            'غيّر #502D55 إلى red ثم إلى blue.',
                        ],
                        compare: true,
                        previewHtml: "<h1>My Website</h1>\n<p>A paragraph.</p>",
                    ),

                    // 8
                    $this->lesson(
                        title: ['Making the page react with JavaScript', 'تخلي الصفحة تتفاعل بـ JavaScript'],
                        intro: [
                            'JavaScript changes the page when something happens, like a click. Here a button changes the heading.',
                            'JavaScript يغيّر الصفحة لما يصير شي، مثل ضغطة. هنا زر يغيّر العنوان.',
                        ],
                        tags: ['button', 'script'],
                        language: 'html',
                        code: "<h1 id=\"title\">Hello</h1>\n<button id=\"btn\">Click me</button>\n\n<script>\n  const title = document.getElementById('title');\n  const btn = document.getElementById('btn');\n\n  btn.addEventListener('click', function () {\n    title.textContent = 'You clicked!';\n  });\n</script>",
                        explain: [
                            ['<h1 id="title">', 'The id gives this heading a name, so JavaScript can find it.', 'الـ id يعطي العنوان اسماً عشان JavaScript يلقاه.'],
                            ['<button id="btn">', 'A button, also with a name.', 'زر، وله اسم كذلك.'],
                            ['<script> ... </script>', 'JavaScript code lives between these tags.', 'كود JavaScript يكون بين هذين الوسمين.'],
                            ["const title = document.getElementById('title');", 'Finds the heading by its id and saves it under the name title.', 'يدور على العنوان بالـ id ويحفظه تحت اسم title.'],
                            ["btn.addEventListener('click', function () { ... });", '"When the button is clicked, run the code inside."', '"لما الزر ينضغط، نفّذ الكود اللي بداخله".'],
                            ["title.textContent = 'You clicked!';", 'Replaces the text of the heading.', 'يستبدل نص العنوان.'],
                        ],
                        logic: [
                            'JavaScript waits. First it finds the heading and the button. Then it says: "When someone clicks the button, run this small piece of code." That code replaces the heading text. Nothing happens until the click. That is what makes a page interactive.',
                            'JavaScript ينتظر. أول شي يلقى العنوان والزر. وبعدين يقول: "لما أحد يضغط الزر، نفّذ هذا الكود الصغير". والكود يستبدل نص العنوان. ما يصير شي لين الضغطة. وهذا اللي يخلي الصفحة تتفاعل.',
                        ],
                        try: [
                            'Change "You clicked!" to your own message and press the button.',
                            'غيّر "You clicked!" لرسالة من عندك واضغط الزر.',
                        ],
                    ),

                    // 9
                    $this->lesson(
                        title: ['Bonus: connecting three files on your computer', 'إضافة: ربط ثلاثة ملفات على جهازك'],
                        intro: [
                            'Aurie combines your work for you, but on a real project you keep structure, style and behavior in three separate files. Two special lines connect them.',
                            'منصة Aurie تجمع شغلك عنك، لكن في أي مشروع حقيقي تحفظ الهيكل والشكل والسلوك في ثلاث ملفات منفصلة. وسطران خاصان يربطونها.',
                        ],
                        tags: ['link', 'script'],
                        language: 'html',
                        code: "<head>\n  <link rel=\"stylesheet\" href=\"style.css\">\n</head>\n<body>\n  <h1>My page</h1>\n  <script src=\"script.js\"></script>\n</body>",
                        explain: [
                            ['<link rel="stylesheet" href="style.css">', 'Tells the browser to load the style.css file as the page style.', 'يخبر المتصفح أن يحمّل ملف style.css كتنسيق للصفحة.'],
                            ['rel="stylesheet"', 'What kind of file it is: a style sheet.', 'نوع الملف: ورقة أنماط (stylesheet).'],
                            ['href="style.css"', 'The name of the file to load.', 'اسم الملف المراد تحميله.'],
                            ['<script src="script.js"></script>', 'Loads the JavaScript file. It sits at the end of <body> so the page content shows first.', 'يحمّل ملف JavaScript. يكون في آخر <body> عشان محتوى الصفحة يظهر أول.'],
                        ],
                        logic: [
                            'Instead of writing everything in one file, we split the work: index.html is the structure, style.css is the look, and script.js is the behavior. The browser opens index.html, sees these two lines, and goes to fetch the other two files. If a file name is spelled wrong, nothing happens, so check the spelling.',
                            'بدل ما نكتب كل شي في ملف واحد، نقسّم الشغل: index.html هو الهيكل، وstyle.css هو الشكل، وscript.js هو السلوك. المتصفح يفتح index.html، ويشوف هذين السطرين، ويروح يجيب الملفين الثانيين. لو اسم الملف مكتوب غلط ما يصير شي، فراجع الإملاء.',
                        ],
                        try: [
                            'Optional, on your own computer: create the three files in one folder, connect them like this, and open index.html in your browser.',
                            'اختياري، على جهازك: اعمل الثلاث ملفات في مجلد واحد، واربطهم بهذا الشكل، وافتح index.html في المتصفح.',
                        ],
                        preview: false,
                    ),
                ],
                'estimated_minutes' => 30,
            ],
            'resources' => [
                $this->video('Traversy Media: HTML crash course for absolute beginners', 'Traversy Media: دورة HTML سريعة للمبتدئين تماماً', 'UB1O30fR-EE'),
                $this->resource('MDN: Getting started with HTML', 'MDN: البداية مع HTML', 'Learn/HTML/Introduction_to_HTML/Getting_started'),
                $this->resource('MDN: What is CSS?', 'MDN: ما هو CSS؟', 'Learn/CSS/First_steps/What_is_CSS'),
                $this->resource('MDN: What is JavaScript?', 'MDN: ما هو JavaScript؟', 'Learn/JavaScript/First_steps/What_is_JavaScript'),
            ],
        ];
    }

    /**
     * @return array<string, array<string, array{guide: array<string, mixed>, resources: list<array<string, string>>}>>
     */
    private function templateGuides(): array
    {
        return [
            'portfolio' => [
                'navbar' => $this->lessonsGuide(
                    objective: ['Build the bar at the top of your portfolio that takes visitors to each section.', 'تبني الشريط أعلى معرض أعمالك الذي ينقل الزائر إلى كل قسم.'],
                    concepts: [
                        ['<nav> holds the menu links.', 'العنصر <nav> يحمل روابط القائمة.'],
                        ['A link that starts with # jumps inside the same page.', 'الرابط اللي يبدأ بـ # ينقلك داخل نفس الصفحة.'],
                        ['Flexbox puts items in one row.', 'Flexbox يضع العناصر في صف واحد.'],
                        [':hover styles a link while the mouse is on it.', ':hover ينسّق الرابط وقت ما الفأرة فوقه.'],
                    ],
                    requirements: [
                        ['In the HTML tab, build a <nav> with your name (class="logo") and links to #about, #projects and #contact.', 'في تبويب HTML ابنِ <nav> فيه اسمك (class="logo") وروابط إلى #about و#projects و#contact.'],
                        ['In the CSS tab, put the logo and the links on one row and remove the bullets.', 'في تبويب CSS ضع الشعار والروابط في صف واحد وأزل النقاط.'],
                        ['Give the bar a background color and padding.', 'أعطِ الشريط لون خلفية ومسافة داخلية (padding).'],
                        ['Change the link color on :hover.', 'غيّر لون الرابط عند :hover.'],
                    ],
                    lessons: [
                        // 1
                        $this->lesson(
                            title: ['A menu with links', 'قائمة فيها روابط'],
                            intro: [
                                'The menu is a <nav> with links inside. Each link is an <a>.',
                                'القائمة هي <nav> بداخله روابط. وكل رابط هو <a>.',
                            ],
                            tags: ['nav', 'a', 'id'],
                            language: 'html',
                            code: <<<'CODE'
<nav>
  <a href="#about">About</a>
  <a href="#projects">Projects</a>
  <a href="#contact">Contact</a>
</nav>
CODE,
                            explain: [
                                ['<nav>', 'Holds the menu links.', 'يحمل روابط القائمة.'],
                                ['href="#about"', 'Jumps to the part of the page with id="about".', 'ينقلك للجزء اللي له id="about" في الصفحة.'],
                                ['About', 'The word the visitor clicks.', 'الكلمة اللي يضغطها الزائر.'],
                            ],
                            logic: [
                                'The sections with these ids come in the next stages, so for now the links do not move. That is normal.',
                                'الأقسام اللي لها هذي الـ id تجي في المراحل الجاية، فالحين الروابط ما تتحرك. وهذا طبيعي.',
                            ],
                            try: [
                                'Add a fourth link.',
                                'أضف رابط رابع.',
                            ],
                        ),

                        // 2
                        $this->lesson(
                            title: ['A list and a class', 'قائمة وclass'],
                            intro: [
                                'Put the links in a list, and give your name a class so CSS can find it.',
                                'حط الروابط في لائحة، وأعطِ اسمك class عشان CSS يلقاه.',
                            ],
                            tags: ['nav', 'ul', 'li', 'class', 'a'],
                            language: 'html',
                            code: <<<'CODE'
<nav>
  <span class="logo">Sara</span>
  <ul>
    <li><a href="#about">About</a></li>
    <li><a href="#projects">Projects</a></li>
    <li><a href="#contact">Contact</a></li>
  </ul>
</nav>
CODE,
                            explain: [
                                ['class="logo"', 'A name CSS can use.', 'اسم يقدر CSS يستخدمه.'],
                                ['<ul>', 'The list.', 'اللائحة.'],
                                ['<li>', 'One item of the list.', 'عنصر واحد من اللائحة.'],
                            ],
                            logic: [
                                'Many elements can share one class, and one CSS rule then styles them all.',
                                'عناصر كثيرة تقدر تشترك في class واحد، وقاعدة CSS وحدة تنسقها كلها.',
                            ],
                            try: [
                                'Write your own name in the logo.',
                                'اكتب اسمك في الشعار.',
                            ],
                        ),

                        // 3
                        $this->lesson(
                            title: ['One row with Flexbox', 'صف واحد بـ Flexbox'],
                            intro: [
                                'display: flex puts the logo and the links side by side.',
                                'display: flex يحط الشعار والروابط جنب بعض.',
                            ],
                            tags: ['css-selector', 'css-display-flex', 'css-justify-content', 'css-align-items', 'css-gap', 'css-list-style'],
                            language: 'css',
                            code: <<<'CODE'
nav {
  display: flex;
  justify-content: space-between;
  align-items: center;
}

ul {
  display: flex;
  gap: 20px;
  list-style: none;
}
CODE,
                            explain: [
                                ['display: flex;', 'Children in one row.', 'الأبناء في صف واحد.'],
                                ['justify-content: space-between;', 'Logo at one end, links at the other.', 'الشعار في طرف والروابط في الطرف الثاني.'],
                                ['align-items: center;', 'Lines them up in the middle.', 'يصفّهم في المنتصف.'],
                                ['gap: 20px;', 'Space between the links.', 'مسافة بين الروابط.'],
                                ['list-style: none;', 'Removes the bullets.', 'يشيل النقاط.'],
                            ],
                            logic: [
                                'flex is used twice: the nav is a row (logo + list), and the list is a row (the links).',
                                'استخدمنا flex مرتين: الـ nav صف (الشعار + اللائحة)، واللائحة صف (الروابط).',
                            ],
                            try: [
                                'Change space-between to center.',
                                'غيّر space-between إلى center.',
                            ],
                            compare: true,
                            previewHtml: self::NAVBAR_HTML,
                        ),

                        // 4
                        $this->lesson(
                            title: ['Color and space', 'اللون والمسافة'],
                            intro: [
                                'A dark background, some space inside, and white links.',
                                'خلفية غامقة، مسافة بالداخل، وروابط بيضاء.',
                            ],
                            tags: ['css-background', 'css-padding', 'css-color', 'css-text-decoration'],
                            language: 'css',
                            code: <<<'CODE'
nav {
  background: #2d2a26;
  padding: 16px 32px;
}

a {
  color: white;
  text-decoration: none;
}

.logo {
  color: white;
  font-weight: bold;
}
CODE,
                            explain: [
                                ['background', 'The color behind the bar.', 'اللون خلف الشريط.'],
                                ['padding: 16px 32px;', 'Space inside: top/bottom, then left/right.', 'مسافة بالداخل: فوق/تحت، ثم يمين/يسار.'],
                                ['text-decoration: none;', 'Removes the line under links.', 'يشيل الخط تحت الروابط.'],
                                ['.logo', 'A dot means "the elements with this class".', 'النقطة معناها "العناصر اللي لها هذا الـ class".'],
                            ],
                            logic: [
                                'Light text on a dark background is easy to read.',
                                'النص الفاتح على خلفية غامقة سهل القراءة.',
                            ],
                            try: [
                                'Change the background color.',
                                'غيّر لون الخلفية.',
                            ],
                            compare: true,
                            previewHtml: "<style>\nnav { display:flex; justify-content:space-between; align-items:center; }\nul { display:flex; gap:20px; list-style:none; margin:0; padding:0; }\n</style>\n".self::NAVBAR_HTML,
                        ),

                        // 5
                        $this->lesson(
                            title: ['React to the mouse', 'تفاعل مع الفأرة'],
                            intro: [
                                ':hover changes a link only while the mouse is on it.',
                                ':hover يغيّر الرابط فقط وقت ما الفأرة فوقه.',
                            ],
                            tags: ['css-hover', 'css-color'],
                            language: 'css',
                            code: <<<'CODE'
a:hover {
  color: #f6dbc0;
}
CODE,
                            explain: [
                                ['a:hover', 'A link, while the mouse is on it.', 'رابط، وقت ما الفأرة فوقه.'],
                                ['color: #f6dbc0;', 'Its color during the hover.', 'لونه وقت الـ hover.'],
                            ],
                            logic: [
                                'When the mouse leaves, the link goes back to its normal color by itself.',
                                'لما تطلع الفأرة، يرجع الرابط للونه العادي لحاله.',
                            ],
                            try: [
                                'Pick another hover color.',
                                'اختر لون hover ثاني.',
                            ],
                            previewHtml: "<style>\nnav { display:flex; justify-content:space-between; align-items:center; background:#2d2a26; padding:16px 32px; }\nul { display:flex; gap:20px; list-style:none; margin:0; padding:0; }\na { color:white; text-decoration:none; }\n.logo { color:white; font-weight:bold; }\n</style>\n".self::NAVBAR_HTML,
                        ),
                    ],
                    minutes: 20,
                    resources: [
                        $this->video('Kevin Powell: Create a responsive navigation with no JavaScript', 'Kevin Powell: شريط تنقل متجاوب بدون JavaScript', '8QKOaTYvYUA'),
                        $this->resource('MDN: The nav element', 'MDN: عنصر nav', 'Web/HTML/Element/nav'),
                        $this->resource('MDN: Flexbox basics', 'MDN: أساسيات Flexbox', 'Learn/CSS/CSS_layout/Flexbox'),
                        $this->resource('MDN: :hover', 'MDN: :hover', 'Web/CSS/:hover'),
                    ],
                ),
                'hero' => $this->lessonsGuide(
                    objective: ['Build the first big area visitors see: your name, one sentence and a button.', 'تبني أول مساحة كبيرة يشوفها الزائر: اسمك، جملة، وزر.'],
                    concepts: [
                        ['<section> groups one part of the page.', 'العنصر <section> يجمع جزء واحد من الصفحة.'],
                        ['<h1> is the main title. Use it once per page.', 'العنصر <h1> هو العنوان الرئيسي. استخدمه مرة وحدة في الصفحة.'],
                        ['text-align, font-size and margin shape the text.', 'text-align وfont-size وmargin يشكّلون النص.'],
                        ['A link can look like a button.', 'الرابط يقدر يبان مثل زر.'],
                    ],
                    requirements: [
                        ['In the HTML tab, add a <section class="hero"> with an <h1>, a <p> and a link with class="btn" to #projects.', 'في تبويب HTML أضف <section class="hero"> فيه <h1> و<p> ورابط class="btn" إلى #projects.'],
                        ['In the CSS tab, center the hero text and add space around it.', 'في تبويب CSS خلّي نص الـ hero في الوسط وأضف مسافة حواليه.'],
                        ['Make the h1 bigger than the paragraph.', 'خلّي الـ h1 أكبر من الفقرة.'],
                        ['Style .btn like a button with a :hover color.', 'نسّق .btn مثل زر مع لون عند :hover.'],
                    ],
                    lessons: [
                        // 1
                        $this->lesson(
                            title: ['Name, sentence, button', 'اسم، جملة، زر'],
                            intro: [
                                'The hero says who you are, what you do, and where to click.',
                                'الـ hero يقول من أنت، شنو تسوي، ووين تضغط.',
                            ],
                            tags: ['section', 'h1', 'p', 'a', 'class'],
                            language: 'html',
                            code: <<<'CODE'
<section class="hero">
  <h1>Hi, I am Sara</h1>
  <p>I design simple websites.</p>
  <a class="btn" href="#projects">See my work</a>
</section>
CODE,
                            explain: [
                                ['<section class="hero">', 'One part of the page, with a class for CSS.', 'جزء من الصفحة، مع class لـ CSS.'],
                                ['<h1>', 'The biggest title: your name.', 'أكبر عنوان: اسمك.'],
                                ['<p>', 'One short sentence about you.', 'جملة قصيرة عنك.'],
                                ['class="btn"', 'CSS will turn this link into a button.', 'CSS حيحوّل هذا الرابط لزر.'],
                            ],
                            logic: [
                                'HTML gives the meaning. CSS gives the looks in the next lessons.',
                                'HTML يعطي المعنى. وCSS يعطي الشكل في الدروس الجاية.',
                            ],
                            try: [
                                'Write your own name and sentence.',
                                'اكتب اسمك وجملتك.',
                            ],
                        ),

                        // 2
                        $this->lesson(
                            title: ['Center and size', 'التوسيط والحجم'],
                            intro: [
                                'Center the text, add space, and make the title the biggest.',
                                'وسّط النص، أضف مسافة، وخلّي العنوان الأكبر.',
                            ],
                            tags: ['css-text-align', 'css-padding', 'css-font-size', 'css-margin', 'css-color'],
                            language: 'css',
                            code: <<<'CODE'
.hero {
  text-align: center;
  padding: 40px 20px;
}

.hero h1 {
  font-size: 48px;
  margin: 0 0 12px;
}

.hero p {
  font-size: 20px;
  color: #6e5b70;
}
CODE,
                            explain: [
                                ['text-align: center;', 'Text in the middle.', 'النص في الوسط.'],
                                ['padding: 40px 20px;', 'Space inside the hero.', 'مسافة داخلية حول النص.'],
                                ['.hero h1', 'The h1 inside .hero.', 'عنوان h1 اللي داخل القسم.'],
                                ['font-size: 48px;', 'Bigger number, bigger letters.', 'رقم أكبر، حروف أكبر.'],
                                ['margin: 0 0 12px;', 'Space outside: only 12px under the title.', 'مسافة خارجية: 12px فقط تحت العنوان.'],
                            ],
                            logic: [
                                'Padding is space inside a box. Margin is space outside it.',
                                'الـ padding مسافة داخل الصندوق. والـ margin مسافة خارجه.',
                            ],
                            try: [
                                'Change the h1 size to 64px.',
                                'غيّر حجم الـ h1 إلى 64px.',
                            ],
                            compare: true,
                            previewHtml: self::HERO_HTML,
                        ),

                        // 3
                        $this->lesson(
                            title: ['Make a button', 'اصنع زر'],
                            intro: [
                                'A button is a link with a background, space and round corners.',
                                'الزر هو رابط له خلفية ومسافة وزوايا مدورة.',
                            ],
                            tags: ['css-background', 'css-padding', 'css-border-radius', 'css-hover'],
                            language: 'css',
                            code: <<<'CODE'
.btn {
  display: inline-block;
  background: #502d55;
  color: white;
  padding: 12px 28px;
  border-radius: 8px;
  text-decoration: none;
}

.btn:hover {
  background: #935073;
}
CODE,
                            explain: [
                                ['display: inline-block;', 'Lets the link take padding.', 'يخلي الرابط يقبل padding.'],
                                ['padding: 12px 28px;', 'Big enough to click.', 'كبير كفاية للضغط.'],
                                ['border-radius: 8px;', 'Round corners.', 'زوايا مدورة.'],
                                ['.btn:hover', 'Another color under the mouse.', 'لون ثاني تحت الفأرة.'],
                            ],
                            logic: [
                                'The hover color tells the visitor the button can be clicked.',
                                'لون الـ hover يقول للزائر إن الزر ينضغط.',
                            ],
                            try: [
                                'Change the button background color.',
                                'غيّر لون خلفية الزر.',
                            ],
                            compare: true,
                            previewHtml: "<style>\n.hero { text-align:center; padding:40px 20px; }\n.hero h1 { font-size:48px; margin:0 0 12px; }\n.hero p { font-size:20px; color:#6e5b70; }\n</style>\n".self::HERO_HTML,
                        ),
                    ],
                    minutes: 15,
                    resources: [
                        $this->video('Build a modern portfolio website: the hero section', 'بناء موقع معرض أعمال حديث: القسم الرئيسي', '17mFnovFTQw'),
                        $this->resource('MDN: The section element', 'MDN: عنصر section', 'Web/HTML/Element/section'),
                        $this->resource('MDN: The box model', 'MDN: نموذج الصندوق', 'Learn/CSS/Building_blocks/The_box_model'),
                        $this->resource('MDN: border-radius', 'MDN: border-radius', 'Web/CSS/border-radius'),
                    ],
                ),
                'about' => $this->content(
                    objective: ['Tell visitors about yourself and list the skills you have.', 'تعرّف الزائر بنفسك وتعرض مهاراتك.'],
                    concepts: [
                        ['<section id="about"> is the target of the "About" link.', 'القسم <section id="about"> هو وجهة رابط "من أنا".'],
                        ['<h2> titles each section under the page <h1>.', 'العنوان <h2> يسمّي كل قسم تحت عنوان الصفحة <h1>.'],
                        ['A <ul> list shows your skills one per line.', 'القائمة <ul> تعرض مهاراتك واحدة في كل سطر.'],
                    ],
                    requirements: [
                        ['Give the section id="about".', 'أعطِ القسم id="about".'],
                        ['Write a short paragraph about yourself.', 'اكتب فقرة قصيرة عن نفسك.'],
                        ['List at least three skills.', 'اعرض ثلاث مهارات على الأقل.'],
                        ['Style the skills as small tags.', 'نسّق المهارات على شكل وسوم صغيرة.'],
                    ],
                    examples: [
                        $this->example('About and skills', 'من أنا والمهارات', 'html', "<section id=\"about\">\n  <h2>About me</h2>\n  <p>I'm a student who loves design and code.</p>\n  <ul class=\"skills\">\n    <li>HTML</li>\n    <li>CSS</li>\n    <li>JavaScript</li>\n  </ul>\n</section>"),
                        $this->example('Skills as tags', 'المهارات كوسوم', 'css', ".skills {\n  display: flex;\n  flex-wrap: wrap;\n  gap: 8px;\n  list-style: none;\n}\n\n.skills li {\n  background: #F6DBC0;\n  padding: 4px 12px;\n  border-radius: 999px;\n}"),
                    ],
                    minutes: 20,
                    resources: [
                        $this->video('Build a website with HTML & CSS: the About Me section', 'بناء موقع بـ HTML و CSS: قسم من أنا', 'dRaZR1O-nuI'),
                        $this->resource('MDN: The <section> element', 'MDN: العنصر <section>', 'Web/HTML/Element/section'),
                        $this->resource('MDN: Lists', 'MDN: القوائم', 'Web/HTML/Element/ul'),
                    ],
                ),
                'projects' => $this->content(
                    objective: ['Show your best work as a grid of project cards.', 'تعرض أفضل أعمالك في شبكة من بطاقات المشاريع.'],
                    concepts: [
                        ['<article> wraps one project: picture, title, short text, link.', 'العنصر <article> يحتوي مشروعاً واحداً: صورة وعنوان ونص قصير ورابط.'],
                        ['CSS Grid places the cards in columns.', 'CSS Grid يرتّب البطاقات في أعمدة.'],
                        ['repeat(auto-fit, minmax(…)) makes the grid fit any screen.', 'الدالة repeat(auto-fit, minmax(…)) تجعل الشبكة تناسب أي شاشة.'],
                    ],
                    requirements: [
                        ['Give the section id="projects".', 'أعطِ القسم id="projects".'],
                        ['Add at least three project cards.', 'أضف ثلاث بطاقات مشاريع على الأقل.'],
                        ['Each card has a title, a sentence and a link.', 'لكل بطاقة عنوان وجملة ورابط.'],
                        ['Lay the cards out with CSS Grid.', 'رتّب البطاقات باستخدام CSS Grid.'],
                    ],
                    examples: [
                        $this->example('A project card', 'بطاقة مشروع', 'html', "<section id=\"projects\">\n  <h2>Projects</h2>\n  <div class=\"grid\">\n    <article class=\"card\">\n      <h3>Recipe site</h3>\n      <p>A page for my family's recipes.</p>\n      <a href=\"https://example.com\">View project</a>\n    </article>\n  </div>\n</section>"),
                        $this->example('A grid that fits any screen', 'شبكة تناسب أي شاشة', 'css', ".grid {\n  display: grid;\n  grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));\n  gap: 24px;\n}\n\n.card {\n  border: 1px solid #ECE4DC;\n  border-radius: 12px;\n  padding: 20px;\n}"),
                    ],
                    minutes: 30,
                    resources: [
                        $this->video('Kevin Powell: Learn CSS Grid the easy way', 'Kevin Powell: تعلّم CSS Grid بطريقة سهلة', 'rg7Fvvl3taU'),
                        $this->resource('MDN: CSS Grid layout', 'MDN: تخطيط CSS Grid', 'Learn/CSS/CSS_layout/Grids'),
                        $this->resource('MDN: The <article> element', 'MDN: العنصر <article>', 'Web/HTML/Element/article'),
                    ],
                ),
                'contact' => $this->content(
                    objective: ['Give visitors a way to reach you with a simple contact form.', 'تمنح الزائر طريقة للتواصل معك عبر نموذج بسيط.'],
                    concepts: [
                        ['<form> groups inputs that are sent together.', 'العنصر <form> يجمع الحقول التي تُرسل معاً.'],
                        ['Every <input> needs a <label> linked with for and id.', 'كل حقل <input> يحتاج <label> مربوطاً بواسطة for و id.'],
                        ['type="email" and required let the browser check the input.', 'الخاصيتان type="email" و required تجعلان المتصفح يتحقق من الإدخال.'],
                    ],
                    requirements: [
                        ['Give the section id="contact".', 'أعطِ القسم id="contact".'],
                        ['Add name, email and message fields, each with a label.', 'أضف حقول الاسم والبريد والرسالة، ولكل حقل عنوان.'],
                        ['Make all fields required.', 'اجعل كل الحقول مطلوبة.'],
                        ['Add a send button.', 'أضف زر إرسال.'],
                    ],
                    examples: [
                        $this->example('A contact form', 'نموذج تواصل', 'html', "<section id=\"contact\">\n  <h2>Contact</h2>\n  <form>\n    <label for=\"name\">Name</label>\n    <input id=\"name\" type=\"text\" required>\n\n    <label for=\"email\">Email</label>\n    <input id=\"email\" type=\"email\" required>\n\n    <label for=\"message\">Message</label>\n    <textarea id=\"message\" required></textarea>\n\n    <button type=\"submit\">Send</button>\n  </form>\n</section>"),
                    ],
                    minutes: 25,
                    resources: [
                        $this->video('Web Dev Simplified: Learn HTML forms in 25 minutes', 'Web Dev Simplified: تعلّم نماذج HTML في 25 دقيقة', 'fNcJuPIZ2WE'),
                        $this->resource('MDN: Your first form', 'MDN: نموذجك الأول', 'Learn/Forms/Your_first_form'),
                        $this->resource('MDN: The <label> element', 'MDN: العنصر <label>', 'Web/HTML/Element/label'),
                    ],
                ),
                'footer' => $this->content(
                    objective: ['Finish your portfolio with a footer that holds your links and copyright.', 'تُنهي معرض أعمالك بتذييل يحتوي روابطك وحقوق النشر.'],
                    concepts: [
                        ['<footer> sits at the end of the page.', 'العنصر <footer> يكون في نهاية الصفحة.'],
                        ['target="_blank" opens a link in a new tab.', 'الخاصية target="_blank" تفتح الرابط في تبويب جديد.'],
                        ['JavaScript can write the current year for you.', 'يمكن لـ JavaScript كتابة السنة الحالية تلقائياً.'],
                    ],
                    requirements: [
                        ['Add links to two of your profiles (for example GitHub, LinkedIn).', 'أضف رابطين لحساباتك (مثل GitHub و LinkedIn).'],
                        ['Open the profile links in a new tab.', 'افتح روابط الحسابات في تبويب جديد.'],
                        ['Show the copyright with the current year from JavaScript.', 'اعرض حقوق النشر مع السنة الحالية من JavaScript.'],
                    ],
                    examples: [
                        $this->example('A footer', 'تذييل', 'html', "<footer>\n  <a href=\"https://github.com/\" target=\"_blank\">GitHub</a>\n  <a href=\"https://linkedin.com/\" target=\"_blank\">LinkedIn</a>\n  <p>&copy; <span id=\"year\"></span> Sara</p>\n</footer>"),
                        $this->example('The current year', 'السنة الحالية', 'javascript', "document.getElementById('year').textContent = new Date().getFullYear();"),
                    ],
                    minutes: 15,
                    resources: [
                        $this->video('How to make a footer in HTML and CSS for beginners', 'كيف تصنع تذييلاً بـ HTML و CSS للمبتدئين', '5WoQm7tR6EA'),
                        $this->resource('MDN: The <footer> element', 'MDN: العنصر <footer>', 'Web/HTML/Element/footer'),
                        $this->resource('MDN: The <a> element', 'MDN: العنصر <a>', 'Web/HTML/Element/a'),
                    ],
                ),
            ],

            'landing-page' => [
                'header' => $this->content(
                    objective: ['Build the top bar of your landing page with the product name and a sign-up button.', 'تبني الشريط العلوي لصفحة الهبوط مع اسم المنتج وزر التسجيل.'],
                    concepts: [
                        ['<header> holds the brand and the main navigation.', 'العنصر <header> يحتوي العلامة والتنقل الرئيسي.'],
                        ['One button stands out: it is the action you want visitors to take.', 'زر واحد يبرز: هو الإجراء الذي تريد من الزائر القيام به.'],
                        ['position: sticky keeps the header visible while scrolling.', 'الخاصية position: sticky تُبقي الترويسة ظاهرة أثناء التمرير.'],
                    ],
                    requirements: [
                        ['Show the product name.', 'اعرض اسم المنتج.'],
                        ['Add two or three links to page sections.', 'أضف رابطين أو ثلاثة لأقسام الصفحة.'],
                        ['Add one highlighted sign-up button.', 'أضف زر تسجيل واحداً بارزاً.'],
                        ['Keep the header at the top while scrolling.', 'أبقِ الترويسة في الأعلى أثناء التمرير.'],
                    ],
                    examples: [
                        $this->example('A landing page header', 'ترويسة صفحة هبوط', 'html', "<header class=\"site-header\">\n  <a href=\"#\" class=\"brand\">Bloom</a>\n  <nav>\n    <a href=\"#features\">Features</a>\n    <a href=\"#signup\" class=\"button\">Get started</a>\n  </nav>\n</header>"),
                        $this->example('A sticky header', 'ترويسة ثابتة', 'css', ".site-header {\n  position: sticky;\n  top: 0;\n  display: flex;\n  justify-content: space-between;\n  align-items: center;\n  background: white;\n}"),
                    ],
                    minutes: 20,
                    resources: [
                        $this->video('Kevin Powell: CSS position deep dive (sticky headers)', 'Kevin Powell: شرح position في CSS (الترويسة الثابتة)', 'fF_NVrd1s14'),
                        $this->resource('MDN: The <header> element', 'MDN: العنصر <header>', 'Web/HTML/Element/header'),
                        $this->resource('MDN: position', 'MDN: الخاصية position', 'Web/CSS/position'),
                    ],
                ),
                'hero' => $this->content(
                    objective: ['Explain in one sentence what the product does and why it helps.', 'تشرح في جملة واحدة ماذا يفعل المنتج ولماذا يفيد.'],
                    concepts: [
                        ['The <h1> states the main benefit, not the product name.', 'العنوان <h1> يذكر الفائدة الرئيسية، لا اسم المنتج.'],
                        ['A short paragraph adds the detail under the heading.', 'فقرة قصيرة تضيف التفاصيل تحت العنوان.'],
                        ['background-image puts a picture behind the text.', 'الخاصية background-image تضع صورة خلف النص.'],
                    ],
                    requirements: [
                        ['Write the main benefit in an <h1>.', 'اكتب الفائدة الرئيسية داخل <h1>.'],
                        ['Add one supporting sentence.', 'أضف جملة داعمة واحدة.'],
                        ['Add the same sign-up button as the header.', 'أضف زر التسجيل نفسه الموجود في الترويسة.'],
                        ['Give the section a background color or image.', 'أعطِ القسم لون خلفية أو صورة.'],
                    ],
                    examples: [
                        $this->example('A hero section', 'قسم رئيسي', 'html', "<section class=\"hero\">\n  <h1>Water your plants on time, every time</h1>\n  <p>Bloom reminds you when each plant needs care.</p>\n  <a href=\"#signup\" class=\"button\">Get started</a>\n</section>"),
                        $this->example('A background for the hero', 'خلفية للقسم الرئيسي', 'css', ".hero {\n  padding: 96px 24px;\n  text-align: center;\n  background: #F8F4E9;\n}"),
                    ],
                    minutes: 20,
                    resources: [
                        $this->video('Kevin Powell: Lower the opacity of a background image', 'Kevin Powell: تخفيف شفافية صورة الخلفية', 'lRPguPbovro'),
                        $this->resource('MDN: background-image', 'MDN: الخاصية background-image', 'Web/CSS/background-image'),
                        $this->resource('MDN: Headings', 'MDN: العناوين', 'Web/HTML/Element/Heading_Elements'),
                    ],
                ),
                'features' => $this->content(
                    objective: ['Show three reasons to use the product, side by side.', 'تعرض ثلاثة أسباب لاستخدام المنتج جنباً إلى جنب.'],
                    concepts: [
                        ['Each feature is a short title and one sentence.', 'كل ميزة عنوان قصير وجملة واحدة.'],
                        ['CSS Grid puts the features in equal columns.', 'CSS Grid يضع المميزات في أعمدة متساوية.'],
                        ['A media query stacks the columns on small screens.', 'استعلام الوسائط media query يرتّب الأعمدة فوق بعضها في الشاشات الصغيرة.'],
                    ],
                    requirements: [
                        ['Give the section id="features".', 'أعطِ القسم id="features".'],
                        ['Add three features, each with an <h3> and a sentence.', 'أضف ثلاث مميزات، لكل منها <h3> وجملة.'],
                        ['Show them in three columns on wide screens.', 'اعرضها في ثلاثة أعمدة في الشاشات العريضة.'],
                        ['Stack them in one column on phones.', 'رتّبها في عمود واحد على الهاتف.'],
                    ],
                    examples: [
                        $this->example('Three features', 'ثلاث مميزات', 'html', "<section id=\"features\" class=\"features\">\n  <div>\n    <h3>Reminders</h3>\n    <p>Get a message when a plant is thirsty.</p>\n  </div>\n  <div>\n    <h3>Plant library</h3>\n    <p>Care tips for 500 plants.</p>\n  </div>\n  <div>\n    <h3>Shared homes</h3>\n    <p>Split the watering with your family.</p>\n  </div>\n</section>"),
                        $this->example('Columns that stack on phones', 'أعمدة تتراص على الهاتف', 'css', ".features {\n  display: grid;\n  grid-template-columns: 1fr;\n  gap: 24px;\n}\n\n@media (min-width: 768px) {\n  .features {\n    grid-template-columns: repeat(3, 1fr);\n  }\n}"),
                    ],
                    minutes: 25,
                    resources: [
                        $this->video('Kevin Powell: Responsive design made easy', 'Kevin Powell: التصميم المتجاوب بسهولة', 'bn-DQCifeQQ'),
                        $this->resource('MDN: CSS Grid layout', 'MDN: تخطيط CSS Grid', 'Learn/CSS/CSS_layout/Grids'),
                        $this->resource('MDN: Media queries', 'MDN: استعلامات الوسائط', 'Learn/CSS/CSS_layout/Media_queries'),
                    ],
                ),
                'cta' => $this->content(
                    objective: ['Ask visitors to sign up with a clear message and one button.', 'تطلب من الزائر التسجيل برسالة واضحة وزر واحد.'],
                    concepts: [
                        ['A call to action asks for one thing only.', 'الدعوة لاتخاذ إجراء تطلب شيئاً واحداً فقط.'],
                        ['The button text says what happens: "Create my account".', 'نص الزر يقول ماذا سيحدث: "أنشئ حسابي".'],
                        [':hover and :focus show that the button can be pressed.', 'الحالتان ‎:hover‎ و ‎:focus‎ توضحان أن الزر قابل للضغط.'],
                    ],
                    requirements: [
                        ['Give the section id="signup".', 'أعطِ القسم id="signup".'],
                        ['Write a short heading that asks for the action.', 'اكتب عنواناً قصيراً يطلب الإجراء.'],
                        ['Add an email field and one button.', 'أضف حقل بريد إلكتروني وزراً واحداً.'],
                        ['Style the button for :hover and :focus.', 'نسّق الزر لحالتي ‎:hover‎ و ‎:focus‎.'],
                    ],
                    examples: [
                        $this->example('A sign-up call to action', 'دعوة للتسجيل', 'html', "<section id=\"signup\" class=\"cta\">\n  <h2>Start caring for your plants today</h2>\n  <form>\n    <label for=\"cta-email\">Email</label>\n    <input id=\"cta-email\" type=\"email\" required>\n    <button type=\"submit\">Create my account</button>\n  </form>\n</section>"),
                        $this->example('Button states', 'حالات الزر', 'css', ".cta button {\n  background: #502D55;\n  color: white;\n  padding: 12px 24px;\n}\n\n.cta button:hover,\n.cta button:focus {\n  background: #935073;\n}"),
                    ],
                    minutes: 20,
                    resources: [
                        $this->video('Kevin Powell: Quick guide to CSS focus states', 'Kevin Powell: دليل سريع لحالات التركيز في CSS', 'apdD69J4bEc'),
                        $this->resource('MDN: The <button> element', 'MDN: العنصر <button>', 'Web/HTML/Element/button'),
                        $this->resource('MDN: :hover', 'MDN: الحالة ‎:hover', 'Web/CSS/:hover'),
                    ],
                ),
                'footer' => $this->content(
                    objective: ['Close the landing page with useful links and the copyright line.', 'تُنهي صفحة الهبوط بروابط مفيدة وسطر حقوق النشر.'],
                    concepts: [
                        ['<footer> holds the links people look for last: contact, privacy, social.', 'العنصر <footer> يحتوي الروابط التي يبحث عنها الناس أخيراً: التواصل والخصوصية والحسابات.'],
                        ['Flexbox with flex-wrap keeps the links tidy on small screens.', 'Flexbox مع flex-wrap يبقي الروابط مرتبة في الشاشات الصغيرة.'],
                        ['JavaScript can write the current year for you.', 'يمكن لـ JavaScript كتابة السنة الحالية تلقائياً.'],
                    ],
                    requirements: [
                        ['Add links to contact and privacy.', 'أضف روابط التواصل والخصوصية.'],
                        ['Add one social link that opens in a new tab.', 'أضف رابط حساب واحداً يفتح في تبويب جديد.'],
                        ['Show the copyright with the current year from JavaScript.', 'اعرض حقوق النشر مع السنة الحالية من JavaScript.'],
                    ],
                    examples: [
                        $this->example('A landing page footer', 'تذييل صفحة هبوط', 'html', "<footer class=\"site-footer\">\n  <a href=\"#contact\">Contact</a>\n  <a href=\"#privacy\">Privacy</a>\n  <a href=\"https://instagram.com/\" target=\"_blank\">Instagram</a>\n  <p>&copy; <span id=\"year\"></span> Bloom</p>\n</footer>"),
                        $this->example('Links that wrap', 'روابط تلتف', 'css', ".site-footer {\n  display: flex;\n  flex-wrap: wrap;\n  gap: 16px;\n  justify-content: center;\n}"),
                    ],
                    minutes: 15,
                    resources: [
                        $this->video('How to make a footer in HTML and CSS for beginners', 'كيف تصنع تذييلاً بـ HTML و CSS للمبتدئين', '5WoQm7tR6EA'),
                        $this->resource('MDN: The <footer> element', 'MDN: العنصر <footer>', 'Web/HTML/Element/footer'),
                        $this->resource('MDN: flex-wrap', 'MDN: الخاصية flex-wrap', 'Web/CSS/flex-wrap'),
                    ],
                ),
            ],
        ];
    }

    /**
     * @param  array{0: string, 1: string}  $objective  [en, ar]
     * @param  list<array{0: string, 1: string}>  $concepts  [[en, ar], …]
     * @param  list<array{0: string, 1: string}>  $requirements  [[en, ar], …]
     * @param  list<array<string, string>>  $examples
     * @param  list<array<string, string>>  $resources
     * @return array{guide: array<string, mixed>, resources: list<array<string, string>>}
     */
    private function content(array $objective, array $concepts, array $requirements, array $examples, int $minutes, array $resources): array
    {
        return [
            'guide' => [
                'objective_en' => $objective[0],
                'objective_ar' => $objective[1],
                'concepts_en' => array_column($concepts, 0),
                'concepts_ar' => array_column($concepts, 1),
                'requirements_en' => array_column($requirements, 0),
                'requirements_ar' => array_column($requirements, 1),
                'examples' => $examples,
                'illustrations' => null,
                'lessons' => null,
                'estimated_minutes' => $minutes,
            ],
            'resources' => $resources,
        ];
    }

    /**
     * A guide taught as mini-lessons (the focus player), like Stage 0.
     *
     * @param  array{0: string, 1: string}  $objective  [en, ar]
     * @param  list<array{0: string, 1: string}>  $concepts  [[en, ar], …]
     * @param  list<array{0: string, 1: string}>  $requirements  [[en, ar], …]
     * @param  list<array<string, mixed>>  $lessons
     * @param  list<array<string, string>>  $resources
     * @return array{guide: array<string, mixed>, resources: list<array<string, string>>}
     */
    private function lessonsGuide(array $objective, array $concepts, array $requirements, array $lessons, int $minutes, array $resources): array
    {
        $content = $this->content($objective, $concepts, $requirements, [], $minutes, $resources);
        $content['guide']['examples'] = null;
        $content['guide']['lessons'] = $lessons;

        return $content;
    }

    /**
     * @return array{title_en: string, title_ar: string, language: string, code: string}
     */
    private function example(string $titleEn, string $titleAr, string $language, string $code): array
    {
        return ['title_en' => $titleEn, 'title_ar' => $titleAr, 'language' => $language, 'code' => $code];
    }

    /**
     * @return array{title_en: string, title_ar: string, url: string, type: string}
     */
    private function resource(string $titleEn, string $titleAr, string $mdnPath): array
    {
        return ['title_en' => $titleEn, 'title_ar' => $titleAr, 'url' => self::MDN.$mdnPath, 'type' => 'docs'];
    }

    /**
     * A YouTube video resource. The videos are in English, so the Arabic title says so.
     *
     * @return array{title_en: string, title_ar: string, url: string, type: string}
     */
    private function video(string $titleEn, string $titleAr, string $youtubeId): array
    {
        return [
            'title_en' => $titleEn,
            'title_ar' => $titleAr.' (بالإنجليزية)',
            'url' => 'https://www.youtube.com/watch?v='.$youtubeId,
            'type' => 'video',
        ];
    }

    /**
     * One mini-lesson of a guide. Every [en, ar] pair is the English and Arabic text.
     *
     * @param  array{0: string, 1: string}  $title
     * @param  array{0: string, 1: string}  $intro
     * @param  list<string>  $tags  keys from App\Support\GuideTags
     * @param  list<array{0: string, 1: string, 2: string}>  $explain  [code, en, ar]
     * @param  array{0: string, 1: string}  $logic
     * @param  array{0: string, 1: string}  $try
     * @return array<string, mixed>
     */
    private function lesson(
        array $title,
        array $intro,
        array $tags,
        string $language,
        string $code,
        array $explain,
        array $logic,
        array $try,
        bool $preview = true,
        bool $compare = false,
        ?string $previewHtml = null,
    ): array {
        return [
            'title_en' => $title[0],
            'title_ar' => $title[1],
            'intro_en' => $intro[0],
            'intro_ar' => $intro[1],
            'tags' => $tags,
            'language' => $language,
            'code' => $code,
            'preview' => $preview,
            'compare' => $compare,
            'preview_html' => $previewHtml,
            'explain_en' => array_map(fn (array $row): array => ['code' => $row[0], 'text' => $row[1]], $explain),
            'explain_ar' => array_map(fn (array $row): array => ['code' => $row[0], 'text' => $row[2]], $explain),
            'logic_en' => $logic[0],
            'logic_ar' => $logic[1],
            'try_en' => $try[0],
            'try_ar' => $try[1],
        ];
    }
}
