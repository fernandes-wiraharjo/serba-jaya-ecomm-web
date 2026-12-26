<?php

namespace App\Policies;

use App\Models\Admin;
use App\Models\Banner;

class BannerPolicy
{
    public function viewAny(Admin $admin): bool
    {
        return true;
    }

    public function create(Admin $admin): bool
    {
        return true;
    }

    public function update(Admin $admin, Banner $banner): bool
    {
        return true;
    }

    public function delete(Admin $admin, Banner $banner): bool
    {
        return true;
    }
}
