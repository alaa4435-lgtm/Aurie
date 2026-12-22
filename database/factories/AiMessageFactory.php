<?php

namespace Database\Factories;

use App\Models\AiMessage;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AiMessage>
 */
class AiMessageFactory extends Factory
{
    /**
     * project_id and stage_id must be given (there is no Project or Stage factory).
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'mode' => AiMessage::MODE_EXPLAIN,
            'hint_level' => null,
            'request_summary' => 'explain index.html: 1 line',
            'response' => fake()->sentence(),
            'status' => AiMessage::STATUS_OK,
            'latency_ms' => fake()->numberBetween(300, 3000),
        ];
    }

    public function failed(): static
    {
        return $this->state(['status' => AiMessage::STATUS_ERROR, 'response' => null]);
    }
}
