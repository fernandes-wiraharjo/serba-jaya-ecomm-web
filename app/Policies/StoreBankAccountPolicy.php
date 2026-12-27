<?php

namespace App\Policies;

use App\Models\Admin;
use App\Models\StoreBankAccount;

class StoreBankAccountPolicy
{
    public function viewAny(Admin $admin): bool
    {
        return true;
    }

    public function create(Admin $admin): bool
    {
        return true;
    }

    public function update(Admin $admin, StoreBankAccount $storeBankAccount): bool
    {
        return true;
    }

    public function delete(Admin $admin, StoreBankAccount $storeBankAccount): bool
    {
        return true;
    }
}
