<?php

namespace Database\Factories;

use App\Models\Certificate;
use App\Models\Stage;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Certificate>
 */
class CertificateFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'stage_id' => fn (): int => Stage::builds()->value('id') ?? Stage::query()->create([
                'title' => 'A build step', 'slug' => 'factory-build-'.fake()->unique()->numberBetween(1, 99999),
                'kind' => Stage::KIND_BUILD, 'order' => 1, 'is_global' => false,
            ])->id,
            'project_id' => null,
            'code' => fn (): string => Certificate::newCode((int) now()->format('Y')),
            'issued_at' => now(),
        ];
    }
}
