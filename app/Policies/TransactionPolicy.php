<?php

namespace App\Policies;

use App\Models\Admin;
use App\Models\Transaction;

class TransactionPolicy
{
    /**
     * Determine whether an admin can list transactions.
     */
    public function viewAny(Admin $admin): bool
    {
        return true;
    }

    /**
     * Determine whether an admin can view this transaction.
     */
    public function view(Admin $admin, Transaction $transaction): bool
    {
        return true;
    }

    /**
     * Determine whether an admin can approve or reject this payment.
     */
    public function confirmPayment(Admin $admin, Transaction $transaction): bool
    {
        return true;
    }

    /**
     * Determine whether an admin can send this order or mark it ready for pickup.
     */
    public function ship(Admin $admin, Transaction $transaction): bool
    {
        return true;
    }

    /**
     * Determine whether an admin can mark this order as finished.
     */
    public function finish(Admin $admin, Transaction $transaction): bool
    {
        return true;
    }
}
