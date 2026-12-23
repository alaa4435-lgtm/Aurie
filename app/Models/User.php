<?php

namespace App\Models;

use App\Support\MailFailure;
use App\Support\Username;
use Illuminate\Auth\Notifications\VerifyEmail as VerifyEmailNotification;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Contracts\Translation\HasLocalePreference;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable implements HasLocalePreference, MustVerifyEmail
{
    use HasFactory, Notifiable;

    protected $fillable = ['name', 'username', 'email', 'locale', 'password', 'avatar', 'bio'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'profile_public' => 'boolean',
        ];
    }

    /**
     * Every account gets a profile username when it is created (registration, Google, seeders, factories).
     */
    protected static function booted(): void
    {
        static::creating(function (User $user) {
            if (blank($user->username)) {
                $user->username = Username::generate($user->name, $user->email);
            }
        });
    }

    /**
     * Sends the "confirm your email" email; a mail-server failure is logged instead of breaking the page
     * (registration, the resend button). The caller checks app(MailFailure::class)->hasFailed().
     */
    public function sendEmailVerificationNotification(): void
    {
        app(MailFailure::class)->attempt(
            fn () => $this->notify(new VerifyEmailNotification),
            'verify email',
            ['user_id' => $this->getKey()],
        );
    }

    /**
     * The language of this user's emails (saved on register and on every language switch).
     */
    public function preferredLocale(): ?string
    {
        return in_array($this->locale, config('app.supported_locales', ['en', 'ar']), true) ? $this->locale : null;
    }

    /**
     * The profile page: /u/{username}.
     */
    public function profileUrl(): string
    {
        return route('profile.show', $this->username);
    }

    /**
     * A learner's profile is seen by its owner always, by others only while public and the account is active.
     */
    public function profileIsVisibleTo(?User $viewer): bool
    {
        // A suspended account is hidden from everyone, its owner included
        if ($this->isSuspended()) {
            return false;
        }

        if ($viewer?->is($this)) {
            return true;
        }

        return $this->isLearner() && $this->profile_public;
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isLearner(): bool
    {
        return $this->role === 'learner';
    }

    /**
     * The home dashboard URL for this user's role.
     */
    public function dashboardUrl(): string
    {
        return $this->isAdmin() ? route('admin.dashboard') : route('learner.dashboard');
    }

    public function isSuspended(): bool
    {
        return $this->status === 'suspended';
    }

    public function activityLogs()
    {
        return $this->hasMany(ActivityLog::class);
    }

    public function projects()
    {
        return $this->hasMany(Project::class);
    }

    /**
     * Stage-completion certificates (one per stage).
     */
    public function certificates(): HasMany
    {
        return $this->hasMany(Certificate::class);
    }

    /**
     * Pictures the learner uploaded for their pages ("My pictures").
     */
    public function pictures(): HasMany
    {
        return $this->hasMany(LearnerPicture::class);
    }

    /**
     * The progress rows of all the user's projects.
     */
    public function stageProgress(): HasManyThrough
    {
        return $this->hasManyThrough(StageProgress::class, Project::class);
    }

    protected function avatarUrl(): Attribute
    {
        return Attribute::get(
            fn () => $this->avatar ? asset('storage/'.$this->avatar) : null
        );
    }

    protected function coverUrl(): Attribute
    {
        return Attribute::get(
            fn () => $this->cover ? asset('storage/'.$this->cover) : null
        );
    }

    protected function initials(): Attribute
    {
        return Attribute::get(
            fn () => mb_strtoupper(mb_substr(trim($this->name), 0, 1))
        );
    }
}
