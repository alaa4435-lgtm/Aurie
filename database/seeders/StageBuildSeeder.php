<?php

namespace Database\Seeders;

use App\Models\Stage;
use App\Models\StageBuild;
use App\Models\Template;
use Illuminate\Database\Seeder;

/**
 * Workspace data for BUILD steps: Stage 0 and the portfolio Navbar. The other template
 * build steps stay without one, so they cannot be completed yet (fail closed).
 *
 * Template stages are FRAGMENTS of the learner's own site: the starter is hints only,
 * and the checks accept the learner's own words, colours and ways of writing CSS.
 * CSS checks are semantic (css_selector_matches): a rule counts when its selector matches the
 * target element in the learner's HTML, so `.menu` on <nav class="menu"> counts for the nav.
 *
 * Planned later (not seeded): Hero, About, Projects, Contact and the landing
 * Header, Hero, Features, CTA use tabs ["html","css"]; both Footers use all three.
 */
class StageBuildSeeder extends Seeder
{
    public function run(): void
    {
        $stage = Stage::where('slug', 'intro-web-dev-build')->whereNull('template_id')->first();

        if ($stage === null) {
            return;
        }

        StageBuild::updateOrCreate(['stage_id' => $stage->id], $this->stageZero());

        $portfolio = Template::where('slug', 'portfolio')->value('id');
        $navbar = Stage::where('slug', 'navbar-build')->where('template_id', $portfolio)->first();

        if ($navbar !== null) {
            StageBuild::updateOrCreate(['stage_id' => $navbar->id], $this->portfolioNavbar());
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function stageZero(): array
    {
        return [
            'instructions_en' => [
                'In index.html (the page content), write a page with a <title>, one <h1> and one <p>.',
                'In style.css (the look), give the h1 a color.',
                'In script.js (what the page does), use code to change the text of the h1. When the page loads, your JavaScript replaces the heading text you wrote, so the preview shows the new text.',
                'Watch the preview. When all three files have a tick, the big button turns into Complete.',
            ],
            'instructions_ar' => [
                'في الملف index.html اكتب صفحة فيها <title> وعنوان <h1> واحد وفقرة <p>.',
                'في الملف style.css أعطِ الـ h1 لوناً.',
                'في الملف script.js غيّر نص الـ h1 بالكود.',
                'شاهد المعاينة. لما تظهر علامة صح على الملفات الثلاثة، يصبح الزر الكبير «إكمال».',
            ],
            'starter_html' => <<<'HTML'
                <!DOCTYPE html>
                <html>
                  <head>
                    <title></title>
                  </head>
                  <body>
                    <!-- Write your heading and paragraph here -->
                  </body>
                </html>
                HTML,
            'starter_css' => '/* Give your h1 a color here */',
            'starter_js' => <<<'JS'
                // 1. Find your h1

                // 2. Change its text
                JS,
            'tabs' => ['html', 'css', 'js'],
            'mode' => StageBuild::MODE_DOCUMENT,
            'include_in_site' => false,
            'checks' => [
                'html' => [
                    [
                        'type' => 'title_not_empty',
                        'message_en' => 'Write a name for your page inside <title>.',
                        'message_ar' => 'اكتب اسماً لصفحتك داخل <title>.',
                    ],
                    [
                        'type' => 'element_count', 'selector' => 'h1', 'min' => 1, 'max' => 1,
                        'message_en' => 'Your page needs exactly one <h1>.',
                        'message_ar' => 'صفحتك تحتاج عنواناً <h1> واحداً بالضبط.',
                    ],
                    [
                        'type' => 'element_text_not_empty', 'selector' => 'h1',
                        'message_en' => 'Write some text inside your <h1>.',
                        'message_ar' => 'اكتب نصاً داخل <h1>.',
                    ],
                    [
                        'type' => 'element_count', 'selector' => 'p', 'min' => 1,
                        'message_en' => 'Add at least one <p> paragraph.',
                        'message_ar' => 'أضف فقرة <p> واحدة على الأقل.',
                    ],
                ],
                'css' => [
                    [
                        'type' => 'css_selector_matches', 'target' => 'h1', 'property' => 'color',
                        'message_en' => 'Add a rule for h1 that sets a color, like `h1 { color: red; }`',
                        'message_ar' => 'أضف قاعدة للـ h1 تحدد لوناً، مثل `h1 { color: red; }`',
                    ],
                ],
                'js' => [
                    [
                        'type' => 'js_selector_matches', 'target' => 'h1',
                        'message_en' => "Find your h1 and save it under a name (this is called a variable), for example `const heading = document.querySelector('h1');`",
                        'message_ar' => "اعثر على الـ h1 واحفظه باسم (يسمى هذا متغيراً)، مثلاً `const heading = document.querySelector('h1');`",
                    ],
                    [
                        'type' => 'js_pattern', 'pattern' => '\.\s*(textContent|innerText|innerHTML)\s*=(?!=)',
                        'message_en' => "Change its text, for example `heading.textContent = 'Hi!';`",
                        'message_ar' => "غيّر نصه، مثلاً `heading.textContent = 'Hi!';`",
                    ],
                ],
            ],
        ];
    }

    /**
     * Portfolio Navbar: the learner writes their own <nav> (their name, their link texts, their colours).
     *
     * @return array<string, mixed>
     */
    private function portfolioNavbar(): array
    {
        return [
            'instructions_en' => [
                'In index.html (the page content), build a <nav> with your name (class="logo") and a list of links to #about, #projects and #contact.',
                'In style.css (the look), put the logo and the links on one row, remove the bullets, give the bar a background and space inside, and give the links a readable color and a hover color.',
            ],
            'instructions_ar' => [
                'في الملف index.html ابنِ <nav> فيه اسمك (class="logo") وقائمة روابط إلى #about و#projects و#contact.',
                'في الملف style.css ضع الشعار والروابط في صف واحد، وأزل النقاط، وأعطِ الشريط خلفية ومسافة داخلية، ولوناً للروابط عند مرور الفأرة.',
            ],
            'starter_html' => <<<'HTML'
                <!-- Your navigation bar: write it your way -->
                <!-- 1. A <nav> that holds everything -->
                <!-- 2. Your name, with class="logo" -->
                <!-- 3. A list (<ul>) of links to #about, #projects and #contact -->
                HTML,
            'starter_css' => <<<'CSS'
                /* 1. The logo and the links on one row */

                /* 2. The links without bullets */

                /* 3. A background color and some space inside the bar */

                /* 4. A link color that is easy to read on that background */

                /* 5. A color for the links when the mouse is on them */
                CSS,
            'starter_js' => null,
            'tabs' => ['html', 'css'],
            'mode' => StageBuild::MODE_FRAGMENT,
            'include_in_site' => true,
            'checks' => [
                'html' => [
                    [
                        'type' => 'element_count', 'selector' => 'nav', 'min' => 1, 'max' => 1,
                        'message_en' => 'Put your whole menu inside one `<nav>`.',
                        'message_ar' => 'ضع القائمة كلها داخل `<nav>` واحد.',
                    ],
                    [
                        'type' => 'element_text_not_empty', 'selector' => 'nav .logo',
                        'message_en' => 'Inside the `<nav>`, write your name in an element with `class="logo"`.',
                        'message_ar' => 'داخل `<nav>` اكتب اسمك في عنصر له `class="logo"`.',
                    ],
                    [
                        'type' => 'element_count', 'selector' => 'nav ul li a', 'min' => 3,
                        'message_en' => 'Put at least three links in a list: a `<ul>` with one `<li><a>…</a></li>` for each link.',
                        'message_ar' => 'ضع ثلاثة روابط على الأقل في قائمة: `<ul>` فيها `<li><a>…</a></li>` لكل رابط.',
                    ],
                    [
                        'type' => 'element_text_not_empty', 'selector' => 'nav ul a',
                        'message_en' => 'Write a word inside every link, so people have something to click.',
                        'message_ar' => 'اكتب كلمة داخل كل رابط، ليجد الزائر ما يضغط عليه.',
                    ],
                    [
                        'type' => 'links_to', 'within' => 'nav', 'hrefs' => ['#about', '#projects', '#contact'],
                        'message_en' => 'Add links to your sections: `href="#about"`, `href="#projects"` and `href="#contact"`.',
                        'message_ar' => 'أضف روابط إلى أقسامك: `href="#about"` و`href="#projects"` و`href="#contact"`.',
                        'missing_en' => 'Still missing: :missing.',
                        'missing_ar' => 'ما زال ناقصاً: :missing.',
                    ],
                ],
                // At most five to-do items per file: related checks are merged with all_of
                'css' => [
                    [
                        'type' => 'all_of',
                        'checks' => [
                            ['type' => 'css_selector_matches', 'target' => 'nav', 'property' => 'display', 'value' => 'flex'],
                            ['type' => 'css_selector_matches', 'target' => 'nav ul', 'property' => 'display', 'value' => 'flex'],
                        ],
                        'message_en' => 'Put the logo and the links on one row: `nav { display: flex; }` and `ul { display: flex; }`. Your own class, like `.menu`, works too.',
                        'message_ar' => 'ضع الشعار والروابط في صف واحد: `nav { display: flex; }` و`ul { display: flex; }`. يمكنك أيضاً استخدام اسم الصنف الذي اخترته، مثل `.menu`.',
                    ],
                    [
                        'type' => 'css_selector_matches', 'target' => ['nav ul', 'nav li'], 'property' => ['list-style', 'list-style-type'], 'value' => 'none',
                        'message_en' => 'Remove the bullets: `ul { list-style: none; }`',
                        'message_ar' => 'أزل النقاط: `ul { list-style: none; }`',
                    ],
                    [
                        'type' => 'all_of',
                        'checks' => [
                            ['type' => 'css_selector_matches', 'target' => 'nav', 'property' => ['background', 'background-color']],
                            ['type' => 'css_selector_matches', 'target' => 'nav', 'property' => ['padding', 'padding-block', 'padding-inline', 'padding-top', 'padding-bottom', 'padding-left', 'padding-right']],
                        ],
                        'message_en' => 'Give the bar a background color and some space inside, for example `nav { background: black; padding: 16px 32px; }`',
                        'message_ar' => 'أعطِ الشريط لون خلفية ومسافة داخلية، مثلاً `nav { background: black; padding: 16px 32px; }`',
                    ],
                    [
                        'type' => 'css_selector_matches', 'target' => 'nav a', 'property' => 'color',
                        'message_en' => 'Give the links a color that is easy to read on your background, for example `nav a { color: white; }`',
                        'message_ar' => 'أعطِ الروابط لوناً سهل القراءة فوق الخلفية، مثلاً `nav a { color: white; }`',
                    ],
                    [
                        'type' => 'css_selector_matches', 'target' => 'nav a', 'state' => 'hover', 'property' => ['color', 'background', 'background-color'],
                        'message_en' => 'Change the links when the mouse is on them, for example `a:hover { color: peachpuff; }`',
                        'message_ar' => 'غيّر الروابط عند مرور الفأرة عليها، مثلاً `a:hover { color: peachpuff; }`',
                    ],
                ],
            ],
        ];
    }
}
