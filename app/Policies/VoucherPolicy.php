<?php

namespace App\Policies;

use App\Models\Admin;
use App\Models\Voucher;

class VoucherPolicy
{
    public function viewAny(Admin $admin): bool
    {
        return true;
    }

    public function create(Admin $admin): bool
    {
        return true;
    }

    public function update(Admin $admin, Voucher $voucher): bool
    {
        return true;
    }

    public function delete(Admin $admin, Voucher $voucher): bool
    {
        return true;
    }
}
