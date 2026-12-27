<?php

namespace App\Policies;

use App\Models\Admin;
use App\Models\ShippingClosedDate;

class ShippingClosedDatePolicy
{
    public function viewAny(Admin $admin): bool
    {
        return true;
    }

    public function create(Admin $admin): bool
    {
        return true;
    }

    public function update(Admin $admin, ShippingClosedDate $shippingClosedDate): bool
    {
        return true;
    }

    public function delete(Admin $admin, ShippingClosedDate $shippingClosedDate): bool
    {
        return true;
    }
}
