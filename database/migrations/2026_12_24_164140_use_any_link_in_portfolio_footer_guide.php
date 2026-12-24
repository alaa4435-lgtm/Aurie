<?php

use App\Support\GuideLessonTexts;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Portfolio Footer guide, lesson "Your profiles": a child has no GitHub or LinkedIn, so the texts ask for
 * any link (https://example.com). Written as guide text overrides, so existing guides change without
 * running the seeder; StageGuideSeeder has the same texts for new installs. An override the admin
 * already wrote for one of these texts is kept.
 */
return new class extends Migration
{
    private const LESSON_KEY = 'your-profiles';

    /**
     * @return array<string, array{0: string, 1: string, 2: string, 3: string}> block|field => [block, field, en, ar]
     */
    public static function texts(): array
    {
        return [
            'lesson|intro' => [
                'lesson', 'intro',
                'The footer links to other websites and says the work is yours.',
                'التذييل يربط إلى مواقع أخرى، ويوضح أن هذا العمل لك.',
            ],
            'lesson|try' => [
                'lesson', 'try',
                'Change the first link to any website you like, for example https://example.com.',
                'غيّر الرابط الأول إلى أي موقع تحبه، مثل https://example.com.',
            ],
            'step-2|text' => [
                'step-2', 'text',
                'A link to another website, here GitHub. Any full address works, for example https://example.com. target="_blank" opens it in a new tab.',
                'رابط إلى موقع آخر، وهنا GitHub. أي عنوان كامل يصلح، مثل https://example.com. و target="_blank" يفتحه في تبويب جديد.',
            ],
            'step-3|text' => [
                'step-3', 'text',
                'A second link, the same way. You do not need your own GitHub or LinkedIn: any website works.',
                'رابط ثانٍ بالطريقة نفسها. لا تحتاج إلى حساب في GitHub أو LinkedIn: أي موقع يصلح.',
            ],
        ];
    }

    public function up(): void
    {
        $stageId = $this->footerGuideStageId();

        if ($stageId === null) {
            return; // a new install: the seeder writes these texts
        }

        $now = now();

        foreach (self::texts() as [$block, $field, $english, $arabic]) {
            foreach (['en' => $english, 'ar' => $arabic] as $locale => $text) {
                DB::table('guide_text_overrides')->insertOrIgnore([
                    'stage_id' => $stageId,
                    'lesson_key' => self::LESSON_KEY,
                    'block_key' => $block,
                    'field' => $field,
                    'locale' => $locale,
                    'text' => $text,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }
    }

    public function down(): void
    {
        $stageId = $this->footerGuideStageId();

        if ($stageId === null) {
            return;
        }

        foreach (self::texts() as [$block, $field, $english, $arabic]) {
            foreach (['en' => $english, 'ar' => $arabic] as $locale => $text) {
                DB::table('guide_text_overrides')
                    ->where(['stage_id' => $stageId, 'lesson_key' => self::LESSON_KEY, 'block_key' => $block, 'field' => $field, 'locale' => $locale, 'text' => $text])
                    ->delete();
            }
        }
    }

    /**
     * The portfolio footer guide whose first lesson is "Your profiles", or null when there is none yet.
     */
    private function footerGuideStageId(): ?int
    {
        $stageId = DB::table('stages')
            ->join('templates', 'templates.id', '=', 'stages.template_id')
            ->where('templates.slug', 'portfolio')
            ->where('stages.slug', 'footer-guide')
            ->value('stages.id');

        $lessons = json_decode((string) DB::table('stage_guides')->where('stage_id', $stageId)->value('lessons'), true);

        if (! is_array($lessons) || ! collect($lessons)->contains(fn (mixed $lesson): bool => is_array($lesson) && GuideLessonTexts::key($lesson) === self::LESSON_KEY)) {
            return null;
        }

        return (int) $stageId;
    }
};
