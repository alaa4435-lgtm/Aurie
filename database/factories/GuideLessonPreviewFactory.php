<?php

namespace Database\Factories;

use App\Models\GuideLessonPreview;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Give it a stage: GuideLessonPreview::factory()->for($stage).
 *
 * @extends Factory<GuideLessonPreview>
 */
class GuideLessonPreviewFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'lesson_key' => 'a-lesson',
            'preview_html' => '<h1>'.fake()->words(2, true).'</h1>',
        ];
    }
}
