<?php

namespace App;

enum ActivityAction: string
{
    case UserRegistered = 'user_registered';
    case UserLogin = 'user_login';
    case UserLogout = 'user_logout';
    case EmailVerified = 'email_verified';
    case PasswordReset = 'password_reset';
    case ProjectCreated = 'project_created';
    case ProjectDeleted = 'project_deleted';
    case ProjectPublished = 'project_published';
    case ProjectUnpublished = 'project_unpublished';
    case StageCompleted = 'stage_completed';
    case UserSuspended = 'user_suspended';
    case UserReactivated = 'user_reactivated';
    case UserDeleted = 'user_deleted';
    case GuideUpdated = 'guide_updated';
    case WorkspaceUpdated = 'workspace_updated';
    case ResourceAdded = 'resource_added';
    case ResourceUpdated = 'resource_updated';
    case ResourceDeleted = 'resource_deleted';
    case SettingsUpdated = 'settings_updated';
    case PictureSettingsUpdated = 'picture_settings_updated';
    case PictureAdded = 'picture_added';
    case PictureDeleted = 'picture_deleted';
    case ProfileUpdated = 'profile_updated';

    /**
     * The action's name in the interface language (resources/lang/{en,ar}/activity.php).
     */
    public function label(): string
    {
        return __('activity.actions.'.$this->value);
    }

    /**
     * What happened as a sentence, with :user (who did it) and, on account actions, :target (whose account).
     */
    public function sentence(): string
    {
        return __('activity.sentences.'.$this->value);
    }

    /**
     * The quick filters of the admin activity log. Project and stage events are only under "All".
     *
     * @return array<string, list<self>>
     */
    public static function groups(): array
    {
        return [
            'signins' => [self::UserLogin, self::UserLogout],
            'content' => [self::GuideUpdated, self::WorkspaceUpdated, self::ResourceAdded, self::ResourceUpdated, self::ResourceDeleted, self::SettingsUpdated, self::PictureSettingsUpdated, self::PictureAdded, self::PictureDeleted],
            'accounts' => [
                self::UserRegistered, self::EmailVerified, self::PasswordReset, self::ProfileUpdated,
                self::UserSuspended, self::UserReactivated, self::UserDeleted,
            ],
        ];
    }

    /**
     * The icon's colour in the activity log: green for edits, red for suspending and deleting, else plum.
     */
    public function tone(): string
    {
        return match ($this) {
            self::GuideUpdated, self::WorkspaceUpdated, self::ResourceAdded, self::ResourceUpdated => 'green',
            self::UserSuspended, self::UserDeleted, self::ProjectDeleted, self::ResourceDeleted, self::PictureDeleted => 'red',
            default => 'plum',
        };
    }

    /**
     * The icon's name in x-admin.activity-icon.
     */
    public function icon(): string
    {
        return match ($this) {
            self::UserLogin => 'login',
            self::UserLogout => 'logout',
            self::UserRegistered, self::UserReactivated, self::ProfileUpdated => 'user',
            self::EmailVerified => 'mail',
            self::PasswordReset => 'key',
            self::ProjectCreated => 'folder',
            self::ProjectPublished, self::ProjectUnpublished => 'globe',
            self::StageCompleted => 'check',
            self::UserSuspended => 'ban',
            self::UserDeleted, self::ProjectDeleted, self::ResourceDeleted => 'trash',
            self::GuideUpdated, self::WorkspaceUpdated, self::ResourceAdded, self::ResourceUpdated => 'edit',
            self::SettingsUpdated, self::PictureSettingsUpdated => 'settings',
            self::PictureAdded => 'image',
            self::PictureDeleted => 'trash',
        };
    }

    /**
     * Admin actions on a learner's account: the row belongs to the admin, its description is the learner's email.
     *
     * @return list<self>
     */
    public static function accountActions(): array
    {
        return [self::UserSuspended, self::UserReactivated, self::UserDeleted];
    }

    /**
     * Actions an admin takes from the admin area; the log row belongs to the admin.
     */
    public function isAdminAction(): bool
    {
        return in_array($this, [
            self::UserSuspended, self::UserReactivated, self::UserDeleted,
            self::GuideUpdated, self::WorkspaceUpdated, self::ResourceAdded, self::ResourceUpdated, self::ResourceDeleted,
            self::SettingsUpdated, self::PictureSettingsUpdated, self::PictureAdded, self::PictureDeleted,
        ], true);
    }
}
