<?php

namespace Database\Factories;

use App\Models\StageBuild;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Pass the build step with ->for($stage) or ['stage_id' => …].
 * By default: one HTML tab and no checks, so the step can always be completed.
 *
 * @extends Factory<StageBuild>
 */
class StageBuildFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'instructions_en' => [fake()->sentence(), fake()->sentence()],
            'instructions_ar' => ['خطوة أولى.', 'خطوة ثانية.'],
            'starter_html' => '<!DOCTYPE html><html><head><title></title></head><body></body></html>',
            'starter_css' => null,
            'starter_js' => null,
            'tabs' => ['html'],
            'mode' => StageBuild::MODE_DOCUMENT,
            'include_in_site' => false,
            'checks' => [],
        ];
    }

    /**
     * @param  list<string>  $tabs
     */
    public function tabs(array $tabs): static
    {
        return $this->state(['tabs' => $tabs]);
    }

    /**
     * @param  array<string, list<array<string, mixed>>>  $checks
     */
    public function checks(array $checks): static
    {
        return $this->state(['checks' => $checks]);
    }
}
