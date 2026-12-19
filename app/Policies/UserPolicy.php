<?php

namespace App\Policies;

use App\Models\User;

/**
 * Admin actions on an account (Phase 8): an admin may change a learner's account,
 * never their own and never another admin's.
 */
class UserPolicy
{
    public function suspend(User $admin, User $user): bool
    {
        return $this->manages($admin, $user) && ! $user->isSuspended();
    }

    public function reactivate(User $admin, User $user): bool
    {
        return $this->manages($admin, $user) && $user->isSuspended();
    }

    public function delete(User $admin, User $user): bool
    {
        return $this->manages($admin, $user);
    }

    private function manages(User $admin, User $user): bool
    {
        return $admin->isAdmin() && ! $user->isAdmin() && $admin->isNot($user);
    }
}
