<?php

namespace Database\Factories;

use App\Models\GuideLessonStructure;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Give it a stage: GuideLessonStructure::factory()->for($stage).
 *
 * @extends Factory<GuideLessonStructure>
 */
class GuideLessonStructureFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'lesson_key' => 'a-lesson',
            'lines' => [['added-a', '<p>Hello</p>']],
            'steps' => [['key' => 'added-a', 'text_en' => fake()->sentence(), 'text_ar' => 'شرح الخطوة.', 'mark' => 'p']],
        ];
    }
}
