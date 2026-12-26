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
    use RefusesLiveReseed;

    /** The English note near the two practice forms (portfolio contact, landing sign-up). */
    private const PRACTICE_FORM = 'This form is for practice. The button shows a message and sends nothing.';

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

    private const ABOUT_HTML = <<<'HTML'
<section id="about">
  <h2>About me</h2>
  <p>I am a student who loves design and code.</p>
  <ul class="skills">
    <li>HTML</li>
    <li>CSS</li>
    <li>JavaScript</li>
  </ul>
</section>
HTML;

    private const ABOUT_CSS = '#about { padding:40px 20px; }
.skills { display:flex; flex-wrap:wrap; gap:8px; list-style:none; padding:0; }
';

    private const PROJECTS_HTML = <<<'HTML'
<section id="projects">
  <h2>Projects</h2>
  <div class="grid">
    <article class="card">
      <h3>Recipe site</h3>
      <p>A page for my family's recipes.</p>
      <a href="https://example.com">View project</a>
    </article>
    <article class="card">
      <h3>Weather app</h3>
      <p>Today's weather in my city.</p>
      <a href="https://example.com">View project</a>
    </article>
    <article class="card">
      <h3>Photo gallery</h3>
      <p>My best photos from last summer.</p>
      <a href="https://example.com">View project</a>
    </article>
  </div>
</section>
HTML;

    private const PROJECTS_GRID_CSS = '#projects { padding:40px 20px; }
.grid { display:grid; grid-template-columns:repeat(auto-fit, minmax(160px, 1fr)); gap:16px; }
';

    private const CONTACT_HTML = <<<'HTML'
<section id="contact">
  <h2>Contact</h2>
  <form>
    <label for="name">Name</label>
    <input id="name" type="text" required>

    <label for="email">Email</label>
    <input id="email" type="email" required>

    <label for="message">Message</label>
    <textarea id="message" required></textarea>

    <button type="submit">Send</button>
  </form>
</section>
HTML;

    private const CONTACT_FORM_CSS = '#contact { padding:40px 20px; }
form { display:grid; gap:8px; max-width:320px; margin:0 auto; }
input, textarea { padding:8px; border:1px solid lightgray; border-radius:8px; font:inherit; }
#contact h2 { text-align:center; }
';

    private const PORTFOLIO_FOOTER_HTML = <<<'HTML'
<footer>
  <a href="https://github.com/" target="_blank">GitHub</a>
  <a href="https://linkedin.com/" target="_blank">LinkedIn</a>
  <p>&copy; <span id="year"></span> Sara</p>
</footer>
HTML;

    private const PORTFOLIO_FOOTER_CSS = 'footer { background:black; color:white; text-align:center; padding:24px; }
footer a { color:peachpuff; margin:0 8px; }
';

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

    private const LANDING_BUTTON_CSS = ".button { background:purple; color:white; padding:10px 20px; border-radius:8px; text-decoration:none; }\n";

    private const LANDING_HERO_HTML = <<<'HTML'
<section class="hero">
  <h1>Water your plants on time, every time</h1>
  <p>Bloom reminds you when each plant needs care.</p>
  <a href="#signup" class="button">Get started</a>
</section>
HTML;

    private const LANDING_HERO_CSS = ".hero { background:ivory; padding:48px 20px; text-align:center; }\n.hero h1 { font-size:36px; margin:0 0 12px; }\n";

    private const FEATURES_HTML = <<<'HTML'
<section id="features" class="features">
  <h2>Features</h2>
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

    private const FEATURES_GRID_CSS = ".features { display:grid; grid-template-columns:repeat(3, 1fr); gap:16px; }\n.features h2 { grid-column:1 / -1; }\n#features { padding:40px 20px; }\n";

    private const FEATURES_CARD_CSS = ".feature { background:ivory; padding:16px; border-radius:12px; }\n.feature h3 { margin:0 0 8px; }\n";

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

    private const CTA_BOX_CSS = ".cta { background:purple; color:white; text-align:center; padding:40px 20px; }\n.cta form { display:flex; flex-wrap:wrap; justify-content:center; align-items:center; gap:8px; }\n";

    private const LANDING_FOOTER_HTML = <<<'HTML'
<footer class="site-footer">
  <a href="#features">Features</a>
  <a href="#signup">Sign up</a>
  <a href="https://instagram.com/" target="_blank">Instagram</a>
  <p>&copy; <span id="year"></span> Bloom</p>
</footer>
HTML;

    private const LANDING_FOOTER_CSS = ".site-footer { display:flex; flex-wrap:wrap; justify-content:center; gap:16px; background:black; padding:24px; }\n.site-footer a { color:ivory; }\n.site-footer p { width:100%; text-align:center; color:peachpuff; }\n";

    public function run(): void
    {
        $this->refuseLiveReseed(StageGuide::query()->whereHas('stage', fn ($query) => $query->whereNull('template_id')->where('slug', 'intro-web-dev-guide'))->exists());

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
     * The original text and resources of a guide ("Restore original" in the admin); null when this seeder does not write it.
     *
     * @return array{guide: array<string, mixed>, resources: list<array<string, string>>}|null
     */
    public static function original(Stage $stage): ?array
    {
        if (! $stage->isGuide()) {
            return null;
        }

        if ($stage->template === null) {
            return $stage->slug === 'intro-web-dev-guide' ? (new self)->stageZero() : null;
        }

        return (new self)->templateGuides()[$stage->template->slug][$stage->partSlug()] ?? null;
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
                'objective_ar' => 'تفهم ما يفعله HTML وCSS وJavaScript، وتبني أول صفحة ويب لك.',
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
                    'ثلاثة ملفات تعمل معاً: index.html وstyle.css وscript.js.',
                ],
                'requirements_en' => [
                    'In index.html (the page content), write a page with a <title>, one <h1> and one <p>.',
                    'In style.css (the look), give the h1 a color.',
                    'In script.js (what the page does), use code to change the text of the h1.',
                    'Look at the result next to your code: all three changes should show.',
                ],
                'requirements_ar' => [
                    'في الملف index.html اكتب صفحة فيها <title> وعنوان <h1> واحد وفقرة <p>.',
                    'في الملف style.css أعطِ العنوان h1 لوناً.',
                    'في الملف script.js غيّر نص العنوان h1 بالكود.',
                    'انظر إلى النتيجة بجانب الكود: يجب أن تظهر التغييرات الثلاثة.',
                ],
                'examples' => null,
                'illustrations' => ['element-anatomy', 'html-css-js'],
                'lessons' => [
                    // 1
                    $this->lesson(
                        key: 'the-skeleton-of-a-web-page',
                        title: ['The skeleton of a web page', 'هيكل صفحة الويب'],
                        intro: [
                            'Every web page starts with the same skeleton. You write it once, then fill it with your content.',
                            'كل صفحة ويب تبدأ بالهيكل نفسه. تكتبه مرة واحدة، ثم تملؤه بمحتواك.',
                        ],
                        tags: ['doctype', 'html', 'head', 'title', 'body'],
                        language: 'html',
                        code: "<!DOCTYPE html>\n<html>\n  <head>\n    <title>My first page</title>\n  </head>\n  <body>\n    <h1>Hello!</h1>\n  </body>\n</html>",
                        explain: [
                            ['<!DOCTYPE html>', 'Tells the browser: "this is a modern HTML page".', 'يخبر المتصفح: "هذه صفحة HTML حديثة".'],
                            ['<html> ... </html>', 'Wraps everything. The whole page lives inside it.', 'يحتوي كل شيء. الصفحة كلها داخله.'],
                            ['<head> ... </head>', 'Information about the page. People do not see it on the page.', 'معلومات عن الصفحة. لا يراها الزوار داخل الصفحة.'],
                            ['<title>', 'The name shown on the browser tab.', 'الاسم الذي يظهر على تبويب المتصفح.'],
                            ['<body> ... </body>', 'Everything people see on the page goes here.', 'كل ما يراه الزوار في الصفحة يوضع هنا.'],
                        ],
                        logic: [
                            'Think of the page as a house. <html> is the whole building. <head> is the paperwork about the house (its name and settings). <body> is the rooms people actually walk into. The browser reads from the top and builds the page from what is inside <body>.',
                            'تخيّل الصفحة بيتاً. <html> هو المبنى كله. <head> هو أوراق البيت (اسمه وإعداداته). <body> هو الغرف التي يدخلها الناس فعلاً. يقرأ المتصفح من الأعلى، ويبني الصفحة مما يوجد داخل <body>.',
                        ],
                        try: [
                            'In the box below, change the text inside <title> and look at the page name above the result. Then change the text inside <h1>.',
                            'في المربع بالأسفل، غيّر النص داخل <title> وانظر إلى اسم الصفحة فوق النتيجة. ثم غيّر النص داخل <h1>.',
                        ],
                        steps: [
                            [[1], null, 'Tells the browser: "this is a modern HTML page". Nothing shows on the page.', 'يخبر المتصفح: "هذه صفحة HTML حديثة". لا يظهر شيء في الصفحة.'],
                            [[2, 9], null, '<html> opens the page and </html> closes it. Everything else goes between them.', '<html> يفتح الصفحة و</html> يغلقها. وكل شيء آخر يوضع بينهما.'],
                            [[3, 5], null, '<head> holds information about the page. Visitors do not see it on the page.', '<head> يحمل معلومات عن الصفحة. لا يراها الزوار داخل الصفحة.'],
                            [[4], null, '<title> is the name on the browser tab. Look at the tab above the result.', '<title> هو الاسم على تبويب المتصفح. انظر إلى التبويب فوق النتيجة.'],
                            [[6, 8], 'body', '<body> is the part visitors see. It is empty for now: the dashed box shows it.', '<body> هو الجزء الذي يراه الزوار. وهو فارغ الآن، والصندوق المتقطع يوضحه.'],
                            [[7], 'h1', '<h1> puts a big title inside the body. Now the page shows something.', '<h1> يضع عنواناً كبيراً داخل عنصر body. الآن تعرض الصفحة شيئاً.'],
                        ],
                    ),

                    // 2
                    $this->lesson(
                        key: 'your-first-heading',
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
                            ['My Website', 'The content: the text people will read.', 'المحتوى: النص الذي يقرؤه الزوار.'],
                            ['</h1>', 'The closing tag. The slash / means "the title ends here".', 'وسم النهاية. العلامة / تعني "هنا ينتهي العنوان".'],
                            ['<h2>', 'A smaller title, used for a section under the main title.', 'عنوان أصغر، نستعمله لقسم تحت العنوان الرئيسي.'],
                        ],
                        logic: [
                            'The browser reads your file from top to bottom, one tag at a time. When it meets <h1> it starts a big title, and everything after it belongs to that title until it meets </h1>. Then it moves on to the next line.',
                            'يقرأ المتصفح ملفك من الأعلى إلى الأسفل، وسماً بعد وسم. عندما يرى <h1> يبدأ عنواناً كبيراً، ويعدّ كل ما بعده جزءاً من العنوان حتى يصل إلى </h1>. ثم ينتقل إلى السطر التالي.',
                        ],
                        try: [
                            'Change "My Website" to your name and look at the result.',
                            'استبدل "My Website" باسمك وانظر إلى النتيجة.',
                        ],
                        steps: [
                            [[1], 'h1', '<h1> is the biggest title. My Website is the text, and </h1> ends it.', '<h1> هو أكبر عنوان. My Website هو النص، و</h1> ينهيه.'],
                            [[2], 'h2', '<h2> is a smaller title, for a section under the main one.', '<h2> عنوان أصغر، لقسم تحت العنوان الرئيسي.'],
                        ],
                    ),

                    // 3
                    $this->lesson(
                        key: 'paragraphs',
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
                            ['Welcome! This is my first paragraph.', 'The text people read.', 'النص الذي يقرؤه الزوار.'],
                            ['</p>', 'Ends the paragraph.', 'ينهي الفقرة.'],
                            ['second <p>', 'A new paragraph. The browser adds a small gap before it.', 'فقرة جديدة. المتصفح يضيف مسافة صغيرة قبلها.'],
                        ],
                        logic: [
                            'Each <p> is one block of text. The browser ignores extra spaces and empty lines you type in the code, so pressing Enter twice does not make a new paragraph. To start a new paragraph you need a new <p>.',
                            'كل <p> كتلة نص واحدة. يتجاهل المتصفح المسافات الزائدة والأسطر الفارغة التي تكتبها في الكود، فإذا ضغطت Enter مرتين فلن تظهر فقرة جديدة. يجب أن تكتب <p> جديداً.',
                        ],
                        try: [
                            'Add a third paragraph about your hobby.',
                            'أضف فقرة ثالثة عن هوايتك.',
                        ],
                        steps: [
                            [[1], 'h1', 'The title of the page.', 'عنوان الصفحة.'],
                            [[2], 'p', '<p> is a paragraph of normal text, under the title.', '<p> فقرة من النص العادي، تحت العنوان.'],
                            [[3], 'p:nth-of-type(2)', 'A second <p> starts a new paragraph, with a small gap before it.', '<p> ثانٍ يبدأ فقرة جديدة، مع مسافة صغيرة قبلها.'],
                        ],
                    ),

                    // 4
                    $this->lesson(
                        key: 'links-and-attributes',
                        title: ['Links and attributes', 'الروابط والسمات'],
                        intro: [
                            'A link takes the visitor to another page. It is the first tag we meet that needs an attribute.',
                            'الرابط ينقل الزائر إلى صفحة أخرى. وهو أول وسم نقابله يحتاج إلى سمة (Attribute).',
                        ],
                        tags: ['a'],
                        language: 'html',
                        code: '<a href="https://www.wikipedia.org">Visit Wikipedia</a>',
                        explain: [
                            ['<a', 'The link tag (a is short for "anchor").', 'وسم الرابط (حرف a اختصار anchor أي "مرساة").'],
                            ['href="..."', 'An attribute: extra information written inside the opening tag. This one says where the link goes.', 'سمة (Attribute): معلومة إضافية تُكتب داخل وسم البداية. هذه السمة تحدد إلى أين ينقلك الرابط.'],
                            ['Visit Wikipedia', 'The text people see and click.', 'النص الذي يراه الزوار ويضغطون عليه.'],
                            ['</a>', 'Ends the link.', 'ينهي الرابط.'],
                        ],
                        logic: [
                            'An attribute is extra information inside the opening tag, written as name="value". Here the name is href, which means "where to go", and the value is the address. The text between the tags is what people see and click.',
                            'السمة (Attribute) معلومة إضافية داخل وسم البداية، وتُكتب هكذا name="value". هنا الاسم href ومعناه "إلى أين نذهب"، والقيمة هي العنوان. والنص بين الوسمين هو ما يراه الزوار ويضغطون عليه.',
                        ],
                        try: [
                            'Change the address to a website you like, and the text to match.',
                            'غيّر العنوان لموقع تحبه، وغيّر النص ليناسبه.',
                        ],
                        steps: [
                            [[1], 'a', '<a> makes a link. href="…" says where it goes, and Visit Wikipedia is the text people click.', '<a> يصنع رابطاً. و href="…" يحدد إلى أين ينقلك، و Visit Wikipedia هو النص الذي يضغط عليه الزوار.'],
                        ],
                    ),

                    // 6
                    $this->lesson(
                        key: 'your-first-style-with-css',
                        title: ['Your first style with CSS', 'أول تنسيق لك بـ CSS'],
                        intro: [
                            'CSS changes how things look. A CSS rule has three parts: who to style, what to change, and how.',
                            'CSS يغيّر شكل الأشياء. قاعدة CSS لها ثلاثة أجزاء: من نريد تنسيقه، وما الذي نغيّره، وكيف.',
                        ],
                        tags: ['css-selector', 'css-property', 'css-color'],
                        language: 'css',
                        code: "h1 {\n  color: purple;\n}",
                        explain: [
                            ['h1', 'The selector: which elements to style.', 'المحدد (Selector): أي العناصر نريد تنسيقها.'],
                            ['{ }', 'The curly braces hold the style rules.', 'الأقواس المعقوفة تحمل قواعد التنسيق.'],
                            ['color', 'The property: which thing to change, like the color or the size.', 'الخاصية (Property): الشيء الذي نغيّره، مثل اللون أو الحجم.'],
                            ['purple', 'The value: how to change it. CSS knows many color names in English, like purple, red, blue or gold.', 'القيمة (Value): كيف نغيّره. يعرف CSS أسماء ألوان كثيرة بالإنجليزية، مثل purple وred وblue وgold.'],
                            [';', 'Ends this line of style.', 'ينهي سطر التنسيق.'],
                        ],
                        logic: [
                            'CSS reads like a sentence: "For every h1, make the color purple." The selector chooses who, the property chooses what to change, and the value chooses how. The paragraph did not change, because the selector only picked h1.',
                            'يُقرأ CSS كجملة: "لكل h1، اجعل اللون بنفسجياً". المحدد يختار العنصر، والخاصية تختار ما نغيّره، والقيمة تختار كيف. لم تتغير الفقرة لأن المحدد اختار h1 فقط.',
                        ],
                        try: [
                            'Change purple to red, then to blue.',
                            'غيّر purple إلى red ثم إلى blue.',
                        ],
                        compare: true,
                        previewHtml: "<h1>My Website</h1>\n<p>A paragraph.</p>",
                        steps: [
                            [[1, 3], 'h1', 'h1 { } picks every h1 on the page. The braces are empty, so nothing changes yet.', 'h1 { } يختار كل h1 في الصفحة. الأقواس فارغة، لذلك لا يتغير شيء بعد.'],
                            [[2], 'h1', 'color: purple; makes the h1 purple. The paragraph stays the same.', 'color: purple; يجعل العنوان h1 بنفسجياً. وتبقى الفقرة كما هي.'],
                        ],
                    ),

                    // 8
                    $this->lesson(
                        key: 'making-the-page-react-with-javascript',
                        title: ['Making the page react with JavaScript', 'اجعل الصفحة تتفاعل بـ JavaScript'],
                        intro: [
                            'JavaScript changes the page when something happens, like a click. Here a button changes the heading.',
                            'JavaScript يغيّر الصفحة عندما يحدث شيء، مثل ضغطة زر. هنا زر يغيّر العنوان.',
                        ],
                        tags: ['button', 'script'],
                        language: 'html',
                        code: "<h1>Hello</h1>\n<button>Click me</button>\n\n<script>\n  const title = document.querySelector('h1');\n  const btn = document.querySelector('button');\n\n  btn.addEventListener('click', function () {\n    title.textContent = 'You clicked!';\n  });\n</script>",
                        explain: [
                            ['<h1>Hello</h1>', 'The heading that JavaScript will change.', 'العنوان الذي سيغيّره JavaScript.'],
                            ['<button>Click me</button>', 'A button people can click.', 'زر يضغط عليه الزوار.'],
                            ['<script> ... </script>', 'JavaScript code lives between these tags.', 'كود JavaScript يكون بين هذين الوسمين.'],
                            ["const title = document.querySelector('h1');", 'Finds the first h1 on the page and saves it under the name title. A saved name like this is called a variable.', 'يجد أول h1 في الصفحة ويحفظه باسم title. الاسم المحفوظ بهذه الطريقة يسمى متغيراً.'],
                            ["const btn = document.querySelector('button');", 'Finds the button the same way, and saves it under the name btn.', 'يجد الزر بالطريقة نفسها، ويحفظه باسم btn.'],
                            ["btn.addEventListener('click', function () { ... });", '"When the button is clicked, run the code inside."', '"عند الضغط على الزر، نفّذ الكود الموجود بداخله".'],
                            ["title.textContent = 'You clicked!';", 'Replaces the text of the heading.', 'يستبدل نص العنوان.'],
                        ],
                        logic: [
                            'JavaScript waits. First it finds the heading and the button. Then it says: "When someone clicks the button, run this small piece of code." That code replaces the heading text. Nothing happens until the click. That is what makes a page interactive.',
                            'JavaScript ينتظر. أولاً يجد العنوان والزر. ثم يقول: "عندما يضغط أحد على الزر، نفّذ هذا الكود الصغير". والكود يستبدل نص العنوان. لا يحدث شيء حتى الضغطة، وهذا ما يجعل الصفحة تتفاعل.',
                        ],
                        try: [
                            'Change "You clicked!" to your own message and press the button.',
                            'غيّر "You clicked!" إلى رسالة من اختيارك، ثم اضغط على الزر.',
                        ],
                        steps: [
                            [[1], 'h1', 'A heading. JavaScript will change it.', 'عنوان. سيغيّره JavaScript.'],
                            [[2], 'button', 'A button. Clicking it does nothing yet.', 'زر. الضغط عليه لا يفعل شيئاً بعد.'],
                            [[3, 4, 11], null, 'JavaScript goes between <script> and </script>. It does not show on the page.', 'كود JavaScript يوضع بين <script> و</script>. ولا يظهر في الصفحة.'],
                            [[5], 'h1', 'Finds the h1 and keeps it under the name title. The page looks the same.', 'يجد العنوان h1 ويحفظه باسم title. تبقى الصفحة كما هي.'],
                            [[6], 'button', 'Finds the button the same way and keeps it as btn.', 'يجد الزر بالطريقة نفسها ويحفظه باسم btn.'],
                            [[7, 8, 10], 'button', '"When btn is clicked, run the code inside." The inside is empty, so a click still does nothing.', '"عند الضغط على btn، نفّذ الكود الذي بداخله". وما بداخله فارغ، لذلك لا تفعل الضغطة شيئاً بعد.'],
                            [[9], 'h1', 'Changes the heading text. Click the button in the result and watch the heading.', 'يغيّر نص العنوان. اضغط الزر في النتيجة وانظر إلى العنوان.'],
                        ],
                    ),

                    // 7: an icon on the tab
                    $this->lesson(
                        key: 'an-icon-for-your-tab',
                        title: ['An icon for your tab', 'أيقونة لتبويب صفحتك'],
                        intro: [
                            'The small picture next to the page name on the browser tab is called a favicon. One line in <head> adds it.',
                            'الصورة الصغيرة بجانب اسم الصفحة على تبويب المتصفح تسمى أيقونة الموقع (favicon). يضيفها سطر واحد في <head>.',
                        ],
                        tags: ['link', 'head'],
                        language: 'html',
                        code: "<!DOCTYPE html>\n<html>\n  <head>\n    <title>My first page</title>\n    <link rel=\"icon\" href=\"icon.png\">\n  </head>\n  <body>\n    <h1>Look at the tab!</h1>\n  </body>\n</html>",
                        explain: [
                            ['<link>', 'Connects a file to the page. It has no closing tag.', 'يربط ملفاً بالصفحة. وليس له وسم إغلاق.'],
                            ['rel="icon"', 'What the file is for: the tab icon.', 'وظيفة الملف: أيقونة التبويب.'],
                            ['href="icon.png"', 'The picture file. It sits in the same folder as index.html.', 'ملف الصورة. يوضع في المجلد نفسه مع index.html.'],
                            ['inside <head>', 'Like the title, the icon is information about the page.', 'مثل العنوان، الأيقونة معلومة عن الصفحة.'],
                        ],
                        logic: [
                            'The browser reads <head>, finds this line, and loads the picture. If the file name is wrong, it shows a plain icon instead. Use a small square picture, saved as .png.',
                            'يقرأ المتصفح <head>، ويجد هذا السطر، ثم يحمّل الصورة. إذا كان اسم الملف خاطئاً، يعرض أيقونة عادية بدلاً منها. استخدم صورة صغيرة مربعة محفوظة بصيغة png.',
                        ],
                        try: [
                            'Change icon.png to star.png, then to heart.png, and watch the tab above the result.',
                            'غيّر icon.png إلى star.png ثم إلى heart.png، وانظر إلى التبويب فوق النتيجة.',
                        ],
                        steps: [
                            [[1, 2, 3, 4, 6, 7, 8, 9, 10], null, 'The page skeleton you know: a title on the tab and a heading on the page. The tab shows a plain icon.', 'هيكل الصفحة الذي تعرفه: عنوان على التبويب وعنوان في الصفحة. ويعرض التبويب أيقونة عادية.'],
                            [[5], null, '<link rel="icon" href="icon.png"> adds the picture. Look at the tab: your icon is there.', '<link rel="icon" href="icon.png"> يضيف الصورة. انظر إلى التبويب: أيقونتك هناك.'],
                        ],
                    ),

                    // 8 (optional, PART G): the language of the website
                    $this->lesson(
                        key: 'the-language-of-your-site',
                        title: ['The language of your site', 'لغة موقعك'],
                        intro: [
                            'Tell the browser which language your page is in, on the <html> tag. lang="ar" dir="rtl" makes an Arabic page that reads from right to left. lang="en" makes an English page. Your whole website follows the <html> tag of this page, and each website uses one language. Skip this lesson to keep the language you chose for your project.',
                            'أخبر المتصفح بلغة صفحتك في وسم <html>. يجعل lang="ar" dir="rtl" الصفحة عربية تُقرأ من اليمين إلى اليسار. ويجعل lang="en" الصفحة إنجليزية. يتبع موقعك كله وسم <html> في هذه الصفحة، ولكل موقع لغة واحدة. تخطَّ هذا الدرس لتبقى على اللغة التي اخترتها لمشروعك.',
                        ],
                        tags: ['html'],
                        language: 'html',
                        code: "<!DOCTYPE html>\n<html lang=\"ar\" dir=\"rtl\">\n  <head>\n    <title>صفحتي الأولى</title>\n  </head>\n  <body>\n    <h1>مرحباً!</h1>\n    <p>هذه صفحتي.</p>\n  </body>\n</html>",
                        explain: [
                            ['lang="ar"', 'The page is in Arabic. Browsers, search engines and screen readers use it.', 'الصفحة باللغة العربية. تستخدمه المتصفحات ومحركات البحث وقارئات الشاشة.'],
                            ['dir="rtl"', 'Right to left: the text and the layout start on the right.', 'من اليمين إلى اليسار: يبدأ النص والتخطيط من اليمين.'],
                            ['lang="en"', 'An English page. It reads from left to right, so it needs no dir.', 'صفحة إنجليزية. تُقرأ من اليسار إلى اليمين، فلا تحتاج إلى dir.'],
                            ['one language', 'Your whole website follows this tag. Write all its text in that language.', 'يتبع موقعك كله هذا الوسم. اكتب كل نصوصه بتلك اللغة.'],
                        ],
                        logic: [
                            'With dir="rtl" the browser starts each line on the right, puts the first item of a row on the right and mirrors the layout. Your CSS stays the same.',
                            'مع dir="rtl" يبدأ المتصفح كل سطر من اليمين، ويضع أول عنصر في الصف على اليمين، ويعكس التخطيط. ويبقى كود CSS كما هو.',
                        ],
                        try: [
                            'Change dir="rtl" to dir="ltr" and watch the text move to the left. Then put it back if your website is in Arabic.',
                            'غيّر dir="rtl" إلى dir="ltr" وانظر كيف ينتقل النص إلى اليسار. ثم أرجعه إذا كان موقعك بالعربية.',
                        ],
                        steps: [
                            [[1, 3, 4, 5, 6, 7, 8, 9, 10], null, 'The page skeleton you know, with Arabic words in it.', 'هيكل الصفحة الذي تعرفه، وفيه كلمات عربية.'],
                            [[2], null, 'lang="ar" says the page is in Arabic, and dir="rtl" makes it read from right to left: the heading moves to the right.', 'يقول lang="ar" إن الصفحة عربية، ويجعلها dir="rtl" تُقرأ من اليمين إلى اليسار: ينتقل العنوان إلى اليمين.'],
                        ],
                        optional: true,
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
        $guides = $this->lessonGuides();

        // The optional picture lessons come last, so no lesson before them moves (tried lessons are kept by position)
        foreach ($this->pictureLessons() as $template => $parts) {
            foreach ($parts as $part => $lesson) {
                $guides[$template][$part]['guide']['lessons'][] = $lesson;
            }
        }

        return $guides;
    }

    /**
     * @return array<string, array<string, array<string, mixed>>>
     */
    private function lessonGuides(): array
    {
        return [
            'portfolio' => [
                'navbar' => $this->lessonsGuide(
                    objective: ['Build the bar at the top of your portfolio that takes visitors to each section.', 'تبني الشريط أعلى معرض أعمالك الذي ينقل الزائر إلى كل قسم.'],
                    concepts: [
                        ['<nav> holds your name and a list of links.', 'العنصر <nav> يحمل اسمك وقائمة الروابط.'],
                        ['A link that starts with # jumps inside the same page.', 'الرابط الذي يبدأ بـ # ينقلك داخل الصفحة نفسها.'],
                        ['display: flex puts items in one row.', 'display: flex يضع العناصر في صف واحد.'],
                        [':hover styles a link while the mouse is on it.', ':hover ينسّق الرابط عندما تكون الفأرة فوقه.'],
                    ],
                    requirements: [
                        ['In index.html (the page content), build a <nav> with your name (class="logo") and a list of links to #about, #projects and #contact.', 'في الملف index.html ابنِ <nav> فيه اسمك (class="logo") وقائمة روابط إلى #about ثم #projects ثم #contact.'],
                        ['In style.css (the look), put the logo and the links on one row and remove the bullets.', 'في الملف style.css ضع الشعار والروابط في صف واحد وأزل النقاط.'],
                        ['Give the bar a background color and padding.', 'أعطِ الشريط لون خلفية ومسافة داخلية (padding).'],
                        ['Change the link color on :hover.', 'غيّر لون الرابط عند :hover.'],
                    ],
                    lessons: [
                        // 1
                        $this->lesson(
                            key: 'the-menu-in-html',
                            title: ['The menu in HTML', 'القائمة في HTML'],
                            intro: [
                                'A <nav> with your name and a list of links.',
                                'عنصر <nav> فيه اسمك وقائمة روابط.',
                            ],
                            tags: ['nav', 'ul', 'li', 'a', 'class'],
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
                                ['<nav>', 'The menu box: it holds everything.', 'صندوق القائمة: يحمل كل شيء.'],
                                ['<span class="logo">', 'The logo spot: your name today, a small logo picture later. class="logo" is the name tag CSS uses to style it.', 'مكان الشعار: اسمك اليوم، وصورة شعار صغيرة لاحقاً. و class="logo" هو الاسم المميِّز الذي يستخدمه CSS لتنسيقه.'],
                                ['<ul>', 'The list of links.', 'قائمة الروابط.'],
                                ['<li>', 'One item: one link.', 'عنصر واحد: رابط واحد.'],
                                ['href="#about"', 'The # means "on this page": it jumps to the section with id="about".', 'علامة # تعني "في هذه الصفحة": ينقلك إلى القسم الذي له id="about".'],
                            ],
                            logic: [
                                'The sections come in the next stages, so the links do not move yet. That is normal.',
                                'الأقسام التي تحمل هذه المعرّفات ستأتي في المراحل القادمة، لذلك لا تعمل الروابط الآن. وهذا طبيعي.',
                            ],
                            try: [
                                'Write your own name in the logo.',
                                'اكتب اسمك في الشعار.',
                            ],
                            steps: [
                                [[1, 8], 'nav', '<nav> opens the menu box and </nav> closes it. It goes at the very top of the page, where visitors look for the menu first. It is empty for now: the dashed line shows where it is.', '<nav> يفتح صندوق القائمة و</nav> يغلقه. مكانه في أعلى الصفحة، لأن الزائر يبحث عن القائمة هناك أولاً. الصندوق فارغ الآن، والخط المتقطع يوضح مكانه.'],
                                [[2], '.logo', 'This is the logo spot: the first thing in the bar, where visitors see who the site belongs to. Today it holds your name; later you can put a small logo picture here instead. <span> is a small box around the name, and class="logo" is its name tag: CSS uses it to style your logo.', 'هذا مكان الشعار: أول شيء في الشريط، ومنه يعرف الزائر صاحب الموقع. اليوم نضع فيه اسمك، ويمكنك لاحقاً أن تضع مكانه صورة شعار صغيرة. و<span> صندوق صغير حول الاسم، و class="logo" اسم مميِّز له يستخدمه CSS لينسّق الشعار.'],
                                [[3, 7], 'ul', '<ul> starts a list and </ul> ends it. The list is empty for now: the dashed box is where its items will go.', '<ul> يبدأ قائمة و</ul> ينهيها. القائمة فارغة الآن، والصندوق المتقطع هو مكان عناصرها.'],
                                [[4], 'li', '<li> is one item of the list, so the browser puts a bullet in front of it. Inside it, <a href="#about"> turns About into a link. href says where the link goes, and the # means "on this same page": the link jumps to the part with id="about", the About section you build in a later stage.', '<li> عنصر واحد من القائمة، لذلك يضع المتصفح نقطة أمامه. وبداخله <a href="#about"> يجعل كلمة About رابطاً. و href يحدد إلى أين يذهب الرابط، وعلامة # تعني "في الصفحة نفسها": ينقلك الرابط إلى الجزء الذي له id="about"، أي قسم About الذي تبنيه في مرحلة قادمة.'],
                                [[5, 6], 'li:nth-child(n+2)', 'Two more items, one <li> each: #projects and #contact. Keep the links in the same order as the sections on your page, so the menu reads like the page, from top to bottom.', 'عنصران آخران، لكل واحد <li>: #projects ثم #contact. رتّب الروابط بترتيب الأقسام نفسه في صفحتك، فتُقرأ القائمة مثل الصفحة من الأعلى إلى الأسفل.'],
                            ],
                        ),

                        // 2
                        $this->lesson(
                            key: 'one-row-with-flexbox',
                            title: ['One row with Flexbox', 'صف واحد بـ Flexbox'],
                            intro: [
                                'display: flex puts the logo and the links side by side. Your style.css already starts with body { margin: 0 }, so the white edge the browser adds is gone and the bar reaches both sides. Your name (class="logo") is already in the Aurie logo font.',
                                'display: flex يضع الشعار والروابط بجانب بعضها. يبدأ الملف style.css بالقاعدة body { margin: 0 }، فتختفي الحافة البيضاء التي يضيفها المتصفح ويصل الشريط إلى الجانبين. اسمك (class="logo") مكتوب مسبقاً بخط شعار Aurie.',
                            ],
                            tags: ['css-display-flex', 'css-justify-content', 'css-gap', 'css-list-style'],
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
  margin: 0;
  padding: 0;
}
CODE,
                            explain: [
                                ['display: flex;', 'Puts the children in one row.', 'يضع العناصر التي بداخله في صف واحد.'],
                                ['justify-content: space-between;', 'Logo at one end, links at the other.', 'الشعار في طرف والروابط في الطرف الآخر.'],
                                ['align-items: center;', 'Lines them up in the middle.', 'يحاذيها في المنتصف.'],
                                ['gap: 20px;', 'Space between the links.', 'مسافة بين الروابط.'],
                                ['list-style: none;', 'Removes the bullets. margin and padding 0 remove the list\'s own space.', 'يزيل النقاط. وmargin وpadding بقيمة 0 يزيلان مسافة القائمة.'],
                            ],
                            logic: [
                                'flex is used twice: the nav is a row (logo + list), and the list is a row (the links).',
                                'استخدمنا flex مرتين: وسم nav صف (الشعار + القائمة)، والقائمة صف (الروابط).',
                            ],
                            try: [
                                'Change space-between to center.',
                                'غيّر space-between إلى center.',
                            ],
                            compare: true,
                            previewHtml: self::NAVBAR_HTML,
                            steps: [
                                [[1, 2, 5], 'nav', 'display: flex puts what is inside the nav in one row: your name and the list now sit side by side.', 'display: flex يضع ما بداخل عنصر nav في صف واحد: اسمك والقائمة الآن بجانب بعضهما.'],
                                [[3], 'nav', 'justify-content: space-between pushes them apart: your name at one end, the list at the other.', 'justify-content: space-between يباعد بينهما: اسمك في طرف، والقائمة في الطرف الآخر.'],
                                [[4], 'nav', 'align-items: center lines them up in the middle, so your name and the list sit at the same height.', 'align-items: center يحاذيهما في المنتصف، فيكون اسمك والقائمة على الارتفاع نفسه.'],
                                [[6, 7, 8, 13], 'ul', 'The list gets display: flex too, so the links stand in one row instead of one under the other.', 'القائمة أيضاً تأخذ display: flex، فتقف الروابط في صف واحد بدلاً من أن تكون واحداً تحت الآخر.'],
                                [[9], 'ul', 'gap: 20px puts 20 pixels of space between the links.', 'gap: 20px يضع مسافة 20 بكسل بين الروابط.'],
                                [[10], 'ul', 'list-style: none removes the bullets.', 'list-style: none يزيل النقاط.'],
                                [[11, 12], 'ul', 'margin: 0 and padding: 0 remove the space a list has by itself, so the links stay inside the bar.', 'margin: 0 و padding: 0 يزيلان المسافة التي تأخذها القائمة تلقائياً، فتبقى الروابط داخل الشريط.'],
                            ],
                        ),

                        // 3
                        $this->lesson(
                            key: 'color-and-space',
                            title: ['Color and space', 'اللون والمسافة'],
                            intro: [
                                'A dark background, space inside, and white links.',
                                'خلفية داكنة، ومسافة داخلية، وروابط بيضاء.',
                            ],
                            tags: ['css-background', 'css-padding', 'css-color', 'css-text-decoration'],
                            language: 'css',
                            code: <<<'CODE'
nav {
  background: black;
  padding: 16px 32px;
}

nav a, .logo {
  color: white;
  text-decoration: none;
}
CODE,
                            explain: [
                                ['background', 'The color behind the bar.', 'اللون خلف الشريط.'],
                                ['padding: 16px 32px;', 'Space inside: top and bottom, then the sides.', 'مسافة داخلية: أعلى وأسفل، ثم الجانبان.'],
                                ['nav a, .logo', 'The links inside the menu, and your name. The dot means "this class".', 'الروابط داخل القائمة، واسمك. النقطة تعني "هذا class".'],
                                ['text-decoration: none;', 'Removes the line under links.', 'يزيل الخط تحت الروابط.'],
                            ],
                            logic: [
                                'Light text on a dark background is easy to read.',
                                'النص الفاتح على خلفية داكنة سهل القراءة.',
                            ],
                            try: [
                                'Change the background color to navy or teal.',
                                'غيّر لون الخلفية، مثل navy أو teal.',
                            ],
                            steps: [
                                [[1, 2, 4], 'nav', 'background: black paints the bar dark.', 'background: black يلوّن الشريط بلون داكن.'],
                                [[3], 'nav', 'padding: 16px 32px adds space inside the bar: 16px above and below, 32px on the sides.', 'padding: 16px 32px يضيف مسافة داخل الشريط: 16px أعلى وأسفل، و32px على الجانبين.'],
                                [[5, 6, 7, 9], 'nav a, .logo', 'nav a picks only the links inside the nav, so links in other parts of your page keep their own color. The comma means "and": .logo is your name. color: white makes them easy to read on the dark bar.', 'nav a يختار الروابط داخل nav فقط، فتحتفظ الروابط في باقي الصفحة بلونها. الفاصلة تعني "و": .logo هو اسمك. و color: white يجعلها سهلة القراءة على الشريط الداكن.'],
                                [[8], 'nav a', 'text-decoration: none removes the line under the links.', 'text-decoration: none يزيل الخط تحت الروابط.'],
                            ],
                            compare: true,
                            previewHtml: "<style>\nnav { display:flex; justify-content:space-between; align-items:center; }\nul { display:flex; gap:20px; list-style:none; margin:0; padding:0; }\n</style>\n".self::NAVBAR_HTML,
                        ),

                        // 4
                        $this->lesson(
                            key: 'react-to-the-mouse',
                            title: ['React to the mouse', 'تفاعل مع الفأرة'],
                            intro: [
                                ':hover changes a link only while the mouse is on it.',
                                ':hover يغيّر الرابط فقط عندما تكون الفأرة فوقه.',
                            ],
                            tags: ['css-hover', 'css-color'],
                            language: 'css',
                            code: <<<'CODE'
nav a:hover {
  color: peachpuff;
}
CODE,
                            explain: [
                                ['nav a:hover', 'A link in the menu, while the mouse is on it.', 'رابط في القائمة عندما تكون الفأرة فوقه.'],
                                ['color: peachpuff;', 'Its color during the hover.', 'لونه أثناء مرور الفأرة (hover).'],
                            ],
                            logic: [
                                'When the mouse leaves, the link goes back to its normal color by itself.',
                                'عندما تبتعد الفأرة، يعود الرابط إلى لونه العادي تلقائياً.',
                            ],
                            try: [
                                'Pick another hover color, like gold or pink.',
                                'اختر لوناً آخر لحالة hover، مثل gold أو pink.',
                            ],
                            steps: [
                                [[1, 3], null, 'nav a:hover picks a link in the menu only while the mouse is on it. The rule is still empty, so nothing changes yet.', 'nav a:hover يختار الرابط في القائمة فقط عندما تكون الفأرة فوقه. القاعدة ما زالت فارغة، لذلك لا يتغير شيء بعد.'],
                                [[2], null, 'color: peachpuff is the link color during the hover. Point at a link in the result (on a phone, tap it) and watch it change.', 'color: peachpuff هو لون الرابط أثناء hover. ضع الفأرة على رابط في النتيجة (أو المسه على الهاتف) وشاهد لونه يتغير.'],
                            ],
                            previewHtml: "<style>\nnav { display:flex; justify-content:space-between; align-items:center; background:black; padding:16px 32px; }\nul { display:flex; gap:20px; list-style:none; margin:0; padding:0; }\nnav a, .logo { color:white; text-decoration:none; }\n</style>\n".self::NAVBAR_HTML,
                            pointer: 'nav ul a',
                        ),
                    ],
                    minutes: 15,
                    resources: [
                        $this->video('Kevin Powell: Create a responsive navigation with no JavaScript', 'Kevin Powell: شريط تنقل متجاوب بدون JavaScript', '8QKOaTYvYUA'),
                        $this->resource('MDN: The nav element', 'MDN: عنصر nav', 'Web/HTML/Element/nav'),
                        $this->resource('MDN: Flexbox basics', 'MDN: أساسيات Flexbox', 'Learn/CSS/CSS_layout/Flexbox'),
                        $this->resource('MDN: :hover', 'MDN: :hover', 'Web/CSS/:hover'),
                    ],
                ),
                'hero' => $this->lessonsGuide(
                    objective: ['Build the first big area visitors see: your name, one sentence and a button.', 'تبني أول مساحة كبيرة يراها الزائر: اسمك، وجملة، وزر.'],
                    concepts: [
                        ['<section> groups one part of the page.', 'العنصر <section> يجمع جزءاً واحداً من الصفحة.'],
                        ['<h1> is the main title. Use it once per page.', 'العنصر <h1> هو العنوان الرئيسي. استخدمه مرة واحدة في الصفحة.'],
                        ['text-align, font-size and margin shape the text.', 'text-align وfont-size وmargin يشكّلون النص.'],
                        ['background-color and background-image put a color or a picture behind the hero.', 'background-color وbackground-image يضعان لوناً أو صورة خلف القسم الرئيسي.'],
                        ['A link can look like a button.', 'يمكن أن يبدو الرابط مثل زر.'],
                    ],
                    requirements: [
                        ['In index.html (the page content), add a <section class="hero"> with an <h1>, a <p> and a link with class="btn" to #projects.', 'في الملف index.html أضف <section class="hero"> فيه <h1> و<p> ورابط class="btn" إلى #projects.'],
                        ['In style.css (the look), choose where the hero text sits (center or left) and add space around it.', 'في الملف style.css (الشكل)، اختر مكان نص القسم الرئيسي (في الوسط أو على اليمين)، وأضف مسافة حوله.'],
                        ['Make the h1 bigger than the paragraph.', 'اجعل العنوان h1 أكبر من الفقرة.'],
                        ['Style .btn like a button with a :hover color.', 'نسّق .btn مثل زر مع لون عند :hover.'],
                    ],
                    lessons: [
                        // 1
                        $this->lesson(
                            key: 'name-sentence-button',
                            title: ['Name, sentence, button', 'اسم، جملة، زر'],
                            intro: [
                                'The hero says who you are, what you do, and where to click.',
                                'القسم الرئيسي (hero) يخبر الزائر من أنت، وماذا تعمل، وأين يضغط.',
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
                                ['class="btn"', 'CSS will turn this link into a button.', 'سيحوّل CSS هذا الرابط إلى زر.'],
                            ],
                            logic: [
                                'HTML gives the meaning. CSS gives the looks in the next lessons.',
                                'HTML يعطي المعنى، وCSS يعطي الشكل في الدروس القادمة.',
                            ],
                            try: [
                                'Write your own name and sentence.',
                                'اكتب اسمك وجملتك.',
                            ],
                            steps: [
                                [[1, 5], '.hero', '<section class="hero"> is one part of the page. It is empty for now.', '<section class="hero"> جزء من الصفحة. وهو فارغ الآن.'],
                                [[2], 'h1', '<h1> is the biggest title: your name.', '<h1> أكبر عنوان: اسمك.'],
                                [[3], 'p', '<p> is one short sentence about you.', '<p> جملة قصيرة عنك.'],
                                [[4], '.btn', 'A link with class="btn". It looks like a normal link until CSS makes it a button.', 'رابط له class="btn". يبدو رابطاً عادياً حتى يجعله CSS زراً.'],
                            ],
                        ),

                        // 2
                        $this->lesson(
                            key: 'center-and-size',
                            title: ['Center and size', 'التوسيط والحجم'],
                            intro: [
                                'Center the text, add space, and make the title the biggest.',
                                'وسّط النص، وأضف مسافة، واجعل العنوان هو الأكبر.',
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
  color: darkslategray;
}
CODE,
                            explain: [
                                ['text-align: center;', 'Text in the middle.', 'النص في الوسط.'],
                                ['padding: 40px 20px;', 'Space inside the hero.', 'مسافة داخلية حول النص.'],
                                ['.hero h1', 'The h1 inside .hero.', 'عنوان h1 الموجود داخل القسم.'],
                                ['font-size: 48px;', 'Bigger number, bigger letters.', 'رقم أكبر، حروف أكبر.'],
                                ['margin: 0 0 12px;', 'Space outside: only 12px under the title.', 'مسافة خارجية: 12px فقط تحت العنوان.'],
                            ],
                            logic: [
                                'Padding is space inside a box. Margin is space outside it.',
                                'padding مسافة داخل الصندوق. وmargin مسافة خارجه.',
                            ],
                            try: [
                                'Change the h1 size to 64px.',
                                'غيّر حجم العنوان h1 إلى 64px.',
                            ],
                            compare: true,
                            previewHtml: self::HERO_HTML,
                            steps: [
                                [[1, 2, 4], '.hero', 'text-align: center moves all the text of the hero to the middle.', 'text-align: center ينقل كل نص القسم الرئيسي إلى الوسط.'],
                                [[3], '.hero', 'padding: 40px 20px adds space inside the hero: 40px above and below, 20px on the sides.', 'padding: 40px 20px يضيف مسافة داخل القسم الرئيسي: 40px أعلى وأسفل، و20px على الجانبين.'],
                                [[5, 6, 7, 9], '.hero h1', '.hero h1 picks the h1 inside the hero. font-size: 48px makes it bigger.', '.hero h1 يختار العنوان h1 داخل القسم الرئيسي. و font-size: 48px يجعله أكبر.'],
                                [[8], '.hero h1', 'margin: 0 0 12px leaves only 12px of space under the title.', 'margin: 0 0 12px يترك مسافة 12px فقط تحت العنوان.'],
                                [[10, 11, 12, 14], '.hero p', 'font-size: 20px makes the sentence a little bigger than normal text.', 'font-size: 20px يجعل الجملة أكبر قليلاً من النص العادي.'],
                                [[13], '.hero p', 'color: darkslategray makes the sentence a softer color than the title.', 'color: darkslategray يجعل لون الجملة أهدأ من العنوان.'],
                            ],
                        ),

                        // 3
                        $this->lesson(
                            key: 'a-color-or-a-picture-behind',
                            title: ['A color or a picture behind', 'لون أو صورة في الخلفية'],
                            intro: [
                                'Give the hero a background: a color, a picture, or both.',
                                'أعطِ القسم الرئيسي خلفية: لوناً، أو صورة، أو الاثنين معاً.',
                            ],
                            tags: ['css-background', 'css-background-image'],
                            language: 'css',
                            code: <<<'CODE'
.hero {
  background-color: lavender;
  background-image: url("/images/guide/hero.svg");
  background-size: cover;
  background-position: center;
}
CODE,
                            explain: [
                                ['background-color: lavender;', 'A light color behind the hero.', 'لون فاتح خلف القسم الرئيسي.'],
                                ['background-image: url("/images/guide/hero.svg");', 'A picture on top of the color. url() holds the address of the picture.', 'صورة فوق اللون. وurl() يحمل عنوان الصورة.'],
                                ['background-size: cover;', 'The picture fills the whole hero without being squashed.', 'الصورة تملأ القسم الرئيسي كله دون أن تتشوه.'],
                                ['background-position: center;', 'The middle of the picture stays in view.', 'يبقى منتصف الصورة ظاهراً.'],
                            ],
                            logic: [
                                'Keep the color even when you use a picture: it shows while the picture loads, or if the picture is missing. When text sits on a picture, add a dark layer on top so the text stays easy to read: background-image: linear-gradient(rgba(0, 0, 0, 0.5), rgba(0, 0, 0, 0.5)), url("/images/guide/hero.svg"); and color: white for the text.',
                                'احتفظ باللون حتى عند استخدام صورة: فهو يظهر أثناء تحميل الصورة، أو إذا لم توجد. وعندما يكون النص فوق صورة، أضف فوقها طبقة داكنة حتى يبقى النص سهل القراءة: background-image: linear-gradient(rgba(0, 0, 0, 0.5), rgba(0, 0, 0, 0.5)), url("/images/guide/hero.svg"); واجعل لون النص color: white.',
                            ],
                            try: [
                                'Delete the background-image line to keep only the color, then change lavender to peachpuff.',
                                'احذف سطر background-image لتبقى الخلفية لوناً فقط، ثم غيّر lavender إلى peachpuff.',
                            ],
                            compare: true,
                            previewHtml: "<style>\n.hero { text-align:center; padding:40px 20px; }\n.hero h1 { font-size:48px; margin:0 0 12px; }\n.hero p { font-size:20px; color:darkslategray; }\n</style>\n".self::HERO_HTML,
                            steps: [
                                [[1, 6], '.hero', '.hero { } picks the hero again. It is empty, so nothing changes yet.', '.hero { } يختار القسم الرئيسي مرة أخرى. وهو فارغ، لذلك لا يتغير شيء بعد.'],
                                [[2], '.hero', 'background-color: lavender paints the hero a light purple. If you only want a color, you can stop here.', 'background-color: lavender يلوّن القسم الرئيسي بلون بنفسجي فاتح. إذا أردت لوناً فقط، يمكنك التوقف هنا.'],
                                [[3], '.hero', 'background-image puts a picture on top of the color. url("…") is the address of the picture.', 'background-image يضع صورة فوق اللون. و url("…") هو عنوان الصورة.'],
                                [[4], '.hero', 'background-size: cover makes the picture fill the whole hero, without squashing it.', 'background-size: cover يجعل الصورة تملأ القسم الرئيسي كله دون أن تتشوه.'],
                                [[5], '.hero', 'background-position: center keeps the middle of the picture in view when the screen is narrow.', 'background-position: center يُبقي منتصف الصورة ظاهراً عندما تكون الشاشة ضيقة.'],
                            ],
                        ),

                        // 4
                        $this->lesson(
                            key: 'make-a-button',
                            title: ['Make a button', 'اصنع زراً'],
                            intro: [
                                'A button is a link with a background, space and round corners.',
                                'الزر هو رابط له خلفية ومسافة وزوايا مدورة.',
                            ],
                            tags: ['css-background', 'css-padding', 'css-border-radius', 'css-hover'],
                            language: 'css',
                            code: <<<'CODE'
.btn {
  display: inline-block;
  background: purple;
  color: white;
  padding: 12px 28px;
  border-radius: 8px;
  text-decoration: none;
}

.btn:hover {
  background: indigo;
}
CODE,
                            explain: [
                                ['display: inline-block;', 'Lets the link take padding.', 'يجعل الرابط يقبل padding.'],
                                ['padding: 12px 28px;', 'Big enough to click.', 'كبير بما يكفي للضغط.'],
                                ['border-radius: 8px;', 'Round corners.', 'زوايا مدورة.'],
                                ['.btn:hover', 'Another color under the mouse.', 'لون آخر عند مرور الفأرة.'],
                            ],
                            logic: [
                                'The hover color tells the visitor the button can be clicked.',
                                'لون حالة hover يخبر الزائر أن الزر قابل للضغط.',
                            ],
                            try: [
                                'Change the button background color to teal or crimson.',
                                'غيّر لون خلفية الزر، مثل teal أو crimson.',
                            ],
                            compare: true,
                            previewHtml: "<style>\n.hero { text-align:center; padding:40px 20px; }\n.hero h1 { font-size:48px; margin:0 0 12px; }\n.hero p { font-size:20px; color:darkslategray; }\n</style>\n".self::HERO_HTML,
                            steps: [
                                [[1, 2, 8], '.btn', 'display: inline-block lets the link take space around it, so the next lines can work.', 'display: inline-block يسمح للرابط بأن يأخذ مسافة حوله، حتى تعمل الأسطر التالية.'],
                                [[3], '.btn', 'background: purple gives the link a purple background.', 'background: purple يعطي الرابط خلفية بنفسجية.'],
                                [[4], '.btn', 'color: white makes the text easy to read on that background.', 'color: white يجعل النص سهل القراءة على هذه الخلفية.'],
                                [[5], '.btn', 'padding: 12px 28px adds space inside, so the button is big enough to click.', 'padding: 12px 28px يضيف مسافة داخلية، فيصبح الزر كبيراً بما يكفي للضغط.'],
                                [[6], '.btn', 'border-radius: 8px rounds the corners.', 'border-radius: 8px يجعل الزوايا مدورة.'],
                                [[7], '.btn', 'text-decoration: none removes the line under the text.', 'text-decoration: none يزيل الخط تحت النص.'],
                                [[9, 10, 12], '.btn', '.btn:hover { } picks the button while the mouse is on it. It is empty, so nothing changes yet.', '.btn:hover { } يختار الزر عندما تكون الفأرة فوقه. وهو فارغ، لذلك لا يتغير شيء بعد.'],
                                [[11], '.btn', 'background: indigo is the hover color. Point at the button in the result (or tap it).', 'background: indigo هو لون hover. ضع الفأرة على الزر في النتيجة (أو المسه).'],
                            ],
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
                'about' => $this->lessonsGuide(
                    objective: ['Tell visitors who you are in a short paragraph, and show your skills as small tags.', 'تعرّف الزائر بنفسك في فقرة قصيرة، وتعرض مهاراتك على شكل وسوم صغيرة.'],
                    concepts: [
                        ['<section id="about"> is where the "About" link in the navbar takes you.', 'القسم <section id="about"> هو المكان الذي ينقلك إليه رابط "About" في شريط التنقل.'],
                        ['<h2> is the title of a section, under the page <h1>.', 'العنوان <h2> هو عنوان القسم، وهو أصغر من عنوان الصفحة <h1>.'],
                        ['A <ul> list holds your skills, one <li> each.', 'القائمة <ul> تحمل مهاراتك، ولكل مهارة عنصر <li>.'],
                        ['Flexbox with flex-wrap turns the list into a row of tags.', 'Flexbox مع flex-wrap يحوّل القائمة إلى صف من الوسوم.'],
                    ],
                    requirements: [
                        ['In index.html (the page content), add a <section id="about"> with an <h2> and a short paragraph about you.', 'في الملف index.html أضف <section id="about"> فيه <h2> وفقرة قصيرة عنك.'],
                        ['Add a <ul class="skills"> with at least three skills.', 'أضف <ul class="skills"> فيها ثلاث مهارات على الأقل.'],
                        ['In style.css (the look), put the skills in a row that wraps and remove the bullets.', 'في الملف style.css ضع المهارات في صف يلتف، وأزل النقاط.'],
                        ['Give each skill a background, padding and round corners.', 'أعطِ كل مهارة خلفية ومسافة داخلية وزوايا مدورة.'],
                    ],
                    lessons: [
                        // 1
                        $this->lesson(
                            key: 'a-few-words-about-you',
                            title: ['A few words about you', 'كلمات قليلة عنك'],
                            intro: [
                                'A title, one short paragraph, and a list of the things you can do.',
                                'عنوان، وفقرة قصيرة، وقائمة بالأشياء التي تجيدها.',
                            ],
                            tags: ['section', 'id', 'h2', 'p', 'ul', 'li'],
                            language: 'html',
                            code: self::ABOUT_HTML,
                            explain: [
                                ['<section id="about">', 'The navbar link #about jumps here.', 'رابط #about في شريط التنقل ينقلك إلى هنا.'],
                                ['<h2>', 'The title of this section.', 'عنوان هذا القسم.'],
                                ['<ul class="skills">', 'The list of skills, with a class for CSS.', 'قائمة المهارات، مع class لـ CSS.'],
                                ['<li>', 'One skill.', 'مهارة واحدة.'],
                            ],
                            logic: [
                                'Your navbar links now have a place to go: click About and the page jumps here.',
                                'أصبح لروابط شريط التنقل مكان تذهب إليه: اضغط About وستنتقل الصفحة إلى هنا.',
                            ],
                            try: [
                                'Write your own sentence and add one more skill.',
                                'اكتب جملتك الخاصة، وأضف مهارة أخرى.',
                            ],
                            steps: [
                                [[1, 9], '#about', '<section id="about"> is the About part. The navbar link #about jumps here.', '<section id="about"> هو قسم "من أنا". ورابط #about في شريط التنقل ينقلك إلى هنا.'],
                                [[2], 'h2', '<h2> is the title of this section.', '<h2> عنوان هذا القسم.'],
                                [[3], 'p', '<p> is one sentence about you.', '<p> جملة عنك.'],
                                [[4, 8], '.skills', '<ul class="skills"> starts the list of your skills. It is empty for now.', '<ul class="skills"> يبدأ قائمة مهاراتك. وهي فارغة الآن.'],
                                [[5], '.skills li', '<li> is one skill, with a bullet in front of it.', '<li> مهارة واحدة، وأمامها نقطة.'],
                                [[6, 7], '.skills li:nth-child(n+2)', 'Two more skills, one <li> each.', 'مهارتان أخريان، لكل واحدة <li>.'],
                            ],
                        ),

                        // 2
                        $this->lesson(
                            key: 'a-row-of-skills',
                            title: ['A row of skills', 'صف من المهارات'],
                            intro: [
                                'Flexbox puts the skills side by side, and flex-wrap moves them to a new line when there is no room.',
                                'Flexbox يضع المهارات بجانب بعضها، وflex-wrap ينقلها إلى سطر جديد عندما لا تتسع المساحة.',
                            ],
                            tags: ['css-display-flex', 'css-flex-wrap', 'css-gap', 'css-list-style'],
                            language: 'css',
                            code: <<<'CODE'
.skills {
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
  list-style: none;
  padding: 0;
}

#about {
  padding: 40px 20px;
}
CODE,
                            explain: [
                                ['display: flex;', 'The skills in one row.', 'المهارات في صف واحد.'],
                                ['flex-wrap: wrap;', 'No room? The next skill goes to a new line.', 'لا توجد مساحة؟ تنتقل المهارة التالية إلى سطر جديد.'],
                                ['list-style: none;', 'Removes the bullets.', 'يزيل النقاط.'],
                                ['padding: 0;', 'Removes the space a list has on its start side.', 'يزيل المسافة التي تكون في بداية القائمة.'],
                                ['#about { padding: 40px 20px; }', 'Space inside the section, so the text stays off the edges of the page.', 'مسافة داخل القسم، حتى يبتعد النص عن حواف الصفحة.'],
                            ],
                            logic: [
                                'A list is still a list for screen readers, even when it looks like a row.',
                                'تبقى القائمة قائمةً لقارئات الشاشة، حتى عندما تبدو صفاً.',
                            ],
                            try: [
                                'Change gap: 8px to gap: 24px.',
                                'غيّر gap: 8px إلى gap: 24px.',
                            ],
                            compare: true,
                            previewHtml: self::ABOUT_HTML,
                            steps: [
                                [[1, 2, 7], '.skills', 'display: flex puts the skills in one row.', 'display: flex يضع المهارات في صف واحد.'],
                                [[3], '.skills', 'flex-wrap: wrap lets them move to a new line when the row is full.', 'flex-wrap: wrap يسمح لها بالانتقال إلى سطر جديد عندما يمتلئ الصف.'],
                                [[4], '.skills', 'gap: 8px puts space between the skills.', 'gap: 8px يضع مسافة بين المهارات.'],
                                [[5], '.skills', 'list-style: none removes the bullets.', 'list-style: none يزيل النقاط.'],
                                [[6], '.skills', 'padding: 0 removes the space a list has by itself on the side.', 'padding: 0 يزيل المسافة التي تأخذها القائمة تلقائياً على الجانب.'],
                                [[8, 9, 10, 11], '#about', 'padding: 40px 20px puts space inside the section, so the text stays off the edges of the page.', 'padding: 40px 20px يضع مسافة داخل القسم، حتى يبتعد النص عن حواف الصفحة.'],
                            ],
                        ),

                        // 3
                        $this->lesson(
                            key: 'skills-as-tags',
                            title: ['Skills as tags', 'المهارات كوسوم'],
                            intro: [
                                'A soft background, some space and very round corners turn each skill into a tag.',
                                'خلفية هادئة، ومسافة صغيرة، وزوايا مدورة جداً تحوّل كل مهارة إلى وسم.',
                            ],
                            tags: ['css-background', 'css-padding', 'css-border-radius'],
                            language: 'css',
                            code: <<<'CODE'
.skills li {
  background: peachpuff;
  padding: 4px 12px;
  border-radius: 999px;
}
CODE,
                            explain: [
                                ['.skills li', 'Every <li> inside .skills.', 'كل <li> داخل .skills.'],
                                ['padding: 4px 12px;', 'A little space inside each tag.', 'مسافة صغيرة داخل كل وسم.'],
                                ['border-radius: 999px;', 'A very big number gives fully round ends.', 'الرقم الكبير جداً يجعل الطرفين مستديرين تماماً.'],
                            ],
                            logic: [
                                'One rule styles every skill: add a new <li> and it looks right at once.',
                                'قاعدة واحدة تنسّق كل المهارات: أضف <li> جديداً وسيظهر بالشكل الصحيح مباشرة.',
                            ],
                            try: [
                                'Change border-radius to 4px.',
                                'غيّر border-radius إلى 4px.',
                            ],
                            compare: true,
                            previewHtml: "<style>\n".self::ABOUT_CSS."</style>\n".self::ABOUT_HTML,
                            steps: [
                                [[1, 5], '.skills li', '.skills li picks every skill. The rule is empty, so nothing changes yet.', '.skills li يختار كل مهارة. القاعدة فارغة، لذلك لا يتغير شيء بعد.'],
                                [[2], '.skills li', 'background: peachpuff gives each skill a soft peach background.', 'background: peachpuff يعطي كل مهارة خلفية بلون الخوخ الهادئ.'],
                                [[3], '.skills li', 'padding: 4px 12px adds space around the word.', 'padding: 4px 12px يضيف مسافة حول الكلمة.'],
                                [[4], '.skills li', 'border-radius: 999px makes the ends fully round, like a tag.', 'border-radius: 999px يجعل الطرفين مدورين تماماً، مثل البطاقة.'],
                            ],
                        ),
                    ],
                    minutes: 15,
                    resources: [
                        $this->video('Build a website with HTML & CSS: the About Me section', 'بناء موقع بـ HTML و CSS: قسم من أنا', 'dRaZR1O-nuI'),
                        $this->resource('MDN: The <section> element', 'MDN: العنصر <section>', 'Web/HTML/Element/section'),
                        $this->resource('MDN: Lists', 'MDN: القوائم', 'Web/HTML/Element/ul'),
                        $this->resource('MDN: flex-wrap', 'MDN: الخاصية flex-wrap', 'Web/CSS/flex-wrap'),
                    ],
                ),
                'projects' => $this->lessonsGuide(
                    objective: ['Show your best work as a grid of project cards that fits any screen.', 'تعرض أفضل أعمالك في شبكة من بطاقات المشاريع تناسب أي شاشة.'],
                    concepts: [
                        ['<article> holds one project: a title, a sentence and a link.', 'العنصر <article> يحمل مشروعاً واحداً: عنواناً وجملة ورابطاً.'],
                        ['CSS Grid places the cards in columns.', 'CSS Grid يرتّب البطاقات في أعمدة.'],
                        ['repeat(auto-fit, minmax(…)) fits as many columns as the screen allows.', 'repeat(auto-fit, minmax(…)) يضع عدد الأعمدة الذي تسمح به الشاشة.'],
                        ['A border and :hover make each card feel clickable.', 'الإطار و:hover يجعلان كل بطاقة تبدو قابلة للضغط.'],
                    ],
                    requirements: [
                        ['In index.html (the page content), add a <section id="projects"> with an <h2> and a <div class="grid">.', 'في الملف index.html أضف <section id="projects"> فيه <h2> و<div class="grid">.'],
                        ['Inside the grid, add at least three <article class="card">, each with an <h3>, a <p> and a link.', 'داخل الشبكة أضف ثلاثة <article class="card"> على الأقل، في كل منها <h3> و<p> ورابط.'],
                        ['In style.css (the look), lay the cards out with display: grid and repeat(auto-fit, minmax(…)).', 'في الملف style.css رتّب البطاقات باستخدام display: grid وrepeat(auto-fit, minmax(…)).'],
                        ['Give the cards a border, a shadow or a background, round corners, and a change on :hover.', 'أعطِ البطاقات إطارًا أو ظلًا أو خلفية، وزوايا مدورة، وتغييرًا عند :hover.'],
                    ],
                    lessons: [
                        // 1
                        $this->lesson(
                            key: 'one-card-per-project',
                            title: ['One card per project', 'بطاقة لكل مشروع'],
                            intro: [
                                'Each project gets a card: its name, one sentence and a link to see it.',
                                'لكل مشروع بطاقة: اسمه، وجملة واحدة، ورابط لمشاهدته.',
                            ],
                            tags: ['section', 'h2', 'article', 'h3', 'a', 'class'],
                            language: 'html',
                            code: self::PROJECTS_HTML,
                            explain: [
                                ['<section id="projects">', 'The navbar link #projects jumps here.', 'رابط #projects في شريط التنقل ينقلك إلى هنا.'],
                                ['<div class="grid">', 'Holds the cards. CSS will turn it into a grid.', 'يحمل البطاقات، وسيحوّله CSS إلى شبكة.'],
                                ['<article class="card">', 'One project.', 'مشروع واحد.'],
                                ['<h3>', 'The project name, under the section <h2>.', 'اسم المشروع، وهو أصغر من عنوان القسم <h2>.'],
                            ],
                            logic: [
                                'Every card has the same parts in the same order, so visitors can compare them quickly.',
                                'لكل بطاقة الأجزاء نفسها بالترتيب نفسه، فيستطيع الزائر المقارنة بينها بسرعة.',
                            ],
                            try: [
                                'Write the name and the sentence of one of your own projects.',
                                'اكتب اسم مشروع من مشاريعك وجملة عنه.',
                            ],
                            steps: [
                                [[1, 20], '#projects', '<section id="projects"> is the Projects part. The navbar link #projects jumps here.', '<section id="projects"> هو قسم المشاريع. ورابط #projects في شريط التنقل ينقلك إلى هنا.'],
                                [[2], 'h2', '<h2> is the title of this section.', '<h2> عنوان هذا القسم.'],
                                [[3, 19], '.grid', '<div class="grid"> is a box that will hold the cards. It is empty for now.', '<div class="grid"> صندوق سيحمل البطاقات. وهو فارغ الآن.'],
                                [[4, 8], '.card', '<article class="card"> is one card: one project.', '<article class="card"> بطاقة واحدة: مشروع واحد.'],
                                [[5], '.card h3', '<h3> is the name of the project.', '<h3> اسم المشروع.'],
                                [[6], '.card p', '<p> says what the project is in one sentence.', '<p> يصف المشروع في جملة واحدة.'],
                                [[7], '.card a', 'A link to see the project.', 'رابط لرؤية المشروع.'],
                                [[9, 10, 11, 12, 13, 14, 15, 16, 17, 18], '.card:nth-child(n+2)', 'Two more cards with the same parts: a name, a sentence and a link.', 'بطاقتان أخريان بالأجزاء نفسها: اسم وجملة ورابط.'],
                            ],
                        ),

                        // 2
                        $this->lesson(
                            key: 'a-grid-that-fits-any-screen',
                            title: ['A grid that fits any screen', 'شبكة تناسب أي شاشة'],
                            intro: [
                                'One line of grid makes as many columns as fit: three on a laptop, one on a phone.',
                                'سطر واحد من grid يصنع عدد الأعمدة الذي يتسع: ثلاثة على الحاسوب، وواحد على الهاتف.',
                            ],
                            tags: ['css-display-grid', 'css-grid-template-columns', 'css-gap'],
                            language: 'css',
                            code: <<<'CODE'
.grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(160px, 1fr));
  gap: 16px;
}

#projects {
  padding: 40px 20px;
}
CODE,
                            explain: [
                                ['display: grid;', 'The cards go into a grid.', 'توضع البطاقات في شبكة.'],
                                ['minmax(160px, 1fr)', 'A column is at least 160px wide, and shares the rest equally.', 'عرض العمود 160px على الأقل، ويتقاسم المساحة الباقية بالتساوي.'],
                                ['repeat(auto-fit, …)', 'As many of those columns as fit in the row.', 'عدد الأعمدة الذي يتسع له الصف.'],
                                ['gap: 16px;', 'Space between the cards.', 'مسافة بين البطاقات.'],
                                ['#projects { padding: 40px 20px; }', 'Space inside the section, so the cards stay off the edges of the page.', 'مسافة داخل القسم، حتى تبتعد البطاقات عن حواف الصفحة.'],
                            ],
                            logic: [
                                'No media query needed: the grid counts the columns for you.',
                                'لا تحتاج إلى قاعدة لحجم الشاشة (media query): الشبكة تحسب عدد الأعمدة بنفسها.',
                            ],
                            try: [
                                'Change 160px to 300px and watch the number of columns change.',
                                'غيّر 160px إلى 300px، ولاحظ كيف يتغير عدد الأعمدة.',
                            ],
                            compare: true,
                            previewHtml: self::PROJECTS_HTML,
                            steps: [
                                [[1, 2, 5], '.grid', 'display: grid turns the box into a grid. With no columns yet, the cards stay one under the other.', 'display: grid يحوّل الصندوق إلى شبكة. ولأنه لا توجد أعمدة بعد، تبقى البطاقات واحدة تحت الأخرى.'],
                                [[3], '.grid', 'This line makes as many columns as fit, each at least 160px wide. Wide screen: more columns.', 'هذا السطر يصنع أكبر عدد من الأعمدة يتسع له المكان، وعرض كل عمود 160px على الأقل. شاشة أعرض: أعمدة أكثر.'],
                                [[4], '.grid', 'gap: 16px puts space between the cards.', 'gap: 16px يضع مسافة بين البطاقات.'],
                                [[6, 7, 8, 9], '#projects', 'padding: 40px 20px puts space inside the section, so the cards stay off the edges of the page.', 'padding: 40px 20px يضع مسافة داخل القسم، حتى تبتعد البطاقات عن حواف الصفحة.'],
                            ],
                        ),

                        // 3
                        $this->lesson(
                            key: 'cards-you-want-to-click',
                            title: ['Cards you want to click', 'بطاقات تدعوك إلى الضغط'],
                            intro: [
                                'A thin border, round corners and a hover color make each project look like a card.',
                                'إطار رفيع، وزوايا مدورة، ولون عند مرور الفأرة تجعل كل مشروع يبدو بطاقة.',
                            ],
                            tags: ['css-border', 'css-border-radius', 'css-padding', 'css-hover'],
                            language: 'css',
                            code: <<<'CODE'
.card {
  border: 1px solid lightgray;
  border-radius: 12px;
  padding: 16px;
}

.card:hover {
  border-color: indigo;
}
CODE,
                            explain: [
                                ['border: 1px solid lightgray;', 'A thin light line around the card.', 'خط رفيع فاتح حول البطاقة.'],
                                ['border-radius: 12px;', 'Round corners.', 'زوايا مدورة.'],
                                ['.card:hover', 'The card while the mouse is on it.', 'البطاقة عندما تكون الفأرة فوقها.'],
                                ['border-color: indigo;', 'Only the border color changes.', 'يتغير لون الإطار فقط.'],
                            ],
                            logic: [
                                'Move the mouse over a card in the result: the border lights up.',
                                'حرّك الفأرة فوق بطاقة في النتيجة: سيتغير لون الإطار.',
                            ],
                            try: [
                                'Change the hover border color to teal or orange.',
                                'غيّر لون الإطار عند مرور الفأرة، مثل teal أو orange.',
                            ],
                            compare: true,
                            previewHtml: "<style>\n".self::PROJECTS_GRID_CSS."</style>\n".self::PROJECTS_HTML,
                            steps: [
                                [[1, 5], '.card', '.card picks every card. The rule is empty, so nothing changes yet.', '.card يختار كل بطاقة. القاعدة فارغة، لذلك لا يتغير شيء بعد.'],
                                [[2], '.card', 'border: 1px solid lightgray draws a thin light line around each card.', 'border: 1px solid lightgray يرسم خطاً رفيعاً فاتحاً حول كل بطاقة.'],
                                [[3], '.card', 'border-radius: 12px rounds the corners.', 'border-radius: 12px يجعل الزوايا مدورة.'],
                                [[4], '.card', 'padding: 16px adds space between the line and the text.', 'padding: 16px يضيف مسافة بين الخط والنص.'],
                                [[6, 7, 9], '.card', '.card:hover { } picks a card while the mouse is on it. It is empty for now.', '.card:hover { } يختار البطاقة عندما تكون الفأرة فوقها. وهو فارغ الآن.'],
                                [[8], '.card', 'border-color: indigo colors the line on hover. Point at a card in the result (or tap it).', 'border-color: indigo يلوّن الخط عند hover. ضع الفأرة على بطاقة في النتيجة (أو المسها).'],
                            ],
                        ),
                    ],
                    minutes: 20,
                    resources: [
                        $this->video('Kevin Powell: Learn CSS Grid the easy way', 'Kevin Powell: تعلّم CSS Grid بطريقة سهلة', 'rg7Fvvl3taU'),
                        $this->resource('MDN: CSS Grid layout', 'MDN: تخطيط CSS Grid', 'Learn/CSS/CSS_layout/Grids'),
                        $this->resource('MDN: The <article> element', 'MDN: العنصر <article>', 'Web/HTML/Element/article'),
                    ],
                ),
                'contact' => $this->lessonsGuide(
                    objective: ['Give visitors a simple form to write to you: name, email and message.', 'تمنح الزائر نموذجاً بسيطاً ليراسلك: الاسم والبريد والرسالة.'],
                    concepts: [
                        ['<form> groups the fields that belong together.', 'العنصر <form> يجمع الحقول المرتبطة ببعضها.'],
                        ['Every field has a <label>, linked with for and id.', 'لكل حقل عنوان <label>، ويُربطان بواسطة for وid.'],
                        ['type="email" and required let the browser check the input.', 'type="email" وrequired يجعلان المتصفح يتحقق من الإدخال.'],
                        [':focus shows which field you are typing in.', ':focus يوضح الحقل الذي تكتب فيه الآن.'],
                    ],
                    requirements: [
                        ['In index.html (the page content), add a <section id="contact"> with an <h2> and a <form>.', 'في الملف index.html أضف <section id="contact"> فيه <h2> و<form>.'],
                        ['Add name, email and message fields, each with a <label>, and make them required.', 'أضف حقول الاسم والبريد والرسالة، لكل منها <label>، واجعلها مطلوبة.'],
                        ['Add a send <button>.', 'أضف زر إرسال <button>.'],
                        ['In style.css (the look), stack the fields neatly and style them for :focus.', 'في الملف style.css رتّب الحقول تحت بعضها، ونسّقها لحالة :focus.'],
                    ],
                    lessons: [
                        // 1
                        $this->lesson(
                            key: 'three-fields-and-a-button',
                            title: ['Three fields and a button', 'ثلاثة حقول وزر'],
                            intro: [
                                'A name, an email and a message: everything you need to reply.',
                                'الاسم والبريد والرسالة: كل ما تحتاجه للرد.',
                            ],
                            tags: ['form', 'label', 'input', 'textarea', 'button'],
                            language: 'html',
                            code: self::CONTACT_HTML,
                            explain: [
                                ['<label for="name">', 'The name of the field. for matches the id of the input.', 'اسم الحقل، وقيمة for تطابق id الحقل.'],
                                ['type="email"', 'The browser checks that it looks like an email.', 'يتحقق المتصفح من أنه يشبه بريداً إلكترونياً.'],
                                ['required', 'The browser asks the visitor to fill in this field first.', 'يطلب المتصفح من الزائر أن يملأ هذا الحقل أولًا.'],
                                ['<form>', self::PRACTICE_FORM, 'هذا النموذج للتدريب فقط. يُظهر الزر رسالة ولا يُرسل أي شيء.'],
                                ['<textarea>', 'A big field for a message of several lines.', 'حقل كبير لرسالة من عدة أسطر.'],
                            ],
                            logic: [
                                'Click a label in the result: the cursor jumps into its field.',
                                'اضغط على عنوان حقل في النتيجة: سينتقل المؤشر إلى حقله.',
                            ],
                            try: [
                                'Change the button text to "Send message".',
                                'غيّر نص الزر إلى "Send message".',
                            ],
                            steps: [
                                [[1, 15], '#contact', '<section id="contact"> is the Contact part. The navbar link #contact jumps here.', '<section id="contact"> هو قسم التواصل. ورابط #contact في شريط التنقل ينقلك إلى هنا.'],
                                [[2], 'h2', '<h2> is the title of this section.', '<h2> عنوان هذا القسم.'],
                                [[3, 14], 'form', '<form> holds the fields people fill in. It is empty for now.', '<form> يحمل الحقول التي يملؤها الزوار. وهو فارغ الآن.'],
                                [[4], 'label[for="name"]', '<label> is the word above a field. for="name" ties it to the field with id="name".', '<label> هو الكلمة فوق الحقل. و for="name" يربطه بالحقل الذي له id="name".'],
                                [[5], '#name', '<input> is a box to type in. required means it cannot stay empty. Click the word Name: the box gets ready for typing.', '<input> صندوق للكتابة. و required يعني أنه لا يمكن تركه فارغًا. اضغط كلمة Name: يصبح الصندوق جاهزاً للكتابة.'],
                                [[6, 7, 8], '#email', 'A label and a box for the email. type="email" checks that it looks like an email.', 'عنوان وصندوق للبريد. و type="email" يتأكد أنه يشبه بريداً إلكترونياً.'],
                                [[9, 10, 11], '#message', '<textarea> is a bigger box for a longer message.', '<textarea> صندوق أكبر لرسالة أطول.'],
                                [[12, 13], 'button', '<button type="submit"> is the Send button. This form is for practice: on your website, pressing it shows a short message and sends nothing.', '<button type="submit"> هو زر الإرسال. هذا النموذج للتدريب: عند الضغط على الزر في موقعك تظهر رسالة قصيرة، ولا يُرسل أي شيء.'],
                            ],
                        ),

                        // 2
                        $this->lesson(
                            key: 'a-tidy-form',
                            title: ['A tidy form', 'نموذج مرتب'],
                            intro: [
                                'Grid stacks the fields with the same space between them, and max-width keeps them from getting too wide.',
                                'Grid يرتّب الحقول تحت بعضها بمسافات متساوية، وmax-width يمنعها من أن تصبح عريضة جداً.',
                            ],
                            tags: ['css-display-grid', 'css-gap', 'css-max-width', 'css-padding', 'css-border'],
                            language: 'css',
                            code: <<<'CODE'
form {
  display: grid;
  gap: 8px;
  max-width: 320px;
  margin: 0 auto;
}

input,
textarea {
  padding: 8px;
  border: 1px solid lightgray;
  border-radius: 8px;
  font: inherit;
}

#contact {
  padding: 40px 20px;
}

#contact h2 {
  text-align: center;
}
CODE,
                            explain: [
                                ['display: grid; gap: 8px;', 'One field under the other, 8px apart.', 'حقل تحت الآخر، وبينهما 8px.'],
                                ['max-width: 320px;', 'The form is never wider than 320px.', 'لا يصبح النموذج أعرض من 320px.'],
                                ['margin: 0 auto;', 'The same space on the left and the right, so the form sits in the center.', 'مساحة متساوية على اليمين واليسار، فيظهر النموذج في الوسط.'],
                                ['input, textarea', 'A comma gives both the same style.', 'الفاصلة تعطي الاثنين التنسيق نفسه.'],
                                ['font: inherit;', 'The fields use the same font as the page.', 'تستخدم الحقول خط الصفحة نفسه.'],
                                ['#contact { padding: 40px 20px; }', 'Space inside the section, so the form stays off the edges of the page.', 'مسافة داخل القسم، حتى يبتعد النموذج عن حواف الصفحة.'],
                                ['#contact h2 { text-align: center; }', 'The title sits in the center, above the form.', 'يظهر العنوان في الوسط فوق النموذج.'],
                            ],
                            logic: [
                                'Fields of the same width, one under the other, are the easiest to fill in.',
                                'الحقول ذات العرض الواحد، المرتبة تحت بعضها، هي الأسهل في التعبئة.',
                            ],
                            try: [
                                'Change max-width to 220px.',
                                'غيّر max-width إلى 220px.',
                            ],
                            compare: true,
                            previewHtml: self::CONTACT_HTML,
                            steps: [
                                [[1, 2, 6], 'form', 'display: grid puts each label, field and the button on its own line.', 'display: grid يضع كل عنوان وحقل والزر في سطر خاص.'],
                                [[3], 'form', 'gap: 8px puts space between them.', 'gap: 8px يضع مسافة بينها.'],
                                [[4], 'form', 'max-width: 320px stops the form from getting too wide.', 'max-width: 320px يمنع النموذج من أن يصبح عريضاً جداً.'],
                                [[5], 'form', 'margin: 0 auto shares the empty space equally between the left and the right, so the form moves to the center.', 'margin: 0 auto يقسم المساحة الفارغة بالتساوي بين اليمين واليسار، فينتقل النموذج إلى الوسط.'],
                                [[7, 8, 9, 14], 'input, textarea', 'input, textarea picks both kinds of boxes (the comma means "and"). Empty for now.', 'input, textarea يختار نوعي الصناديق (الفاصلة تعني "و"). فارغ الآن.'],
                                [[10], 'input, textarea', 'padding: 8px adds space inside the boxes.', 'padding: 8px يضيف مسافة داخل الصناديق.'],
                                [[11], 'input, textarea', 'border: 1px solid lightgray draws a thin grey line around them.', 'border: 1px solid lightgray يرسم خطاً رمادياً رفيعاً حولها.'],
                                [[12], 'input, textarea', 'border-radius: 8px rounds the corners.', 'border-radius: 8px يجعل الزوايا مدورة.'],
                                [[13], 'input, textarea', 'font: inherit uses the page font inside the boxes too.', 'font: inherit يستخدم خط الصفحة داخل الصناديق أيضاً.'],
                                [[15, 16, 17, 18], '#contact', 'padding: 40px 20px puts space inside the section, so the form stays off the edges of the page.', 'padding: 40px 20px يضع مسافة داخل القسم، حتى يبتعد النموذج عن حواف الصفحة.'],
                                [[19, 20, 21, 22], '#contact h2', 'text-align: center puts the title in the center, above the form.', 'text-align: center يضع العنوان في الوسط فوق النموذج.'],
                            ],
                        ),

                        // 3
                        $this->lesson(
                            key: 'where-am-i-typing',
                            title: ['Where am I typing?', 'أين أكتب الآن؟'],
                            intro: [
                                ':focus colors the field you are typing in, and the button gets its brand color.',
                                ':focus يلوّن الحقل الذي تكتب فيه، ويأخذ الزر لون الهوية.',
                            ],
                            tags: ['css-focus', 'css-background', 'css-hover'],
                            language: 'css',
                            code: <<<'CODE'
input:focus,
textarea:focus {
  outline: 2px solid indigo;
  border-color: indigo;
}

button {
  background: purple;
  color: white;
  padding: 10px;
  border: none;
  border-radius: 8px;
}

button:hover {
  background: indigo;
}
CODE,
                            explain: [
                                ['input:focus', 'The field you are typing in.', 'الحقل الذي تكتب فيه.'],
                                ['outline: 2px solid indigo;', 'A clear colored line around it.', 'خط ملوّن واضح حوله.'],
                                ['border: none;', 'Removes the grey line of the button.', 'يزيل الإطار الرمادي للزر.'],
                                ['button:hover', 'A darker color under the mouse.', 'لون أغمق عند مرور الفأرة.'],
                            ],
                            logic: [
                                'Press Tab in the result: the colored line moves from field to field.',
                                'اضغط مفتاح Tab في النتيجة: سينتقل الخط الملوّن من حقل إلى آخر.',
                            ],
                            try: [
                                'Change the outline to 3px.',
                                'غيّر سُمك الخط إلى 3px.',
                            ],
                            compare: true,
                            previewHtml: "<style>\n".self::CONTACT_FORM_CSS."</style>\n".self::CONTACT_HTML,
                            steps: [
                                [[1, 2, 5], 'input, textarea', ':focus picks the box you are typing in. The rule is empty for now.', ':focus يختار الصندوق الذي تكتب فيه. القاعدة فارغة الآن.'],
                                [[3], null, 'outline: 2px solid indigo draws a line around that box. Click into a box in the result.', 'outline: 2px solid indigo يرسم خطاً حول ذلك الصندوق. اضغط داخل صندوق في النتيجة.'],
                                [[4], 'input, textarea', 'border-color: indigo colors its border the same way.', 'border-color: indigo يلوّن حدوده باللون نفسه.'],
                                [[6, 7, 13], 'button', 'button { } picks the button. Empty for now.', 'button { } يختار الزر. فارغ الآن.'],
                                [[8, 9], 'button', 'A purple background and white text.', 'خلفية بنفسجية ونص أبيض.'],
                                [[10], 'button', 'padding: 10px adds space inside the button.', 'padding: 10px يضيف مسافة داخل الزر.'],
                                [[11, 12], 'button', 'border: none removes the default line, and border-radius: 8px rounds the corners.', 'border: none يزيل الخط الافتراضي، و border-radius: 8px يجعل الزوايا مدورة.'],
                                [[14, 15, 17], 'button', 'button:hover { } picks the button while the mouse is on it. Empty for now.', 'button:hover { } يختار الزر عندما تكون الفأرة فوقه. فارغ الآن.'],
                                [[16], 'button', 'background: indigo is the hover color. Point at the button in the result (or tap it).', 'background: indigo هو لون hover. ضع الفأرة على الزر في النتيجة (أو المسه).'],
                            ],
                        ),
                    ],
                    minutes: 20,
                    resources: [
                        $this->video('Web Dev Simplified: Learn HTML forms in 25 minutes', 'Web Dev Simplified: تعلّم نماذج HTML في 25 دقيقة', 'fNcJuPIZ2WE'),
                        $this->resource('MDN: Your first form', 'MDN: نموذجك الأول', 'Learn/Forms/Your_first_form'),
                        $this->resource('MDN: The <label> element', 'MDN: العنصر <label>', 'Web/HTML/Element/label'),
                        $this->resource('MDN: :focus', 'MDN: الحالة ‎:focus', 'Web/CSS/:focus'),
                    ],
                ),
                'footer' => $this->lessonsGuide(
                    objective: ['Finish your portfolio with a footer: links to websites you like and a copyright line that always shows this year.', 'تُنهي معرض أعمالك بتذييل: روابط إلى مواقع تحبها، وسطر حقوق نشر يعرض السنة الحالية دائماً.'],
                    concepts: [
                        ['<footer> sits at the very end of the page.', 'العنصر <footer> يكون في نهاية الصفحة تماماً.'],
                        ['target="_blank" opens your links in a new tab.', 'target="_blank" يفتح روابطك في تبويب جديد.'],
                        ['JavaScript can write the current year for you.', 'يستطيع JavaScript كتابة السنة الحالية نيابةً عنك.'],
                    ],
                    requirements: [
                        ['In index.html (the page content), add a <footer> with two links to any websites (for example https://example.com).', 'في الملف index.html أضف <footer> فيه رابطان إلى أي موقعين (مثل https://example.com).'],
                        ['Open the links in a new tab (target="_blank").', 'افتح الروابط في تبويب جديد (target="_blank").'],
                        ['Add a copyright line with an empty <span id="year">.', 'أضف سطر حقوق النشر وفيه <span id="year"> فارغ.'],
                        ['In style.css (the look), style the footer; in script.js (what the page does), write the current year into #year.', 'في الملف style.css نسّق التذييل، وفي الملف script.js اكتب السنة الحالية في #year.'],
                    ],
                    lessons: [
                        // 1
                        $this->lesson(
                            key: 'your-profiles',
                            title: ['Your profiles', 'حساباتك'],
                            intro: [
                                'The footer links to other websites and says the work is yours.',
                                'التذييل يربط إلى مواقع أخرى، ويوضح أن هذا العمل لك.',
                            ],
                            tags: ['footer', 'a', 'target', 'id'],
                            language: 'html',
                            code: self::PORTFOLIO_FOOTER_HTML,
                            explain: [
                                ['<footer>', 'The last part of the page.', 'آخر جزء في الصفحة.'],
                                ['target="_blank"', 'GitHub opens in a new tab, so your portfolio stays open.', 'يُفتح GitHub في تبويب جديد، ويبقى معرض أعمالك مفتوحاً.'],
                                ['&copy;', 'Writes the © sign.', 'يكتب علامة ©.'],
                                ['<span id="year"></span>', 'Empty for now. JavaScript fills it in lesson 3.', 'فارغ الآن، وسيملؤه JavaScript في الدرس 3.'],
                            ],
                            logic: [
                                'Links inside your page use #. Links to other sites use the full address.',
                                'الروابط داخل صفحتك تستخدم #، والروابط إلى مواقع أخرى تستخدم العنوان كاملاً.',
                            ],
                            try: [
                                'Change the first link to any website you like, for example https://example.com.',
                                'غيّر الرابط الأول إلى أي موقع تحبه، مثل https://example.com.',
                            ],
                            steps: [
                                [[1, 5], 'footer', '<footer> is the last part of the page. It is empty for now.', '<footer> هو آخر جزء في الصفحة. وهو فارغ الآن.'],
                                [[2], 'footer a:first-of-type', 'A link to another website, here GitHub. Any full address works, for example https://example.com. target="_blank" opens it in a new tab.', 'رابط إلى موقع آخر، وهنا GitHub. أي عنوان كامل يصلح، مثل https://example.com. و target="_blank" يفتحه في تبويب جديد.'],
                                [[3], 'footer a:nth-of-type(2)', 'A second link, the same way. You do not need your own GitHub or LinkedIn: any website works.', 'رابط ثانٍ بالطريقة نفسها. لا تحتاج إلى حساب في GitHub أو LinkedIn: أي موقع يصلح.'],
                                [[4], 'footer p', '&copy; shows ©. The empty <span id="year"> is where JavaScript will write the year.', '&copy; يعرض ©. و <span id="year"> الفارغ هو المكان الذي سيكتب فيه JavaScript السنة.'],
                            ],
                        ),

                        // 2
                        $this->lesson(
                            key: 'a-dark-ending',
                            title: ['A dark ending', 'نهاية داكنة'],
                            intro: [
                                'The same dark color as the navbar closes the page, with the text in the middle.',
                                'اللون الداكن نفسه الموجود في شريط التنقل يُغلق الصفحة، والنص في الوسط.',
                            ],
                            tags: ['css-background', 'css-text-align', 'css-padding', 'css-margin'],
                            language: 'css',
                            code: <<<'CODE'
footer {
  background: black;
  color: white;
  text-align: center;
  padding: 24px;
}

footer a {
  color: peachpuff;
  margin: 0 8px;
}
CODE,
                            explain: [
                                ['background: black;', 'The navbar color, so the page starts and ends the same way.', 'لون شريط التنقل، فتبدأ الصفحة وتنتهي بالطريقة نفسها.'],
                                ['text-align: center;', 'The links and the copyright in the middle.', 'الروابط وحقوق النشر في الوسط.'],
                                ['footer a', 'Only the links inside the footer.', 'الروابط الموجودة داخل التذييل فقط.'],
                                ['margin: 0 8px;', 'Space on the left and right of each link.', 'مسافة على يمين كل رابط ويساره.'],
                            ],
                            logic: [
                                'Using the navbar color again ties the whole page together.',
                                'استخدام لون شريط التنقل مرة أخرى يربط الصفحة كلها ببعضها.',
                            ],
                            try: [
                                'Change the link color to white.',
                                'غيّر لون الروابط إلى white.',
                            ],
                            compare: true,
                            previewHtml: self::PORTFOLIO_FOOTER_HTML,
                            steps: [
                                [[1, 6], 'footer', 'footer { } picks the footer. Empty for now.', 'footer { } يختار عنصر footer. فارغ الآن.'],
                                [[2], 'footer', 'background: black is the same dark color as the navbar.', 'background: black هو اللون الداكن نفسه الذي في شريط التنقل.'],
                                [[3], 'footer', 'color: white makes the text readable on it.', 'color: white يجعل النص مقروءاً عليه.'],
                                [[4], 'footer', 'text-align: center puts everything in the middle.', 'text-align: center يضع كل شيء في الوسط.'],
                                [[5], 'footer', 'padding: 24px adds space inside the footer.', 'padding: 24px يضيف مسافة داخل عنصر footer.'],
                                [[7, 8, 11], 'footer a', 'footer a picks the links inside the footer. Empty for now.', 'footer a يختار الروابط داخل عنصر footer. فارغ الآن.'],
                                [[9], 'footer a', 'color: peachpuff makes the links peach, so they stand out.', 'color: peachpuff يجعل الروابط بلون الخوخ، فتظهر بوضوح.'],
                                [[10], 'footer a', 'margin: 0 8px adds 8px of space on each side of every link.', 'margin: 0 8px يضيف مسافة 8px على جانبي كل رابط.'],
                            ],
                        ),

                        // 3
                        $this->lesson(
                            key: 'this-year-every-year',
                            title: ['This year, every year', 'هذه السنة، كل سنة'],
                            intro: [
                                'Two lines of JavaScript write the current year, so you never update it by hand.',
                                'سطران من JavaScript يكتبان السنة الحالية، فلن تحتاج إلى تغييرها يدوياً أبداً.',
                            ],
                            tags: ['script', 'id'],
                            language: 'javascript',
                            code: <<<'CODE'
const year = document.getElementById('year');
year.textContent = new Date().getFullYear();
CODE,
                            explain: [
                                ["document.getElementById('year')", 'Finds the span with id="year".', 'يجد وسم span الذي له id="year".'],
                                ['const year =', 'Keeps it under the name year.', 'يحفظه باسم year.'],
                                ['new Date().getFullYear()', "Today's year, like 2026.", 'سنة اليوم، مثل 2026.'],
                                ['year.textContent =', 'Puts that year inside the span.', 'يضع هذه السنة داخل وسم span.'],
                            ],
                            logic: [
                                'At the start of next year the page shows the new year by itself.',
                                'في بداية السنة القادمة ستعرض الصفحة السنة الجديدة تلقائياً.',
                            ],
                            try: [
                                "Change the last line to year.textContent = 'Next year';",
                                "غيّر السطر الأخير إلى year.textContent = 'Next year';",
                            ],
                            previewHtml: "<style>\n".self::PORTFOLIO_FOOTER_CSS."</style>\n".self::PORTFOLIO_FOOTER_HTML,
                            steps: [
                                [[1], '#year', 'Finds the empty <span id="year"> and keeps it as year. The page looks the same.', 'يجد <span id="year"> الفارغ ويحفظه باسم year. تبقى الصفحة كما هي.'],
                                [[2], '#year', 'Writes this year into it. Next year it updates by itself.', 'يكتب السنة الحالية داخله. وفي السنة القادمة يتغير وحده.'],
                            ],
                        ),
                    ],
                    minutes: 15,
                    resources: [
                        $this->video('How to make a footer in HTML and CSS for beginners', 'كيف تصنع تذييلاً بـ HTML و CSS للمبتدئين', '5WoQm7tR6EA'),
                        $this->resource('MDN: The <footer> element', 'MDN: العنصر <footer>', 'Web/HTML/Element/footer'),
                        $this->resource('MDN: The <a> element', 'MDN: العنصر <a>', 'Web/HTML/Element/a'),
                        $this->resource('MDN: Date.getFullYear()', 'MDN: الدالة Date.getFullYear()', 'Web/JavaScript/Reference/Global_Objects/Date/getFullYear'),
                    ],
                ),
            ],

            'landing-page' => [
                'header' => $this->lessonsGuide(
                    objective: ['Build the top bar of your landing page: the product name, a link and one sign-up button.', 'تبني الشريط العلوي للصفحة التعريفية: اسم المنتج، رابط، وزر تسجيل واحد.'],
                    concepts: [
                        ['<header> holds the brand and the main links.', 'العنصر <header> يحمل اسم المنتج والروابط الرئيسية.'],
                        ['Flexbox puts the name and the links in one row.', 'Flexbox يضع الاسم والروابط في صف واحد.'],
                        ['One button stands out: the thing you want visitors to do.', 'زر واحد بارز: الشيء الذي تريد أن يفعله الزائر.'],
                        ['position: sticky keeps the header on screen while scrolling.', 'position: sticky يُبقي رأس الصفحة ظاهراً أثناء التمرير.'],
                    ],
                    requirements: [
                        ['In index.html (the page content), build a <header class="site-header"> with the product name (class="brand") and a <nav>.', 'في الملف index.html ابنِ <header class="site-header"> فيه اسم المنتج (class="brand") و<nav>.'],
                        ['Inside the <nav>, link to #features and add a sign-up link with class="button" to #signup.', 'داخل الـ <nav> اربط إلى #features وأضف رابط تسجيل class="button" إلى #signup.'],
                        ['In style.css (the look), put the name and the links in one row.', 'في الملف style.css ضع الاسم والروابط في صف واحد.'],
                        ['Style .button so it stands out, and keep the header at the top while scrolling.', 'نسّق .button ليكون بارزاً، واجعل رأس الصفحة ثابتاً في الأعلى أثناء التمرير.'],
                    ],
                    lessons: [
                        // 1
                        $this->lesson(
                            key: 'name-link-button',
                            title: ['Name, link, button', 'اسم، رابط، زر'],
                            intro: [
                                'The header shows the product name and the way to sign up.',
                                'رأس الصفحة يعرض اسم المنتج وطريقة التسجيل.',
                            ],
                            tags: ['header', 'nav', 'a', 'class'],
                            language: 'html',
                            code: self::LANDING_HEADER_HTML,
                            explain: [
                                ['<header class="site-header">', 'The top bar, with a class for CSS.', 'الشريط العلوي، مع class لـ CSS.'],
                                ['<a href="#" class="brand">', 'The product name. It takes you back to the top.', 'اسم المنتج. يعيدك إلى أعلى الصفحة.'],
                                ['<a href="#features">', 'Jumps to the features section.', 'ينقلك إلى قسم المميزات.'],
                                ['class="button"', 'CSS will make this link stand out.', 'سيجعل CSS هذا الرابط بارزاً.'],
                            ],
                            logic: [
                                'Only one link is a button: the visitor sees right away what to do.',
                                'رابط واحد فقط يكون زراً، فيعرف الزائر مباشرةً ماذا يفعل.',
                            ],
                            try: [
                                'Change Bloom to your own product name.',
                                'غيّر Bloom إلى اسم منتجك.',
                            ],
                            steps: [
                                [[1, 7], '.site-header', '<header class="site-header"> is the top bar. It is empty for now.', '<header class="site-header"> هو الشريط العلوي. وهو فارغ الآن.'],
                                [[2], '.brand', 'The logo spot: the product name, first in the bar. It is a link with href="#": a # alone means "the top of this page". class="brand" is its name tag for CSS.', 'مكان الشعار: اسم المنتج، أول شيء في الشريط. وهو رابط له href="#": وعلامة # وحدها تعني "أعلى هذه الصفحة". و class="brand" اسم مميِّز له يستخدمه CSS.'],
                                [[3, 6], 'nav', '<nav> will hold the menu links. Empty for now.', '<nav> سيحمل روابط القائمة. فارغ الآن.'],
                                [[4], 'nav a:first-child', 'A link to the Features section. href="#features" means "on this page, the part with id="features"", which you build in a later stage.', 'رابط إلى قسم المزايا. و href="#features" يعني "في هذه الصفحة، الجزء الذي له id="features""، وهو قسم تبنيه في مرحلة قادمة.'],
                                [[5], '.button', 'The main link, with class="button". CSS will make it a button.', 'الرابط الرئيسي، له class="button". سيجعله CSS زراً.'],
                            ],
                        ),

                        // 2
                        $this->lesson(
                            key: 'one-row',
                            title: ['One row', 'صف واحد'],
                            intro: [
                                'Flexbox puts the name at one end and the links at the other. Your style.css already starts with body { margin: 0 }, so the white edge the browser adds is gone and the header reaches both sides. The product name (class="brand") is already in the Aurie logo font.',
                                'Flexbox يضع الاسم في طرف والروابط في الطرف الآخر. يبدأ الملف style.css بالقاعدة body { margin: 0 }، فتختفي الحافة البيضاء التي يضيفها المتصفح ويصل رأس الصفحة إلى الجانبين. اسم المنتج (class="brand") مكتوب مسبقاً بخط شعار Aurie.',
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
                                ['display: flex;', 'Puts the things inside it (its children) side by side in one row.', 'يضع العناصر التي بداخله (أبناءه) جنباً إلى جنب في صف واحد.'],
                                ['justify-content: space-between;', 'Name at one end, links at the other.', 'الاسم في طرف والروابط في الطرف الآخر.'],
                                ['align-items: center;', 'Lines them up in the middle.', 'يحاذيها في المنتصف.'],
                                ['gap: 16px;', 'Space between the links.', 'مسافة بين الروابط.'],
                            ],
                            logic: [
                                'flex is used twice: the header is a row (name + nav), and the nav is a row (the links).',
                                'استخدمنا flex مرتين: رأس الصفحة صف (الاسم + وسم nav)، ووسم nav صف (الروابط).',
                            ],
                            try: [
                                'Change gap: 16px to gap: 40px.',
                                'غيّر gap: 16px إلى gap: 40px.',
                            ],
                            compare: true,
                            previewHtml: self::LANDING_HEADER_HTML,
                            steps: [
                                [[1, 2, 6], '.site-header', 'display: flex puts the name and the nav in one row.', 'display: flex يضع الاسم وعنصر nav في صف واحد.'],
                                [[3], '.site-header', 'justify-content: space-between pushes them to the two ends.', 'justify-content: space-between يدفعهما إلى الطرفين.'],
                                [[4], '.site-header', 'align-items: center lines them up in the middle.', 'align-items: center يحاذيهما في المنتصف.'],
                                [[5], '.site-header', 'padding: 16px 24px adds space inside the bar.', 'padding: 16px 24px يضيف مسافة داخل الشريط.'],
                                [[7, 8, 9, 12], 'nav', 'The nav gets display: flex too, so its links sit in one row.', 'عنصر nav أيضاً يأخذ display: flex، فتكون روابطه في صف واحد.'],
                                [[10], 'nav', 'align-items: center lines the links up in the middle.', 'align-items: center يحاذي الروابط في المنتصف.'],
                                [[11], 'nav', 'gap: 16px puts space between the links.', 'gap: 16px يضع مسافة بين الروابط.'],
                            ],
                        ),

                        // 3
                        $this->lesson(
                            key: 'the-button-that-stands-out',
                            title: ['The button that stands out', 'الزر البارز'],
                            intro: [
                                'A background, space inside and round corners turn the link into a button.',
                                'الخلفية والمسافة الداخلية والزوايا المدورة تحوّل الرابط إلى زر.',
                            ],
                            tags: ['css-background', 'css-padding', 'css-border-radius', 'css-hover'],
                            language: 'css',
                            code: <<<'CODE'
.button {
  background: purple;
  color: white;
  padding: 10px 20px;
  border-radius: 8px;
  text-decoration: none;
}

.button:hover {
  background: indigo;
}
CODE,
                            explain: [
                                ['.button', 'Only the links with class="button".', 'الروابط التي لها class="button" فقط.'],
                                ['padding: 10px 20px;', 'Big enough to click.', 'كبير بما يكفي للضغط.'],
                                ['border-radius: 8px;', 'Round corners.', 'زوايا مدورة.'],
                                ['.button:hover', 'Another color under the mouse.', 'لون آخر عند مرور الفأرة.'],
                            ],
                            logic: [
                                'The other links stay plain, so the button is the first thing the eye finds.',
                                'تبقى بقية الروابط عادية، ليكون الزر أول ما تراه العين.',
                            ],
                            try: [
                                'Change the button background color to teal or crimson.',
                                'غيّر لون خلفية الزر، مثل teal أو crimson.',
                            ],
                            compare: true,
                            previewHtml: "<style>\n".self::LANDING_HEADER_CSS."</style>\n".self::LANDING_HEADER_HTML,
                            steps: [
                                [[1, 7], '.button', '.button picks the main link. Empty for now.', '.button يختار الرابط الرئيسي. فارغ الآن.'],
                                [[2], '.button', 'background: purple gives it a purple background.', 'background: purple يعطيه خلفية بنفسجية.'],
                                [[3], '.button', 'color: white makes the text readable on it.', 'color: white يجعل النص مقروءاً عليه.'],
                                [[4], '.button', 'padding: 10px 20px makes it big enough to click.', 'padding: 10px 20px يجعله كبيراً بما يكفي للضغط.'],
                                [[5], '.button', 'border-radius: 8px rounds the corners.', 'border-radius: 8px يجعل الزوايا مدورة.'],
                                [[6], '.button', 'text-decoration: none removes the line under the text.', 'text-decoration: none يزيل الخط تحت النص.'],
                                [[8, 9, 11], '.button', '.button:hover { } picks it while the mouse is on it. Empty for now.', '.button:hover { } يختاره عندما تكون الفأرة فوقه. فارغ الآن.'],
                                [[10], '.button', 'background: indigo is the hover color. Point at the button in the result (or tap it).', 'background: indigo هو لون hover. ضع الفأرة على الزر في النتيجة (أو المسه).'],
                            ],
                        ),

                        // 4
                        $this->lesson(
                            key: 'stay-on-top',
                            title: ['Stay on top', 'ابقَ في الأعلى'],
                            intro: [
                                'position: sticky keeps the header at the top while the page scrolls.',
                                'position: sticky يُبقي رأس الصفحة في الأعلى أثناء تمرير الصفحة.',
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
                                ['position: sticky;', 'The header sticks when it reaches the edge.', 'يثبت رأس الصفحة عندما يصل إلى الحافة.'],
                                ['top: 0;', 'The edge is the very top of the screen.', 'الحافة هي أعلى الشاشة تماماً.'],
                                ['background: white;', 'The text below slides under it, not through it.', 'يمر النص الذي أسفله من تحته، لا من خلاله.'],
                            ],
                            logic: [
                                'Scroll inside the result: the sign-up button never leaves the screen.',
                                'مرّر داخل النتيجة: لن يختفي زر التسجيل من الشاشة أبداً.',
                            ],
                            try: [
                                'Change top: 0 to top: 20px and scroll again.',
                                'غيّر top: 0 إلى top: 20px ومرّر مرة أخرى.',
                            ],
                            previewHtml: "<style>\n".self::LANDING_HEADER_CSS.self::LANDING_BUTTON_CSS."</style>\n".self::LANDING_HEADER_HTML."\n".str_repeat("<p>Scroll down inside this result.</p>\n", 12),
                            steps: [
                                [[1, 5], '.site-header', '.site-header picks the top bar again. Empty for now.', '.site-header يختار الشريط العلوي مرة أخرى. فارغ الآن.'],
                                [[2], '.site-header', 'position: sticky lets the bar stay in place while the page scrolls. It still needs to know where to stick, so nothing changes yet.', 'position: sticky يسمح للشريط بالثبات أثناء تمرير الصفحة. ما زال يحتاج إلى معرفة مكان ثباته، لذلك لا يتغير شيء بعد.'],
                                [[3], '.site-header', 'top: 0 says where it sticks: right at the top edge. Scroll inside the result: the bar stays at the top.', 'top: 0 يحدد مكان ثباته: عند الحافة العليا تماماً. مرّر داخل النتيجة: يبقى الشريط في الأعلى.'],
                                [[4], '.site-header', 'background: white hides the page that scrolls under it.', 'background: white يُخفي الصفحة التي تمر تحته.'],
                            ],
                        ),
                    ],
                    minutes: 20,
                    resources: [
                        $this->video('Kevin Powell: CSS position deep dive (sticky headers)', 'Kevin Powell: شرح position في CSS (رأس الصفحة الثابت)', 'fF_NVrd1s14'),
                        $this->resource('MDN: The <header> element', 'MDN: العنصر <header>', 'Web/HTML/Element/header'),
                        $this->resource('MDN: position', 'MDN: الخاصية position', 'Web/CSS/position'),
                    ],
                ),
                'hero' => $this->lessonsGuide(
                    objective: ['Say in one big sentence what the product does for the visitor, with the sign-up button under it.', 'تقول في جملة كبيرة واحدة ماذا يقدّم المنتج للزائر، وتحتها زر التسجيل.'],
                    concepts: [
                        ['The <h1> says the main benefit, not the product name.', 'العنوان <h1> يذكر الفائدة الرئيسية، وليس اسم المنتج.'],
                        ['A short paragraph adds the detail under it.', 'فقرة قصيرة تضيف التفاصيل تحته.'],
                        ['A class can be used again: the hero button reuses .button.', 'يمكن إعادة استخدام السمة class: زر القسم الرئيسي يستخدم .button مرة أخرى.'],
                        ['max-width keeps lines short and easy to read.', 'max-width يجعل الأسطر قصيرة وسهلة القراءة.'],
                    ],
                    requirements: [
                        ['In index.html (the page content), add a <section class="hero"> with an <h1> that says the main benefit.', 'في الملف index.html أضف <section class="hero"> فيه <h1> يقول الفائدة الرئيسية.'],
                        ['Add one supporting sentence in a <p>.', 'أضف جملة داعمة واحدة في <p>.'],
                        ['Add a sign-up link with class="button" to #signup.', 'أضف رابط تسجيل class="button" إلى #signup.'],
                        ['In style.css (the look), give the hero a background, choose where the text sits (center or left) and keep the paragraph narrow.', 'في الملف style.css أعطِ القسم الرئيسي خلفية، واختر مكان النص (في الوسط أو على اليمين)، واجعل الفقرة ضيقة.'],
                    ],
                    lessons: [
                        // 1
                        $this->lesson(
                            key: 'benefit-detail-button',
                            title: ['Benefit, detail, button', 'الفائدة، التفاصيل، الزر'],
                            intro: [
                                'The hero tells visitors why the product helps them, then where to click.',
                                'القسم الرئيسي (hero) يخبر الزائر لماذا يفيده المنتج، ثم أين يضغط.',
                            ],
                            tags: ['section', 'h1', 'p', 'a', 'class'],
                            language: 'html',
                            code: self::LANDING_HERO_HTML,
                            explain: [
                                ['<section class="hero">', 'One part of the page, with a class for CSS.', 'جزء من الصفحة، مع class لـ CSS.'],
                                ['<h1>', 'The benefit, in the biggest letters.', 'الفائدة، بأكبر خط.'],
                                ['<p>', 'One sentence with the detail.', 'جملة واحدة فيها التفاصيل.'],
                                ['class="button"', 'The same class as the header button.', 'السمة class نفسها التي يستخدمها زر رأس الصفحة.'],
                            ],
                            logic: [
                                'People ask "what is in it for me?" first. The h1 answers that.',
                                'أول ما يسأله الناس: "ما الفائدة لي؟". والعنوان h1 يجيب عن هذا السؤال.',
                            ],
                            try: [
                                'Write the benefit of your own product in the h1.',
                                'اكتب فائدة منتجك في العنوان h1.',
                            ],
                            steps: [
                                [[1, 5], '.hero', '<section class="hero"> is the first big part of the page. Empty for now.', '<section class="hero"> أول جزء كبير في الصفحة. فارغ الآن.'],
                                [[2], 'h1', '<h1> says what visitors get, in one line.', '<h1> يقول ماذا يحصل عليه الزائر، في سطر واحد.'],
                                [[3], 'p', '<p> adds one detail.', '<p> يضيف تفصيلاً واحداً.'],
                                [[4], '.button', 'The button: the one thing you want visitors to do.', 'الزر: الشيء الوحيد الذي تريد من الزائر أن يفعله.'],
                            ],
                        ),

                        // 2
                        $this->lesson(
                            key: 'a-calm-background',
                            title: ['A calm background', 'خلفية هادئة'],
                            intro: [
                                'A soft background, space and centered text make the hero feel like one block.',
                                'الخلفية الهادئة والمسافة والنص في الوسط تجعل القسم الرئيسي يبدو كتلة واحدة.',
                            ],
                            tags: ['css-background', 'css-padding', 'css-text-align', 'css-font-size', 'css-margin'],
                            language: 'css',
                            code: <<<'CODE'
.hero {
  background: ivory;
  padding: 48px 20px;
  text-align: center;
}

.hero h1 {
  font-size: 36px;
  margin: 0 0 12px;
}
CODE,
                            explain: [
                                ['background: ivory;', 'A light color behind the hero.', 'لون فاتح خلف القسم الرئيسي.'],
                                ['padding: 48px 20px;', 'Space inside: a lot on top and bottom.', 'مسافة داخلية: كبيرة في الأعلى والأسفل.'],
                                ['text-align: center;', 'Text and button in the middle.', 'النص والزر في الوسط.'],
                                ['font-size: 36px;', 'The benefit is the biggest text on the page.', 'الفائدة هي أكبر نص في الصفحة.'],
                            ],
                            logic: [
                                'The button already looks right: it uses the .button style from your header.',
                                'شكل الزر صحيح منذ الآن، فهو يستخدم تنسيق .button من رأس الصفحة.',
                            ],
                            try: [
                                'Change the background to peachpuff.',
                                'غيّر الخلفية إلى peachpuff.',
                            ],
                            compare: true,
                            previewHtml: "<style>\n".self::LANDING_BUTTON_CSS."</style>\n".self::LANDING_HERO_HTML,
                            steps: [
                                [[1, 5], '.hero', '.hero picks the hero. Empty for now.', '.hero يختار القسم الرئيسي. فارغ الآن.'],
                                [[2], '.hero', 'background: ivory gives it a calm ivory color.', 'background: ivory يعطيه لوناً عاجياً هادئاً.'],
                                [[3], '.hero', 'padding: 48px 20px adds space inside: 48px above and below, 20px on the sides.', 'padding: 48px 20px يضيف مسافة داخلية: 48px أعلى وأسفل، و20px على الجانبين.'],
                                [[4], '.hero', 'text-align: center puts the text in the middle.', 'text-align: center يضع النص في الوسط.'],
                                [[6, 7, 10], '.hero h1', '.hero h1 picks the title. Empty for now.', '.hero h1 يختار العنوان. فارغ الآن.'],
                                [[8], '.hero h1', 'font-size: 36px sets the size of the title.', 'font-size: 36px يحدد حجم العنوان.'],
                                [[9], '.hero h1', 'margin: 0 0 12px leaves only 12px under the title.', 'margin: 0 0 12px يترك 12px فقط تحت العنوان.'],
                            ],
                        ),

                        // 3
                        $this->lesson(
                            key: 'short-lines',
                            title: ['Short lines', 'أسطر قصيرة'],
                            intro: [
                                'Long lines are hard to read. max-width stops the paragraph from getting too wide.',
                                'الأسطر الطويلة صعبة القراءة. max-width يمنع الفقرة من أن تصبح عريضة جداً.',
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
                                ['max-width: 280px;', 'The paragraph is never wider than 280px.', 'لن تصبح الفقرة أعرض من 280px أبداً.'],
                                ['margin: 0 auto 24px;', 'auto on the sides puts the box in the middle; 24px under it.', 'auto على الجانبين تضع الصندوق في الوسط، و24px أسفله.'],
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
                            steps: [
                                [[1, 4], '.hero p', '.hero p picks the sentence. Empty for now.', '.hero p يختار الجملة. فارغ الآن.'],
                                [[2], '.hero p', 'max-width: 280px keeps the lines short, so they are easy to read.', 'max-width: 280px يجعل الأسطر قصيرة، فتكون سهلة القراءة.'],
                                [[3], '.hero p', 'margin: 0 auto 24px centers the sentence (auto on the sides) and leaves 24px under it.', 'margin: 0 auto 24px يضع الجملة في الوسط (auto على الجانبين) ويترك 24px تحتها.'],
                            ],
                        ),
                    ],
                    minutes: 15,
                    resources: [
                        $this->video('Kevin Powell: After a background color, try a soft picture behind the text', 'Kevin Powell: تخفيف شفافية صورة الخلفية', 'lRPguPbovro'),
                        $this->resource('MDN: Headings', 'MDN: العناوين', 'Web/HTML/Element/Heading_Elements'),
                        $this->resource('MDN: max-width', 'MDN: الخاصية max-width', 'Web/CSS/max-width'),
                    ],
                ),
                'features' => $this->lessonsGuide(
                    objective: ['Show three reasons to use the product as cards side by side.', 'تعرض ثلاثة أسباب لاستخدام المنتج في بطاقات متجاورة.'],
                    concepts: [
                        ['Each feature is a small title (<h3>) and one sentence.', 'كل ميزة عنوان صغير (<h3>) وجملة واحدة.'],
                        ['CSS Grid puts the cards in equal columns.', 'CSS Grid يضع البطاقات في أعمدة متساوية.'],
                        ['A media query gives phones one column and wide screens three.', 'قاعدة حجم الشاشة (media query) تعطي الهاتف عمودًا واحدًا والشاشات العريضة ثلاثة أعمدة.'],
                    ],
                    requirements: [
                        ['In index.html (the page content), add a <section id="features" class="features">.', 'في الملف index.html أضف <section id="features" class="features">.'],
                        ['Add three <div class="feature"> cards, each with an <h3> and a <p>.', 'أضف ثلاث بطاقات <div class="feature">، في كل منها <h3> و<p>.'],
                        ['In style.css (the look), style the cards with a background, padding and round corners.', 'في الملف style.css نسّق البطاقات بخلفية ومسافة داخلية وزوايا مدورة.'],
                        ['Show one column on phones and three columns on wide screens.', 'اعرض عموداً واحداً على الهاتف وثلاثة أعمدة على الشاشات العريضة.'],
                    ],
                    lessons: [
                        // 1
                        $this->lesson(
                            key: 'three-reasons',
                            title: ['Three reasons', 'ثلاثة أسباب'],
                            intro: [
                                'Each card gives one reason to use the product.',
                                'كل بطاقة تعطي سبباً واحداً لاستخدام المنتج.',
                            ],
                            tags: ['section', 'id', 'h2', 'h3', 'p', 'class'],
                            language: 'html',
                            code: self::FEATURES_HTML,
                            explain: [
                                ['id="features"', 'The header link #features jumps here.', 'رابط #features في رأس الصفحة ينقلك هنا.'],
                                ['<h2>', 'The title of this section.', 'عنوان هذا القسم.'],
                                ['<div class="feature">', 'One card. The three cards share the same class.', 'بطاقة واحدة. والبطاقات الثلاث لها السمة class نفسها.'],
                                ['<h3>', 'The short title of the card.', 'العنوان القصير للبطاقة.'],
                                ['<p>', 'One sentence about it.', 'جملة واحدة عنها.'],
                            ],
                            logic: [
                                'Three short reasons are read; ten long ones are skipped.',
                                'ثلاثة أسباب قصيرة تُقرأ، أما عشرة أسباب طويلة فيتجاهلها الزائر.',
                            ],
                            try: [
                                'Write your own three features.',
                                'اكتب ثلاث مميزات لمنتجك.',
                            ],
                            steps: [
                                [[1, 15], '.features', '<section class="features"> holds the reasons. Empty for now.', '<section class="features"> يحمل الأسباب. فارغ الآن.'],
                                [[2], '.features h2', '<h2> is the title of this section.', '<h2> عنوان هذا القسم.'],
                                [[3, 6], '.feature', '<div class="feature"> is one reason.', '<div class="feature"> سبب واحد.'],
                                [[4], '.feature h3', '<h3> is the name of the reason.', '<h3> اسم السبب.'],
                                [[5], '.feature p', '<p> says it in one sentence.', '<p> يشرحه في جملة واحدة.'],
                                [[7, 8, 9, 10, 11, 12, 13, 14], '.feature:nth-child(n+3)', 'Two more reasons, with the same parts.', 'سببان آخران بالأجزاء نفسها.'],
                            ],
                        ),

                        // 2
                        $this->lesson(
                            key: 'side-by-side',
                            title: ['Side by side', 'بجانب بعضها'],
                            intro: [
                                'Grid puts the cards in columns of the same width.',
                                'Grid يضع البطاقات في أعمدة بالعرض نفسه.',
                            ],
                            tags: ['css-display-grid', 'css-grid-template-columns', 'css-gap'],
                            language: 'css',
                            code: <<<'CODE'
.features {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 16px;
}

.features h2 {
  grid-column: 1 / -1;
}

#features {
  padding: 40px 20px;
}
CODE,
                            explain: [
                                ['display: grid;', 'The children go into a grid.', 'الأبناء يدخلون في شبكة.'],
                                ['repeat(3, 1fr)', 'Three columns, each one equal part (fr).', 'ثلاثة أعمدة، كل عمود جزء متساوٍ (fr).'],
                                ['gap: 16px;', 'Space between the cards.', 'مسافة بين البطاقات.'],
                                // English in both languages until the owner adds the Arabic (arabic_strings.txt)
                                ['grid-column: 1 / -1;', 'The title takes a whole row, above the cards.', 'The title takes a whole row, above the cards.'],
                                ['#features { padding: 40px 20px; }', 'Space inside the section, so the cards stay off the edges of the page.', 'مسافة داخل القسم، حتى تبتعد البطاقات عن حواف الصفحة.'],
                            ],
                            logic: [
                                'Like flex, grid is written on the parent. The cards move by themselves.',
                                'مثل flex، يُكتب Grid على العنصر الأب، والبطاقات تترتب تلقائياً.',
                            ],
                            try: [
                                'Change repeat(3, 1fr) to repeat(2, 1fr).',
                                'غيّر repeat(3, 1fr) إلى repeat(2, 1fr).',
                            ],
                            compare: true,
                            previewHtml: self::FEATURES_HTML,
                            steps: [
                                [[1, 2, 5], '.features', 'display: grid turns the section into a grid. With no columns yet, the reasons stay one under the other.', 'display: grid يحوّل القسم إلى شبكة. ولأنه لا توجد أعمدة بعد، تبقى الأسباب واحداً تحت الآخر.'],
                                [[3], '.features', 'repeat(3, 1fr) makes three equal columns, so the reasons sit side by side.', 'repeat(3, 1fr) يصنع ثلاثة أعمدة متساوية، فتصبح الأسباب جنباً إلى جنب.'],
                                [[4], '.features', 'gap: 16px puts space between them.', 'gap: 16px يضع مسافة بينها.'],
                                [[6, 7, 8, 9], '.features h2', 'The title is inside the grid too, so it took the place of a card. grid-column: 1 / -1 gives it a whole row: from the first line of the grid to the last.', 'The title is inside the grid too, so it took the place of a card. grid-column: 1 / -1 gives it a whole row: from the first line of the grid to the last.'],
                                [[10, 11, 12, 13], '#features', 'padding: 40px 20px puts space inside the section, so the cards stay off the edges of the page.', 'padding: 40px 20px يضع مسافة داخل القسم، حتى تبتعد البطاقات عن حواف الصفحة.'],
                            ],
                        ),

                        // 3
                        $this->lesson(
                            key: 'look-like-cards',
                            title: ['Look like cards', 'شكل البطاقة'],
                            intro: [
                                'A background, space inside and round corners turn each block into a card.',
                                'الخلفية والمسافة الداخلية والزوايا المدورة تحوّل كل كتلة إلى بطاقة.',
                            ],
                            tags: ['css-background', 'css-padding', 'css-border-radius', 'css-margin'],
                            language: 'css',
                            code: <<<'CODE'
.feature {
  background: ivory;
  padding: 16px;
  border-radius: 12px;
}

.feature h3 {
  margin: 0 0 8px;
}
CODE,
                            explain: [
                                ['.feature', 'All three cards at once, by their class.', 'البطاقات الثلاث دفعة واحدة، عن طريق السمة class.'],
                                ['padding: 16px;', 'The text does not touch the edge.', 'لا يلمس النص الحافة.'],
                                ['border-radius: 12px;', 'Round corners.', 'زوايا مدورة.'],
                                ['margin: 0 0 8px;', 'Only a little space under the title.', 'مسافة صغيرة فقط تحت العنوان.'],
                            ],
                            logic: [
                                'One rule styles every card: change it once, all three change.',
                                'قاعدة واحدة تنسّق كل البطاقات: غيّرها مرة واحدة فتتغير البطاقات الثلاث.',
                            ],
                            try: [
                                'Change border-radius to 0.',
                                'غيّر border-radius إلى 0.',
                            ],
                            compare: true,
                            previewHtml: "<style>\n".self::FEATURES_GRID_CSS."</style>\n".self::FEATURES_HTML,
                            steps: [
                                [[1, 5], '.feature', '.feature picks each reason. Empty for now.', '.feature يختار كل سبب. فارغ الآن.'],
                                [[2], '.feature', 'background: ivory gives each one a soft background.', 'background: ivory يعطي كل سبب خلفية هادئة.'],
                                [[3], '.feature', 'padding: 16px adds space inside.', 'padding: 16px يضيف مسافة داخلية.'],
                                [[4], '.feature', 'border-radius: 12px rounds the corners, so they look like cards.', 'border-radius: 12px يجعل الزوايا مدورة، فتبدو مثل البطاقات.'],
                                [[6, 7, 9], '.feature h3', '.feature h3 picks the titles of the cards. Empty for now.', '.feature h3 يختار عناوين البطاقات. فارغ الآن.'],
                                [[8], '.feature h3', 'margin: 0 0 8px leaves only 8px under each title.', 'margin: 0 0 8px يترك 8px فقط تحت كل عنوان.'],
                            ],
                        ),

                        // 4
                        $this->lesson(
                            key: 'phones-get-one-column',
                            title: ['Phones get one column', 'عمود واحد للهاتف'],
                            intro: [
                                'Three columns are too narrow on a phone. A media query adds them only on wide screens.',
                                'ثلاثة أعمدة ضيقة جدًا على الهاتف. قاعدة حجم الشاشة (media query) تضيفها على الشاشات العريضة فقط.',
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
                                ['@media (min-width: 600px)', 'Only when the screen is 600px wide or more.', 'فقط عندما يكون عرض الشاشة 600px أو أكثر.'],
                                ['repeat(3, 1fr)', 'Then: three columns.', 'عندها: ثلاثة أعمدة.'],
                            ],
                            logic: [
                                'Write the phone layout first, then add the wide layout inside @media.',
                                'اكتب ترتيب الهاتف أولاً، ثم أضف ترتيب الشاشة العريضة داخل @media.',
                            ],
                            try: [
                                'Change 600px to 2000px: no screen here is that wide, so you see one column.',
                                'غيّر 600px إلى 2000px: لا توجد شاشة هنا بهذا العرض، فسترى عموداً واحداً.',
                            ],
                            previewHtml: "<style>\n.features { display:grid; gap:16px; }\n.features h2 { grid-column:1 / -1; }\n#features { padding:40px 20px; }\n".self::FEATURES_CARD_CSS."</style>\n".self::FEATURES_HTML,
                            steps: [
                                [[1, 3], '.features', '.features picks the section. Empty for now.', '.features يختار القسم. فارغ الآن.'],
                                [[2], '.features', 'grid-template-columns: 1fr makes one column: the size for phones.', 'grid-template-columns: 1fr يصنع عموداً واحداً: الحجم المناسب للهاتف.'],
                                [[4, 5, 9], '.features', '@media (min-width: 600px) { } holds rules that work only on screens 600px wide or more. Empty for now.', '@media (min-width: 600px) { } يحمل قواعد تعمل فقط على الشاشات التي عرضها 600px أو أكثر. فارغ الآن.'],
                                [[6, 8], '.features', 'Inside it, .features picks the section again, for wide screens only.', 'بداخله، .features يختار القسم مرة أخرى، للشاشات العريضة فقط.'],
                                [[7], '.features', 'Three columns on wide screens. This result box is narrow, so it still shows one column.', 'ثلاثة أعمدة على الشاشات العريضة. صندوق النتيجة هنا ضيق، لذلك يعرض عموداً واحداً.'],
                            ],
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
                    objective: ['Ask visitors to sign up with a clear heading, an email field and one button.', 'تطلب من الزائر التسجيل بعنوان واضح، وحقل بريد، وزر واحد.'],
                    concepts: [
                        ['A sign-up section asks for one thing only.', 'قسم التسجيل يطلب شيئاً واحداً فقط.'],
                        ['Every <input> has a <label>, linked with for and id.', 'لكل <input> عنوان <label>، ويُربطان بـ for وid.'],
                        ['The button text says what happens: "Create my account".', 'نص الزر يوضح ما سيحدث: "أنشئ حسابي".'],
                        [':hover and :focus show that the button can be pressed.', ':hover و:focus يوضحان أن الزر قابل للضغط.'],
                    ],
                    requirements: [
                        ['In index.html (the page content), add a <section id="signup" class="cta"> with an <h2> that invites the visitor to sign up.', 'في الملف index.html أضف <section id="signup" class="cta"> فيه <h2> يدعو الزائر إلى التسجيل.'],
                        ['Add a <form> with a <label>, an email <input> and one <button>.', 'أضف <form> فيه <label> وحقل بريد <input> وزر <button> واحد.'],
                        ['In style.css (the look), give the section a dark background and put the form in one row.', 'في الملف style.css أعطِ القسم خلفية داكنة وضع النموذج في صف واحد.'],
                        ['Style the button for :hover and :focus.', 'نسّق الزر لحالتي :hover و:focus.'],
                    ],
                    lessons: [
                        // 1
                        $this->lesson(
                            key: 'ask-for-one-thing',
                            title: ['Ask for one thing', 'اطلب شيئاً واحداً'],
                            intro: [
                                'A heading that asks, one email field, and one button.',
                                'عنوان يطلب، وحقل بريد واحد، وزر واحد.',
                            ],
                            tags: ['h2', 'form', 'label', 'input', 'button'],
                            language: 'html',
                            code: self::CTA_HTML,
                            explain: [
                                ['id="signup"', 'Both "Get started" buttons jump here.', 'زرّا "Get started" ينقلانك إلى هنا.'],
                                ['<label for="email">', 'The name of the field. for matches the id of the input.', 'اسم الحقل. for يطابق id الحقل.'],
                                ['type="email" required', 'The browser checks it is an email and not empty.', 'يتحقق المتصفح من أنه بريد إلكتروني وأنه ليس فارغاً.'],
                                ['<form>', self::PRACTICE_FORM, 'هذا النموذج للتدريب فقط. يُظهر الزر رسالة ولا يُرسل أي شيء.'],
                                ['<button type="submit">', 'The one button of the form. Its text says what the visitor gets.', 'زر النموذج الوحيد. ونصه يوضح ما سيحصل عليه الزائر.'],
                            ],
                            logic: [
                                'Clicking the label puts the cursor in the field: try it in the result.',
                                'الضغط على العنوان يضع المؤشر في الحقل: جرّب ذلك في النتيجة.',
                            ],
                            try: [
                                'Change the button text to say what your visitor gets.',
                                'غيّر نص الزر ليوضح ما سيحصل عليه الزائر.',
                            ],
                            steps: [
                                [[1, 8], '.cta', '<section class="cta"> asks visitors to do one thing. Empty for now.', '<section class="cta"> يطلب من الزائر شيئاً واحداً. فارغ الآن.'],
                                [[2], 'h2', '<h2> says what to do.', '<h2> يقول ماذا يفعل.'],
                                [[3, 7], 'form', '<form> holds the field and the button. Empty for now.', '<form> يحمل الحقل والزر. فارغ الآن.'],
                                [[4], 'label', '<label> is the word for the field. for="email" ties it to the box.', '<label> هو اسم الحقل. و for="email" يربطه بالصندوق.'],
                                [[5], 'input', '<input type="email"> is the box for the email. required: it cannot be empty.', '<input type="email"> صندوق البريد. و required: لا يمكن أن يكون فارغاً.'],
                                [[6], 'button', '<button type="submit"> is the Send button. This form is for practice: on your website, pressing it shows a short message and sends nothing.', '<button type="submit"> هو زر الإرسال. هذا النموذج للتدريب: عند الضغط على الزر في موقعك تظهر رسالة قصيرة، ولا يُرسل أي شيء.'],
                            ],
                        ),

                        // 2
                        $this->lesson(
                            key: 'a-dark-box',
                            title: ['A dark box', 'صندوق داكن'],
                            intro: [
                                'A dark background makes the sign-up box stand out from the rest of the page.',
                                'الخلفية الداكنة تجعل صندوق التسجيل بارزاً عن بقية الصفحة.',
                            ],
                            tags: ['css-background', 'css-color', 'css-text-align', 'css-display-flex', 'css-flex-wrap', 'css-gap'],
                            language: 'css',
                            code: <<<'CODE'
.cta {
  background: purple;
  color: white;
  text-align: center;
  padding: 40px 20px;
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
                                ['background: purple;', 'A dark color behind the box.', 'لون داكن خلف الصندوق.'],
                                ['color: white;', 'Light text, easy to read on dark.', 'نص فاتح، سهل القراءة على الخلفية الداكنة.'],
                                ['.cta form', 'The form inside the sign-up section.', 'النموذج الموجود داخل قسم التسجيل.'],
                                ['flex-wrap: wrap;', 'On a small screen the button moves to the next line.', 'على الشاشة الصغيرة ينتقل الزر إلى السطر التالي.'],
                            ],
                            logic: [
                                'The rest of the page is light, so a dark box catches the eye.',
                                'بقية الصفحة فاتحة، لذلك يلفت الصندوق الداكن النظر.',
                            ],
                            try: [
                                'Change the background to indigo.',
                                'غيّر الخلفية إلى indigo.',
                            ],
                            compare: true,
                            previewHtml: self::CTA_HTML,
                            steps: [
                                [[1, 6], '.cta', '.cta picks the section. Empty for now.', '.cta يختار القسم. فارغ الآن.'],
                                [[2], '.cta', 'background: purple makes it purple, so it stands out.', 'background: purple يجعله بنفسجياً، فيظهر بوضوح.'],
                                [[3], '.cta', 'color: white makes the text readable.', 'color: white يجعل النص مقروءاً.'],
                                [[4], '.cta', 'text-align: center puts the text in the middle.', 'text-align: center يضع النص في الوسط.'],
                                [[5], '.cta', 'padding: 40px 20px adds space inside.', 'padding: 40px 20px يضيف مسافة داخلية.'],
                                [[7, 8, 9, 14], '.cta form', 'display: flex puts the label, the box and the button in one row.', 'display: flex يضع العنوان والصندوق والزر في صف واحد.'],
                                [[10], '.cta form', 'flex-wrap: wrap moves them to a new line when the row is full.', 'flex-wrap: wrap ينقلها إلى سطر جديد عندما يمتلئ الصف.'],
                                [[11], '.cta form', 'justify-content: center puts the row in the middle.', 'justify-content: center يضع الصف في الوسط.'],
                                [[12], '.cta form', 'align-items: center lines them up in the middle.', 'align-items: center يحاذيها في المنتصف.'],
                                [[13], '.cta form', 'gap: 8px puts space between them.', 'gap: 8px يضع مسافة بينها.'],
                            ],
                        ),

                        // 3
                        $this->lesson(
                            key: 'ready-to-press',
                            title: ['Ready to press', 'جاهز للضغط'],
                            intro: [
                                'The button changes color under the mouse and when the keyboard reaches it.',
                                'يتغير لون الزر عند مرور الفأرة وعندما تصل إليه لوحة المفاتيح.',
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
  background: peachpuff;
  color: black;
  font-weight: bold;
}

.cta button:hover,
.cta button:focus {
  background: white;
}
CODE,
                            explain: [
                                ['.cta input, .cta button', 'A comma gives both the same style.', 'الفاصلة تعطي الاثنين نفس التنسيق.'],
                                ['border: none;', 'Removes the grey line around them.', 'يزيل الإطار الرمادي حولهما.'],
                                ['.cta button:hover', 'Under the mouse.', 'عند مرور الفأرة.'],
                                ['.cta button:focus', 'When the Tab key reaches it.', 'عندما يصل إليه مفتاح Tab.'],
                            ],
                            logic: [
                                'Not everyone uses a mouse. :focus shows keyboard users where they are.',
                                'ليس الجميع يستخدمون الفأرة. :focus يُظهر لمستخدمي لوحة المفاتيح مكانهم في الصفحة.',
                            ],
                            try: [
                                'Pick another hover color for the button, like gold or pink.',
                                'اختر لوناً آخر للزر عند مرور الفأرة (hover)، مثل gold أو pink.',
                            ],
                            compare: true,
                            previewHtml: "<style>\n".self::CTA_BOX_CSS."</style>\n".self::CTA_HTML,
                            steps: [
                                [[1, 2, 6], '.cta input, .cta button', 'This picks the box and the button (the comma means "and"). Empty for now.', 'هذا يختار الصندوق والزر (الفاصلة تعني "و"). فارغ الآن.'],
                                [[3], '.cta input, .cta button', 'padding: 10px 14px makes both the same comfortable size.', 'padding: 10px 14px يجعلهما بالحجم المريح نفسه.'],
                                [[4], '.cta input, .cta button', 'border: none removes the default line.', 'border: none يزيل الخط الافتراضي.'],
                                [[5], '.cta input, .cta button', 'border-radius: 8px rounds the corners.', 'border-radius: 8px يجعل الزوايا مدورة.'],
                                [[7, 8, 12], '.cta button', '.cta button picks only the button. Empty for now.', '.cta button يختار الزر فقط. فارغ الآن.'],
                                [[9], '.cta button', 'background: peachpuff makes it light peach on the dark box.', 'background: peachpuff يجعله بلون الخوخ الفاتح على الصندوق الداكن.'],
                                [[10], '.cta button', 'color: black makes its text dark, so it is easy to read.', 'color: black يجعل نصه داكناً، فيكون سهل القراءة.'],
                                [[11], '.cta button', 'font-weight: bold makes the text thicker.', 'font-weight: bold يجعل النص أعرض.'],
                                [[13, 14, 15, 17], '.cta button', ':hover and :focus pick the button under the mouse or the keyboard. Empty for now.', ':hover و :focus يختاران الزر عند مرور الفأرة أو عند الوصول إليه بلوحة المفاتيح. فارغ الآن.'],
                                [[16], '.cta button', 'background: white is that color. Point at the button in the result (or tap it).', 'background: white هو ذلك اللون. ضع الفأرة على الزر في النتيجة (أو المسه).'],
                            ],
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
                    objective: ['Close the landing page with useful links and a copyright line that always shows this year.', 'تُنهي الصفحة التعريفية بروابط مفيدة وسطر حقوق نشر يعرض السنة الحالية دائماً.'],
                    concepts: [
                        ['<footer> holds the links people look for last.', 'العنصر <footer> يحمل الروابط التي يبحث عنها الناس في النهاية.'],
                        ['target="_blank" opens a link to another site in a new tab.', 'target="_blank" يفتح رابط موقع آخر في تبويب جديد.'],
                        ['flex-wrap keeps the links tidy on small screens.', 'flex-wrap يُبقي الروابط مرتبة في الشاشات الصغيرة.'],
                        ['JavaScript can write the current year for you.', 'يستطيع JavaScript كتابة السنة الحالية نيابةً عنك.'],
                    ],
                    requirements: [
                        ['In index.html (the page content), add a <footer class="site-footer"> with links to #features and #signup.', 'في الملف index.html أضف <footer class="site-footer"> فيه روابط إلى #features ثم #signup.'],
                        ['Add one social link that opens in a new tab (target="_blank").', 'أضف رابط حساب واحد يفتح في تبويب جديد (target="_blank").'],
                        ['Add a copyright line with an empty <span id="year">.', 'أضف سطر حقوق النشر وفيه <span id="year"> فارغ.'],
                        ['In style.css (the look), put the links in a row that wraps; in script.js (what the page does), write the current year into #year.', 'في الملف style.css ضع الروابط في صف يلتف، وفي الملف script.js اكتب السنة الحالية في #year.'],
                    ],
                    lessons: [
                        // 1
                        $this->lesson(
                            key: 'the-last-links',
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
                                ['<span id="year"></span>', 'Empty for now. JavaScript fills it in lesson 3.', 'فارغ الآن، وسيملؤه JavaScript في الدرس 3.'],
                            ],
                            logic: [
                                'Links inside your page use #. Links to other sites use the full address.',
                                'الروابط داخل صفحتك تستخدم #، والروابط إلى مواقع أخرى تستخدم العنوان كاملاً.',
                            ],
                            try: [
                                'Change Bloom in the copyright to your product name.',
                                'غيّر Bloom في حقوق النشر إلى اسم منتجك.',
                            ],
                            steps: [
                                [[1, 6], '.site-footer', '<footer class="site-footer"> is the last part of the page. Empty for now.', '<footer class="site-footer"> آخر جزء في الصفحة. فارغ الآن.'],
                                [[2], 'a[href="#features"]', 'A link back to the Features section.', 'رابط يعود إلى قسم المزايا.'],
                                [[3], 'a[href="#signup"]', 'A link to the sign-up box.', 'رابط إلى صندوق التسجيل.'],
                                [[4], 'a[target="_blank"]', 'A link to Instagram. target="_blank" opens it in a new tab.', 'رابط إلى Instagram. و target="_blank" يفتحه في تبويب جديد.'],
                                [[5], '.site-footer p', '&copy; shows ©. The empty <span id="year"> is where JavaScript will write the year.', '&copy; يعرض ©. و <span id="year"> الفارغ هو المكان الذي سيكتب فيه JavaScript السنة.'],
                            ],
                        ),

                        // 2
                        $this->lesson(
                            key: 'a-row-that-wraps',
                            title: ['A row that wraps', 'صف يلتف'],
                            intro: [
                                'The links sit in one row and move to a new line when there is no room.',
                                'الروابط في صف واحد، وتنتقل إلى سطر جديد عندما لا تتسع المساحة.',
                            ],
                            tags: ['css-display-flex', 'css-flex-wrap', 'css-justify-content', 'css-gap', 'css-background'],
                            language: 'css',
                            code: <<<'CODE'
.site-footer {
  display: flex;
  flex-wrap: wrap;
  justify-content: center;
  gap: 16px;
  background: black;
  padding: 24px;
}

.site-footer a {
  color: ivory;
}

.site-footer p {
  width: 100%;
  text-align: center;
  color: peachpuff;
}
CODE,
                            explain: [
                                ['flex-wrap: wrap;', 'No room? The next item goes to a new line.', 'لا توجد مساحة؟ ينتقل العنصر التالي إلى سطر جديد.'],
                                ['justify-content: center;', 'The links sit in the middle.', 'الروابط في الوسط.'],
                                ['.site-footer a', 'Light links on the dark footer.', 'روابط فاتحة على التذييل الداكن.'],
                                ['width: 100%;', 'The copyright takes a whole line of its own.', 'حقوق النشر تأخذ سطراً كاملاً وحدها.'],
                            ],
                            logic: [
                                'Without wrap, the links would squeeze or run off a phone screen.',
                                'من دون wrap، تنضغط الروابط أو تخرج عن شاشة الهاتف.',
                            ],
                            try: [
                                'Change gap: 16px to gap: 48px.',
                                'غيّر gap: 16px إلى gap: 48px.',
                            ],
                            compare: true,
                            previewHtml: self::LANDING_FOOTER_HTML,
                            steps: [
                                [[1, 8], '.site-footer', '.site-footer picks the footer. Empty for now.', '.site-footer يختار عنصر footer. فارغ الآن.'],
                                [[2], '.site-footer', 'display: flex puts the links and the line in one row.', 'display: flex يضع الروابط والسطر في صف واحد.'],
                                [[3], '.site-footer', 'flex-wrap: wrap lets them move to a new line when the row is full.', 'flex-wrap: wrap يسمح لها بالانتقال إلى سطر جديد عندما يمتلئ الصف.'],
                                [[4], '.site-footer', 'justify-content: center puts them in the middle.', 'justify-content: center يضعها في الوسط.'],
                                [[5], '.site-footer', 'gap: 16px puts space between them.', 'gap: 16px يضع مسافة بينها.'],
                                [[6], '.site-footer', 'background: black makes the footer dark.', 'background: black يجعل عنصر footer داكناً.'],
                                [[7], '.site-footer', 'padding: 24px adds space inside.', 'padding: 24px يضيف مسافة داخلية.'],
                                [[9, 10, 12], '.site-footer a', '.site-footer a picks the links. Empty for now.', '.site-footer a يختار الروابط. فارغ الآن.'],
                                [[11], '.site-footer a', 'color: ivory makes them light, so they show on the dark footer.', 'color: ivory يجعلها فاتحة، فتظهر على عنصر footer الداكن.'],
                                [[13, 14, 18], '.site-footer p', '.site-footer p picks the last line. Empty for now.', '.site-footer p يختار السطر الأخير. فارغ الآن.'],
                                [[15], '.site-footer p', 'width: 100% makes it take a whole row, under the links.', 'width: 100% يجعله يأخذ صفاً كاملاً تحت الروابط.'],
                                [[16], '.site-footer p', 'text-align: center puts its text in the middle.', 'text-align: center يضع نصه في الوسط.'],
                                [[17], '.site-footer p', 'color: peachpuff makes it peach.', 'color: peachpuff يجعله بلون الخوخ.'],
                            ],
                        ),

                        // 3
                        $this->lesson(
                            key: 'this-year-every-year',
                            title: ['This year, every year', 'هذه السنة، كل سنة'],
                            intro: [
                                'Two lines of JavaScript write the current year, so you never update it by hand.',
                                'سطران من JavaScript يكتبان السنة الحالية، فلن تحتاج إلى تغييرها يدوياً أبداً.',
                            ],
                            tags: ['script', 'id'],
                            language: 'javascript',
                            code: <<<'CODE'
const year = document.getElementById('year');
year.textContent = new Date().getFullYear();
CODE,
                            explain: [
                                ["document.getElementById('year')", 'Finds the span with id="year".', 'يجد وسم span الذي له id="year".'],
                                ['const year =', 'Keeps it under the name year.', 'يحفظه تحت اسم year.'],
                                ['new Date().getFullYear()', "Today's year, like 2026.", 'سنة اليوم، مثل 2026.'],
                                ['year.textContent =', 'Puts that year inside the span.', 'يضع هذه السنة داخل وسم span.'],
                            ],
                            logic: [
                                'Next January the page shows the new year by itself.',
                                'في بداية السنة القادمة ستعرض الصفحة السنة الجديدة تلقائياً.',
                            ],
                            try: [
                                "Change the last line to year.textContent = 'Next year';",
                                "غيّر السطر الأخير إلى year.textContent = 'Next year';",
                            ],
                            previewHtml: "<style>\n".self::LANDING_FOOTER_CSS."</style>\n".self::LANDING_FOOTER_HTML,
                            steps: [
                                [[1], '#year', 'Finds the empty <span id="year"> and keeps it as year. The page looks the same.', 'يجد <span id="year"> الفارغ ويحفظه باسم year. تبقى الصفحة كما هي.'],
                                [[2], '#year', 'Writes this year into it. Next year it updates by itself.', 'يكتب السنة الحالية داخله. وفي السنة القادمة يتغير وحده.'],
                            ],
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
     * The picture lessons, by template and part. They are optional, except the Projects one (photos-in-your-cards,
     * 2026-12-26), which counts like every lesson: the optional ones come last in their guide, never count towards
     * progress, and use names from My pictures (src="me.jpg"); the result shows a drawn picture for each name
     * (App\Support\GuideExamplePictures). A learner who skips them still gets a finished site with colours only.
     *
     * @return array<string, array<string, array<string, mixed>>>
     */
    private function pictureLessons(): array
    {
        $alt = ['alt describes the picture for people who cannot see it.', 'alt يصف الصورة لمن لا يستطيع رؤيتها.'];

        return [
            'portfolio' => [
                'about' => $this->lesson(
                    key: 'your-photo-beside-the-words',
                    title: ['Your photo beside the words', 'صورتك بجانب الكلمات'],
                    intro: [
                        'Put your sentence and a photo in one box: <div class="intro">, with <img src="starter-portrait.jpg" alt="Sara smiling"> and your <p> inside. Copy it as it is (a starter photo in My pictures), or use the name of your own uploaded picture. alt describes the picture for people who cannot see it. Skip this lesson to keep colours only.',
                        'ضع جملتك وصورة في صندوق واحد: <div class="intro">، وفيه <img src="starter-portrait.jpg" alt="Sara smiling"> و<p> الخاص بك. انسخه كما هو (صورة جاهزة في «صوري»)، أو استخدم اسم صورة رفعتها بنفسك. alt يصف الصورة لمن لا يستطيع رؤيتها. تخطَّ هذا الدرس إذا أردت الألوان فقط.',
                    ],
                    tags: ['img', 'css-display-flex', 'css-object-fit', 'css-border-radius'],
                    language: 'css',
                    code: <<<'CODE'
.intro {
  display: flex;
  align-items: center;
  gap: 16px;
}

.intro img {
  width: 120px;
  height: 120px;
  object-fit: cover;
  border-radius: 50%;
  flex-shrink: 0;
}
CODE,
                    explain: [
                        ['<img src="starter-portrait.jpg" alt="Sara smiling">', 'src is the name of a picture in My pictures. '.$alt[0], 'src هو اسم صورة في «صوري». '.$alt[1]],
                        ['display: flex;', 'Puts the photo and the sentence side by side.', 'يضع الصورة والجملة بجانب بعضهما.'],
                        ['gap: 16px;', 'Space between the photo and the words.', 'مسافة بين الصورة والكلمات.'],
                        ['width: 120px; height: 120px;', 'The same width and height make a square.', 'العرض والارتفاع المتساويان يصنعان مربعاً.'],
                        ['object-fit: cover;', 'Fills the square without stretching the photo.', 'يملأ المربع دون أن يمطّ الصورة.'],
                        ['border-radius: 50%;', 'Turns the square into a circle.', 'يحوّل المربع إلى دائرة.'],
                        ['flex-shrink: 0;', 'Keeps the photo round on a narrow screen.', 'يبقي الصورة مدورة على الشاشة الضيقة.'],
                    ],
                    logic: [
                        'A round photo next to your words makes the page feel like yours.',
                        'الصورة المدورة بجانب كلماتك تجعل الصفحة تشبهك.',
                    ],
                    try: [
                        'Make the photo bigger: change width and height to 160px.',
                        'كبّر الصورة: غيّر العرض والارتفاع إلى 160px.',
                    ],
                    compare: true,
                    previewHtml: "<style>\n".self::ABOUT_CSS.".skills li { background:peachpuff; padding:4px 12px; border-radius:999px; }\n</style>\n".<<<'HTML'
<section id="about">
  <h2>About me</h2>
  <div class="intro">
    <img src="starter-portrait.jpg" alt="Sara smiling">
    <p>I am a student who loves design and code.</p>
  </div>
  <ul class="skills">
    <li>HTML</li>
    <li>CSS</li>
    <li>JavaScript</li>
  </ul>
</section>
HTML,
                    steps: [
                        [[1, 5], '.intro', '.intro picks the box around your photo and your sentence. Empty for now.', '.intro يختار الصندوق حول صورتك وجملتك. فارغ الآن.'],
                        [[2], '.intro', 'display: flex puts the photo and the sentence side by side.', 'display: flex يضع الصورة والجملة بجانب بعضهما.'],
                        [[3], '.intro', 'align-items: center lines them up in the middle.', 'align-items: center يحاذيهما في المنتصف.'],
                        [[4], '.intro', 'gap: 16px puts space between them.', 'gap: 16px يضع مسافة بينهما.'],
                        [[6, 7, 13], '.intro img', '.intro img picks your photo.', '.intro img يختار صورتك.'],
                        [[8, 9], '.intro img', 'A width and a height of 120px make a square.', 'العرض والارتفاع 120px يصنعان مربعاً.'],
                        [[10], '.intro img', 'object-fit: cover fills the square without stretching the photo.', 'object-fit: cover يملأ المربع دون أن يمطّ الصورة.'],
                        [[11], '.intro img', 'border-radius: 50% turns the square into a circle.', 'border-radius: 50% يحوّل المربع إلى دائرة.'],
                        [[12], '.intro img', 'flex-shrink: 0 keeps the photo round when the screen is narrow.', 'flex-shrink: 0 يبقي الصورة مدورة عندما تكون الشاشة ضيقة.'],
                    ],
                    optional: true,
                ),
                'projects' => $this->lesson(
                    key: 'photos-in-your-cards',
                    title: ['Photos in your cards', 'صور في بطاقاتك'],
                    intro: [
                        'Put one picture at the top of each card, like <img src="starter-desk.jpg" alt="The recipe site on a laptop">. Then make the three photos the same size, so photos of different shapes still match. Copy it as it is (a starter photo in My pictures), or use the name of your own uploaded picture. alt describes the picture for people who cannot see it.',
                        'ضع صورة واحدة أعلى كل بطاقة، مثل <img src="starter-desk.jpg" alt="The recipe site on a laptop">. ثم اجعل الصور الثلاث بالحجم نفسه، حتى تتناسق الصور مهما اختلف شكلها. انسخه كما هو (صورة جاهزة في «صوري»)، أو استخدم اسم صورة رفعتها بنفسك. alt يصف الصورة لمن لا يستطيع رؤيتها.',
                    ],
                    tags: ['img', 'css-object-fit', 'css-border-radius', 'css-gap'],
                    language: 'css',
                    code: <<<'CODE'
.card img {
  display: block;
  width: 100%;
  height: 180px;
  object-fit: cover;
  border-radius: 8px;
}

.grid {
  grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
  gap: 24px;
}
CODE,
                    explain: [
                        ['<img src="starter-desk.jpg" alt="The recipe site on a laptop">', 'A picture from My pictures at the top of the card. '.$alt[0], 'صورة من «صوري» أعلى البطاقة. '.$alt[1]],
                        ['width: 100%;', 'Each photo is as wide as its card.', 'كل صورة بعرض بطاقتها.'],
                        ['height: 180px;', 'The three photos get the same height.', 'تأخذ الصور الثلاث الارتفاع نفسه.'],
                        ['object-fit: cover;', 'Each photo fills its box without stretching, so different photos match.', 'كل صورة تملأ صندوقها دون أن تُمطّ، فتتناسق الصور المختلفة.'],
                        ['border-radius: 8px;', 'Round corners on each photo.', 'زوايا مدورة لكل صورة.'],
                        ['minmax(240px, 1fr)', 'Cards with a photo are at least 240px wide: on a phone each card takes the whole row.', 'البطاقات التي فيها صورة عرضها 240px على الأقل: على الهاتف تأخذ كل بطاقة الصف كله.'],
                        ['gap: 24px;', 'Space between the cards.', 'مسافة بين البطاقات.'],
                    ],
                    logic: [
                        'Photos of different sizes look messy. One height and object-fit: cover make three equal photos in a row.',
                        'الصور بأحجام مختلفة تبدو غير مرتبة. الارتفاع الواحد مع object-fit: cover يصنعان ثلاث صور متساوية في صف.',
                    ],
                    try: [
                        'Make the photos taller: change the height to 220px.',
                        'اجعل الصور أطول: غيّر الارتفاع إلى 220px.',
                    ],
                    compare: true,
                    previewHtml: "<style>\n".self::PROJECTS_GRID_CSS.".card { border:1px solid lightgray; border-radius:12px; padding:16px; }\n</style>\n".<<<'HTML'
<section id="projects">
  <h2>Projects</h2>
  <div class="grid">
    <article class="card">
      <img src="starter-desk.jpg" alt="The recipe site on a laptop">
      <h3>Recipe site</h3>
      <p>A page for my family's recipes.</p>
      <a href="https://example.com">View project</a>
    </article>
    <article class="card">
      <img src="starter-city.jpg" alt="A notebook with weather notes">
      <h3>Weather app</h3>
      <p>Today's weather in my city.</p>
      <a href="https://example.com">View project</a>
    </article>
    <article class="card">
      <img src="starter-food.jpg" alt="A camera for my photos">
      <h3>Photo gallery</h3>
      <p>My best photos from last summer.</p>
      <a href="https://example.com">View project</a>
    </article>
  </div>
</section>
HTML,
                    steps: [
                        [[1, 7], '.card img', '.card img picks the photo in every card. Empty for now.', '.card img يختار الصورة في كل بطاقة. فارغ الآن.'],
                        [[2], '.card img', 'display: block removes the small gap under each photo.', 'display: block يزيل الفراغ الصغير تحت كل صورة.'],
                        [[3], '.card img', 'width: 100% makes each photo as wide as its card.', 'width: 100% يجعل كل صورة بعرض بطاقتها.'],
                        [[4], '.card img', 'height: 180px gives the three photos the same height.', 'height: 180px يعطي الصور الثلاث الارتفاع نفسه.'],
                        [[5], '.card img', 'object-fit: cover fills that box without stretching, so different photos match.', 'object-fit: cover يملأ هذا الصندوق دون مطّ، فتتناسق الصور المختلفة.'],
                        [[6], '.card img', 'border-radius: 8px rounds the corners.', 'border-radius: 8px يدوّر الزوايا.'],
                        [[8, 9, 10, 12], '.grid', 'minmax(240px, 1fr) makes each card at least 240px wide, so on a phone each card takes the whole row.', 'minmax(240px, 1fr) يجعل عرض كل بطاقة 240px على الأقل، فتأخذ كل بطاقة الصف كله على الهاتف.'],
                        [[11], '.grid', 'gap: 24px puts space between the cards.', 'gap: 24px يضع مسافة بين البطاقات.'],
                    ],
                ),
            ],
            'landing-page' => [
                'hero' => $this->lesson(
                    key: 'a-picture-beside-the-words',
                    title: ['A picture beside the words', 'صورة بجانب الكلمات'],
                    intro: [
                        'Put the title, the sentence and the button in <div class="hero-text">, then add <img src="starter-plants.jpg" alt="A plant in a pot"> after it. Copy it as it is (a starter photo in My pictures), or use the name of your own uploaded picture. alt describes the picture for people who cannot see it. Skip this lesson to keep colours only.',
                        'ضع العنوان والجملة والزر داخل <div class="hero-text">، ثم أضف بعده <img src="starter-plants.jpg" alt="A plant in a pot">. انسخه كما هو (صورة جاهزة في «صوري»)، أو استخدم اسم صورة رفعتها بنفسك. alt يصف الصورة لمن لا يستطيع رؤيتها. تخطَّ هذا الدرس إذا أردت الألوان فقط.',
                    ],
                    tags: ['img', 'css-display-flex', 'css-flex-wrap', 'css-max-width'],
                    language: 'css',
                    code: <<<'CODE'
.hero {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  justify-content: center;
  gap: 32px;
}

.hero-text {
  flex: 0 1 560px;
}

.hero img {
  width: 320px;
  max-width: 100%;
  border-radius: 12px;
  max-height: 320px;
  object-fit: cover;
}
CODE,
                    explain: [
                        ['<img src="starter-plants.jpg" alt="A plant in a pot">', 'src is the name of a picture in My pictures. '.$alt[0], 'src هو اسم صورة في «صوري». '.$alt[1]],
                        ['display: flex;', 'Puts the words and the picture side by side.', 'يضع الكلمات والصورة بجانب بعضهما.'],
                        ['flex-wrap: wrap;', 'On a phone the picture moves under the words.', 'على الهاتف تنتقل الصورة تحت الكلمات.'],
                        ['flex: 0 1 560px;', 'The words are up to 560px wide, and narrower on a small screen.', 'عرض الكلمات حتى 560px، وأضيق على الشاشة الصغيرة.'],
                        ['width: 320px;', 'The width of the picture.', 'عرض الصورة.'],
                        ['max-width: 100%;', 'Never wider than the screen.', 'لا تصبح أعرض من الشاشة أبداً.'],
                        ['max-height: 320px;', 'A tall photo stays at most 320px high; object-fit: cover crops it neatly.', 'الصورة الطويلة لا يزيد ارتفاعها عن 320px، وobject-fit: cover يقصها بشكل مرتب.'],
                    ],
                    logic: [
                        'A picture shows what the product is about before anyone reads.',
                        'الصورة توضح فكرة المنتج قبل أن يقرأ أحد.',
                    ],
                    try: [
                        'Put more space between the words and the picture: change the gap to 48px.',
                        'ضع مسافة أكبر بين الكلمات والصورة: غيّر gap إلى 48px.',
                    ],
                    compare: true,
                    previewHtml: "<style>\n".self::LANDING_HERO_CSS.self::LANDING_BUTTON_CSS."</style>\n".<<<'HTML'
<section class="hero">
  <div class="hero-text">
    <h1>Water your plants on time, every time</h1>
    <p>Bloom reminds you when each plant needs care.</p>
    <a href="#signup" class="button">Get started</a>
  </div>
  <img src="starter-plants.jpg" alt="A plant in a pot">
</section>
HTML,
                    steps: [
                        [[1, 7], '.hero', '.hero picks the whole section. Empty for now.', '.hero يختار القسم كله. فارغ الآن.'],
                        [[2], '.hero', 'display: flex puts the words and the picture side by side.', 'display: flex يضع الكلمات والصورة بجانب بعضهما.'],
                        [[3], '.hero', 'flex-wrap: wrap moves the picture under the words on a phone.', 'flex-wrap: wrap ينقل الصورة تحت الكلمات على الهاتف.'],
                        [[4, 5], '.hero', 'align-items and justify-content put them in the middle.', 'align-items وjustify-content يضعانهما في المنتصف.'],
                        [[6], '.hero', 'gap: 32px puts space between them.', 'gap: 32px يضع مسافة بينهما.'],
                        [[8, 9, 10, 11], '.hero-text', 'flex: 0 1 560px makes the words up to 560px wide, so the words and the picture stay together in the middle.', 'flex: 0 1 560px يجعل عرض الكلمات حتى 560px، فتبقى الكلمات والصورة معاً في الوسط.'],
                        [[12, 13, 19], '.hero img', '.hero img picks the picture.', '.hero img يختار الصورة.'],
                        [[14, 15], '.hero img', 'width: 320px sets its width, and max-width: 100% keeps it inside a small screen.', 'width: 320px يحدد عرضها، وmax-width: 100% يبقيها داخل الشاشة الصغيرة.'],
                        [[16], '.hero img', 'border-radius: 12px rounds the corners.', 'border-radius: 12px يدوّر الزوايا.'],
                        [[17, 18], '.hero img', 'max-height: 320px and object-fit: cover keep a tall photo from filling a phone screen.', 'max-height: 320px وobject-fit: cover يمنعان الصورة الطويلة من ملء شاشة الهاتف.'],
                    ],
                    optional: true,
                ),
                'features' => $this->lesson(
                    key: 'a-picture-on-each-card',
                    title: ['A picture on each card', 'صورة على كل بطاقة'],
                    intro: [
                        'Put a small picture first in each card, like <img src="starter-phone.jpg" alt="A laptop showing a reminder">, then give the three pictures the same size. Copy it as it is (a starter photo in My pictures), or use the name of your own uploaded picture. alt describes the picture for people who cannot see it. Skip this lesson to keep colours only.',
                        'ضع صورة صغيرة في بداية كل بطاقة، مثل <img src="starter-phone.jpg" alt="A laptop showing a reminder">، ثم أعطِ الصور الثلاث الحجم نفسه. انسخه كما هو (صورة جاهزة في «صوري»)، أو استخدم اسم صورة رفعتها بنفسك. alt يصف الصورة لمن لا يستطيع رؤيتها. تخطَّ هذا الدرس إذا أردت الألوان فقط.',
                    ],
                    tags: ['img', 'css-object-fit', 'css-border-radius'],
                    language: 'css',
                    code: <<<'CODE'
.feature img {
  display: block;
  width: 100%;
  height: 120px;
  object-fit: cover;
  border-radius: 8px;
}
CODE,
                    explain: [
                        ['<img src="starter-phone.jpg" alt="A laptop showing a reminder">', 'A picture from My pictures, first in the card. '.$alt[0], 'صورة من «صوري» في بداية البطاقة. '.$alt[1]],
                        ['width: 100%;', 'As wide as the card.', 'بعرض البطاقة.'],
                        ['height: 120px;', 'A small picture: the same height on every card.', 'صورة صغيرة: الارتفاع نفسه في كل بطاقة.'],
                        ['object-fit: cover;', 'Fills the box without stretching the picture.', 'يملأ الصندوق دون أن يمطّ الصورة.'],
                        ['border-radius: 8px;', 'Round corners, like the card.', 'زوايا مدورة، مثل البطاقة.'],
                    ],
                    logic: [
                        'A small picture helps visitors see each reason at a glance.',
                        'الصورة الصغيرة تساعد الزائر على فهم كل سبب بنظرة.',
                    ],
                    try: [
                        'Make the pictures taller: change the height to 160px.',
                        'اجعل الصور أطول: غيّر الارتفاع إلى 160px.',
                    ],
                    compare: true,
                    previewHtml: "<style>\n".self::FEATURES_GRID_CSS.self::FEATURES_CARD_CSS."@media (max-width: 600px) { .features { grid-template-columns: 1fr; } }\n</style>\n".<<<'HTML'
<section id="features" class="features">
  <h2>Features</h2>
  <div class="feature">
    <img src="starter-phone.jpg" alt="A laptop showing a reminder">
    <h3>Reminders</h3>
    <p>Get a message when a plant is thirsty.</p>
  </div>
  <div class="feature">
    <img src="starter-desk.jpg" alt="A notebook of plant tips">
    <h3>Plant library</h3>
    <p>Care tips for 500 plants.</p>
  </div>
  <div class="feature">
    <img src="starter-team.jpg" alt="A plant at home">
    <h3>Shared homes</h3>
    <p>Split the watering with your family.</p>
  </div>
</section>
HTML,
                    steps: [
                        [[1, 7], '.feature img', '.feature img picks the picture in every card. Empty for now.', '.feature img يختار الصورة في كل بطاقة. فارغ الآن.'],
                        [[2, 3], '.feature img', 'display: block and width: 100% make it as wide as the card.', 'display: block وwidth: 100% يجعلانها بعرض البطاقة.'],
                        [[4], '.feature img', 'height: 120px keeps it small, and the same on every card.', 'height: 120px يبقيها صغيرة، وبالحجم نفسه في كل بطاقة.'],
                        [[5], '.feature img', 'object-fit: cover fills the box without stretching the picture.', 'object-fit: cover يملأ الصندوق دون أن يمطّ الصورة.'],
                        [[6], '.feature img', 'border-radius: 8px rounds the corners, like the card.', 'border-radius: 8px يدوّر الزوايا، مثل البطاقة.'],
                    ],
                    optional: true,
                ),
                'cta' => $this->lesson(
                    key: 'a-picture-beside-the-form',
                    title: ['A picture beside the form', 'صورة بجانب النموذج'],
                    intro: [
                        'Put a picture and the form in one box: <div class="signup-row">, with <img src="starter-plants.jpg" alt="A plant in a pot"> and your <form> inside. Copy it as it is (a starter photo in My pictures), or use the name of your own uploaded picture. alt describes the picture for people who cannot see it. Skip this lesson to keep colours only.',
                        'ضع صورة والنموذج في صندوق واحد: <div class="signup-row">، وفيه <img src="starter-plants.jpg" alt="A plant in a pot"> و<form> الخاص بك. انسخه كما هو (صورة جاهزة في «صوري»)، أو استخدم اسم صورة رفعتها بنفسك. alt يصف الصورة لمن لا يستطيع رؤيتها. تخطَّ هذا الدرس إذا أردت الألوان فقط.',
                    ],
                    tags: ['img', 'css-display-flex', 'css-flex-wrap', 'css-object-fit'],
                    language: 'css',
                    code: <<<'CODE'
.signup-row {
  display: flex;
  flex-wrap: wrap;
  justify-content: center;
  align-items: center;
  gap: 24px;
}

.signup-row img {
  width: 220px;
  max-width: 100%;
  height: 150px;
  object-fit: cover;
  border-radius: 12px;
}
CODE,
                    explain: [
                        ['<img src="starter-plants.jpg" alt="A plant in a pot">', 'A picture from My pictures. '.$alt[0], 'صورة من «صوري». '.$alt[1]],
                        ['display: flex;', 'Puts the picture and the form side by side.', 'يضع الصورة والنموذج بجانب بعضهما.'],
                        ['flex-wrap: wrap;', 'On a phone the form moves under the picture.', 'على الهاتف ينتقل النموذج تحت الصورة.'],
                        ['width: 220px; height: 150px;', 'The size of the picture.', 'حجم الصورة.'],
                        ['object-fit: cover;', 'Fills that size without stretching the picture.', 'يملأ هذا الحجم دون أن يمطّ الصورة.'],
                        ['border-radius: 12px;', 'Round corners.', 'زوايا مدورة.'],
                    ],
                    logic: [
                        'A friendly picture next to the form makes signing up feel easy.',
                        'الصورة اللطيفة بجانب النموذج تجعل التسجيل يبدو سهلاً.',
                    ],
                    try: [
                        'Make the picture wider: change the width to 260px.',
                        'اجعل الصورة أعرض: غيّر العرض إلى 260px.',
                    ],
                    compare: true,
                    previewHtml: "<style>\n".self::CTA_BOX_CSS."</style>\n".<<<'HTML'
<section id="signup" class="cta">
  <h2>Start caring for your plants today</h2>
  <div class="signup-row">
    <img src="starter-plants.jpg" alt="A plant in a pot">
    <form>
      <label for="email">Email</label>
      <input id="email" type="email" required>
      <button type="submit">Create my account</button>
    </form>
  </div>
</section>
HTML,
                    steps: [
                        [[1, 7], '.signup-row', '.signup-row picks the box around the picture and the form. Empty for now.', '.signup-row يختار الصندوق حول الصورة والنموذج. فارغ الآن.'],
                        [[2], '.signup-row', 'display: flex puts them side by side.', 'display: flex يضعهما بجانب بعضهما.'],
                        [[3], '.signup-row', 'flex-wrap: wrap moves the form under the picture on a phone.', 'flex-wrap: wrap ينقل النموذج تحت الصورة على الهاتف.'],
                        [[4, 5], '.signup-row', 'justify-content and align-items put them in the middle.', 'justify-content وalign-items يضعانهما في المنتصف.'],
                        [[6], '.signup-row', 'gap: 24px puts space between them.', 'gap: 24px يضع مسافة بينهما.'],
                        [[8, 9, 15], '.signup-row img', '.signup-row img picks the picture.', '.signup-row img يختار الصورة.'],
                        [[10, 11], '.signup-row img', 'width: 220px sets its width, and max-width: 100% keeps it inside a small screen.', 'width: 220px يحدد عرضها، وmax-width: 100% يبقيها داخل الشاشة الصغيرة.'],
                        [[12], '.signup-row img', 'height: 150px gives it a fixed height.', 'height: 150px يعطيها ارتفاعاً ثابتاً.'],
                        [[13], '.signup-row img', 'object-fit: cover fills that size without stretching the picture.', 'object-fit: cover يملأ هذا الحجم دون أن يمطّ الصورة.'],
                        [[14], '.signup-row img', 'border-radius: 12px rounds the corners.', 'border-radius: 12px يدوّر الزوايا.'],
                    ],
                    optional: true,
                ),
            ],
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
     * $key names the lesson for the admin's text edits (guide_text_overrides): keep it when the title
     * changes, or the edits of this lesson are no longer shown. Unique within the guide, no dots.
     *
     * @param  array{0: string, 1: string}  $title
     * @param  array{0: string, 1: string}  $intro
     * @param  list<string>  $tags  keys from App\Support\GuideTags
     * @param  list<array{0: string, 1: string, 2: string}>  $explain  [code, en, ar]
     * @param  array{0: string, 1: string}  $logic
     * @param  array{0: string, 1: string}  $try
     * @param  list<array{0: list<int>, 1: ?string, 2: string, 3: string}>  $steps  [lines, selector to outline, en, ar]
     * @return array<string, mixed>
     */
    private function lesson(
        string $key,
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
        array $steps = [],
        ?string $pointer = null,
        bool $optional = false,
    ): array {
        $lesson = [
            'key' => $key,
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

        // Optional (a picture lesson): never counted in the guide's progress, its "Your turn" is never recorded
        if ($optional) {
            $lesson['optional'] = true;
        }

        // A drawn mouse pointer moves over these elements in the result and shows their :hover style
        if ($pointer !== null) {
            $lesson['pointer'] = $pointer;
        }

        // Step by step: [line numbers of the code it adds, CSS selector to outline in the result (or null), en, ar]
        if ($steps !== []) {
            $lesson['steps'] = array_map(fn (array $step): array => [
                'lines' => $step[0],
                'mark' => $step[1],
                'text_en' => $step[2],
                'text_ar' => $step[3],
            ], $steps);
        }

        return $lesson;
    }
}
