<?php

namespace App\Policies;

use App\Models\Admin;

class StoreSettingPolicy
{
    public function viewAny(Admin $admin): bool
    {
        return true;
    }

    public function update(Admin $admin): bool
    {
        return true;
    }
}
