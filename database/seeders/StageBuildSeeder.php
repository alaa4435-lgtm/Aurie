<?php

namespace Database\Seeders;

use App\Models\Stage;
use App\Models\StageBuild;
use Illuminate\Database\Seeder;

/**
 * Workspace data for BUILD steps. Only Stage 0 has a workspace for now; the template
 * build steps stay without one, so they cannot be completed yet (fail closed).
 *
 * Planned later (not seeded): Navbar, Hero, About, Projects, Contact and the landing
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
    }

    /**
     * @return array<string, mixed>
     */
    private function stageZero(): array
    {
        return [
            'instructions_en' => [
                'In the HTML tab, write a page with a <title>, one <h1> and one <p>.',
                'In the CSS tab, give the h1 a color.',
                'In the JavaScript tab, use code to change the text of the h1.',
                'Watch the preview. When all three files have a tick, the big button turns into Complete.',
            ],
            'instructions_ar' => [
                'في تبويب HTML اكتب صفحة فيها <title> وعنوان <h1> واحد وفقرة <p>.',
                'في تبويب CSS أعطِ الـ h1 لوناً.',
                'في تبويب JavaScript غيّر نص الـ h1 بالكود.',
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
                // 1. Find your h1 and keep it in a variable (hint: document.querySelector)

                // 2. Then change its text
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
                        'type' => 'css_rule_sets', 'selector' => 'h1', 'property' => 'color',
                        'message_en' => 'Add a rule for h1 that sets a color, like `h1 { color: red; }`',
                        'message_ar' => 'أضف قاعدة للـ h1 تحدد لوناً، مثل `h1 { color: red; }`',
                    ],
                ],
                'js' => [
                    [
                        'type' => 'js_pattern',
                        'pattern' => 'querySelector\(\s*[\'"]h1[\'"]\s*\)|getElementsByTagName\(\s*[\'"]h1[\'"]\s*\)',
                        'message_en' => "Find your h1 and keep it in a variable, for example `const heading = document.querySelector('h1');`",
                        'message_ar' => "اعثر على الـ h1 واحفظه في متغير، مثلاً `const heading = document.querySelector('h1');`",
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
}
