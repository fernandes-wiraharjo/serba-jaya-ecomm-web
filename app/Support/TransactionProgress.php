<?php

namespace App\Support;

use App\Enums\CartFulfillment;
use App\Enums\TransactionStatus;
use App\Models\Transaction;

class TransactionProgress
{
    /**
     * Order lifecycle shown on the admin detail page.
     *
     * @return list<array{key: string, label: string, state: 'done'|'current'|'upcoming'}>
     */
    public function steps(Transaction $transaction): array
    {
        $labels = [
            'waiting_payment' => $transaction->status === TransactionStatus::PaymentRejected
                ? 'Bukti pembayaran ditolak'
                : 'Menunggu pembayaran pembeli',
            'waiting_confirmation' => 'Menunggu konfirmasi admin',
            'payment_confirmed' => 'Pembayaran dikonfirmasi',
            'fulfillment' => $transaction->fulfillment === CartFulfillment::Pickup
                ? 'Siap diambil'
                : 'Pesanan dikirim',
            'finished' => 'Pesanan selesai',
        ];

        $currentIndex = $this->currentIndex($transaction->status);
        $steps = [];
        $index = 0;

        foreach ($labels as $key => $label) {
            $steps[] = [
                'key' => $key,
                'label' => $label,
                'state' => match (true) {
                    $index < $currentIndex => 'done',
                    $index === $currentIndex => 'current',
                    default => 'upcoming',
                },
            ];
            $index++;
        }

        return $steps;
    }

    /**
     * A pending order is still on the first step until payment confirmation exists.
     */
    public function currentIndex(TransactionStatus $status): int
    {
        return match ($status) {
            TransactionStatus::PendingPayment, TransactionStatus::PaymentRejected => 0,
            TransactionStatus::PendingConfirmation => 1,
            TransactionStatus::PaymentConfirmed => 2,
            TransactionStatus::Shipped, TransactionStatus::ReadyForPickup => 3,
            TransactionStatus::Finished => 5,
        };
    }

    public function paymentDeadlinePassed(Transaction $transaction): bool
    {
        return $transaction->status === TransactionStatus::PendingPayment
            && $transaction->payment_deadline_at !== null
            && $transaction->payment_deadline_at->lte(now());
    }
}
