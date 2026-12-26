<?php

namespace App;

enum ActivityAction: string
{
    case UserRegistered = 'user_registered';
    case UserLogin = 'user_login';
    case UserLoginFailed = 'user_login_failed';
    case UserLogout = 'user_logout';
    case EmailVerified = 'email_verified';
    case PasswordReset = 'password_reset';
    case ProjectCreated = 'project_created';
    case ProjectDeleted = 'project_deleted';
    case ProjectPublished = 'project_published';
    case ProjectUnpublished = 'project_unpublished';
    case GuideCompleted = 'guide_completed';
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
     * The quick filters of the admin activity log.
     *
     * @return array<string, list<self>>
     */
    public static function groups(): array
    {
        return [
            'signins' => [self::UserLogin, self::UserLoginFailed, self::UserLogout],
            'projects' => [self::ProjectCreated, self::ProjectDeleted],
            'stages' => [self::GuideCompleted, self::StageCompleted],
            'websites' => [self::ProjectPublished, self::ProjectUnpublished],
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
            self::UserLoginFailed, self::UserSuspended, self::UserDeleted, self::ProjectDeleted, self::ResourceDeleted, self::PictureDeleted => 'red',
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
            self::GuideCompleted => 'book',
            self::StageCompleted => 'check',
            self::UserSuspended, self::UserLoginFailed => 'ban',
            self::UserDeleted, self::ProjectDeleted, self::ResourceDeleted => 'trash',
            self::GuideUpdated, self::WorkspaceUpdated, self::ResourceAdded, self::ResourceUpdated => 'edit',
            self::SettingsUpdated, self::PictureSettingsUpdated => 'settings',
            self::PictureAdded => 'image',
            self::PictureDeleted => 'trash',
        };
    }

    /**
     * Rows about an account, whose description is that account's email: an admin's action on it (the row belongs to the
     * admin), or a failed login to it (the row belongs to nobody).
     *
     * @return list<self>
     */
    public static function accountActions(): array
    {
        return [self::UserSuspended, self::UserReactivated, self::UserDeleted, self::UserLoginFailed];
    }
}
