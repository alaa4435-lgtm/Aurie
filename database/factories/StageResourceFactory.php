<?php

namespace Database\Factories;

use App\Models\StageResource;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StageResource>
 */
class StageResourceFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'title_en' => fake()->sentence(3),
            'title_ar' => 'مصدر للتعلّم',
            'url' => fake()->url(),
            'type' => 'article',
            'sort_order' => 0,
        ];
    }
}
