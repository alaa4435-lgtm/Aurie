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
    case ResourceAdded = 'resource_added';
    case ResourceUpdated = 'resource_updated';
    case ResourceDeleted = 'resource_deleted';

    /**
     * The action's name in the interface language (resources/lang/{en,ar}/activity.php).
     */
    public function label(): string
    {
        return __('activity.actions.'.$this->value);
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
            self::GuideUpdated, self::ResourceAdded, self::ResourceUpdated, self::ResourceDeleted,
        ], true);
    }
}
