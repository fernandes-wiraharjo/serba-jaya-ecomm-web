<?php

namespace App\Support;

use App\Enums\CartFulfillment;
use App\Enums\ShippingMethod;
use App\Enums\TransactionStatus;
use App\Http\Responses\ApiResponse;
use App\Models\Address;
use App\Models\Cart;
use App\Models\ShippingSetting;
use App\Models\StoreBankAccount;
use App\Models\Transaction;
use App\Models\User;
use App\Models\Voucher;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class Checkout
{
    public function __construct(
        private CartSummary $cartSummary,
        private ShippingSchedule $schedule,
        private AddressBook $addresses,
        private VoucherApplicator $vouchers,
    ) {}

    public function place(User $buyer, string $cartId): Transaction
    {
        return DB::transaction(function () use ($buyer, $cartId): Transaction {
            $lockedBuyer = User::query()->whereKey($buyer->id)->lockForUpdate()->firstOrFail();
            $cart = Cart::query()
                ->where('user_id', $lockedBuyer->id)
                ->whereKey($cartId)
                ->lockForUpdate()
                ->first();

            if (! $cart instanceof Cart) {
                abort(404);
            }

            $cart->load([
                'user',
                'items.product' => function ($query): void {
                    $query->with($this->cartSummary->productRelations());
                },
            ]);

            if (Schema::hasTable('shipping_settings')) {
                ShippingSetting::query()->lockForUpdate()->first();
            }

            $lockedVoucher = $this->lockAppliedVoucher($cart);
            $summary = $this->cartSummary->fromCart($cart);

            if ($cart->items->isEmpty()) {
                throw new HttpResponseException(ApiResponse::error('The cart is empty.', 422, [
                    'cart' => ['The cart is empty.'],
                ]));
            }

            if (! $summary['can_checkout']) {
                throw new HttpResponseException(ApiResponse::error('This cart cannot be checked out.', 422, [
                    'cart' => ['This cart cannot be checked out.'],
                ]));
            }

            if (! $summary['shipping_ready']) {
                throw new HttpResponseException(ApiResponse::error(
                    $this->shippingMessage($summary['shipping_unavailable_reason']),
                    422,
                    [
                        $this->shippingErrorField($summary['shipping_unavailable_reason']) => [
                            $this->shippingMessage($summary['shipping_unavailable_reason']),
                        ],
                    ],
                ));
            }

            if (! StoreBankAccount::query()->exists()) {
                throw new HttpResponseException(ApiResponse::error('The store bank account is not configured.', 422, [
                    'bank_accounts' => ['The store bank account is not configured.'],
                ]));
            }

            $fulfillment = CartFulfillment::from((string) $summary['fulfillment']);
            $method = is_string($summary['shipping_method'])
                ? ShippingMethod::from($summary['shipping_method'])
                : null;
            $slot = $summary['shipping_slot'];
            $scheduledOn = is_array($slot) ? $slot['date'] : null;
            $startsAt = is_array($slot) ? $slot['starts_at'] : null;

            if ($method === ShippingMethod::Scheduled && is_string($scheduledOn) && is_string($startsAt)) {
                $rejection = $this->schedule->rejection($cart, $startsAt, $scheduledOn);

                if (is_string($rejection)) {
                    throw new HttpResponseException(ApiResponse::error(
                        $this->shippingMessage($rejection),
                        422,
                        [
                            'shipping_slot_id' => [$this->shippingMessage($rejection)],
                        ],
                    ));
                }
            }

            $deadline = $this->schedule->paymentDeadline($scheduledOn, $startsAt);

            if ($deadline->lessThanOrEqualTo($this->schedule->shopNow())) {
                throw new HttpResponseException(ApiResponse::error('The payment window for this order has closed.', 422, [
                    'shipping_slot_id' => ['The payment window for this order has closed.'],
                ]));
            }

            $summary = $this->summaryWithLockedVoucher($cart, $lockedBuyer, $summary, $lockedVoucher);

            $address = $fulfillment === CartFulfillment::Delivery && is_string($summary['address_id'])
                ? Address::query()
                    ->with(['province', 'city', 'district', 'village'])
                    ->where('user_id', $lockedBuyer->id)
                    ->whereKey($summary['address_id'])
                    ->first()
                : null;
            $addressPayload = $address instanceof Address ? $this->addresses->payload($address) : null;
            $payable = max(0, $summary['total'] + $summary['shipping_cost'] - $summary['discount_amount'] - $summary['reward_discount']);

            $transaction = Transaction::query()->create([
                'user_id' => $lockedBuyer->id,
                'order_number' => $this->nextOrderNumber(),
                'status' => TransactionStatus::PendingPayment,
                'fulfillment' => $fulfillment,
                'shipping_method' => $method,
                'scheduled_on' => $scheduledOn,
                'shipping_slot_starts_at' => is_string($startsAt) ? $startsAt.':00' : null,
                'recipient_name' => $addressPayload['recipient_name'] ?? null,
                'recipient_phone' => $addressPayload['phone'] ?? null,
                'shipping_address' => $addressPayload['full_address'] ?? null,
                'courier_note' => $addressPayload['courier_note'] ?? null,
                'latitude' => $addressPayload['latitude'] ?? null,
                'longitude' => $addressPayload['longitude'] ?? null,
                'pickup_address' => $summary['pickup']['address'],
                'distance_km' => $summary['distance_km'],
                'merchandise_total' => $summary['total'],
                'shipping_cost' => $summary['shipping_cost'],
                'coupon_code' => $summary['discount_amount'] > 0 ? $summary['coupon_code'] : null,
                'discount_amount' => $summary['discount_amount'],
                'discount_applied_to' => $summary['discount_applied_to'],
                'reward_points_used' => $summary['reward_points_used'],
                'reward_discount' => $summary['reward_discount'],
                'payable_amount' => $payable,
                'payment_deadline_at' => $deadline->utc()->format('Y-m-d H:i:s'),
            ]);

            foreach ($summary['items'] as $item) {
                $transaction->items()->create([
                    'gf_product_id' => $item['product_id'],
                    'code' => $item['code'],
                    'name' => $item['name'] ?? '',
                    'image_url' => $item['image_url'],
                    'unit' => $item['unit'],
                    'quantity' => $item['quantity'],
                    'unit_price' => $item['unit_price'] ?? 0,
                    'unit_promo_price' => $item['unit_promo_price'],
                    'line_total' => $item['line_total'],
                    'note' => $item['note'],
                ]);
            }

            if ($summary['reward_points_used'] > 0) {
                $lockedBuyer->decrement('reward_points', $summary['reward_points_used']);
            }

            if ($lockedVoucher instanceof Voucher) {
                $lockedVoucher->increment('used_count');
            }

            $cart->items()->delete();
            $cart->update([
                'coupon_code' => null,
                'reward_points' => 0,
                'fulfillment' => null,
                'address_id' => null,
                'shipping_method' => null,
                'scheduled_on' => null,
                'shipping_slot_starts_at' => null,
            ]);

            return $transaction->refresh()->load('items');
        });
    }

    /**
     * Lock the cart voucher so quota and dates are checked against the current row.
     */
    private function lockAppliedVoucher(Cart $cart): ?Voucher
    {
        if (! is_string($cart->coupon_code) || $cart->coupon_code === '') {
            return null;
        }

        return Voucher::query()
            ->with(['products:id', 'categories'])
            ->whereKey($cart->coupon_code)
            ->lockForUpdate()
            ->first();
    }

    /**
     * Keep the locked voucher on the checkout totals, or reject it so the buyer can remove it.
     *
     * @param  array<string, mixed>  $summary
     * @return array<string, mixed>
     */
    private function summaryWithLockedVoucher(Cart $cart, User $buyer, array $summary, ?Voucher $voucher): array
    {
        if (! is_string($cart->coupon_code) || $cart->coupon_code === '') {
            return $summary;
        }

        if (! $voucher instanceof Voucher || ! $this->vouchers->isListed($voucher) || ! $this->vouchers->isEligible($voucher, $summary)) {
            $this->rejectUnusableVoucher();
        }

        $discount = $this->vouchers->discountAmount($summary, $voucher);

        if ($discount < 1) {
            $this->rejectUnusableVoucher();
        }

        $summary['coupon_code'] = $voucher->code;
        $summary['discount_amount'] = $discount;
        $summary['discount_applied_to'] = $voucher->apply_to->value;

        $payable = max(0, $summary['total'] + $summary['shipping_cost'] - $discount);
        $applied = $this->cartSummary->usablePoints($cart, $payable, (int) $buyer->reward_points);
        $summary['reward_points_used'] = $applied;
        $summary['reward_discount'] = RewardPoints::discountAmount($applied);

        return $summary;
    }

    private function rejectUnusableVoucher(): never
    {
        throw new HttpResponseException(ApiResponse::error(
            'The voucher can no longer be used. Remove it before checkout.',
            422,
            [
                'coupon_code' => ['The voucher can no longer be used. Remove it before checkout.'],
            ],
        ));
    }

    private function nextOrderNumber(): string
    {
        $prefix = 'SJ-'.$this->schedule->shopNow()->format('Ymd').'-';
        $latest = Transaction::query()
            ->where('order_number', 'like', $prefix.'%')
            ->lockForUpdate()
            ->orderByDesc('order_number')
            ->value('order_number');

        $sequence = is_string($latest) ? ((int) substr($latest, -4)) + 1 : 1;

        return $prefix.str_pad((string) $sequence, 4, '0', STR_PAD_LEFT);
    }

    private function shippingMessage(?string $reason): string
    {
        return match ($reason) {
            'store_location_missing' => 'The store location is not configured.',
            'address_required' => 'The delivery address is required.',
            'address_coordinates_missing' => 'The delivery address needs a map pin.',
            'out_of_range' => 'This address is outside the delivery range.',
            'shipping_method_required' => 'The shipping slot is required.',
            'schedule_required' => 'The shipping slot is required.',
            'schedule_date_invalid' => 'The selected delivery date is invalid.',
            'slot_inactive' => 'The selected shipping slot is invalid.',
            'slot_started' => 'This shipping slot has already started.',
            'slot_full' => 'This shipping slot is full.',
            'store_closed' => 'The store is closed on the selected delivery date.',
            'priority_closed' => 'Priority delivery is unavailable because the store is closed today.',
            default => 'Shipping is not available for this cart.',
        };
    }

    private function shippingErrorField(?string $reason): string
    {
        return match ($reason) {
            'address_required', 'address_coordinates_missing', 'out_of_range' => 'address_id',
            'shipping_method_required', 'schedule_required', 'schedule_date_invalid', 'store_closed', 'priority_closed', 'slot_inactive', 'slot_started', 'slot_full' => 'shipping_slot_id',
            default => 'fulfillment',
        };
    }
}
