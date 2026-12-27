<?php

namespace Database\Factories;

use App\Enums\CartFulfillment;
use App\Enums\ShippingMethod;
use App\Enums\TransactionStatus;
use App\Models\Transaction;
use App\Models\TransactionPaymentConfirmation;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Transaction>
 */
class TransactionFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'order_number' => 'SJ-'.fake()->unique()->numerify('########-####'),
            'status' => TransactionStatus::PendingPayment,
            'fulfillment' => CartFulfillment::Delivery,
            'shipping_method' => ShippingMethod::Priority,
            'scheduled_on' => null,
            'shipping_slot_starts_at' => null,
            'recipient_name' => 'Nadia Putri',
            'recipient_phone' => '6281234567890',
            'shipping_address' => 'Jl. Melati No. 12',
            'courier_note' => null,
            'courier_name' => null,
            'courier_phone' => null,
            'latitude' => -0.0263300,
            'longitude' => 109.3425000,
            'pickup_address' => 'Jl. Ahmad Yani, Pontianak',
            'distance_km' => 0,
            'merchandise_total' => 74400,
            'shipping_cost' => 15000,
            'coupon_code' => null,
            'discount_amount' => 0,
            'discount_applied_to' => null,
            'reward_points_used' => 0,
            'reward_discount' => 0,
            'payable_amount' => 89400,
            'payment_deadline_at' => now()->addHour(),
        ];
    }

    public function pendingConfirmation(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => TransactionStatus::PendingConfirmation,
        ])->afterCreating(function (Transaction $transaction): void {
            TransactionPaymentConfirmation::factory()->pending()->create([
                'transaction_id' => $transaction->id,
                'payment_proof_path' => 'images/payment-proofs/'.$transaction->id.'/proof.webp',
            ]);
        });
    }

    public function paymentRejected(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => TransactionStatus::PaymentRejected,
        ])->afterCreating(function (Transaction $transaction): void {
            TransactionPaymentConfirmation::factory()->rejected()->create([
                'transaction_id' => $transaction->id,
                'payment_proof_path' => 'images/payment-proofs/'.$transaction->id.'/proof.webp',
            ]);
        });
    }

    public function paymentConfirmed(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => TransactionStatus::PaymentConfirmed,
        ])->afterCreating(function (Transaction $transaction): void {
            TransactionPaymentConfirmation::factory()->create([
                'transaction_id' => $transaction->id,
                'payment_proof_path' => 'images/payment-proofs/'.$transaction->id.'/proof.webp',
            ]);
        });
    }

    public function shipped(): static
    {
        return $this->paymentConfirmed()->state(fn (array $attributes): array => [
            'status' => TransactionStatus::Shipped,
            'courier_name' => 'Budi Kurir',
            'courier_phone' => '6281234567890',
        ]);
    }

    public function readyForPickup(): static
    {
        return $this->paymentConfirmed()->state(fn (array $attributes): array => [
            'status' => TransactionStatus::ReadyForPickup,
            'fulfillment' => CartFulfillment::Pickup,
            'shipping_method' => null,
        ]);
    }

    public function finished(): static
    {
        return $this->shipped()->state(fn (array $attributes): array => [
            'status' => TransactionStatus::Finished,
        ]);
    }
}
