<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Admin;
use App\Models\User;

class UserPolicy
{
    /**
     * Determine whether an admin can list app users.
     */
    public function viewAny(Admin $admin): bool
    {
        return true;
    }

    /**
     * Determine whether an admin can view this user's details.
     */
    public function view(Admin $admin, User $user): bool
    {
        return true;
    }

    /**
     * Determine whether an admin can upgrade this user to marketing.
     */
    public function upgrade(Admin $admin, User $user): bool
    {
        return $user->role === UserRole::Reguler;
    }
}
