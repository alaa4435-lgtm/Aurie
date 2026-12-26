<?php

namespace Database\Seeders;

use App\Models\Stage;
use App\Models\StageBuild;
use App\Models\Template;
use Illuminate\Database\Seeder;

/**
 * Workspace data for every BUILD step: Stage 0 and each part of both templates (see PARTS).
 *
 * Template stages are FRAGMENTS of the learner's own site: the starter is hints only,
 * and the checks accept the learner's own words, colours and ways of writing CSS.
 * CSS checks are semantic (css_selector_matches): a rule counts when its selector matches the
 * target element in the learner's HTML, so `.menu` on <nav class="menu"> counts for the nav.
 * The checks follow the lessons of the part's guide; both footers also have script.js (the year).
 */
class StageBuildSeeder extends Seeder
{
    use RefusesLiveReseed;

    /**
     * The workspace of every template part: template slug => part slug => method.
     *
     * @var array<string, array<string, string>>
     */
    private const PARTS = [
        'portfolio' => [
            'navbar' => 'portfolioNavbar',
            'hero' => 'portfolioHero',
            'about' => 'portfolioAbout',
            'projects' => 'portfolioProjects',
            'contact' => 'portfolioContact',
            'footer' => 'portfolioFooter',
        ],
        'landing-page' => [
            'header' => 'landingHeader',
            'hero' => 'landingHero',
            'features' => 'landingFeatures',
            'cta' => 'landingCta',
            'footer' => 'landingFooter',
        ],
    ];

    /**
     * Optional "make it yours" steps (stage_builds.extras): a picture from My pictures. Shown under the to-do list,
     * never checked and never counted. Navbar, Header and Footers take no pictures (SiteAssembler::PARTS_WITHOUT_PICTURES).
     */
    private const EXTRAS = [
        // Stage 0: the language of the website (PART G). The site follows the <html> tag of this page
        'shared' => [
            'intro-web-dev' => [
                'html' => [[
                    'en' => 'The language of your website: `<html lang="ar" dir="rtl">` for an Arabic website that reads from right to left, or `<html lang="en">` for English. Your whole website follows the `<html>` tag of this page. One language per website.',
                    'ar' => 'لغة موقعك: `<html lang="ar" dir="rtl">` لموقع عربي يُقرأ من اليمين إلى اليسار، أو `<html lang="en">` للإنجليزية. يتبع موقعك كله وسم `<html>` في هذه الصفحة. لكل موقع لغة واحدة.',
                ]],
            ],
        ],
        'portfolio' => [
            'hero' => [
                'css' => [[
                    'en' => 'Your own picture behind the hero, with a dark layer on top so the words stay easy to read: `.hero { background-image: linear-gradient(rgba(0, 0, 0, 0.5), rgba(0, 0, 0, 0.5)), url("starter-sunset.jpg"); background-size: cover; background-position: center; color: white; }` `.hero p { color: white; }` Copy it as it is (a starter photo in My pictures), or use the name of your own uploaded picture.',
                    'ar' => 'صورتك خلف القسم الرئيسي، مع طبقة داكنة فوقها حتى تبقى الكلمات سهلة القراءة: `.hero { background-image: linear-gradient(rgba(0, 0, 0, 0.5), rgba(0, 0, 0, 0.5)), url("starter-sunset.jpg"); background-size: cover; background-position: center; color: white; }` `.hero p { color: white; }` انسخه كما هو (صورة جاهزة في «صوري»)، أو استخدم اسم صورة رفعتها بنفسك.',
                ]],
            ],
            'about' => [
                'html' => [[
                    'en' => 'Your photo beside the sentence: put the sentence and a picture in one box, `<div class="intro"><img src="starter-portrait.jpg" alt="Me, smiling"><p>…</p></div>` Copy it as it is (a starter photo in My pictures), or use the name of your own uploaded picture. alt describes the picture for people who cannot see it.',
                    'ar' => 'صورتك بجانب الجملة: ضع الجملة وصورة في صندوق واحد، `<div class="intro"><img src="starter-portrait.jpg" alt="Me, smiling"><p>…</p></div>` انسخه كما هو (صورة جاهزة في «صوري»)، أو استخدم اسم صورة رفعتها بنفسك. alt يصف الصورة لمن لا يستطيع رؤيتها.',
                ]],
                'css' => [[
                    'en' => 'A round photo beside the words: `.intro { display: flex; align-items: center; gap: 16px; }` and `.intro img { width: 120px; height: 120px; object-fit: cover; border-radius: 50%; flex-shrink: 0; }`',
                    'ar' => 'صورة مدورة بجانب الكلمات: `.intro { display: flex; align-items: center; gap: 16px; }` و`.intro img { width: 120px; height: 120px; object-fit: cover; border-radius: 50%; flex-shrink: 0; }`',
                ]],
            ],
            'projects' => [
                'html' => [[
                    'en' => 'A photo for each project: put `<img src="starter-desk.jpg" alt="My recipe site on a laptop">` first in each card. Copy it as it is (a starter photo in My pictures), or use the name of your own uploaded picture. alt describes the picture for people who cannot see it.',
                    'ar' => 'صورة لكل مشروع: ضع `<img src="starter-desk.jpg" alt="My recipe site on a laptop">` في بداية كل بطاقة. انسخه كما هو (صورة جاهزة في «صوري»)، أو استخدم اسم صورة رفعتها بنفسك. alt يصف الصورة لمن لا يستطيع رؤيتها.',
                ]],
                'css' => [[
                    'en' => 'Three photos that match: `.card img { display: block; width: 100%; height: 180px; object-fit: cover; border-radius: 8px; }` `.grid { grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 24px; }` object-fit: cover fills the box without stretching the photo, and on a phone each card takes the whole row.',
                    'ar' => 'ثلاث صور متناسقة: `.card img { display: block; width: 100%; height: 180px; object-fit: cover; border-radius: 8px; }` `.grid { grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 24px; }` القيمة object-fit: cover تملأ الصندوق دون مطّ الصورة، وعلى الهاتف تأخذ كل بطاقة الصف كله.',
                ]],
            ],
        ],
        'landing-page' => [
            'hero' => [
                'html' => [[
                    'en' => 'A picture beside the words: put the title, the sentence and the button in `<div class="hero-text">…</div>`, then add `<img src="starter-plants.jpg" alt="A plant in a pot">` after it. Copy it as it is (a starter photo in My pictures), or use the name of your own uploaded picture. alt describes the picture for people who cannot see it.',
                    'ar' => 'صورة بجانب الكلمات: ضع العنوان والجملة والزر داخل `<div class="hero-text">…</div>`، ثم أضف بعده `<img src="starter-plants.jpg" alt="A plant in a pot">`. انسخه كما هو (صورة جاهزة في «صوري»)، أو استخدم اسم صورة رفعتها بنفسك. alt يصف الصورة لمن لا يستطيع رؤيتها.',
                ]],
                'css' => [[
                    'en' => 'Side by side, and under the words on a phone: `.hero { display: flex; flex-wrap: wrap; align-items: center; justify-content: center; gap: 32px; }` `.hero-text { flex: 0 1 560px; }` `.hero img { width: 320px; max-width: 100%; border-radius: 12px; max-height: 320px; object-fit: cover; }`',
                    'ar' => 'بجانب بعضهما، وتحت الكلمات على الهاتف: `.hero { display: flex; flex-wrap: wrap; align-items: center; justify-content: center; gap: 32px; }` `.hero-text { flex: 0 1 560px; }` `.hero img { width: 320px; max-width: 100%; border-radius: 12px; max-height: 320px; object-fit: cover; }`',
                ]],
            ],
            'features' => [
                'html' => [[
                    'en' => 'A small picture on each card: put `<img src="starter-phone.jpg" alt="A phone showing a reminder">` first in each `.feature`. Copy it as it is (a starter photo in My pictures), or use the name of your own uploaded picture. alt describes the picture for people who cannot see it.',
                    'ar' => 'صورة صغيرة على كل بطاقة: ضع `<img src="starter-phone.jpg" alt="A phone showing a reminder">` في بداية كل `.feature`. انسخه كما هو (صورة جاهزة في «صوري»)، أو استخدم اسم صورة رفعتها بنفسك. alt يصف الصورة لمن لا يستطيع رؤيتها.',
                ]],
                'css' => [[
                    'en' => 'The same size on every card: `.feature img { display: block; width: 100%; height: 120px; object-fit: cover; border-radius: 8px; }`',
                    'ar' => 'الحجم نفسه في كل بطاقة: `.feature img { display: block; width: 100%; height: 120px; object-fit: cover; border-radius: 8px; }`',
                ]],
            ],
            'cta' => [
                'html' => [[
                    'en' => 'A picture beside the form: put a picture and the form in one box, `<div class="signup-row"><img src="starter-plants.jpg" alt="A plant in a pot"><form>…</form></div>` Copy it as it is (a starter photo in My pictures), or use the name of your own uploaded picture. alt describes the picture for people who cannot see it.',
                    'ar' => 'صورة بجانب النموذج: ضع صورة والنموذج في صندوق واحد، `<div class="signup-row"><img src="starter-plants.jpg" alt="A plant in a pot"><form>…</form></div>` انسخه كما هو (صورة جاهزة في «صوري»)، أو استخدم اسم صورة رفعتها بنفسك. alt يصف الصورة لمن لا يستطيع رؤيتها.',
                ]],
                'css' => [[
                    'en' => 'Side by side, and stacked on a phone: `.signup-row { display: flex; flex-wrap: wrap; justify-content: center; align-items: center; gap: 24px; }` `.signup-row img { width: 220px; max-width: 100%; height: 150px; object-fit: cover; border-radius: 12px; }`',
                    'ar' => 'بجانب بعضهما، وفوق بعضهما على الهاتف: `.signup-row { display: flex; flex-wrap: wrap; justify-content: center; align-items: center; gap: 24px; }` `.signup-row img { width: 220px; max-width: 100%; height: 150px; object-fit: cover; border-radius: 12px; }`',
                ]],
            ],
        ],
    ];

    public function run(): void
    {
        $this->refuseLiveReseed(StageBuild::query()->whereHas('stage', fn ($query) => $query->whereNull('template_id')->where('slug', 'intro-web-dev-build'))->exists());

        $stage = Stage::where('slug', 'intro-web-dev-build')->whereNull('template_id')->first();

        if ($stage === null) {
            return;
        }

        StageBuild::updateOrCreate(['stage_id' => $stage->id], $this->attributes(null, 'intro-web-dev'));

        foreach (self::PARTS as $templateSlug => $parts) {
            $templateId = Template::where('slug', $templateSlug)->value('id');

            foreach (array_keys($parts) as $part) {
                $build = Stage::where('slug', "{$part}-build")->where('template_id', $templateId)->first();

                if ($build !== null) {
                    StageBuild::updateOrCreate(['stage_id' => $build->id], $this->attributes($templateSlug, $part));
                }
            }
        }
    }

    /**
     * The original workspace of a build step ("Restore original" in the admin); null when this seeder does not write it.
     *
     * @return array<string, mixed>|null
     */
    public static function original(Stage $stage): ?array
    {
        return $stage->isBuild() ? (new self)->attributes($stage->template?->slug, $stage->partSlug()) : null;
    }

    /**
     * @param  string|null  $templateSlug  null: Stage 0, shared by every template
     * @return array<string, mixed>|null
     */
    private function attributes(?string $templateSlug, string $part): ?array
    {
        if ($templateSlug === null) {
            return $part === 'intro-web-dev' ? [...$this->stageZero(), 'extras' => self::EXTRAS['shared'][$part]] : null;
        }

        $method = self::PARTS[$templateSlug][$part] ?? null;

        return $method === null ? null : [...$this->{$method}(), 'extras' => self::EXTRAS[$templateSlug][$part] ?? null];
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
                        'message_ar' => "اعثر على العنوان h1 واحفظه باسم (يسمى هذا متغيراً)، مثلاً `const heading = document.querySelector('h1');`",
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
                /* Ready for you: no white edge around the page, and a clean font */
                body { margin: 0; font-family: system-ui, "Segoe UI", Arial, sans-serif; }

                /* Ready for you: your name in the Aurie logo font */
                .logo { font-family: "Pacifico", system-ui, "Segoe UI", Arial, sans-serif; text-decoration: none; }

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
                            ['type' => 'css_selector_matches', 'target' => 'nav', 'property' => ['background', 'background-color'], 'color_only' => true],
                            ['type' => 'css_selector_matches', 'target' => 'nav', 'property' => ['padding', 'padding-block', 'padding-inline', 'padding-top', 'padding-bottom', 'padding-left', 'padding-right', 'padding-inline-start', 'padding-inline-end']],
                        ],
                        'message_en' => 'Give the bar a background color and some space inside, for example `nav { background: black; padding: 16px 32px; }`',
                        'message_ar' => 'أعطِ الشريط لون خلفية ومسافة داخلية، مثلاً `nav { background: black; padding: 16px 32px; }`',
                    ],
                    [
                        'type' => 'all_of',
                        'checks' => [
                            ['type' => 'css_selector_matches', 'target' => 'nav a', 'property' => 'color'],
                            ['type' => 'readable_text', 'target' => ['nav .logo', 'nav a']],
                        ],
                        'message_en' => 'Give the logo and the links a color that is easy to read on your background, for example `nav a, .logo { color: white; }`',
                        'message_ar' => 'أعطِ الشعار والروابط لوناً سهل القراءة فوق الخلفية، مثلاً `nav a, .logo { color: white; }`',
                    ],
                    [
                        'type' => 'css_selector_matches', 'target' => 'nav a', 'state' => 'hover', 'property' => ['color', 'background', 'background-color'], 'color_only' => true,
                        'message_en' => 'Change the links when the mouse is on them, for example `nav a:hover { color: peachpuff; }`',
                        'message_ar' => 'غيّر الروابط عند مرور الفأرة عليها، مثلاً `nav a:hover { color: peachpuff; }`',
                    ],
                ],
            ],
        ];
    }

    /**
     * Portfolio Hero: the learner writes their own hero (their name, their sentence, their colours).
     * The checks follow the four hero lessons: the HTML, centre + size, a background, a button with :hover.
     *
     * @return array<string, mixed>
     */
    private function portfolioHero(): array
    {
        return [
            'instructions_en' => [
                'In index.html (the page content), build a <section class="hero"> with your name in an <h1>, one sentence in a <p> and a link with class="btn" to #projects.',
                'In style.css (the look), choose where the hero text sits (center or left), add space inside, make your name big, give the hero a background color or picture, and turn the link into a button with a hover color.',
            ],
            'instructions_ar' => [
                'في الملف index.html ابنِ <section class="hero"> فيه اسمك داخل <h1>، وجملة واحدة داخل <p>، ورابطاً له class="btn" إلى #projects.',
                'في الملف style.css اختر مكان نص القسم الرئيسي (hero) (في الوسط أو على اليمين)، وأضف مسافة داخلية، وكبّر اسمك، وأعطِ القسم لون خلفية أو صورة، وحوّل الرابط إلى زر يتغير لونه عند مرور الفأرة.',
            ],
            'starter_html' => <<<'HTML'
                <!-- Your hero: write it your way -->
                <!-- 1. A <section class="hero"> that holds everything -->
                <!-- 2. Your name in an <h1> -->
                <!-- 3. One sentence about you in a <p> -->
                <!-- 4. A link with class="btn" to #projects -->
                HTML,
            'starter_css' => <<<'CSS'
                /* 1. The hero text in the middle, with space inside */

                /* 2. Your name bigger than the sentence */

                /* 3. A background color or picture behind the hero (a picture: add a dark layer on top) */

                /* 4. The link as a button: a background and space inside */

                /* 5. A color for the button when the mouse is on it */
                CSS,
            'starter_js' => null,
            'tabs' => ['html', 'css'],
            'mode' => StageBuild::MODE_FRAGMENT,
            'include_in_site' => true,
            'checks' => [
                'html' => [
                    [
                        'type' => 'element_count', 'selector' => 'section.hero', 'min' => 1, 'max' => 1,
                        'message_en' => 'Put your whole hero inside one `<section class="hero">`.',
                        'message_ar' => 'ضع القسم الرئيسي كله داخل `<section class="hero">` واحد.',
                    ],
                    [
                        'type' => 'element_text_not_empty', 'selector' => '.hero h1',
                        'message_en' => 'Inside the hero, write your name in an `<h1>`.',
                        'message_ar' => 'داخل القسم الرئيسي اكتب اسمك في `<h1>`.',
                    ],
                    [
                        'type' => 'element_text_not_empty', 'selector' => '.hero p',
                        'message_en' => 'Under your name, write one sentence about you in a `<p>`.',
                        'message_ar' => 'تحت اسمك اكتب جملة واحدة عنك في `<p>`.',
                    ],
                    [
                        'type' => 'all_of',
                        'checks' => [
                            ['type' => 'element_text_not_empty', 'selector' => '.hero a.btn'],
                            ['type' => 'links_to', 'within' => '.hero', 'hrefs' => ['#projects']],
                        ],
                        'message_en' => 'Add a link with words in it that takes visitors to your work: `<a class="btn" href="#projects">See my work</a>`',
                        'message_ar' => 'أضف رابطاً فيه كلمات ينقل الزائر إلى أعمالك: `<a class="btn" href="#projects">See my work</a>`',
                    ],
                ],
                // At most five to-do items per file: related checks are merged with all_of
                'css' => [
                    [
                        'type' => 'all_of',
                        'checks' => [
                            self::HERO_TEXT_PLACE,
                            ['type' => 'css_selector_matches', 'target' => '.hero', 'property' => ['padding', 'padding-block', 'padding-inline', 'padding-top', 'padding-bottom', 'padding-left', 'padding-right', 'padding-inline-start', 'padding-inline-end']],
                        ],
                        'message_en' => 'Choose where the hero text sits (`center` or `left`) and add space inside, for example `.hero { text-align: center; padding: 40px 20px; }`',
                        'message_ar' => 'اختر مكان نص القسم الرئيسي (`center` أو `right`)، وأضف مسافة داخلية، مثلًا: `.hero { text-align: center; padding: 40px 20px; }`',
                    ],
                    [
                        'type' => 'css_selector_matches', 'target' => '.hero h1', 'property' => 'font-size',
                        'message_en' => 'Make your name big, for example `.hero h1 { font-size: 48px; }`',
                        'message_ar' => 'كبّر اسمك، مثلاً `.hero h1 { font-size: 48px; }`',
                    ],
                    [
                        'type' => 'all_of',
                        'checks' => [
                            ['type' => 'css_selector_matches', 'target' => '.hero', 'property' => self::ANY_BACKGROUND],
                            ['type' => 'readable_text', 'target' => '.hero h1', 'min' => 3],
                            ['type' => 'readable_text', 'target' => '.hero p'],
                        ],
                        'message_en' => 'Give the hero a background color or picture, for example `.hero { background-color: lavender; }`. On a picture, put a dark layer on top and make the text white: `.hero { background-image: linear-gradient(rgba(0, 0, 0, 0.5), rgba(0, 0, 0, 0.5)), url("starter-dusk.jpg"); color: white; }`',
                        'message_ar' => 'أعطِ القسم الرئيسي لون خلفية أو صورة، مثلاً `.hero { background-color: lavender; }`. وعلى الصورة ضع طبقة داكنة فوقها واجعل النص أبيض: `.hero { background-image: linear-gradient(rgba(0, 0, 0, 0.5), rgba(0, 0, 0, 0.5)), url("starter-dusk.jpg"); color: white; }`',
                    ],
                    [
                        'type' => 'all_of',
                        'checks' => [
                            ['type' => 'css_selector_matches', 'target' => '.hero .btn', 'property' => self::ANY_BACKGROUND],
                            ['type' => 'readable_text', 'target' => '.hero .btn'],
                            ['type' => 'css_selector_matches', 'target' => '.hero .btn', 'property' => ['padding', 'padding-block', 'padding-inline', 'padding-top', 'padding-bottom', 'padding-left', 'padding-right', 'padding-inline-start', 'padding-inline-end']],
                        ],
                        'message_en' => 'Make the link look like a button with a background color or picture, readable text and space inside, for example `.btn { background: purple; color: white; padding: 12px 28px; }`',
                        'message_ar' => 'اجعل الرابط يبدو مثل زر له لون خلفية أو صورة، ونص سهل القراءة، ومسافة داخلية، مثلاً `.btn { background: purple; color: white; padding: 12px 28px; }`',
                    ],
                    [
                        'type' => 'css_selector_matches', 'target' => '.hero .btn', 'state' => 'hover', 'property' => ['color', ...self::ANY_BACKGROUND],
                        'message_en' => 'Change the button when the mouse is on it, for example `.btn:hover { background: indigo; }`',
                        'message_ar' => 'غيّر الزر عند مرور الفأرة عليه، مثلاً `.btn:hover { background: indigo; }`',
                    ],
                ],
            ],
        ];
    }

    /**
     * Portfolio About: the learner writes their own about section (their words, their skills, their colours).
     * The checks follow the three about lessons: the HTML, a row of skills that wraps, skills as tags.
     *
     * @return array<string, mixed>
     */
    private function portfolioAbout(): array
    {
        $padding = ['padding', 'padding-block', 'padding-inline', 'padding-top', 'padding-bottom', 'padding-left', 'padding-right', 'padding-inline-start', 'padding-inline-end'];

        return [
            'instructions_en' => [
                'In index.html (the page content), build a <section id="about"> with a title in an <h2>, a short paragraph about you and a <ul class="skills"> with at least three skills.',
                'In style.css (the look), put the skills in a row that wraps, remove the bullets, and turn each skill into a tag with a background color or picture, space inside and round corners.',
            ],
            'instructions_ar' => [
                'في الملف index.html ابنِ <section id="about"> فيه عنوان داخل <h2>، وفقرة قصيرة عنك، وقائمة <ul class="skills"> فيها ثلاث مهارات على الأقل.',
                'في الملف style.css ضع المهارات في صف يلتف، وأزل النقاط، وحوّل كل مهارة إلى وسم له لون خلفية أو صورة، ومسافة داخلية وزوايا مدورة.',
            ],
            'starter_html' => <<<'HTML'
                <!-- Your about section: write it your way -->
                <!-- 1. A <section id="about"> that holds everything -->
                <!-- 2. A title in an <h2> -->
                <!-- 3. A short paragraph about you in a <p> -->
                <!-- 4. A <ul class="skills"> with one <li> for each skill -->
                HTML,
            'starter_css' => <<<'CSS'
                /* 1. The skills in a row that wraps to a new line */

                /* 2. The skills without bullets */

                /* 3. A background color or picture for each skill */

                /* 4. Space inside each skill and round corners */
                CSS,
            'starter_js' => null,
            'tabs' => ['html', 'css'],
            'mode' => StageBuild::MODE_FRAGMENT,
            'include_in_site' => true,
            'checks' => [
                'html' => [
                    [
                        'type' => 'element_count', 'selector' => 'section#about', 'min' => 1, 'max' => 1,
                        'message_en' => 'Put the whole section inside one `<section id="about">`, so the About link in your navbar jumps here.',
                        'message_ar' => 'ضع القسم كله داخل `<section id="about">` واحد، حتى ينقلك رابط About في شريط التنقل إلى هنا.',
                    ],
                    [
                        'type' => 'element_text_not_empty', 'selector' => '#about h2',
                        'message_en' => 'Give the section a title in an `<h2>`, for example `<h2>About me</h2>`.',
                        'message_ar' => 'أعطِ القسم عنواناً في `<h2>`، مثلاً `<h2>About me</h2>`.',
                    ],
                    [
                        'type' => 'element_text_not_empty', 'selector' => '#about p',
                        'message_en' => 'Write a short paragraph about you in a `<p>`.',
                        'message_ar' => 'اكتب فقرة قصيرة عنك في `<p>`.',
                    ],
                    [
                        'type' => 'all_of',
                        'checks' => [
                            ['type' => 'element_count', 'selector' => '#about ul.skills li', 'min' => 3],
                            ['type' => 'element_text_not_empty', 'selector' => '#about ul.skills li'],
                        ],
                        'message_en' => 'List at least three skills: a `<ul class="skills">` with one `<li>` for each skill, and a word in each one.',
                        'message_ar' => 'اكتب ثلاث مهارات على الأقل: قائمة `<ul class="skills">` فيها `<li>` لكل مهارة، وكلمة داخل كل واحدة.',
                    ],
                ],
                // At most five to-do items per file: related checks are merged with all_of
                'css' => [
                    [
                        'type' => 'all_of',
                        'checks' => [
                            ['type' => 'css_selector_matches', 'target' => '#about .skills', 'property' => 'display', 'value' => 'flex'],
                            ['type' => 'css_selector_matches', 'target' => '#about .skills', 'property' => 'flex-wrap', 'value' => 'wrap'],
                        ],
                        'message_en' => 'Put the skills in a row that wraps to a new line: `.skills { display: flex; flex-wrap: wrap; }`',
                        'message_ar' => 'ضع المهارات في صف ينتقل إلى سطر جديد: `.skills { display: flex; flex-wrap: wrap; }`',
                    ],
                    [
                        'type' => 'css_selector_matches', 'target' => ['#about .skills', '#about .skills li'], 'property' => ['list-style', 'list-style-type'], 'value' => 'none',
                        'message_en' => 'Remove the bullets: `.skills { list-style: none; }`',
                        'message_ar' => 'أزل النقاط: `.skills { list-style: none; }`',
                    ],
                    [
                        'type' => 'all_of',
                        'checks' => [
                            ['type' => 'css_selector_matches', 'target' => '#about .skills li', 'property' => self::ANY_BACKGROUND],
                            ['type' => 'readable_text', 'target' => '#about .skills li'],
                        ],
                        'message_en' => 'Give each skill a background color or picture, for example `.skills li { background: peachpuff; }`.'.self::DARK_LAYER_EN,
                        'message_ar' => 'أعطِ كل مهارة لون خلفية أو صورة، مثلاً `.skills li { background: peachpuff; }`.'.self::DARK_LAYER_AR,
                    ],
                    [
                        'type' => 'all_of',
                        'checks' => [
                            ['type' => 'css_selector_matches', 'target' => '#about .skills li', 'property' => $padding],
                            ['type' => 'css_selector_matches', 'target' => '#about .skills li', 'property' => ['border-radius', 'border-top-left-radius', 'border-start-start-radius']],
                        ],
                        'message_en' => 'Turn each skill into a tag with space inside and round corners, for example `.skills li { padding: 4px 12px; border-radius: 999px; }`',
                        'message_ar' => 'حوّل كل مهارة إلى وسم له مسافة داخلية وزوايا مدورة، مثلاً `.skills li { padding: 4px 12px; border-radius: 999px; }`',
                    ],
                ],
            ],
        ];
    }

    /** The hero text has a place the learner chose: text-align (center, left, …), or words and picture side by side. */
    private const HERO_TEXT_PLACE = ['type' => 'any_of', 'checks' => [
        ['type' => 'css_selector_matches', 'target' => ['.hero', '.hero div', '.hero h1', '.hero p'], 'property' => 'text-align', 'allow_media' => true],
        ['type' => 'css_selector_matches', 'target' => '.hero', 'property' => 'display', 'value' => 'flex', 'allow_media' => true],
        ['type' => 'css_selector_matches', 'target' => '.hero', 'property' => 'display', 'value' => 'grid', 'allow_media' => true],
    ]];

    /** A footer link with a full web address (http:// or https://): any website counts. */
    private const FULL_LINK = 'footer a[href^="http://"], footer a[href^="https://"]';

    /** A background that may be a color or a picture (url or gradient), in any of the ways CSS writes it. */
    private const ANY_BACKGROUND = ['background', 'background-color', 'background-image'];

    /** Text on a picture: the hint for a dark layer (the contrast check never blocks on a picture). */
    private const DARK_LAYER_EN = ' With a picture, add a dark layer so the text stays easy to read.';

    private const DARK_LAYER_AR = ' مع الصورة أضف طبقة داكنة فوقها حتى يبقى النص سهل القراءة.';

    /**
     * Padding written any way: the shorthand, logical or one side.
     */
    private const PADDING = ['padding', 'padding-block', 'padding-inline', 'padding-top', 'padding-bottom', 'padding-left', 'padding-right', 'padding-inline-start', 'padding-inline-end'];

    /**
     * The same shape for every template part after Stage 0: a fragment with hints-only starter code.
     *
     * @param  array{0: list<string>, 1: list<string>}  $instructions  [en, ar]
     * @param  array<string, list<array<string, mixed>>>  $checks
     * @return array<string, mixed>
     */
    private function fragment(array $instructions, string $html, string $css, ?string $js, array $checks): array
    {
        return [
            'instructions_en' => $instructions[0],
            'instructions_ar' => $instructions[1],
            'starter_html' => $html,
            'starter_css' => $css,
            'starter_js' => $js,
            'tabs' => $js === null ? ['html', 'css'] : ['html', 'css', 'js'],
            'mode' => StageBuild::MODE_FRAGMENT,
            'include_in_site' => true,
            'checks' => $checks,
        ];
    }

    /**
     * script.js of both footers: find #year and write the current year into it.
     *
     * @return list<array<string, mixed>>
     */
    private function yearScriptChecks(): array
    {
        return [
            [
                'type' => 'js_selector_matches', 'target' => '#year',
                'message_en' => 'Find the year `<span>` with code: `const year = document.getElementById(\'year\');`',
                'message_ar' => 'ابحث عن `<span>` السنة بالكود: `const year = document.getElementById(\'year\');`',
            ],
            [
                'type' => 'all_of',
                'checks' => [
                    ['type' => 'js_pattern', 'pattern' => 'getFullYear\s*\('],
                    ['type' => 'js_pattern', 'pattern' => '\.\s*(textContent|innerText|innerHTML)\s*=(?!=)'],
                ],
                'message_en' => 'Write the current year into it: `year.textContent = new Date().getFullYear();`',
                'message_ar' => 'اكتب السنة الحالية داخله: `year.textContent = new Date().getFullYear();`',
            ],
        ];
    }

    /**
     * Portfolio Projects: three (or more) cards of the learner's own projects in a grid.
     *
     * @return array<string, mixed>
     */
    private function portfolioProjects(): array
    {
        return $this->fragment(
            [
                [
                    'In index.html (the page content), build a <section id="projects"> with an <h2> and a <div class="grid"> that holds at least three <article class="card">, each with an <h3>, a <p> and a link.',
                    'In style.css (the look), lay the cards out in a grid, give them a border, a shadow or a background, round corners and space inside, and change the card when the mouse is on it.',
                ],
                [
                    'في الملف index.html ابنِ <section id="projects"> فيه <h2> و<div class="grid"> يحمل ثلاث بطاقات <article class="card"> على الأقل، في كل منها <h3> و<p> ورابط.',
                    'في الملف style.css رتّب البطاقات في شبكة، وأعطها إطارًا أو ظلًا أو خلفية، وزوايا مدورة ومسافة داخلية، وغيّر البطاقة عند مرور الفأرة عليها.',
                ],
            ],
            <<<'HTML'
                <!-- Your projects: write them your way -->
                <!-- 1. A <section id="projects"> with a title in an <h2> -->
                <!-- 2. A <div class="grid"> that holds the cards -->
                <!-- 3. One <article class="card"> per project: an <h3>, a <p> and a link -->
                HTML,
            <<<'CSS'
                /* 1. The cards in a grid that fits any screen */

                /* 2. A border and round corners for each card */

                /* 3. Space inside each card */

                /* 4. A border color when the mouse is on a card */
                CSS,
            null,
            [
                'html' => [
                    [
                        'type' => 'element_count', 'selector' => 'section#projects', 'min' => 1, 'max' => 1,
                        'message_en' => 'Put the whole section inside one `<section id="projects">`, so the Projects link in your navbar jumps here.',
                        'message_ar' => 'ضع القسم كله داخل `<section id="projects">` واحد، حتى ينقلك رابط Projects في شريط التنقل إلى هنا.',
                    ],
                    [
                        'type' => 'element_text_not_empty', 'selector' => '#projects h2',
                        'message_en' => 'Give the section a title in an `<h2>`, for example `<h2>Projects</h2>`.',
                        'message_ar' => 'أعطِ القسم عنواناً في `<h2>`، مثلاً `<h2>Projects</h2>`.',
                    ],
                    [
                        'type' => 'element_count', 'selector' => '#projects .grid .card', 'min' => 3,
                        'message_en' => 'Put at least three cards in a `<div class="grid">`: one `<article class="card">` for each project.',
                        'message_ar' => 'ضع ثلاث بطاقات على الأقل داخل `<div class="grid">`: بطاقة `<article class="card">` لكل مشروع.',
                    ],
                    [
                        'type' => 'all_of',
                        'checks' => [
                            ['type' => 'element_count', 'selector' => '#projects .card h3', 'min' => 3],
                            ['type' => 'element_text_not_empty', 'selector' => '#projects .card h3'],
                            ['type' => 'element_count', 'selector' => '#projects .card p', 'min' => 3],
                            ['type' => 'element_text_not_empty', 'selector' => '#projects .card p'],
                            ['type' => 'element_count', 'selector' => '#projects .card a[href]', 'min' => 3],
                            ['type' => 'element_text_not_empty', 'selector' => '#projects .card a'],
                        ],
                        'message_en' => 'In every card, write the project name in an `<h3>`, one sentence in a `<p>`, and add a link with words in it: `<a href="https://…">View project</a>`.',
                        'message_ar' => 'في كل بطاقة اكتب اسم المشروع في `<h3>`، وجملة واحدة في `<p>`، وأضف رابطاً فيه كلمات: `<a href="https://…">View project</a>`.',
                    ],
                ],
                'css' => [
                    [
                        'type' => 'all_of',
                        'checks' => [
                            ['type' => 'css_selector_matches', 'target' => '#projects .grid', 'property' => 'display', 'value' => 'grid'],
                            ['type' => 'css_selector_matches', 'target' => '#projects .grid', 'property' => 'grid-template-columns'],
                        ],
                        'message_en' => 'Put the cards side by side in a grid. Copy this example: `.grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(160px, 1fr)); }`',
                        'message_ar' => 'ضع البطاقات جنباً إلى جنب في شبكة. انسخ هذا المثال: `.grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(160px, 1fr)); }`',
                    ],
                    [
                        'type' => 'all_of',
                        'checks' => [
                            ['type' => 'css_selector_matches', 'target' => '#projects .card', 'property' => ['border', 'border-style', 'border-top', 'border-bottom', 'border-left', 'border-right', 'border-block', 'border-inline', 'border-inline-start', 'border-inline-end', 'outline', 'box-shadow', ...self::ANY_BACKGROUND]],
                            ['type' => 'css_selector_matches', 'target' => '#projects .card', 'property' => 'border-radius'],
                        ],
                        'message_en' => 'Make each card stand out with a border, a shadow or a background, and give it round corners, for example `.card { border: 1px solid lightgray; border-radius: 12px; }`',
                        'message_ar' => 'اجعل كل بطاقة بارزة بإطار أو ظل أو خلفية، مع زوايا مدورة، مثلًا: `.card { border: 1px solid lightgray; border-radius: 12px; }`',
                    ],
                    [
                        'type' => 'css_selector_matches', 'target' => ['#projects .card', '#projects .card div'], 'property' => self::PADDING,
                        'message_en' => 'Add space inside each card, for example `.card { padding: 16px; }`. If a photo reaches the edges of the card, give the padding to a `<div>` around the words.',
                        'message_ar' => 'أضف مسافة داخل كل بطاقة، مثلًا: `.card { padding: 16px; }`. وإذا كانت الصورة تصل إلى حواف البطاقة، فضع المسافة على `<div>` حول الكلمات.',
                    ],
                    [
                        'type' => 'css_selector_matches', 'target' => '#projects .card', 'state' => 'hover', 'property' => ['border', 'border-color', ...self::ANY_BACKGROUND, 'box-shadow'],
                        'message_en' => 'Change the card when the mouse is on it, for example `.card:hover { border-color: indigo; }`',
                        'message_ar' => 'غيّر البطاقة عند مرور الفأرة عليها، مثلاً `.card:hover { border-color: indigo; }`',
                    ],
                ],
            ],
        );
    }

    /**
     * Portfolio Contact: a form with name, email and message, each with a label.
     *
     * @return array<string, mixed>
     */
    private function portfolioContact(): array
    {
        $fields = ['#contact input', '#contact textarea'];

        return $this->fragment(
            [
                [
                    'In index.html (the page content), build a <section id="contact"> with an <h2> and a <form>: name, email and message fields, each with a <label>, all required, and a send <button>.',
                    'In style.css (the look), stack the fields, give them space inside and a border, show where the visitor is typing (:focus), and style the button with a hover color.',
                ],
                [
                    'في الملف index.html ابنِ <section id="contact"> فيه <h2> و<form>: حقول الاسم والبريد والرسالة، لكل منها <label>، وكلها مطلوبة، وزر إرسال <button>.',
                    'في الملف style.css رتّب الحقول تحت بعضها، وأعطها مسافة داخلية وإطاراً، وأظهر مكان الكتابة (:focus)، ونسّق الزر مع لون عند مرور الفأرة.',
                ],
            ],
            <<<'HTML'
                <!-- Your contact form: write it your way -->
                <!-- 1. A <section id="contact"> with a title in an <h2> -->
                <!-- 2. A <form> with three fields: name, email (type="email") and a <textarea> -->
                <!-- 3. A <label> for every field, and required on every field -->
                <!-- 4. A send <button> -->
                <!-- This form is for practice. The button shows a message and sends nothing. -->
                HTML,
            <<<'CSS'
                /* 1. The fields stacked, one under the other */

                /* 2. Space inside the fields and a border */

                /* 3. A clear outline on the field you are typing in */

                /* 4. The button: a background color or picture */

                /* 5. A color for the button when the mouse is on it */
                CSS,
            null,
            [
                'html' => [
                    [
                        'type' => 'all_of',
                        'checks' => [
                            ['type' => 'element_count', 'selector' => 'section#contact', 'min' => 1, 'max' => 1],
                            ['type' => 'element_text_not_empty', 'selector' => '#contact h2'],
                        ],
                        'message_en' => 'Put the whole section inside one `<section id="contact">` with a title in an `<h2>`.',
                        'message_ar' => 'ضع القسم كله داخل `<section id="contact">` واحد، مع عنوان في `<h2>`.',
                    ],
                    [
                        'type' => 'all_of',
                        'checks' => [
                            ['type' => 'element_count', 'selector' => '#contact form', 'min' => 1, 'max' => 1],
                            ['type' => 'element_count', 'selector' => '#contact form input:not([type="email"]):not([type="submit"]):not([type="button"])', 'min' => 1],
                            ['type' => 'element_count', 'selector' => '#contact form input[type="email"]', 'min' => 1],
                            ['type' => 'element_count', 'selector' => '#contact form textarea', 'min' => 1],
                        ],
                        'message_en' => 'Inside one `<form>`, add three fields: an `<input>` for the name, an `<input type="email">` and a `<textarea>` for the message.',
                        'message_ar' => 'داخل `<form>` واحد أضف ثلاثة حقول: `<input>` للاسم، و`<input type="email">`، و`<textarea>` للرسالة.',
                    ],
                    [
                        'type' => 'all_of',
                        'checks' => [
                            ['type' => 'element_count', 'selector' => '#contact form label', 'min' => 3],
                            ['type' => 'labels_match', 'within' => '#contact form'],
                        ],
                        'message_en' => 'Give every field a `<label>` with the same word in `for` and in the field\'s `id`: `<label for="email">Email</label>` above `<input id="email" type="email">`.',
                        'message_ar' => 'أعطِ كل حقل `<label>` واكتب الكلمة نفسها في `for` وفي `id` الحقل: `<label for="email">Email</label>` فوق `<input id="email" type="email">`.',
                    ],
                    [
                        'type' => 'element_count', 'selector' => '#contact form :is(input, textarea)[required]', 'min' => 3,
                        'message_en' => 'Make the three fields required: add `required` to each one, like `<input id="name" required>`.',
                        'message_ar' => 'اجعل الحقول الثلاثة مطلوبة: أضف `required` إلى كل حقل، مثل `<input id="name" required>`.',
                    ],
                    [
                        'type' => 'element_text_not_empty', 'selector' => '#contact form button',
                        'message_en' => 'Add a send button with a word on it: `<button type="submit">Send</button>`.',
                        'message_ar' => 'أضف زر إرسال عليه كلمة: `<button type="submit">Send</button>`.',
                    ],
                ],
                'css' => [
                    [
                        'type' => 'css_selector_matches', 'target' => '#contact form', 'property' => 'display', 'value' => 'grid',
                        'message_en' => 'Stack the fields, one under the other: `form { display: grid; gap: 8px; }`',
                        'message_ar' => 'رتّب الحقول تحت بعضها: `form { display: grid; gap: 8px; }`',
                    ],
                    [
                        'type' => 'all_of',
                        'checks' => [
                            ['type' => 'css_selector_matches', 'target' => $fields, 'property' => self::PADDING],
                            ['type' => 'css_selector_matches', 'target' => $fields, 'property' => ['border', 'border-style', 'border-radius']],
                        ],
                        'message_en' => 'Give the fields space inside and a border: `input, textarea { padding: 8px; border: 1px solid lightgray; border-radius: 8px; }`',
                        'message_ar' => 'أعطِ الحقول مسافة داخلية وإطاراً: `input, textarea { padding: 8px; border: 1px solid lightgray; border-radius: 8px; }`',
                    ],
                    [
                        'type' => 'css_selector_matches', 'target' => $fields, 'state' => 'focus', 'property' => ['outline', 'outline-color', 'border', 'border-color', 'box-shadow', ...self::ANY_BACKGROUND],
                        'message_en' => 'Show where the visitor is typing: `input:focus, textarea:focus { outline: 2px solid indigo; }`',
                        'message_ar' => 'أظهر مكان الكتابة: `input:focus, textarea:focus { outline: 2px solid indigo; }`',
                    ],
                    [
                        'type' => 'all_of',
                        'checks' => [
                            ['type' => 'css_selector_matches', 'target' => '#contact button', 'property' => self::ANY_BACKGROUND],
                            ['type' => 'readable_text', 'target' => '#contact button'],
                        ],
                        'message_en' => 'Give the button a background color or picture and readable text, for example `button { background: purple; color: white; }`.'.self::DARK_LAYER_EN,
                        'message_ar' => 'أعطِ الزر لون خلفية أو صورة ونصاً سهل القراءة، مثلاً `button { background: purple; color: white; }`.'.self::DARK_LAYER_AR,
                    ],
                    [
                        'type' => 'css_selector_matches', 'target' => '#contact button', 'state' => 'hover', 'property' => ['color', ...self::ANY_BACKGROUND],
                        'message_en' => 'Change the button when the mouse is on it, for example `button:hover { background: indigo; }`',
                        'message_ar' => 'غيّر الزر عند مرور الفأرة عليه، مثلاً `button:hover { background: indigo; }`',
                    ],
                ],
            ],
        );
    }

    /**
     * Portfolio Footer: profile links, a copyright line and the year written by script.js.
     *
     * @return array<string, mixed>
     */
    private function portfolioFooter(): array
    {
        return $this->fragment(
            [
                [
                    'In index.html (the page content), build a <footer> with two links to any websites (for example https://example.com) that open in a new tab, and a copyright line with an empty <span id="year">.',
                    'In style.css (the look), give the footer a dark background, space inside, centered text and colors that are easy to read.',
                    'In script.js (what the page does), find #year and write the current year into it.',
                ],
                [
                    'في الملف index.html ابنِ <footer> فيه رابطان إلى أي موقعين (مثل https://example.com) يفتحان في تبويب جديد، وسطر حقوق النشر وفيه <span id="year"> فارغ.',
                    'في الملف style.css أعطِ التذييل خلفية داكنة، ومسافة داخلية، ونصاً في الوسط، وألواناً سهلة القراءة.',
                    'في الملف script.js ابحث عن #year واكتب السنة الحالية داخله.',
                ],
            ],
            <<<'HTML'
                <!-- Your footer: write it your way -->
                <!-- 1. A <footer> that holds everything -->
                <!-- 2. Two links to any websites (for example https://example.com), with target="_blank" -->
                <!-- 3. A copyright line with an empty <span id="year"></span> -->
                HTML,
            <<<'CSS'
                /* 1. A dark background and space inside the footer */

                /* 2. The text in the middle */

                /* 3. Text and link colors that are easy to read on the dark background */
                CSS,
            <<<'JS'
                // 1. Find the year span

                // 2. Write the current year into it
                JS,
            [
                'html' => [
                    [
                        'type' => 'element_count', 'selector' => 'footer', 'min' => 1, 'max' => 1,
                        'message_en' => 'Put the whole footer inside one `<footer>`.',
                        'message_ar' => 'ضع التذييل كله داخل `<footer>` واحد.',
                    ],
                    [
                        'type' => 'all_of',
                        'checks' => [
                            ['type' => 'element_count', 'selector' => self::FULL_LINK, 'min' => 2],
                            ['type' => 'element_text_not_empty', 'selector' => 'footer a'],
                        ],
                        'message_en' => 'Add two links to any websites, with the full address and a word in each: `<a href="https://example.com">My favourite site</a>`.',
                        'message_ar' => 'أضف رابطين إلى أي موقعين، بالعنوان الكامل وكلمة داخل كل رابط: `<a href="https://example.com">My favourite site</a>`.',
                    ],
                    [
                        'type' => 'element_count', 'selector' => 'footer a[href^="http://"][target="_blank"], footer a[href^="https://"][target="_blank"]', 'min' => 2,
                        'message_en' => 'Open these links in a new tab: add `target="_blank"` to each one.',
                        'message_ar' => 'افتح هذه الروابط في تبويب جديد: أضف `target="_blank"` إلى كل رابط.',
                    ],
                    [
                        'type' => 'element_count', 'selector' => 'footer #year', 'min' => 1, 'max' => 1,
                        'message_en' => 'Add a copyright line with an empty `<span id="year">`: `<p>&copy; <span id="year"></span> Your name</p>`.',
                        'message_ar' => 'أضف سطر حقوق النشر وفيه `<span id="year">` فارغ: `<p>&copy; <span id="year"></span> Your name</p>`.',
                    ],
                ],
                'css' => [
                    [
                        'type' => 'all_of',
                        'checks' => [
                            ['type' => 'css_selector_matches', 'target' => 'footer', 'property' => ['background', 'background-color'], 'color_only' => true],
                            ['type' => 'css_selector_matches', 'target' => 'footer', 'property' => self::PADDING],
                        ],
                        'message_en' => 'Give the footer a dark background and space inside: `footer { background: black; padding: 24px; }`',
                        'message_ar' => 'أعطِ التذييل خلفية داكنة ومسافة داخلية: `footer { background: black; padding: 24px; }`',
                    ],
                    [
                        'type' => 'css_selector_matches', 'target' => 'footer', 'property' => 'text-align', 'value' => 'center',
                        'message_en' => 'Put the text in the middle: `footer { text-align: center; }`',
                        'message_ar' => 'ضع النص في الوسط: `footer { text-align: center; }`',
                    ],
                    [
                        'type' => 'all_of',
                        'checks' => [
                            ['type' => 'css_selector_matches', 'target' => 'footer', 'property' => 'color'],
                            ['type' => 'css_selector_matches', 'target' => 'footer a', 'property' => 'color'],
                            ['type' => 'readable_text', 'target' => ['footer p', 'footer a']],
                        ],
                        'message_en' => 'Make the text and the links easy to read on the dark background: `footer { color: white; }` and `footer a { color: peachpuff; }`',
                        'message_ar' => 'اجعل النص والروابط سهلة القراءة فوق الخلفية الداكنة: `footer { color: white; }` و`footer a { color: peachpuff; }`',
                    ],
                ],
                'js' => $this->yearScriptChecks(),
            ],
        );
    }

    /**
     * Landing Header: the product name, a menu, a sign-up button, sticky at the top.
     *
     * @return array<string, mixed>
     */
    private function landingHeader(): array
    {
        return $this->fragment(
            [
                [
                    'In index.html (the page content), build a <header class="site-header"> with the product name (class="brand") and a <nav> with a link to #features and a sign-up link with class="button" to #signup.',
                    'In style.css (the look), put the name and the links in one row, make the button stand out with a hover color, and keep the header at the top while scrolling.',
                ],
                [
                    'في الملف index.html ابنِ <header class="site-header"> فيه اسم المنتج (class="brand") و<nav> فيه رابط إلى #features ورابط تسجيل class="button" إلى #signup.',
                    'في الملف style.css ضع الاسم والروابط في صف واحد، واجعل الزر بارزاً مع لون عند مرور الفأرة، واجعل رأس الصفحة ثابتاً في الأعلى أثناء التمرير.',
                ],
            ],
            <<<'HTML'
                <!-- Your header: write it your way -->
                <!-- 1. A <header class="site-header"> that holds everything -->
                <!-- 2. The product name, with class="brand" -->
                <!-- 3. A <nav> with a link to #features -->
                <!-- 4. A sign-up link with class="button" to #signup -->
                HTML,
            <<<'CSS'
                /* Ready for you: no white edge around the page, and a clean font */
                body { margin: 0; font-family: system-ui, "Segoe UI", Arial, sans-serif; }

                /* Ready for you: the product name in the Aurie logo font, not blue and not underlined */
                .brand { font-family: "Pacifico", system-ui, "Segoe UI", Arial, sans-serif; color: inherit; text-decoration: none; }

                /* 1. The name and the links in one row */

                /* 2. The sign-up button: a background and space inside */

                /* 3. A color for the button when the mouse is on it */

                /* 4. The header stays at the top while scrolling */
                CSS,
            null,
            [
                'html' => [
                    [
                        'type' => 'element_count', 'selector' => 'header.site-header', 'min' => 1, 'max' => 1,
                        'message_en' => 'Put the whole header inside one `<header class="site-header">`.',
                        'message_ar' => 'ضع رأس الصفحة كله داخل `<header class="site-header">` واحد.',
                    ],
                    [
                        'type' => 'element_text_not_empty', 'selector' => '.site-header .brand',
                        'message_en' => 'Write the product name in an element with `class="brand"`, for example `<a href="#" class="brand">Bloom</a>`.',
                        'message_ar' => 'اكتب اسم المنتج في عنصر له `class="brand"`، مثلاً `<a href="#" class="brand">Bloom</a>`.',
                    ],
                    [
                        'type' => 'all_of',
                        'checks' => [
                            ['type' => 'element_count', 'selector' => '.site-header nav', 'min' => 1, 'max' => 1],
                            ['type' => 'links_to', 'within' => '.site-header nav', 'hrefs' => ['#features']],
                        ],
                        'message_en' => 'Add a `<nav>` with a link to the features: `<a href="#features">Features</a>`.',
                        'message_ar' => 'أضف `<nav>` فيه رابط إلى المزايا: `<a href="#features">Features</a>`.',
                    ],
                    [
                        'type' => 'all_of',
                        'checks' => [
                            ['type' => 'element_count', 'selector' => '.site-header nav a.button[href="#signup"]', 'min' => 1],
                            ['type' => 'element_text_not_empty', 'selector' => '.site-header a.button'],
                        ],
                        'message_en' => 'Inside the `<nav>`, add a sign-up link with words in it: `<a href="#signup" class="button">Get started</a>`.',
                        'message_ar' => 'داخل `<nav>` أضف رابط تسجيل فيه كلمات: `<a href="#signup" class="button">Get started</a>`.',
                    ],
                ],
                'css' => [
                    [
                        'type' => 'all_of',
                        'checks' => [
                            ['type' => 'css_selector_matches', 'target' => '.site-header', 'property' => 'display', 'value' => 'flex'],
                            ['type' => 'css_selector_matches', 'target' => '.site-header nav', 'property' => 'display', 'value' => 'flex'],
                        ],
                        'message_en' => 'Put the name and the links in one row: `.site-header { display: flex; }` and `nav { display: flex; }`',
                        'message_ar' => 'ضع الاسم والروابط في صف واحد: `.site-header { display: flex; }` و`nav { display: flex; }`',
                    ],
                    [
                        'type' => 'all_of',
                        'checks' => [
                            ['type' => 'css_selector_matches', 'target' => '.site-header .button', 'property' => ['background', 'background-color'], 'color_only' => true],
                            ['type' => 'css_selector_matches', 'target' => '.site-header .button', 'property' => self::PADDING],
                            ['type' => 'readable_text', 'target' => '.site-header .button'],
                        ],
                        'message_en' => 'Make the button stand out with a background color, readable text and space inside, for example `.button { background: purple; color: white; padding: 10px 20px; }`',
                        'message_ar' => 'اجعل الزر بارزاً بلون خلفية ونص سهل القراءة ومسافة داخلية، مثلاً `.button { background: purple; color: white; padding: 10px 20px; }`',
                    ],
                    [
                        'type' => 'css_selector_matches', 'target' => '.site-header .button', 'state' => 'hover', 'property' => ['color', 'background', 'background-color'], 'color_only' => true,
                        'message_en' => 'Change the button when the mouse is on it, for example `.button:hover { background: indigo; }`',
                        'message_ar' => 'غيّر الزر عند مرور الفأرة عليه، مثلاً `.button:hover { background: indigo; }`',
                    ],
                    [
                        'type' => 'all_of',
                        'checks' => [
                            ['type' => 'css_selector_matches', 'target' => '.site-header', 'property' => 'position', 'value' => 'sticky'],
                            ['type' => 'css_selector_matches', 'target' => '.site-header', 'property' => 'top'],
                            ['type' => 'css_selector_matches', 'target' => '.site-header', 'property' => ['background', 'background-color'], 'color_only' => true],
                            ['type' => 'readable_text', 'target' => ['.site-header .brand', '.site-header nav a:not(.button)']],
                        ],
                        'message_en' => 'Keep the header at the top while scrolling, with a background so the page does not show through: `.site-header { position: sticky; top: 0; background: white; }`',
                        'message_ar' => 'اجعل رأس الصفحة ثابتاً في الأعلى أثناء التمرير، مع خلفية حتى لا تظهر الصفحة من خلفه: `.site-header { position: sticky; top: 0; background: white; }`',
                    ],
                ],
            ],
        );
    }

    /**
     * Landing Hero: the main benefit, one sentence and a sign-up button.
     *
     * @return array<string, mixed>
     */
    private function landingHero(): array
    {
        return $this->fragment(
            [
                [
                    'In index.html (the page content), build a <section class="hero"> with the main benefit in an <h1>, one supporting sentence in a <p> and a sign-up link with class="button" to #signup.',
                    'In style.css (the look), give the hero a background color or picture, choose where the text sits (center or left) with space inside, make the title big and keep the sentence narrow.',
                ],
                [
                    'في الملف index.html ابنِ <section class="hero"> فيه الفائدة الرئيسية داخل <h1>، وجملة داعمة واحدة داخل <p>، ورابط تسجيل class="button" إلى #signup.',
                    'في الملف style.css أعطِ القسم الرئيسي (hero) لون خلفية أو صورة، واختر مكان النص (في الوسط أو على اليمين) مع مسافة داخلية، وكبّر العنوان، واجعل الجملة ضيقة.',
                ],
            ],
            <<<'HTML'
                <!-- Your hero: write it your way -->
                <!-- 1. A <section class="hero"> that holds everything -->
                <!-- 2. The main benefit in an <h1> -->
                <!-- 3. One supporting sentence in a <p> -->
                <!-- 4. A sign-up link with class="button" to #signup -->
                HTML,
            <<<'CSS'
                /* 1. A calm background color or picture behind the hero (a picture: add a dark layer on top) */

                /* 2. The text in the middle, with space inside */

                /* 3. A big title */

                /* 4. A narrow sentence, in the middle */
                CSS,
            null,
            [
                'html' => [
                    [
                        'type' => 'element_count', 'selector' => 'section.hero', 'min' => 1, 'max' => 1,
                        'message_en' => 'Put your whole hero inside one `<section class="hero">`.',
                        'message_ar' => 'ضع القسم الرئيسي كله داخل `<section class="hero">` واحد.',
                    ],
                    [
                        'type' => 'element_text_not_empty', 'selector' => '.hero h1',
                        'message_en' => 'Write the main benefit of your product in an `<h1>`, for example `<h1>Water your plants on time</h1>`.',
                        'message_ar' => 'اكتب الفائدة الرئيسية لمنتجك في `<h1>`، مثلاً `<h1>Water your plants on time</h1>`.',
                    ],
                    [
                        'type' => 'element_text_not_empty', 'selector' => '.hero p',
                        'message_en' => 'Under the title, write one supporting sentence in a `<p>`.',
                        'message_ar' => 'تحت العنوان اكتب جملة داعمة واحدة في `<p>`.',
                    ],
                    [
                        'type' => 'all_of',
                        'checks' => [
                            ['type' => 'element_text_not_empty', 'selector' => '.hero a.button'],
                            ['type' => 'links_to', 'within' => '.hero', 'hrefs' => ['#signup']],
                        ],
                        'message_en' => 'Add a sign-up link with words in it: `<a href="#signup" class="button">Get started</a>`.',
                        'message_ar' => 'أضف رابط تسجيل فيه كلمات: `<a href="#signup" class="button">Get started</a>`.',
                    ],
                ],
                'css' => [
                    [
                        'type' => 'all_of',
                        'checks' => [
                            ['type' => 'css_selector_matches', 'target' => '.hero', 'property' => self::ANY_BACKGROUND],
                            ['type' => 'readable_text', 'target' => '.hero h1', 'min' => 3],
                            ['type' => 'readable_text', 'target' => '.hero p'],
                        ],
                        'message_en' => 'Give the hero a calm background color or picture, for example `.hero { background: ivory; }`. On a picture, put a dark layer on top and make the text white: `.hero { background-image: linear-gradient(rgba(0, 0, 0, 0.5), rgba(0, 0, 0, 0.5)), url("starter-dusk.jpg"); color: white; }`',
                        'message_ar' => 'أعطِ القسم الرئيسي لون خلفية هادئاً أو صورة، مثلاً `.hero { background: ivory; }`. وعلى الصورة ضع طبقة داكنة فوقها واجعل النص أبيض: `.hero { background-image: linear-gradient(rgba(0, 0, 0, 0.5), rgba(0, 0, 0, 0.5)), url("starter-dusk.jpg"); color: white; }`',
                    ],
                    [
                        'type' => 'all_of',
                        'checks' => [
                            self::HERO_TEXT_PLACE,
                            ['type' => 'css_selector_matches', 'target' => '.hero', 'property' => self::PADDING],
                        ],
                        'message_en' => 'Choose where the text sits (`center` or `left`) and add space inside, for example `.hero { text-align: center; padding: 48px 20px; }`',
                        'message_ar' => 'اختر مكان النص (`center` أو `right`)، وأضف مسافة داخلية، مثلًا: `.hero { text-align: center; padding: 48px 20px; }`',
                    ],
                    [
                        'type' => 'css_selector_matches', 'target' => '.hero h1', 'property' => 'font-size',
                        'message_en' => 'Make the title big, for example `.hero h1 { font-size: 36px; }`',
                        'message_ar' => 'كبّر العنوان، مثلاً `.hero h1 { font-size: 36px; }`',
                    ],
                    [
                        'type' => 'all_of',
                        'checks' => [
                            ['type' => 'css_selector_matches', 'target' => '.hero p', 'property' => ['max-width', 'width', 'max-inline-size']],
                            ['type' => 'css_selector_matches', 'target' => '.hero p', 'property' => ['margin', 'margin-inline', 'margin-left', 'margin-right', 'margin-inline-start', 'margin-inline-end']],
                        ],
                        'message_en' => 'Keep the sentence narrow and add space under it, for example `.hero p { max-width: 280px; margin: 0 auto 24px; }`',
                        'message_ar' => 'اجعل الجملة ضيقة وأضف مسافة تحتها، مثلًا: `.hero p { max-width: 280px; margin: 0 auto 24px; }`',
                    ],
                ],
            ],
        );
    }

    /**
     * Landing Features: three cards, one column on phones and three on wide screens.
     *
     * @return array<string, mixed>
     */
    private function landingFeatures(): array
    {
        return $this->fragment(
            [
                [
                    'In index.html (the page content), build a <section id="features" class="features"> with three <div class="feature"> cards, each with an <h3> and a <p>.',
                    'In style.css (the look), lay the cards out in a grid with the title on a row of its own, give each card a background color or picture, space inside and round corners, and show one column on phones and three on wide screens.',
                ],
                [
                    'في الملف index.html ابنِ <section id="features" class="features"> فيه ثلاث بطاقات <div class="feature">، في كل منها <h3> و<p>.',
                    'في الملف style.css رتّب البطاقات في شبكة واجعل العنوان في صف وحده، وأعطِ كل بطاقة لون خلفية أو صورة، ومسافة داخلية وزوايا مدورة، واعرض عموداً واحداً على الهاتف وثلاثة أعمدة على الشاشات العريضة.',
                ],
            ],
            <<<'HTML'
                <!-- Your features: write them your way -->
                <!-- 1. A <section id="features" class="features"> that holds everything -->
                <!-- 2. A title in an <h2>, for example Features -->
                <!-- 3. Three <div class="feature"> cards -->
                <!-- 4. In every card: a short title in an <h3> and one sentence in a <p> -->
                HTML,
            <<<'CSS'
                /* 1. The cards in a grid, and the title on a row of its own */

                /* 2. A background color or picture for each card */

                /* 3. Space inside each card and round corners */

                /* 4. One column on phones, three columns on wide screens (@media) */
                CSS,
            null,
            [
                'html' => [
                    [
                        'type' => 'element_count', 'selector' => 'section#features.features', 'min' => 1, 'max' => 1,
                        'message_en' => 'Put the whole section inside one `<section id="features" class="features">`, so the Features link in your header jumps here.',
                        'message_ar' => 'ضع القسم كله داخل `<section id="features" class="features">` واحد، حتى ينقلك رابط Features في رأس الصفحة إلى هنا.',
                    ],
                    [
                        'type' => 'element_count', 'selector' => '#features .feature', 'min' => 3,
                        'message_en' => 'Add three cards: one `<div class="feature">` for each reason to use your product.',
                        'message_ar' => 'أضف ثلاث بطاقات: `<div class="feature">` لكل سبب لاستخدام منتجك.',
                    ],
                    [
                        'type' => 'all_of',
                        'checks' => [
                            ['type' => 'element_count', 'selector' => '#features .feature h3', 'min' => 3],
                            ['type' => 'element_text_not_empty', 'selector' => '#features .feature h3'],
                            ['type' => 'element_count', 'selector' => '#features .feature p', 'min' => 3],
                            ['type' => 'element_text_not_empty', 'selector' => '#features .feature p'],
                        ],
                        'message_en' => 'In every card, write a short title in an `<h3>` and one sentence in a `<p>`.',
                        'message_ar' => 'في كل بطاقة اكتب عنواناً قصيراً في `<h3>` وجملة واحدة في `<p>`.',
                    ],
                ],
                'css' => [
                    [
                        'type' => 'all_of',
                        'checks' => [
                            ['type' => 'css_selector_matches', 'target' => '#features', 'property' => 'display', 'value' => 'grid'],
                            // Without its own row the title takes the place of a card on wide screens
                            ['type' => 'css_selector_matches', 'target' => '#features h2', 'property' => 'grid-column', 'values' => ['1 / -1', 'span 3', '1 / span 3', '1 / 4']],
                        ],
                        'message_en' => 'Lay the cards out in a grid and give the title a row of its own: `.features { display: grid; gap: 16px; }` and `.features h2 { grid-column: 1 / -1; }`',
                        'message_ar' => 'رتّب البطاقات في شبكة واجعل العنوان في صف وحده: `.features { display: grid; gap: 16px; }` و`.features h2 { grid-column: 1 / -1; }`',
                    ],
                    [
                        'type' => 'all_of',
                        'checks' => [
                            ['type' => 'css_selector_matches', 'target' => '#features .feature', 'property' => self::ANY_BACKGROUND],
                            ['type' => 'readable_text', 'target' => ['#features .feature h3', '#features .feature p']],
                        ],
                        'message_en' => 'Give each card a background color or picture, for example `.feature { background: ivory; }`.'.self::DARK_LAYER_EN,
                        'message_ar' => 'أعطِ كل بطاقة لون خلفية أو صورة، مثلاً `.feature { background: ivory; }`.'.self::DARK_LAYER_AR,
                    ],
                    [
                        'type' => 'all_of',
                        'checks' => [
                            ['type' => 'css_selector_matches', 'target' => '#features .feature', 'property' => self::PADDING],
                            ['type' => 'css_selector_matches', 'target' => '#features .feature', 'property' => 'border-radius'],
                        ],
                        'message_en' => 'Add space inside each card and round corners: `.feature { padding: 16px; border-radius: 12px; }`',
                        'message_ar' => 'أضف مسافة داخل كل بطاقة وزوايا مدورة: `.feature { padding: 16px; border-radius: 12px; }`',
                    ],
                    [
                        'type' => 'all_of',
                        'checks' => [
                            ['type' => 'css_selector_matches', 'target' => '#features', 'property' => 'grid-template-columns'],
                            // One line that fits the columns to the screen does the work of the media query
                            ['type' => 'any_of', 'checks' => [
                                ['type' => 'css_selector_matches', 'target' => '#features', 'property' => 'grid-template-columns', 'media_only' => true],
                                ['type' => 'css_selector_matches', 'target' => '#features', 'property' => 'grid-template-columns', 'contains' => ['auto-fit', 'auto-fill']],
                            ]],
                        ],
                        'message_en' => 'One column on phones, three on wide screens: `.features { grid-template-columns: 1fr; }` and `@media (min-width: 600px) { .features { grid-template-columns: repeat(3, 1fr); } }`. Or one line that does both: `.features { grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); }`',
                        'message_ar' => 'عمود واحد على الهاتف وثلاثة أعمدة على الشاشات العريضة: `.features { grid-template-columns: 1fr; }` و`@media (min-width: 600px) { .features { grid-template-columns: repeat(3, 1fr); } }`. أو سطر واحد يفعل الأمرين: `.features { grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); }`',
                    ],
                ],
            ],
        );
    }

    /**
     * Landing Call to Action: one question and an email form in a dark box.
     *
     * @return array<string, mixed>
     */
    private function landingCta(): array
    {
        return $this->fragment(
            [
                [
                    'In index.html (the page content), build a <section id="signup" class="cta"> with an <h2> that invites the visitor to sign up and a <form> with a <label>, an email <input> and one <button>.',
                    'In style.css (the look), give the section a dark background color or picture with light text, center it with space inside, put the form in one row and style the button for :hover and :focus.',
                ],
                [
                    'في الملف index.html ابنِ <section id="signup" class="cta"> فيه <h2> يدعو الزائر إلى التسجيل، و<form> فيه <label> وحقل بريد <input> وزر <button> واحد.',
                    'في الملف style.css أعطِ القسم لون خلفية داكناً أو صورة مع نص فاتح، ووسّطه مع مسافة داخلية، وضع النموذج في صف واحد، ونسّق الزر لحالتي :hover و:focus.',
                ],
            ],
            <<<'HTML'
                <!-- Your call to action: write it your way -->
                <!-- 1. A <section id="signup" class="cta"> with a question in an <h2> -->
                <!-- 2. A <form> with a <label> and an email <input type="email"> -->
                <!-- 3. One <button> -->
                <!-- This form is for practice. The button shows a message and sends nothing. -->
                HTML,
            <<<'CSS'
                /* 1. A dark background color or picture, and light text */

                /* 2. The text in the middle, with space inside */

                /* 3. The form in one row */

                /* 4. A button that stands out */

                /* 5. A color for the button on hover and on focus */
                CSS,
            null,
            [
                'html' => [
                    [
                        'type' => 'element_count', 'selector' => 'section#signup.cta', 'min' => 1, 'max' => 1,
                        'message_en' => 'Put the whole section inside one `<section id="signup" class="cta">`, so the sign-up buttons jump here.',
                        'message_ar' => 'ضع القسم كله داخل `<section id="signup" class="cta">` واحد، حتى تنقلك أزرار التسجيل إلى هنا.',
                    ],
                    [
                        'type' => 'element_text_not_empty', 'selector' => '.cta h2',
                        'message_en' => 'In an `<h2>`, invite the visitor to sign up, for example `<h2>Start caring for your plants today</h2>`.',
                        'message_ar' => 'في `<h2>` ادعُ الزائر إلى التسجيل، مثلاً `<h2>Start caring for your plants today</h2>`.',
                    ],
                    [
                        'type' => 'all_of',
                        'checks' => [
                            ['type' => 'element_count', 'selector' => '.cta form', 'min' => 1, 'max' => 1],
                            ['type' => 'element_count', 'selector' => '.cta form input[type="email"]', 'min' => 1],
                            ['type' => 'element_text_not_empty', 'selector' => '.cta form label'],
                            ['type' => 'labels_match', 'within' => '.cta form'],
                        ],
                        'message_en' => 'Add one `<form>` with a `<label>` and an email field, with the same word in `for` and `id`: `<label for="email">Email</label> <input id="email" type="email">`.',
                        'message_ar' => 'أضف `<form>` واحداً فيه `<label>` وحقل بريد، واكتب الكلمة نفسها في `for` و`id`: `<label for="email">Email</label> <input id="email" type="email">`.',
                    ],
                    [
                        'type' => 'all_of',
                        'checks' => [
                            ['type' => 'element_count', 'selector' => '.cta form button', 'min' => 1, 'max' => 1],
                            ['type' => 'element_text_not_empty', 'selector' => '.cta form button'],
                        ],
                        'message_en' => 'Add one button with words on it: `<button type="submit">Create my account</button>`.',
                        'message_ar' => 'أضف زراً واحداً عليه كلمات: `<button type="submit">Create my account</button>`.',
                    ],
                ],
                'css' => [
                    [
                        'type' => 'all_of',
                        'checks' => [
                            ['type' => 'css_selector_matches', 'target' => '.cta', 'property' => self::ANY_BACKGROUND],
                            ['type' => 'css_selector_matches', 'target' => '.cta', 'property' => 'color'],
                            ['type' => 'readable_text', 'target' => '.cta h2', 'min' => 3],
                            ['type' => 'readable_text', 'target' => '.cta label'],
                        ],
                        'message_en' => 'Give the section a dark background color or picture and light text: `.cta { background: purple; color: white; }`.'.self::DARK_LAYER_EN,
                        'message_ar' => 'أعطِ القسم لون خلفية داكناً أو صورة ونصاً فاتحاً: `.cta { background: purple; color: white; }`.'.self::DARK_LAYER_AR,
                    ],
                    [
                        'type' => 'all_of',
                        'checks' => [
                            ['type' => 'css_selector_matches', 'target' => '.cta', 'property' => 'text-align', 'value' => 'center'],
                            ['type' => 'css_selector_matches', 'target' => '.cta', 'property' => self::PADDING],
                        ],
                        'message_en' => 'Put the text in the middle and add space inside: `.cta { text-align: center; padding: 40px 20px; }`',
                        'message_ar' => 'ضع النص في الوسط وأضف مسافة داخلية: `.cta { text-align: center; padding: 40px 20px; }`',
                    ],
                    [
                        'type' => 'css_selector_matches', 'target' => '.cta form', 'property' => 'display', 'value' => 'flex',
                        'message_en' => 'Put the form in one row: `.cta form { display: flex; gap: 8px; }`',
                        'message_ar' => 'ضع النموذج في صف واحد: `.cta form { display: flex; gap: 8px; }`',
                    ],
                    [
                        'type' => 'all_of',
                        'checks' => [
                            ['type' => 'css_selector_matches', 'target' => '.cta button', 'property' => self::ANY_BACKGROUND],
                            ['type' => 'readable_text', 'target' => '.cta button'],
                        ],
                        'message_en' => 'Make the button stand out with a background color or picture and readable text, for example `.cta button { background: peachpuff; color: black; }`',
                        'message_ar' => 'اجعل الزر بارزاً بلون خلفية أو صورة ونص سهل القراءة، مثلاً `.cta button { background: peachpuff; color: black; }`',
                    ],
                    [
                        'type' => 'all_of',
                        'checks' => [
                            ['type' => 'css_selector_matches', 'target' => '.cta button', 'state' => 'hover', 'property' => ['color', ...self::ANY_BACKGROUND]],
                            ['type' => 'css_selector_matches', 'target' => '.cta button', 'state' => 'focus', 'property' => ['color', ...self::ANY_BACKGROUND, 'outline', 'outline-color', 'box-shadow']],
                        ],
                        'message_en' => 'Change the button on hover and on focus: `.cta button:hover, .cta button:focus { background: white; }`',
                        'message_ar' => 'غيّر الزر عند مرور الفأرة وعند التركيز: `.cta button:hover, .cta button:focus { background: white; }`',
                    ],
                ],
            ],
        );
    }

    /**
     * Landing Footer: links to the sections, a social link, a copyright line and the year from script.js.
     *
     * @return array<string, mixed>
     */
    private function landingFooter(): array
    {
        return $this->fragment(
            [
                [
                    'In index.html (the page content), build a <footer class="site-footer"> with links to #features and #signup, one social link that opens in a new tab, and a copyright line with an empty <span id="year">.',
                    'In style.css (the look), put the links in a row that wraps, give the footer a background and space inside, a readable link color, and the copyright line a line of its own.',
                    'In script.js (what the page does), find #year and write the current year into it.',
                ],
                [
                    'في الملف index.html ابنِ <footer class="site-footer"> فيه روابط إلى #features و#signup، ورابط حساب واحد يفتح في تبويب جديد، وسطر حقوق النشر وفيه <span id="year"> فارغ.',
                    'في الملف style.css ضع الروابط في صف يلتف، وأعطِ التذييل خلفية ومسافة داخلية، ولوناً للروابط سهل القراءة، واجعل سطر حقوق النشر في سطر وحده.',
                    'في الملف script.js ابحث عن #year واكتب السنة الحالية داخله.',
                ],
            ],
            <<<'HTML'
                <!-- Your footer: write it your way -->
                <!-- 1. A <footer class="site-footer"> that holds everything -->
                <!-- 2. Links to #features and #signup -->
                <!-- 3. One social link with target="_blank" -->
                <!-- 4. A copyright line with an empty <span id="year"></span> -->
                HTML,
            <<<'CSS'
                /* 1. The links in a row that wraps */

                /* 2. A background color and space inside the footer */

                /* 3. A link color that is easy to read on that background */

                /* 4. The copyright line on a line of its own */
                CSS,
            <<<'JS'
                // 1. Find the year span

                // 2. Write the current year into it
                JS,
            [
                'html' => [
                    [
                        'type' => 'element_count', 'selector' => 'footer.site-footer', 'min' => 1, 'max' => 1,
                        'message_en' => 'Put the whole footer inside one `<footer class="site-footer">`.',
                        'message_ar' => 'ضع التذييل كله داخل `<footer class="site-footer">` واحد.',
                    ],
                    [
                        'type' => 'links_to', 'within' => '.site-footer', 'hrefs' => ['#features', '#signup'],
                        'message_en' => 'Add links to your sections: `href="#features"` and `href="#signup"`.',
                        'message_ar' => 'أضف روابط إلى أقسامك: `href="#features"` و`href="#signup"`.',
                        'missing_en' => 'Still missing: :missing.',
                        'missing_ar' => 'ما زال ناقصاً: :missing.',
                    ],
                    [
                        'type' => 'all_of',
                        'checks' => [
                            ['type' => 'element_count', 'selector' => '.site-footer a[href^="http"][target="_blank"]', 'min' => 1],
                            ['type' => 'element_text_not_empty', 'selector' => '.site-footer a'],
                        ],
                        'message_en' => 'Add one social link with a word in it that opens in a new tab: `<a href="https://instagram.com/" target="_blank">Instagram</a>`.',
                        'message_ar' => 'أضف رابط حساب واحداً فيه كلمة ويفتح في تبويب جديد: `<a href="https://instagram.com/" target="_blank">Instagram</a>`.',
                    ],
                    [
                        'type' => 'element_count', 'selector' => '.site-footer #year', 'min' => 1, 'max' => 1,
                        'message_en' => 'Add a copyright line with an empty `<span id="year">`: `<p>&copy; <span id="year"></span> Bloom</p>`.',
                        'message_ar' => 'أضف سطر حقوق النشر وفيه `<span id="year">` فارغ: `<p>&copy; <span id="year"></span> Bloom</p>`.',
                    ],
                ],
                'css' => [
                    [
                        'type' => 'all_of',
                        'checks' => [
                            ['type' => 'css_selector_matches', 'target' => '.site-footer', 'property' => 'display', 'value' => 'flex'],
                            ['type' => 'css_selector_matches', 'target' => '.site-footer', 'property' => 'flex-wrap', 'value' => 'wrap'],
                        ],
                        'message_en' => 'Put the links in a row that wraps: `.site-footer { display: flex; flex-wrap: wrap; }`',
                        'message_ar' => 'ضع الروابط في صف يلتف: `.site-footer { display: flex; flex-wrap: wrap; }`',
                    ],
                    [
                        'type' => 'all_of',
                        'checks' => [
                            ['type' => 'css_selector_matches', 'target' => '.site-footer', 'property' => ['background', 'background-color'], 'color_only' => true],
                            ['type' => 'css_selector_matches', 'target' => '.site-footer', 'property' => self::PADDING],
                        ],
                        'message_en' => 'Give the footer a background color and space inside: `.site-footer { background: black; padding: 24px; }`',
                        'message_ar' => 'أعطِ التذييل لون خلفية ومسافة داخلية: `.site-footer { background: black; padding: 24px; }`',
                    ],
                    [
                        'type' => 'all_of',
                        'checks' => [
                            ['type' => 'css_selector_matches', 'target' => '.site-footer a', 'property' => 'color'],
                            ['type' => 'readable_text', 'target' => ['.site-footer a', '.site-footer p']],
                        ],
                        'message_en' => 'Give the links a color that is easy to read on your background, for example `.site-footer a { color: ivory; }`',
                        'message_ar' => 'أعطِ الروابط لوناً سهل القراءة فوق الخلفية، مثلاً `.site-footer a { color: ivory; }`',
                    ],
                    [
                        'type' => 'css_selector_matches', 'target' => '.site-footer p', 'property' => ['width', 'flex-basis', 'flex'],
                        'message_en' => 'Put the copyright line on a line of its own: `.site-footer p { width: 100%; text-align: center; }`',
                        'message_ar' => 'اجعل سطر حقوق النشر في سطر وحده: `.site-footer p { width: 100%; text-align: center; }`',
                    ],
                ],
                'js' => $this->yearScriptChecks(),
            ],
        );
    }
}
