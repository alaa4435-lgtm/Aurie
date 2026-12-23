<?php

namespace App\Policies;

use App\Models\LearnerPicture;
use App\Models\User;

/**
 * Only the owner deletes their picture (admins use their own routes in the admin area).
 */
class LearnerPicturePolicy
{
    public function delete(User $user, LearnerPicture $picture): bool
    {
        return $user->id === $picture->user_id;
    }
}
