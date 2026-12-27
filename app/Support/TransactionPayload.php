<?php

namespace App\Support;

use App\Enums\ShippingMethod;
use App\Models\StoreBankAccount;
use App\Models\Transaction;
use App\Models\TransactionItem;
use Carbon\CarbonImmutable;
use DateTimeInterface;
use Illuminate\Support\Facades\Schema;

class TransactionPayload
{
    public function __construct(private ShippingSchedule $schedule) {}

    /**
     * @return array<string, mixed>
     */
    public function summary(Transaction $transaction): array
    {
        return [
            /**
             * @example "SJ-20261227-0001"
             */
            'id' => $transaction->order_number,
            /**
             * @example "SJ-20261227-0001"
             */
            'order_number' => $transaction->order_number,
            /**
             * @example pending_payment
             */
            'status' => $transaction->status->value,
            /**
             * @example "2026-12-27T10:00:00+07:00"
             */
            'created_at' => $this->jakartaTime($transaction->created_at),
            /**
             * @example "2026-12-27T11:00:00+07:00"
             */
            'payment_deadline_at' => $this->jakartaTime($transaction->payment_deadline_at),
            /**
             * @example 89400
             */
            'payable_amount' => $transaction->payable_amount,
            /**
             * @example delivery
             */
            'fulfillment' => $transaction->fulfillment->value,
        ];
    }

    /**
     * Payment page after checkout: order number, created time, payable total, deadline, and store rekening.
     *
     * @return array<string, mixed>
     */
    public function payment(Transaction $transaction): array
    {
        return [
            /**
             * @example "SJ-20261227-0001"
             */
            'id' => $transaction->order_number,
            /**
             * @example "2026-12-27T10:00:00+07:00"
             */
            'created_at' => $this->jakartaTime($transaction->created_at),
            /**
             * @example 89400
             */
            'payable_amount' => $transaction->payable_amount,
            /**
             * @example "2026-12-27T11:00:00+07:00"
             */
            'payment_deadline_at' => $this->jakartaTime($transaction->payment_deadline_at),
            'bank_accounts' => $this->bankAccounts(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function detail(Transaction $transaction): array
    {
        $transaction->loadMissing('items');

        return [
            ...$this->summary($transaction),
            /**
             * @example 74400
             */
            'merchandise_total' => $transaction->merchandise_total,
            /**
             * @example 15000
             */
            'shipping_cost' => $transaction->shipping_cost,
            /**
             * @example null
             */
            'coupon_code' => $transaction->coupon_code,
            /**
             * @example 0
             */
            'discount_amount' => $transaction->discount_amount,
            /**
             * @example null
             */
            'discount_applied_to' => $transaction->discount_applied_to,
            /**
             * @example 0
             */
            'reward_points_used' => $transaction->reward_points_used,
            /**
             * @example 0
             */
            'reward_discount' => $transaction->reward_discount,
            /**
             * @example priority
             */
            'shipping_method' => $transaction->shipping_method?->value,
            'shipping_slot' => $this->slot($transaction),
            /**
             * @example 0
             */
            'distance_km' => $transaction->distance_km,
            'address' => $transaction->fulfillment->value === 'delivery' ? [
                /**
                 * @example "Nadia Putri"
                 */
                'recipient_name' => $transaction->recipient_name,
                /**
                 * @example "6281234567890"
                 */
                'phone' => $transaction->recipient_phone,
                /**
                 * @example "Jl. Melati No. 12"
                 */
                'full_address' => $transaction->shipping_address,
                /**
                 * @example null
                 */
                'courier_note' => $transaction->courier_note,
            ] : null,
            'pickup' => [
                /**
                 * @example "Jl. Ahmad Yani, Pontianak"
                 */
                'address' => $transaction->pickup_address,
            ],
            'items' => $transaction->items
                ->map(fn (TransactionItem $item): array => $this->item($item))
                ->values()
                ->all(),
            'bank_accounts' => $this->bankAccounts(),
            /**
             * @example null
             */
            'payment_proof_url' => $transaction->payment_proof_url,
            /**
             * @example null
             */
            'payment_rejection_reason' => $transaction->paymentRejectionReason(),
            /**
             * @example null
             */
            'courier_name' => Schema::hasColumn('transactions', 'courier_name') ? $transaction->courier_name : null,
            /**
             * @example null
             */
            'courier_phone' => Schema::hasColumn('transactions', 'courier_phone') ? $transaction->courier_phone : null,
        ];
    }

    private function jakartaTime(mixed $time): ?string
    {
        if (! $time instanceof DateTimeInterface) {
            return null;
        }

        return CarbonImmutable::parse($time)->timezone('Asia/Jakarta')->toIso8601String();
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function bankAccounts(): array
    {
        return StoreBankAccount::query()
            ->ordered()
            ->get()
            ->map(fn (StoreBankAccount $account): array => $this->bankAccount($account))
            ->values()
            ->all();
    }

    /**
     * @return array{id: string, date: string, starts_at: string, ends_at: string, label: string}|null
     */
    private function slot(Transaction $transaction): ?array
    {
        if ($transaction->shipping_method !== ShippingMethod::Scheduled) {
            return null;
        }

        $date = $transaction->scheduled_on?->toDateString();
        $startsAt = $transaction->shipping_slot_starts_at !== null
            ? substr((string) $transaction->shipping_slot_starts_at, 0, 5)
            : null;
        $slot = is_string($startsAt) ? $this->schedule->slot($startsAt) : null;

        if (! is_string($date) || ! is_array($slot)) {
            return null;
        }

        return [
            /**
             * @example "scheduled_2612271000"
             */
            'id' => $this->schedule->scheduledSlotId($date, $slot['starts_at']),
            /**
             * @example "2026-12-27"
             */
            'date' => $date,
            /**
             * @example "10:00"
             */
            'starts_at' => $slot['starts_at'],
            /**
             * @example "11:00"
             */
            'ends_at' => $slot['ends_at'],
            /**
             * @example "10.00–11.00"
             */
            'label' => $slot['label'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function item(TransactionItem $item): array
    {
        return [
            /**
             * @example 01k3exampletransactionitem01
             */
            'id' => $item->id,
            /**
             * @example 1
             */
            'product_id' => $item->gf_product_id,
            /**
             * @example "SMB0001"
             */
            'code' => $item->code,
            /**
             * @example "BERAS PULEN 5 KG"
             */
            'name' => $item->name,
            /**
             * @example null
             */
            'image_url' => $item->image_url,
            /**
             * @example PCS
             */
            'unit' => $item->unit,
            /**
             * @example 1
             */
            'quantity' => $item->quantity,
            /**
             * @example 74400
             */
            'unit_price' => $item->unit_price,
            /**
             * @example null
             */
            'unit_promo_price' => $item->unit_promo_price,
            /**
             * @example 74400
             */
            'line_total' => $item->line_total,
            /**
             * @example null
             */
            'note' => $item->note,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function bankAccount(StoreBankAccount $account): array
    {
        return [
            /**
             * @example 1
             */
            'id' => $account->id,
            /**
             * @example "BCA"
             */
            'bank_name' => $account->bank_name,
            /**
             * @example "1234567890"
             */
            'account_number' => $account->account_number,
            /**
             * @example "Serba Jaya"
             */
            'account_name' => $account->account_name,
            /**
             * @example null
             */
            'logo_url' => $account->logo_url,
        ];
    }
}
