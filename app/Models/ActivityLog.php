<?php

namespace App\Models;

use App\ActivityAction;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ActivityLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'subject_user_id',
        'action',
        'description',
        'ip_address',
        'user_agent',
    ];

    /**
     * English sentences older rows were written with; the action's own label already says the same.
     */
    private const LEGACY_SENTENCES = [
        'New user account was registered.',
        'User successfully logged in.',
        'User logged out.',
        'Email address was verified.',
        'Password was reset.',
    ];

    /**
     * English prefixes older rows put before the project title.
     */
    private const LEGACY_PREFIXES = ['Created project: ', 'Deleted project: ', 'Published project: ', 'Stopped sharing project: '];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * The account an admin action was about (suspended, reactivated, deleted); null for other rows,
     * and once that account is deleted (the description still holds its email).
     *
     * @return BelongsTo<User, $this>
     */
    public function subjectUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'subject_user_id');
    }

    /**
     * Rows by the user, plus the admin rows about their account (suspended, reactivated, deleted).
     *
     * @param  Builder<ActivityLog>  $query
     */
    public function scopeInvolving(Builder $query, User $user): void
    {
        $query->where(fn (Builder $rows) => $rows
            ->where('user_id', $user->id)
            ->orWhere('subject_user_id', $user->id)
            // Older rows have no subject yet: their description is the account's email
            ->orWhere(fn (Builder $about) => $about
                ->whereIn('action', array_map(fn (ActivityAction $action) => $action->value, ActivityAction::accountActions()))
                ->where('description', $user->email)));
    }

    /**
     * The details to show: data only (a title or an email). Older rows' English sentences are left out
     * and their English prefixes removed, so every row reads right in both languages.
     */
    public function details(): ?string
    {
        return $this->withLocalizedStage($this->storedDetails());
    }

    /**
     * Rows keep the stage's stored (English) title; in another language its own title is shown instead.
     * It stands last after the project ("My site · Footer") and first on content edits ("Footer · MDN").
     */
    private function withLocalizedStage(?string $details): ?string
    {
        $action = ActivityAction::tryFrom($this->action);
        $isLast = in_array($action, [ActivityAction::GuideCompleted, ActivityAction::StageCompleted], true);
        $isFirst = in_array($action, [
            ActivityAction::GuideUpdated, ActivityAction::WorkspaceUpdated,
            ActivityAction::ResourceAdded, ActivityAction::ResourceUpdated, ActivityAction::ResourceDeleted,
        ], true);

        if ($details === null || app()->isLocale('en') || ! ($isLast || $isFirst)) {
            return $details;
        }

        $parts = explode(' · ', $details);
        $place = $isLast ? array_key_last($parts) : 0;
        $parts[$place] = Stage::localizedTitles()[$parts[$place]] ?? $parts[$place];

        return implode(' · ', $parts);
    }

    private function storedDetails(): ?string
    {
        $description = $this->description;

        if ($description === null || in_array($description, self::LEGACY_SENTENCES, true)) {
            return null;
        }

        foreach (self::LEGACY_PREFIXES as $prefix) {
            if (str_starts_with($description, $prefix)) {
                return substr($description, strlen($prefix));
            }
        }

        return $description;
    }
}
