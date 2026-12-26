<?php

namespace App\Policies;

use App\Models\Admin;
use App\Models\Wilayah;

class WilayahPolicy
{
    public function viewAny(Admin $admin): bool
    {
        return true;
    }

    public function update(Admin $admin, Wilayah $wilayah): bool
    {
        return true;
    }

    public function sync(Admin $admin): bool
    {
        return true;
    }
}
