<?php

namespace Database\Factories;

use App\Models\StageGuide;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Pass the guide step with ->for($stage) or ['stage_id' => …].
 *
 * @extends Factory<StageGuide>
 */
class StageGuideFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'objective_en' => fake()->sentence(),
            'objective_ar' => 'هدف هذا الجزء.',
            'concepts_en' => [fake()->sentence(), fake()->sentence()],
            'concepts_ar' => ['مفهوم أول.', 'مفهوم ثانٍ.'],
            'requirements_en' => [fake()->sentence(), fake()->sentence()],
            'requirements_ar' => ['مطلب أول.', 'مطلب ثانٍ.'],
            'examples' => [[
                'title_en' => 'A heading',
                'title_ar' => 'عنوان',
                'language' => 'html',
                'code' => '<h1>Hello</h1>',
            ]],
            'estimated_minutes' => 20,
        ];
    }

    /**
     * A guide with no code examples.
     */
    public function withoutExamples(): static
    {
        return $this->state(['examples' => null]);
    }
}
