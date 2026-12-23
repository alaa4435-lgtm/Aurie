<?php

namespace App\Models;

use Database\Factories\CertificateFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A stage-completion certificate: one per learner per stage (the stage's build step), never changed once issued.
 * The texts on it (stage title, project name) are read at display time, so they follow the current language.
 */
class Certificate extends Model
{
    /** @use HasFactory<CertificateFactory> */
    use HasFactory;

    /** How many certificates a learner can pin on their profile. */
    public const MAX_PINNED = 4;

    protected $fillable = ['user_id', 'stage_id', 'project_id', 'code', 'issued_at', 'pinned', 'pinned_at'];

    protected function casts(): array
    {
        return [
            'issued_at' => 'datetime',
            'pinned' => 'boolean',
            'pinned_at' => 'datetime',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'code';
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<Stage, $this>
     */
    public function stage(): BelongsTo
    {
        return $this->belongsTo(Stage::class);
    }

    /**
     * @return BelongsTo<Project, $this>
     */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    /**
     * A new unique code: AUR-<year>-<5 digits>.
     */
    public static function newCode(int $year): string
    {
        do {
            $code = sprintf('AUR-%d-%05d', $year, random_int(0, 99999));
        } while (self::query()->where('code', $code)->exists());

        return $code;
    }

    /**
     * The stage title in the current language.
     */
    public function stageTitle(): string
    {
        return $this->stage->localizedTitle();
    }

    /**
     * The learner's project name; the template name if the project was deleted.
     */
    public function projectName(): ?string
    {
        if ($this->project) {
            return $this->project->title;
        }

        $template = $this->stage->template;

        return $template ? __('catalog.templates.'.$template->slug.'.name') : null;
    }

    /**
     * The issue date in the current language, e.g. "23 December 2026".
     */
    public function issuedOn(): string
    {
        return $this->issued_at->locale(app()->getLocale())->translatedFormat('j F Y');
    }
}
