<?php

namespace Database\Seeders;

use App\Models\Stage;
use App\Models\Template;
use Illuminate\Database\Seeder;

/**
 * Every stage is two steps: a guide step (read) then a build step (code).
 *
 * Rows per project:
 *   portfolio    = 2 (Stage 0 guide + build) + 6 parts × 2 = 14
 *   landing-page = 2 (Stage 0 guide + build) + 5 parts × 2 = 12
 */
class StageSeeder extends Seeder
{
    use RefusesLiveReseed;

    /**
     * @var array<string, list<array{0: string, 1: string}>> template slug => [title, part slug]
     */
    private const PARTS_BY_TEMPLATE = [
        'portfolio' => [
            ['Navigation Bar', 'navbar'],
            ['Hero Section', 'hero'],
            ['About Section', 'about'],
            ['Projects', 'projects'],
            ['Contact', 'contact'],
            ['Footer', 'footer'],
        ],
        'landing-page' => [
            ['Header', 'header'],
            ['Hero', 'hero'],
            ['Features', 'features'],
            ['Sign-up Section', 'cta'],
            ['Footer', 'footer'],
        ],
    ];

    public function run(): void
    {
        $this->refuseLiveReseed(Stage::query()->whereNull('template_id')->where('slug', 'intro-web-dev-guide')->exists());

        $this->seedStageZero();

        foreach (self::PARTS_BY_TEMPLATE as $templateSlug => $parts) {
            $template = Template::where('slug', $templateSlug)->firstOrFail();
            $slugs = [];

            foreach ($parts as $index => [$title, $part]) {
                $this->seedPair($template->id, $part, $title, guideOrder: ($index * 2) + 1);
                array_push($slugs, "{$part}-guide", "{$part}-build");
            }

            // Drop rows from the old one-row-per-stage layout (e.g. "navbar").
            Stage::where('template_id', $template->id)->whereNotIn('slug', $slugs)->delete();
        }
    }

    private function seedStageZero(): void
    {
        $guide = Stage::updateOrCreate(['template_id' => null, 'slug' => 'intro-web-dev-guide'], [
            'title' => 'Introduction to Web Development',
            'kind' => Stage::KIND_GUIDE,
            'pair_id' => null,
            'order' => 0,
            'description' => 'Learn the basics of HTML, CSS, and JavaScript before starting the project.',
            'is_global' => true,
        ]);

        Stage::updateOrCreate(['template_id' => null, 'slug' => 'intro-web-dev-build'], [
            'title' => 'Introduction to Web Development',
            'kind' => Stage::KIND_BUILD,
            'pair_id' => $guide->id,
            'order' => 1,
            'description' => 'Write one HTML page with a heading, style it with CSS, and change its text with JavaScript.',
            'is_global' => true,
        ]);

        Stage::whereNull('template_id')
            ->whereNotIn('slug', ['intro-web-dev-guide', 'intro-web-dev-build'])
            ->delete();
    }

    private function seedPair(int $templateId, string $part, string $title, int $guideOrder): void
    {
        $guide = Stage::updateOrCreate(['template_id' => $templateId, 'slug' => "{$part}-guide"], [
            'title' => $title,
            'kind' => Stage::KIND_GUIDE,
            'pair_id' => null,
            'order' => $guideOrder,
            'is_global' => false,
        ]);

        Stage::updateOrCreate(['template_id' => $templateId, 'slug' => "{$part}-build"], [
            'title' => $title,
            'kind' => Stage::KIND_BUILD,
            'pair_id' => $guide->id,
            'order' => $guideOrder + 1,
            'is_global' => false,
        ]);
    }
}
