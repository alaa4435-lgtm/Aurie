<?php

namespace Database\Factories;

use App\Models\LearnerPicture;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<LearnerPicture>
 */
class LearnerPictureFactory extends Factory
{
    /**
     * A picture row only (no file on the disk).
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->unique()->slug(2).'.jpg';

        return [
            'user_id' => User::factory(),
            'name' => $name,
            'original_name' => $name,
            'path' => Str::random(40).'.jpg',
            'mime' => 'image/jpeg',
            'size' => fake()->numberBetween(20_000, 900_000),
            'width' => 1200,
            'height' => 800,
        ];
    }
}
