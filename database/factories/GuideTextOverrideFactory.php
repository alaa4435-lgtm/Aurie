<?php

namespace Database\Factories;

use App\Models\GuideTextOverride;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Give it a stage: GuideTextOverride::factory()->for($stage).
 *
 * @extends Factory<GuideTextOverride>
 */
class GuideTextOverrideFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'lesson_key' => 'a-lesson',
            'block_key' => 'lesson',
            'field' => 'title',
            'locale' => 'en',
            'text' => fake()->sentence(),
        ];
    }
}
