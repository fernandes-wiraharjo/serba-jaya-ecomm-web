<?php

namespace App\Policies;

use App\Models\Admin;

class ShippingSettingPolicy
{
    public function update(Admin $admin): bool
    {
        return true;
    }
}
