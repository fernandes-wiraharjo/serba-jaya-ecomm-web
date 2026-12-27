<?php

namespace App\Support;

use App\Enums\CartFulfillment;
use App\Enums\TransactionStatus;
use App\Models\Transaction;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class TransactionFulfillment
{
    /**
     * Mark a paid order as sent, or ready for pickup.
     */
    public function ship(Transaction $transaction, ?string $courierName, ?string $courierPhone): bool
    {
        return DB::transaction(function () use ($transaction, $courierName, $courierPhone): bool {
            $locked = Transaction::query()->whereKey($transaction->id)->lockForUpdate()->first();

            if (! $locked instanceof Transaction) {
                return false;
            }

            if ($locked->status !== TransactionStatus::PaymentConfirmed) {
                return false;
            }

            $updates = [
                'status' => $locked->fulfillment === CartFulfillment::Pickup
                    ? TransactionStatus::ReadyForPickup
                    : TransactionStatus::Shipped,
            ];

            if ($locked->fulfillment === CartFulfillment::Delivery) {
                if (! Schema::hasColumn('transactions', 'courier_name') || ! Schema::hasColumn('transactions', 'courier_phone')) {
                    return false;
                }

                $updates['courier_name'] = $courierName;
                $updates['courier_phone'] = $courierPhone;
            }

            $locked->update($updates);

            return true;
        });
    }

    /**
     * Mark a sent or ready-for-pickup order as finished.
     */
    public function finish(Transaction $transaction): bool
    {
        return DB::transaction(function () use ($transaction): bool {
            $locked = Transaction::query()->whereKey($transaction->id)->lockForUpdate()->first();

            if (! $locked instanceof Transaction) {
                return false;
            }

            if (! in_array($locked->status, [TransactionStatus::Shipped, TransactionStatus::ReadyForPickup], true)) {
                return false;
            }

            $locked->update([
                'status' => TransactionStatus::Finished,
            ]);

            return true;
        });
    }
}
