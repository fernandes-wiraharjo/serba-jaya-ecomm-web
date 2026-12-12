<?php

namespace App\Policies;

use App\Models\Admin;
use App\Models\GfProduct;

class GfProductPolicy
{
    /**
     * Determine whether an admin can open the GF import page.
     */
    public function viewAny(Admin $admin): bool
    {
        return true;
    }

    /**
     * Determine whether an admin can import a GF export.
     */
    public function create(Admin $admin): bool
    {
        return true;
    }

    /**
     * Determine whether an admin can edit shop details for a product.
     */
    public function update(Admin $admin, GfProduct $product): bool
    {
        return true;
    }
}
