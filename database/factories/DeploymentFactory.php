<?php

namespace Database\Factories;

use App\Models\Deployment;
use App\Models\Project;
use App\Models\Template;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Deployment>
 */
class DeploymentFactory extends Factory
{
    public function definition(): array
    {
        return [
            // Needs the templates (TemplateSeeder)
            'project_id' => fn () => Project::create([
                'user_id' => User::factory()->create()->id,
                'template_id' => Template::query()->valueOrFail('id'),
                'title' => fake()->words(2, true),
                'status' => 'completed',
            ])->id,
            'slug' => fake()->unique()->slug(3),
            'html' => '<!DOCTYPE html><html><head><title>Site</title></head><body><h1>Hello</h1></body></html>',
            'published_at' => now(),
        ];
    }
}
