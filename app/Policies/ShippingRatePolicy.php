<?php

namespace App\Policies;

use App\Models\Admin;
use App\Models\ShippingRate;

class ShippingRatePolicy
{
    public function viewAny(Admin $admin): bool
    {
        return true;
    }

    public function create(Admin $admin): bool
    {
        return true;
    }

    public function update(Admin $admin, ShippingRate $shippingRate): bool
    {
        return true;
    }

    public function delete(Admin $admin, ShippingRate $shippingRate): bool
    {
        return true;
    }
}
