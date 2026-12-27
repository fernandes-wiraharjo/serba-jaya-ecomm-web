<?php

namespace App\Support;

use App\Enums\PaymentConfirmationDecision;
use App\Enums\TransactionStatus;
use App\Models\Admin;
use App\Models\Transaction;
use App\Models\TransactionPaymentConfirmation;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

class PaymentConfirmation
{
    public function __construct(private PaymentProofImage $proofs) {}

    /**
     * Store a buyer proof on a confirmation row and move the order to waiting confirmation.
     */
    public function storeProof(Transaction $transaction, UploadedFile $image): Transaction
    {
        return DB::transaction(function () use ($transaction, $image): Transaction {
            $locked = Transaction::query()->whereKey($transaction->id)->lockForUpdate()->first();

            if (! $locked instanceof Transaction) {
                abort(404);
            }

            $pending = $this->pendingConfirmation($locked);
            $stored = $this->proofs->store(
                $image,
                $locked,
                $pending?->payment_proof_disk,
                $pending?->payment_proof_path,
            );

            if ($pending instanceof TransactionPaymentConfirmation) {
                $pending->update([
                    'payment_proof_disk' => $stored['disk'],
                    'payment_proof_path' => $stored['path'],
                ]);
            } else {
                TransactionPaymentConfirmation::query()->create([
                    'transaction_id' => $locked->id,
                    'admin_id' => null,
                    'admin_name' => null,
                    'decision' => PaymentConfirmationDecision::Pending,
                    'reason' => null,
                    'payment_proof_disk' => $stored['disk'],
                    'payment_proof_path' => $stored['path'],
                ]);
            }

            $locked->update([
                'status' => TransactionStatus::PendingConfirmation,
            ]);

            return $locked->refresh();
        });
    }

    /**
     * Record an admin approve or reject on the pending confirmation row.
     *
     * Returns false when the order is not waiting for confirmation or has no proof.
     */
    public function confirm(
        Transaction $transaction,
        Admin $admin,
        PaymentConfirmationDecision $decision,
        ?string $reason = null,
    ): bool {
        return DB::transaction(function () use ($transaction, $admin, $decision, $reason): bool {
            $locked = Transaction::query()->whereKey($transaction->id)->lockForUpdate()->first();

            if (! $locked instanceof Transaction) {
                return false;
            }

            if ($locked->status !== TransactionStatus::PendingConfirmation) {
                return false;
            }

            $pending = $this->pendingConfirmation($locked);

            if (! $pending instanceof TransactionPaymentConfirmation) {
                return false;
            }

            if (! is_string($pending->payment_proof_path) || $pending->payment_proof_path === '') {
                return false;
            }

            $pending->update([
                'admin_id' => $admin->id,
                'admin_name' => $admin->name,
                'decision' => $decision,
                'reason' => $decision === PaymentConfirmationDecision::Rejected ? $reason : null,
            ]);

            $locked->update([
                'status' => $decision === PaymentConfirmationDecision::Approved
                    ? TransactionStatus::PaymentConfirmed
                    : TransactionStatus::PaymentRejected,
            ]);

            return true;
        });
    }

    private function pendingConfirmation(Transaction $transaction): ?TransactionPaymentConfirmation
    {
        return $transaction->paymentConfirmations()
            ->where('decision', PaymentConfirmationDecision::Pending)
            ->first();
    }
}
