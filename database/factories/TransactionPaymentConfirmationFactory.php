<?php

namespace Database\Factories;

use App\Enums\PaymentConfirmationDecision;
use App\Models\Admin;
use App\Models\Transaction;
use App\Models\TransactionPaymentConfirmation;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TransactionPaymentConfirmation>
 */
class TransactionPaymentConfirmationFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'transaction_id' => Transaction::factory(),
            'admin_id' => Admin::factory(),
            'admin_name' => 'Admin Serba Jaya',
            'decision' => PaymentConfirmationDecision::Approved,
            'reason' => null,
            'payment_proof_disk' => 'public',
            'payment_proof_path' => 'images/payment-proofs/20000/proof.webp',
        ];
    }

    public function pending(): static
    {
        return $this->state(fn (array $attributes): array => [
            'admin_id' => null,
            'admin_name' => null,
            'decision' => PaymentConfirmationDecision::Pending,
            'reason' => null,
        ]);
    }

    public function rejected(?string $reason = 'Nominal transfer tidak sesuai.'): static
    {
        return $this->state(fn (array $attributes): array => [
            'decision' => PaymentConfirmationDecision::Rejected,
            'reason' => $reason,
        ]);
    }
}
