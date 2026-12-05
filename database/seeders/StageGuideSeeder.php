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

    /** Landing page: the parts the lessons build, and the CSS earlier lessons add to the results. */
    private const LANDING_HEADER_HTML = <<<'HTML'
<header class="site-header">
  <a href="#" class="brand">Bloom</a>
  <nav>
    <a href="#features">Features</a>
    <a href="#signup" class="button">Get started</a>
  </nav>
</header>
HTML;

    private const LANDING_HEADER_CSS = ".site-header { display:flex; justify-content:space-between; align-items:center; padding:16px 24px; }\nnav { display:flex; align-items:center; gap:16px; }\n";

    private const LANDING_BUTTON_CSS = ".button { background:#502d55; color:white; padding:10px 20px; border-radius:8px; text-decoration:none; }\n";

    private const LANDING_HERO_HTML = <<<'HTML'
<section class="hero">
  <h1>Water your plants on time, every time</h1>
  <p>Bloom reminds you when each plant needs care.</p>
  <a href="#signup" class="button">Get started</a>
</section>
HTML;

    private const LANDING_HERO_CSS = ".hero { background:#f8f4e9; padding:48px 20px; text-align:center; }\n.hero h1 { font-size:36px; margin:0 0 12px; }\n";

    private const FEATURES_HTML = <<<'HTML'
<section id="features" class="features">
  <div class="feature">
    <h3>Reminders</h3>
    <p>Get a message when a plant is thirsty.</p>
  </div>
  <div class="feature">
    <h3>Plant library</h3>
    <p>Care tips for 500 plants.</p>
  </div>
  <div class="feature">
    <h3>Shared homes</h3>
    <p>Split the watering with your family.</p>
  </div>
</section>
HTML;

    private const FEATURES_GRID_CSS = ".features { display:grid; grid-template-columns:repeat(3, 1fr); gap:16px; }\n";

    private const FEATURES_CARD_CSS = ".feature { background:#f8f4e9; padding:16px; border-radius:12px; }\n.feature h3 { margin:0 0 8px; }\n";

    private const CTA_HTML = <<<'HTML'
<section id="signup" class="cta">
  <h2>Start caring for your plants today</h2>
  <form>
    <label for="email">Email</label>
    <input id="email" type="email" required>
    <button type="submit">Create my account</button>
  </form>
</section>
HTML;

    private const CTA_BOX_CSS = ".cta { background:#502d55; color:white; text-align:center; padding:40px 20px; border-radius:12px; }\n.cta form { display:flex; flex-wrap:wrap; justify-content:center; align-items:center; gap:8px; }\n";

    private const LANDING_FOOTER_HTML = <<<'HTML'
<footer class="site-footer">
  <a href="#features">Features</a>
  <a href="#signup">Sign up</a>
  <a href="https://instagram.com/" target="_blank">Instagram</a>
  <p>&copy; <span id="year"></span> Bloom</p>
</footer>
HTML;

    private const LANDING_FOOTER_CSS = ".site-footer { display:flex; flex-wrap:wrap; justify-content:center; gap:16px; background:#2a1630; padding:24px; }\n.site-footer a { color:#f8f4e9; }\n.site-footer p { width:100%; text-align:center; color:#f6dbc0; }\n";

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
                'header' => $this->lessonsGuide(
                    objective: ['Build the top bar of your landing page: the product name, a link and one sign-up button.', 'تبني الشريط العلوي لصفحة الهبوط: اسم المنتج، رابط، وزر تسجيل واحد.'],
                    concepts: [
                        ['<header> holds the brand and the main links.', 'العنصر <header> يحمل اسم المنتج والروابط الرئيسية.'],
                        ['Flexbox puts the name and the links in one row.', 'Flexbox يحط الاسم والروابط في صف واحد.'],
                        ['One button stands out: the thing you want visitors to do.', 'زر واحد يبرز: الشي اللي تبي الزائر يسويه.'],
                        ['position: sticky keeps the header on screen while scrolling.', 'position: sticky يخلي الترويسة ظاهرة وقت التمرير.'],
                    ],
                    requirements: [
                        ['In the HTML tab, build a <header class="site-header"> with the product name (class="brand") and a <nav>.', 'في تبويب HTML ابنِ <header class="site-header"> فيه اسم المنتج (class="brand") و<nav>.'],
                        ['Inside the <nav>, link to #features and add a sign-up link with class="button" to #signup.', 'داخل الـ <nav> اربط إلى #features وأضف رابط تسجيل class="button" إلى #signup.'],
                        ['In the CSS tab, put the name and the links in one row.', 'في تبويب CSS حط الاسم والروابط في صف واحد.'],
                        ['Style .button so it stands out, and keep the header at the top while scrolling.', 'نسّق .button عشان يبرز، وخلّ الترويسة ثابتة في الأعلى وقت التمرير.'],
                    ],
                    lessons: [
                        // 1
                        $this->lesson(
                            title: ['Name, link, button', 'اسم، رابط، زر'],
                            intro: [
                                'The header shows the product name and the way to sign up.',
                                'الترويسة تعرض اسم المنتج وطريقة التسجيل.',
                            ],
                            tags: ['header', 'nav', 'a', 'class'],
                            language: 'html',
                            code: self::LANDING_HEADER_HTML,
                            explain: [
                                ['<header class="site-header">', 'The top bar, with a class for CSS.', 'الشريط العلوي، مع class لـ CSS.'],
                                ['<a href="#" class="brand">', 'The product name. It takes you back to the top.', 'اسم المنتج. يرجعك لأعلى الصفحة.'],
                                ['<a href="#features">', 'Jumps to the features section.', 'ينقلك لقسم المميزات.'],
                                ['class="button"', 'CSS will make this link stand out.', 'CSS حيخلي هذا الرابط يبرز.'],
                            ],
                            logic: [
                                'Only one link is a button: the visitor sees right away what to do.',
                                'رابط واحد بس يكون زر: الزائر يعرف على طول شنو يسوي.',
                            ],
                            try: [
                                'Change Bloom to your own product name.',
                                'غيّر Bloom لاسم منتجك.',
                            ],
                        ),

                        // 2
                        $this->lesson(
                            title: ['One row', 'صف واحد'],
                            intro: [
                                'Flexbox puts the name at one end and the links at the other.',
                                'Flexbox يحط الاسم في طرف والروابط في الطرف الثاني.',
                            ],
                            tags: ['css-display-flex', 'css-justify-content', 'css-align-items', 'css-gap'],
                            language: 'css',
                            code: <<<'CODE'
.site-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 16px 24px;
}

nav {
  display: flex;
  align-items: center;
  gap: 16px;
}
CODE,
                            explain: [
                                ['display: flex;', 'Children in one row.', 'الأبناء في صف واحد.'],
                                ['justify-content: space-between;', 'Name at one end, links at the other.', 'الاسم في طرف والروابط في الطرف الثاني.'],
                                ['align-items: center;', 'Lines them up in the middle.', 'يصفّهم في المنتصف.'],
                                ['gap: 16px;', 'Space between the links.', 'مسافة بين الروابط.'],
                            ],
                            logic: [
                                'flex is used twice: the header is a row (name + nav), and the nav is a row (the links).',
                                'استخدمنا flex مرتين: الترويسة صف (الاسم + الـ nav)، والـ nav صف (الروابط).',
                            ],
                            try: [
                                'Change gap: 16px to gap: 40px.',
                                'غيّر gap: 16px إلى gap: 40px.',
                            ],
                            compare: true,
                            previewHtml: self::LANDING_HEADER_HTML,
                        ),

                        // 3
                        $this->lesson(
                            title: ['The button that stands out', 'الزر اللي يبرز'],
                            intro: [
                                'A background, space inside and round corners turn the link into a button.',
                                'خلفية، مسافة داخلية، وزوايا مدورة تحوّل الرابط لزر.',
                            ],
                            tags: ['css-background', 'css-padding', 'css-border-radius', 'css-hover'],
                            language: 'css',
                            code: <<<'CODE'
.button {
  background: #502d55;
  color: white;
  padding: 10px 20px;
  border-radius: 8px;
  text-decoration: none;
}

.button:hover {
  background: #935073;
}
CODE,
                            explain: [
                                ['.button', 'Only the links with class="button".', 'بس الروابط اللي لها class="button".'],
                                ['padding: 10px 20px;', 'Big enough to click.', 'كبير كفاية للضغط.'],
                                ['border-radius: 8px;', 'Round corners.', 'زوايا مدورة.'],
                                ['.button:hover', 'Another color under the mouse.', 'لون ثاني تحت الفأرة.'],
                            ],
                            logic: [
                                'The other links stay plain, so the button is the first thing the eye finds.',
                                'باقي الروابط تبقى عادية، عشان الزر يكون أول شي تلقاه العين.',
                            ],
                            try: [
                                'Change the button background color.',
                                'غيّر لون خلفية الزر.',
                            ],
                            compare: true,
                            previewHtml: "<style>\n".self::LANDING_HEADER_CSS."</style>\n".self::LANDING_HEADER_HTML,
                        ),

                        // 4
                        $this->lesson(
                            title: ['Stay on top', 'خلّك فوق'],
                            intro: [
                                'position: sticky keeps the header at the top while the page scrolls.',
                                'position: sticky يخلي الترويسة في الأعلى وقت ما الصفحة تتحرك.',
                            ],
                            tags: ['css-position-sticky', 'css-background'],
                            language: 'css',
                            code: <<<'CODE'
.site-header {
  position: sticky;
  top: 0;
  background: white;
}
CODE,
                            explain: [
                                ['position: sticky;', 'The header sticks when it reaches the edge.', 'الترويسة تثبت لما توصل للحافة.'],
                                ['top: 0;', 'The edge is the very top of the screen.', 'الحافة هي أعلى الشاشة تماماً.'],
                                ['background: white;', 'The text below slides under it, not through it.', 'النص اللي تحت يمر من تحتها، مو من خلالها.'],
                            ],
                            logic: [
                                'Scroll inside the result: the sign-up button never leaves the screen.',
                                'مرّر داخل النتيجة: زر التسجيل ما يطلع من الشاشة أبداً.',
                            ],
                            try: [
                                'Change top: 0 to top: 20px and scroll again.',
                                'غيّر top: 0 إلى top: 20px ومرّر مرة ثانية.',
                            ],
                            previewHtml: "<style>\n".self::LANDING_HEADER_CSS.self::LANDING_BUTTON_CSS."</style>\n".self::LANDING_HEADER_HTML."\n".str_repeat("<p>Scroll down inside this result.</p>\n", 12),
                        ),
                    ],
                    minutes: 20,
                    resources: [
                        $this->video('Kevin Powell: CSS position deep dive (sticky headers)', 'Kevin Powell: شرح position في CSS (الترويسة الثابتة)', 'fF_NVrd1s14'),
                        $this->resource('MDN: The <header> element', 'MDN: العنصر <header>', 'Web/HTML/Element/header'),
                        $this->resource('MDN: position', 'MDN: الخاصية position', 'Web/CSS/position'),
                    ],
                ),
                'hero' => $this->lessonsGuide(
                    objective: ['Say in one big sentence what the product does for the visitor, with the sign-up button under it.', 'تقول في جملة كبيرة وحدة شنو يسوي المنتج للزائر، وتحتها زر التسجيل.'],
                    concepts: [
                        ['The <h1> says the main benefit, not the product name.', 'العنوان <h1> يقول الفائدة الرئيسية، مو اسم المنتج.'],
                        ['A short paragraph adds the detail under it.', 'فقرة قصيرة تضيف التفاصيل تحته.'],
                        ['A class can be used again: the hero button reuses .button.', 'الـ class ينعاد استخدامه: زر الـ hero يستخدم .button مرة ثانية.'],
                        ['max-width keeps lines short and easy to read.', 'max-width يخلي الأسطر قصيرة وسهلة القراءة.'],
                    ],
                    requirements: [
                        ['In the HTML tab, add a <section class="hero"> with an <h1> that says the main benefit.', 'في تبويب HTML أضف <section class="hero"> فيه <h1> يقول الفائدة الرئيسية.'],
                        ['Add one supporting sentence in a <p>.', 'أضف جملة داعمة وحدة في <p>.'],
                        ['Add a sign-up link with class="button" to #signup.', 'أضف رابط تسجيل class="button" إلى #signup.'],
                        ['In the CSS tab, give the hero a background, center the text and keep the paragraph narrow.', 'في تبويب CSS أعطِ الـ hero خلفية، وسّط النص، وخلّ الفقرة ضيقة.'],
                    ],
                    lessons: [
                        // 1
                        $this->lesson(
                            title: ['Benefit, detail, button', 'الفائدة، التفاصيل، الزر'],
                            intro: [
                                'The hero tells visitors why the product helps them, then where to click.',
                                'الـ hero يقول للزائر ليش المنتج يفيده، وبعدها وين يضغط.',
                            ],
                            tags: ['section', 'h1', 'p', 'a', 'class'],
                            language: 'html',
                            code: self::LANDING_HERO_HTML,
                            explain: [
                                ['<section class="hero">', 'One part of the page, with a class for CSS.', 'جزء من الصفحة، مع class لـ CSS.'],
                                ['<h1>', 'The benefit, in the biggest letters.', 'الفائدة، بأكبر حروف.'],
                                ['<p>', 'One sentence with the detail.', 'جملة وحدة فيها التفاصيل.'],
                                ['class="button"', 'The same class as the header button.', 'نفس الـ class حق زر الترويسة.'],
                            ],
                            logic: [
                                'People ask "what is in it for me?" first. The h1 answers that.',
                                'الناس يسألون أول شي "شنو الفايدة لي؟". والـ h1 يجاوب على هذا.',
                            ],
                            try: [
                                'Write the benefit of your own product in the h1.',
                                'اكتب فائدة منتجك في الـ h1.',
                            ],
                        ),

                        // 2
                        $this->lesson(
                            title: ['A calm background', 'خلفية هادئة'],
                            intro: [
                                'A soft background, space and centered text make the hero feel like one block.',
                                'خلفية هادئة، مسافة، ونص في الوسط يخلون الـ hero يبان مثل قطعة وحدة.',
                            ],
                            tags: ['css-background', 'css-padding', 'css-text-align', 'css-font-size', 'css-margin'],
                            language: 'css',
                            code: <<<'CODE'
.hero {
  background: #f8f4e9;
  padding: 48px 20px;
  text-align: center;
}

.hero h1 {
  font-size: 36px;
  margin: 0 0 12px;
}
CODE,
                            explain: [
                                ['background: #f8f4e9;', 'A light color behind the hero.', 'لون فاتح خلف الـ hero.'],
                                ['padding: 48px 20px;', 'Space inside: a lot on top and bottom.', 'مسافة داخلية: كثيرة فوق وتحت.'],
                                ['text-align: center;', 'Text and button in the middle.', 'النص والزر في الوسط.'],
                                ['font-size: 36px;', 'The benefit is the biggest text on the page.', 'الفائدة هي أكبر نص في الصفحة.'],
                            ],
                            logic: [
                                'The button already looks right: it uses the .button style from your header.',
                                'الزر شكله صحيح من الحين: يستخدم تنسيق .button من الترويسة.',
                            ],
                            try: [
                                'Change the background to #f6dbc0.',
                                'غيّر الخلفية إلى #f6dbc0.',
                            ],
                            compare: true,
                            previewHtml: "<style>\n".self::LANDING_BUTTON_CSS."</style>\n".self::LANDING_HERO_HTML,
                        ),

                        // 3
                        $this->lesson(
                            title: ['Short lines', 'أسطر قصيرة'],
                            intro: [
                                'Long lines are hard to read. max-width stops the paragraph from getting too wide.',
                                'الأسطر الطويلة صعبة القراءة. max-width يمنع الفقرة من إنها تصير عريضة جداً.',
                            ],
                            tags: ['css-max-width', 'css-margin'],
                            language: 'css',
                            code: <<<'CODE'
.hero p {
  max-width: 280px;
  margin: 0 auto 24px;
}
CODE,
                            explain: [
                                ['max-width: 280px;', 'The paragraph is never wider than 280px.', 'الفقرة ما تصير أعرض من 280px أبداً.'],
                                ['margin: 0 auto 24px;', 'auto on the sides puts the box in the middle; 24px under it.', 'auto على الجانبين يحط الصندوق في الوسط، و24px تحته.'],
                            ],
                            logic: [
                                'text-align centers the words; margin auto centers the narrow box itself.',
                                'text-align يوسّط الكلمات، وmargin auto يوسّط الصندوق الضيق نفسه.',
                            ],
                            try: [
                                'Change 280px to 160px.',
                                'غيّر 280px إلى 160px.',
                            ],
                            compare: true,
                            previewHtml: "<style>\n".self::LANDING_BUTTON_CSS.self::LANDING_HERO_CSS."</style>\n".self::LANDING_HERO_HTML,
                        ),
                    ],
                    minutes: 15,
                    resources: [
                        $this->video('Kevin Powell: Lower the opacity of a background image', 'Kevin Powell: تخفيف شفافية صورة الخلفية', 'lRPguPbovro'),
                        $this->resource('MDN: Headings', 'MDN: العناوين', 'Web/HTML/Element/Heading_Elements'),
                        $this->resource('MDN: max-width', 'MDN: الخاصية max-width', 'Web/CSS/max-width'),
                    ],
                ),
                'features' => $this->lessonsGuide(
                    objective: ['Show three reasons to use the product as cards side by side.', 'تعرض ثلاثة أسباب لاستخدام المنتج كبطاقات جنب بعض.'],
                    concepts: [
                        ['Each feature is a small title (<h3>) and one sentence.', 'كل ميزة عنوان صغير (<h3>) وجملة وحدة.'],
                        ['CSS Grid puts the cards in equal columns.', 'CSS Grid يحط البطاقات في أعمدة متساوية.'],
                        ['A media query gives phones one column and wide screens three.', 'الـ media query يعطي الجوال عمود واحد والشاشات العريضة ثلاثة.'],
                    ],
                    requirements: [
                        ['In the HTML tab, add a <section id="features" class="features">.', 'في تبويب HTML أضف <section id="features" class="features">.'],
                        ['Add three <div class="feature"> cards, each with an <h3> and a <p>.', 'أضف ثلاث بطاقات <div class="feature">، كل وحدة فيها <h3> و<p>.'],
                        ['In the CSS tab, style the cards with a background, padding and round corners.', 'في تبويب CSS نسّق البطاقات بخلفية ومسافة داخلية وزوايا مدورة.'],
                        ['Show one column on phones and three columns on wide screens.', 'اعرض عمود واحد على الجوال وثلاثة أعمدة على الشاشات العريضة.'],
                    ],
                    lessons: [
                        // 1
                        $this->lesson(
                            title: ['Three reasons', 'ثلاثة أسباب'],
                            intro: [
                                'Each card gives one reason to use the product.',
                                'كل بطاقة تعطي سبب واحد لاستخدام المنتج.',
                            ],
                            tags: ['section', 'id', 'h3', 'p', 'class'],
                            language: 'html',
                            code: self::FEATURES_HTML,
                            explain: [
                                ['id="features"', 'The header link #features jumps here.', 'رابط #features في الترويسة ينقلك هنا.'],
                                ['<div class="feature">', 'One card. The three cards share the same class.', 'بطاقة وحدة. والبطاقات الثلاث لها نفس الـ class.'],
                                ['<h3>', 'The short title of the card.', 'العنوان القصير للبطاقة.'],
                                ['<p>', 'One sentence about it.', 'جملة وحدة عنها.'],
                            ],
                            logic: [
                                'Three short reasons are read; ten long ones are skipped.',
                                'ثلاثة أسباب قصيرة تنقرا، وعشرة طويلة يتم تجاهلها.',
                            ],
                            try: [
                                'Write your own three features.',
                                'اكتب ثلاث مميزات لمنتجك.',
                            ],
                        ),

                        // 2
                        $this->lesson(
                            title: ['Side by side', 'جنب بعض'],
                            intro: [
                                'Grid puts the cards in columns of the same width.',
                                'الـ Grid يحط البطاقات في أعمدة بنفس العرض.',
                            ],
                            tags: ['css-display-grid', 'css-grid-template-columns', 'css-gap'],
                            language: 'css',
                            code: <<<'CODE'
.features {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 16px;
}
CODE,
                            explain: [
                                ['display: grid;', 'The children go into a grid.', 'الأبناء يدخلون في شبكة.'],
                                ['repeat(3, 1fr)', 'Three columns, each one equal part (fr).', 'ثلاثة أعمدة، كل واحد جزء متساوي (fr).'],
                                ['gap: 16px;', 'Space between the cards.', 'مسافة بين البطاقات.'],
                            ],
                            logic: [
                                'Like flex, grid is written on the parent. The cards move by themselves.',
                                'مثل flex، الـ grid ينكتب على الأب. والبطاقات تتحرك لحالها.',
                            ],
                            try: [
                                'Change repeat(3, 1fr) to repeat(2, 1fr).',
                                'غيّر repeat(3, 1fr) إلى repeat(2, 1fr).',
                            ],
                            compare: true,
                            previewHtml: self::FEATURES_HTML,
                        ),

                        // 3
                        $this->lesson(
                            title: ['Look like cards', 'شكل البطاقة'],
                            intro: [
                                'A background, space inside and round corners turn each block into a card.',
                                'خلفية، مسافة داخلية، وزوايا مدورة تحوّل كل قطعة لبطاقة.',
                            ],
                            tags: ['css-background', 'css-padding', 'css-border-radius', 'css-margin'],
                            language: 'css',
                            code: <<<'CODE'
.feature {
  background: #f8f4e9;
  padding: 16px;
  border-radius: 12px;
}

.feature h3 {
  margin: 0 0 8px;
}
CODE,
                            explain: [
                                ['.feature', 'All three cards at once, by their class.', 'البطاقات الثلاث مرة وحدة، عن طريق الـ class.'],
                                ['padding: 16px;', 'The text does not touch the edge.', 'النص ما يلمس الحافة.'],
                                ['border-radius: 12px;', 'Round corners.', 'زوايا مدورة.'],
                                ['margin: 0 0 8px;', 'Only a little space under the title.', 'مسافة صغيرة بس تحت العنوان.'],
                            ],
                            logic: [
                                'One rule styles every card: change it once, all three change.',
                                'قاعدة وحدة تنسق كل البطاقات: غيّرها مرة، والثلاث يتغيرون.',
                            ],
                            try: [
                                'Change border-radius to 0.',
                                'غيّر border-radius إلى 0.',
                            ],
                            compare: true,
                            previewHtml: "<style>\n".self::FEATURES_GRID_CSS."</style>\n".self::FEATURES_HTML,
                        ),

                        // 4
                        $this->lesson(
                            title: ['Phones get one column', 'الجوال عمود واحد'],
                            intro: [
                                'Three columns are too narrow on a phone. A media query adds them only on wide screens.',
                                'ثلاثة أعمدة ضيقة مرة على الجوال. الـ media query يضيفها بس على الشاشات العريضة.',
                            ],
                            tags: ['css-media', 'css-grid-template-columns'],
                            language: 'css',
                            code: <<<'CODE'
.features {
  grid-template-columns: 1fr;
}

@media (min-width: 600px) {
  .features {
    grid-template-columns: repeat(3, 1fr);
  }
}
CODE,
                            explain: [
                                ['grid-template-columns: 1fr;', 'First, for every screen: one column.', 'أولاً، لكل الشاشات: عمود واحد.'],
                                ['@media (min-width: 600px)', 'Only when the screen is 600px wide or more.', 'بس لما الشاشة عرضها 600px أو أكثر.'],
                                ['repeat(3, 1fr)', 'Then: three columns.', 'وقتها: ثلاثة أعمدة.'],
                            ],
                            logic: [
                                'Write the phone layout first, then add the wide layout inside @media.',
                                'اكتب ترتيب الجوال أول، وبعدها أضف ترتيب الشاشة العريضة داخل @media.',
                            ],
                            try: [
                                'Change 600px to 2000px: no screen here is that wide, so you see one column.',
                                'غيّر 600px إلى 2000px: ما فيه شاشة هنا بهذا العرض، فتشوف عمود واحد.',
                            ],
                            previewHtml: "<style>\n.features { display:grid; gap:16px; }\n".self::FEATURES_CARD_CSS."</style>\n".self::FEATURES_HTML,
                        ),
                    ],
                    minutes: 20,
                    resources: [
                        $this->video('Kevin Powell: Responsive design made easy', 'Kevin Powell: التصميم المتجاوب بسهولة', 'bn-DQCifeQQ'),
                        $this->resource('MDN: CSS Grid layout', 'MDN: تخطيط CSS Grid', 'Learn/CSS/CSS_layout/Grids'),
                        $this->resource('MDN: Media queries', 'MDN: استعلامات الوسائط', 'Learn/CSS/CSS_layout/Media_queries'),
                    ],
                ),
                'cta' => $this->lessonsGuide(
                    objective: ['Ask visitors to sign up with a clear heading, an email field and one button.', 'تطلب من الزائر التسجيل بعنوان واضح، حقل بريد، وزر واحد.'],
                    concepts: [
                        ['A call to action asks for one thing only.', 'الدعوة لاتخاذ إجراء تطلب شي واحد بس.'],
                        ['Every <input> has a <label>, linked with for and id.', 'كل <input> له <label>، مربوطين بـ for وid.'],
                        ['The button text says what happens: "Create my account".', 'نص الزر يقول شنو يصير: "أنشئ حسابي".'],
                        [':hover and :focus show that the button can be pressed.', ':hover و:focus يوضحون إن الزر ينضغط.'],
                    ],
                    requirements: [
                        ['In the HTML tab, add a <section id="signup" class="cta"> with an <h2> that asks for the action.', 'في تبويب HTML أضف <section id="signup" class="cta"> فيه <h2> يطلب الإجراء.'],
                        ['Add a <form> with a <label>, an email <input> and one <button>.', 'أضف <form> فيه <label> وحقل بريد <input> وزر <button> واحد.'],
                        ['In the CSS tab, give the section a dark background and put the form in one row.', 'في تبويب CSS أعطِ القسم خلفية غامقة وحط النموذج في صف واحد.'],
                        ['Style the button for :hover and :focus.', 'نسّق الزر لحالتي :hover و:focus.'],
                    ],
                    lessons: [
                        // 1
                        $this->lesson(
                            title: ['Ask for one thing', 'اطلب شي واحد'],
                            intro: [
                                'A heading that asks, one email field, and one button.',
                                'عنوان يطلب، حقل بريد واحد، وزر واحد.',
                            ],
                            tags: ['h2', 'form', 'label', 'input', 'button'],
                            language: 'html',
                            code: self::CTA_HTML,
                            explain: [
                                ['id="signup"', 'Both "Get started" buttons jump here.', 'زرّين "Get started" ينقلونك هنا.'],
                                ['<label for="email">', 'The name of the field. for matches the id of the input.', 'اسم الحقل. for يطابق id الحقل.'],
                                ['type="email" required', 'The browser checks it is an email and not empty.', 'المتصفح يتأكد إنه بريد ومو فاضي.'],
                                ['<button type="submit">', 'Sends the form. Its text says what happens.', 'يرسل النموذج. ونصه يقول شنو يصير.'],
                            ],
                            logic: [
                                'Clicking the label puts the cursor in the field: try it in the result.',
                                'الضغط على العنوان يحط المؤشر في الحقل: جرّبه في النتيجة.',
                            ],
                            try: [
                                'Change the button text to say what your visitor gets.',
                                'غيّر نص الزر عشان يقول شنو ياخذ الزائر.',
                            ],
                        ),

                        // 2
                        $this->lesson(
                            title: ['A dark box', 'صندوق غامق'],
                            intro: [
                                'A dark background makes the sign-up box stand out from the rest of the page.',
                                'الخلفية الغامقة تخلي صندوق التسجيل يبرز عن باقي الصفحة.',
                            ],
                            tags: ['css-background', 'css-color', 'css-text-align', 'css-display-flex', 'css-flex-wrap', 'css-gap'],
                            language: 'css',
                            code: <<<'CODE'
.cta {
  background: #502d55;
  color: white;
  text-align: center;
  padding: 40px 20px;
  border-radius: 12px;
}

.cta form {
  display: flex;
  flex-wrap: wrap;
  justify-content: center;
  align-items: center;
  gap: 8px;
}
CODE,
                            explain: [
                                ['background: #502d55;', 'A dark color behind the box.', 'لون غامق خلف الصندوق.'],
                                ['color: white;', 'Light text, easy to read on dark.', 'نص فاتح، سهل القراءة على الغامق.'],
                                ['.cta form', 'The form inside the call to action.', 'النموذج اللي داخل الدعوة.'],
                                ['flex-wrap: wrap;', 'On a small screen the button moves to the next line.', 'على الشاشة الصغيرة الزر ينزل للسطر الجاي.'],
                            ],
                            logic: [
                                'The rest of the page is light, so a dark box catches the eye.',
                                'باقي الصفحة فاتحة، فالصندوق الغامق يلفت النظر.',
                            ],
                            try: [
                                'Change the background to #935073.',
                                'غيّر الخلفية إلى #935073.',
                            ],
                            compare: true,
                            previewHtml: self::CTA_HTML,
                        ),

                        // 3
                        $this->lesson(
                            title: ['Ready to press', 'جاهز للضغط'],
                            intro: [
                                'The button changes color under the mouse and when the keyboard reaches it.',
                                'الزر يتغير لونه تحت الفأرة ولما توصله لوحة المفاتيح.',
                            ],
                            tags: ['css-padding', 'css-border-radius', 'css-hover', 'css-focus'],
                            language: 'css',
                            code: <<<'CODE'
.cta input,
.cta button {
  padding: 10px 14px;
  border: none;
  border-radius: 8px;
}

.cta button {
  background: #f6dbc0;
  color: #2b1730;
  font-weight: bold;
}

.cta button:hover,
.cta button:focus {
  background: white;
}
CODE,
                            explain: [
                                ['.cta input, .cta button', 'A comma gives both the same style.', 'الفاصلة تعطي الاثنين نفس التنسيق.'],
                                ['border: none;', 'Removes the grey line around them.', 'يشيل الخط الرمادي حولهم.'],
                                ['.cta button:hover', 'Under the mouse.', 'تحت الفأرة.'],
                                ['.cta button:focus', 'When the Tab key reaches it.', 'لما يوصله زر Tab.'],
                            ],
                            logic: [
                                'Not everyone uses a mouse. :focus shows keyboard users where they are.',
                                'مو الكل يستخدم الفأرة. :focus يوري مستخدمي لوحة المفاتيح وين هم.',
                            ],
                            try: [
                                'Pick another hover color for the button.',
                                'اختر لون hover ثاني للزر.',
                            ],
                            compare: true,
                            previewHtml: "<style>\n".self::CTA_BOX_CSS."</style>\n".self::CTA_HTML,
                        ),
                    ],
                    minutes: 15,
                    resources: [
                        $this->video('Kevin Powell: Quick guide to CSS focus states', 'Kevin Powell: دليل سريع لحالات التركيز في CSS', 'apdD69J4bEc'),
                        $this->resource('MDN: Your first form', 'MDN: نموذجك الأول', 'Learn/Forms/Your_first_form'),
                        $this->resource('MDN: The <button> element', 'MDN: العنصر <button>', 'Web/HTML/Element/button'),
                        $this->resource('MDN: :focus', 'MDN: الحالة ‎:focus', 'Web/CSS/:focus'),
                    ],
                ),
                'footer' => $this->lessonsGuide(
                    objective: ['Close the landing page with useful links and a copyright line that always shows this year.', 'تُنهي صفحة الهبوط بروابط مفيدة وسطر حقوق نشر يعرض السنة الحالية دائماً.'],
                    concepts: [
                        ['<footer> holds the links people look for last.', 'العنصر <footer> يحمل الروابط اللي يدورها الناس في الأخير.'],
                        ['target="_blank" opens a link to another site in a new tab.', 'target="_blank" يفتح رابط موقع ثاني في تبويب جديد.'],
                        ['flex-wrap keeps the links tidy on small screens.', 'flex-wrap يخلي الروابط مرتبة في الشاشات الصغيرة.'],
                        ['JavaScript can write the current year for you.', 'JavaScript يقدر يكتب السنة الحالية بدالك.'],
                    ],
                    requirements: [
                        ['In the HTML tab, add a <footer class="site-footer"> with links to #features and #signup.', 'في تبويب HTML أضف <footer class="site-footer"> فيه روابط إلى #features و#signup.'],
                        ['Add one social link that opens in a new tab (target="_blank").', 'أضف رابط حساب واحد يفتح في تبويب جديد (target="_blank").'],
                        ['Add a copyright line with an empty <span id="year">.', 'أضف سطر حقوق نشر فيه <span id="year"> فاضي.'],
                        ['In the CSS tab, put the links in a row that wraps; in the JS tab, write the current year into #year.', 'في تبويب CSS حط الروابط في صف يلتف، وفي تبويب JS اكتب السنة الحالية في #year.'],
                    ],
                    lessons: [
                        // 1
                        $this->lesson(
                            title: ['The last links', 'آخر الروابط'],
                            intro: [
                                'The footer repeats the main links, adds a social link and the copyright.',
                                'التذييل يكرر الروابط الرئيسية، ويضيف رابط حساب وحقوق النشر.',
                            ],
                            tags: ['footer', 'a', 'target', 'id'],
                            language: 'html',
                            code: self::LANDING_FOOTER_HTML,
                            explain: [
                                ['<footer class="site-footer">', 'The last part of the page.', 'آخر جزء في الصفحة.'],
                                ['target="_blank"', 'Instagram opens in a new tab, so your page stays open.', 'Instagram يفتح في تبويب جديد، وصفحتك تبقى مفتوحة.'],
                                ['&copy;', 'Writes the © sign.', 'يكتب علامة ©.'],
                                ['<span id="year"></span>', 'Empty for now. JavaScript fills it in lesson 3.', 'فاضي الحين. JavaScript يعبيه في الدرس 3.'],
                            ],
                            logic: [
                                'Links inside your page use #. Links to other sites use the full address.',
                                'الروابط داخل صفحتك تستخدم #. والروابط لمواقع ثانية تستخدم العنوان كامل.',
                            ],
                            try: [
                                'Change Bloom in the copyright to your product name.',
                                'غيّر Bloom في حقوق النشر لاسم منتجك.',
                            ],
                        ),

                        // 2
                        $this->lesson(
                            title: ['A row that wraps', 'صف يلتف'],
                            intro: [
                                'The links sit in one row and move to a new line when there is no room.',
                                'الروابط في صف واحد وتنزل لسطر جديد لما ما يكون فيه مكان.',
                            ],
                            tags: ['css-display-flex', 'css-flex-wrap', 'css-justify-content', 'css-gap', 'css-background'],
                            language: 'css',
                            code: <<<'CODE'
.site-footer {
  display: flex;
  flex-wrap: wrap;
  justify-content: center;
  gap: 16px;
  background: #2a1630;
  padding: 24px;
}

.site-footer a {
  color: #f8f4e9;
}

.site-footer p {
  width: 100%;
  text-align: center;
  color: #f6dbc0;
}
CODE,
                            explain: [
                                ['flex-wrap: wrap;', 'No room? The next item goes to a new line.', 'ما فيه مكان؟ العنصر الجاي ينزل لسطر جديد.'],
                                ['justify-content: center;', 'The links sit in the middle.', 'الروابط في الوسط.'],
                                ['.site-footer a', 'Light links on the dark footer.', 'روابط فاتحة على التذييل الغامق.'],
                                ['width: 100%;', 'The copyright takes a whole line of its own.', 'حقوق النشر تاخذ سطر كامل لحالها.'],
                            ],
                            logic: [
                                'Without wrap, the links would squeeze or run off a phone screen.',
                                'بدون wrap، الروابط تنضغط أو تطلع برا شاشة الجوال.',
                            ],
                            try: [
                                'Change gap: 16px to gap: 48px.',
                                'غيّر gap: 16px إلى gap: 48px.',
                            ],
                            compare: true,
                            previewHtml: self::LANDING_FOOTER_HTML,
                        ),

                        // 3
                        $this->lesson(
                            title: ['This year, every year', 'هذي السنة، كل سنة'],
                            intro: [
                                'Two lines of JavaScript write the current year, so you never update it by hand.',
                                'سطرين JavaScript يكتبون السنة الحالية، فما تحتاج تغيرها بيدك أبداً.',
                            ],
                            tags: ['script', 'id'],
                            language: 'javascript',
                            code: <<<'CODE'
const year = document.getElementById('year');
year.textContent = new Date().getFullYear();
CODE,
                            explain: [
                                ["document.getElementById('year')", 'Finds the span with id="year".', 'يلقى الـ span اللي له id="year".'],
                                ['const year =', 'Keeps it under the name year.', 'يحفظه تحت اسم year.'],
                                ['new Date().getFullYear()', "Today's year, like 2026.", 'سنة اليوم، مثل 2026.'],
                                ['year.textContent =', 'Puts that year inside the span.', 'يحط هذي السنة داخل الـ span.'],
                            ],
                            logic: [
                                'Next January the page shows the new year by itself.',
                                'في يناير الجاي الصفحة تعرض السنة الجديدة لحالها.',
                            ],
                            try: [
                                "Change the last line to year.textContent = 'Next year';",
                                "غيّر السطر الأخير إلى year.textContent = 'Next year';",
                            ],
                            previewHtml: "<style>\n".self::LANDING_FOOTER_CSS."</style>\n".self::LANDING_FOOTER_HTML,
                        ),
                    ],
                    minutes: 15,
                    resources: [
                        $this->video('How to make a footer in HTML and CSS for beginners', 'كيف تصنع تذييلاً بـ HTML و CSS للمبتدئين', '5WoQm7tR6EA'),
                        $this->resource('MDN: The <footer> element', 'MDN: العنصر <footer>', 'Web/HTML/Element/footer'),
                        $this->resource('MDN: flex-wrap', 'MDN: الخاصية flex-wrap', 'Web/CSS/flex-wrap'),
                        $this->resource('MDN: Date.getFullYear()', 'MDN: الدالة Date.getFullYear()', 'Web/JavaScript/Reference/Global_Objects/Date/getFullYear'),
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
