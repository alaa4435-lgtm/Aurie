<?php

namespace App\Models;

use App\Support\GuideLessonSteps;
use Database\Factories\GuideLessonStructureFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * The code and steps the admin gave one guide lesson (App\Support\GuideLessonSteps); no row = the seeder's own.
 * manual_code: the full code written by hand for the lesson's file (null = built from the steps).
 *
 * @property list<array{0: string, 1: string}> $lines
 * @property list<array{key: string, text_en: string, text_ar: string, mark: string|null, title_en?: string, title_ar?: string}> $steps
 */
class GuideLessonStructure extends Model
{
    /** @use HasFactory<GuideLessonStructureFactory> */
    use HasFactory;

    protected $fillable = ['stage_id', 'lesson_key', 'lines', 'steps', 'manual_code', 'updated_by'];

    protected $casts = ['lines' => 'array', 'steps' => 'array'];

    public function stage(): BelongsTo
    {
        return $this->belongsTo(Stage::class);
    }

    /**
     * @return array{steps: list<string>, lines: list<array{0: string, 1: string}>}
     */
    public function structure(): array
    {
        return ['steps' => array_column($this->steps, 'key'), 'lines' => $this->lines];
    }

    /**
     * @return array<string, array{key: string, text_en: string, text_ar: string, mark: string|null}>
     */
    public function details(): array
    {
        return array_column($this->steps, null, 'key');
    }

    /**
     * The texts (and a note's title) of the admin's own steps and notes; the seeder's steps have theirs in the seeder
     * and guide_text_overrides.
     *
     * @return array<string, list<string|null>>
     */
    public function addedTexts(): array
    {
        $added = array_filter($this->details(), fn (string $key): bool => GuideLessonSteps::isAdded($key), ARRAY_FILTER_USE_KEY);

        return array_map(fn (array $step): array => [$step['text_en'], $step['text_ar'], $step['title_en'] ?? null, $step['title_ar'] ?? null], $added);
    }
}
