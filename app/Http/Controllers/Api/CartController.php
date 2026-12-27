<?php

namespace App\Http\Controllers\Api;

use App\Enums\CartFulfillment;
use App\Enums\ShippingMethod;
use App\Http\Requests\Api\AddCartItemRequest;
use App\Http\Requests\Api\ApplyCartPointsRequest;
use App\Http\Requests\Api\ApplyCartVoucherRequest;
use App\Http\Requests\Api\CheckoutCartRequest;
use App\Http\Requests\Api\RemoveCartItemRequest;
use App\Http\Requests\Api\UpdateCartItemNoteRequest;
use App\Http\Requests\Api\UpdateCartItemRequest;
use App\Http\Requests\Api\UpdateCartShippingRequest;
use App\Http\Responses\ApiResponse;
use App\Models\Address;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\GfProduct;
use App\Models\User;
use App\Models\Voucher;
use App\Support\CartSummary;
use App\Support\Checkout;
use App\Support\RewardPoints;
use App\Support\ShippingQuote;
use App\Support\ShippingSchedule;
use App\Support\TransactionPayload;
use App\Support\VoucherApplicator;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

#[Group('Cart')]
class CartController extends ApiController
{
    public function __construct(
        private CartSummary $cartSummary,
        private VoucherApplicator $vouchers,
        private ShippingQuote $shipping,
        private ShippingSchedule $schedule,
        private Checkout $checkout,
        private TransactionPayload $payloads,
    ) {}

    /**
     * Return the signed-in buyer's cart.
     *
     * Requires the Sanctum bearer token and the API signature headers.
     * Carts do not expire. `can_checkout` is false while any line asks for more than the live stock, the product is out of stock, the product is no longer active, or a chosen delivery slot can no longer be used. A scheduled slot that has already started, is full, or is no longer valid is removed: `shipping_method` and `shipping_slot` become null, and the buyer picks a slot again. Stock is not reserved. Each line's `available_quantity` is the maximum quantity of that line's unit the buyer can set, already converted from the GF base stock. Each line's `note` is the optional catatan for that product. `discount_applied_to` is the applied voucher `apply_to` value, or null when no current voucher is on the cart.
     * `reward_points_used` is how many points are applied to this cart. Each applied point takes Rp 100 off, returned as `reward_discount`. `total` is the merchandise total before the voucher and point discounts. `shipping_cost` is the selected ongkir, or 0 when no method is chosen or pickup is selected. `shipping_quotes` are the priority and scheduled prices for the address. `reward_points_balance` is the buyer's current point balance. Points stay on the balance until checkout. Delivery uses the straight-line distance from the address pin to the store pin. When `address_id` is omitted, the default address is used. Priority delivery returns `shipping_slot` null because priority is ASAP. Scheduled delivery returns `shipping_slot.id` and `shipping_slot.date` with the slot times. `priority_available` is false when today is a closed day.
     */
    public function show(Request $request): JsonResponse
    {
        return $this->success(
            data: $this->payload($this->cartSummary->forUser($this->buyer($request))),
            message: 'Cart retrieved.',
        );
    }

    /**
     * Add a product to the signed-in buyer's cart.
     *
     * The same product and unit is added to the existing line. `unit` is a GF unit such as PCS or DUS. The request is rejected when the resulting quantity needs more base stock than GF currently has.
     */
    public function add(AddCartItemRequest $request): JsonResponse
    {
        $buyer = $this->buyer($request);
        $product = $this->product((int) $request->validated('product_id'));

        if ($product === null || $product->status !== 'Aktif') {
            return $this->error('The selected product is not available.', 422, [
                'product_id' => ['The selected product is not available.'],
            ]);
        }

        $unit = $this->cartSummary->canonicalUnit($product, (string) $request->validated('unit'));

        if ($unit === null) {
            return $this->error('The selected unit is invalid.', 422, [
                'unit' => ['The selected unit is invalid.'],
            ]);
        }

        $quantity = (int) $request->validated('quantity');

        $cart = DB::transaction(function () use ($buyer, $product, $unit, $quantity): Cart {
            $cart = Cart::query()->firstOrCreate(['user_id' => $buyer->id]);
            $cart = Cart::query()->whereKey($cart->id)->lockForUpdate()->firstOrFail();
            $cart->load($this->lockedRelations());
            $product->load($this->cartSummary->productRelations());

            $item = $cart->items->first(
                fn (CartItem $cartItem): bool => $cartItem->gf_product_id === $product->id && $cartItem->unit === $unit,
            );
            $nextQuantity = $quantity + ($item?->quantity ?? 0);
            $this->assertStock($cart, $product, $unit, $nextQuantity, $item?->id);

            if ($item instanceof CartItem) {
                $item->update(['quantity' => $nextQuantity]);
            } else {
                $cart->items()->create([
                    'gf_product_id' => $product->id,
                    'unit' => $unit,
                    'quantity' => $nextQuantity,
                ]);
            }

            return $cart->refresh();
        });

        return $this->success(
            data: $this->payload($this->cartSummary->fromCart($cart)),
            message: 'Cart updated.',
        );
    }

    /**
     * Change the quantity of one cart line.
     *
     * A line that no longer has enough stock is removed with cart/item/remove. Quantity cannot be set to zero.
     * Send the cart item `id` in the payload.
     */
    public function update(UpdateCartItemRequest $request): JsonResponse
    {
        $cartItem = $this->ownedItem($request, (string) $request->validated('id'));
        $quantity = (int) $request->validated('quantity');

        $cart = DB::transaction(function () use ($cartItem, $quantity): Cart {
            $cart = Cart::query()->whereKey($cartItem->cart_id)->lockForUpdate()->firstOrFail();
            $cart->load($this->lockedRelations());
            $item = $cart->items->firstWhere('id', $cartItem->id);

            if (! $item instanceof CartItem || ! $item->product instanceof GfProduct) {
                abort(404);
            }

            $item->product->loadMissing($this->cartSummary->productRelations());
            $this->assertStock($cart, $item->product, $item->unit, $quantity, $item->id);
            $item->update(['quantity' => $quantity]);

            return $cart->refresh();
        });

        return $this->success(
            data: $this->payload($this->cartSummary->fromCart($cart)),
            message: 'Cart updated.',
        );
    }

    /**
     * Save or clear the note on one cart line.
     *
     * Send the cart item `id` and `note`. A blank note is stored as null. The note may be up to 1000 characters.
     */
    public function note(UpdateCartItemNoteRequest $request): JsonResponse
    {
        $cartItem = $this->ownedItem($request, (string) $request->validated('id'));
        $note = $request->validated('note');

        $cart = DB::transaction(function () use ($cartItem, $note): Cart {
            $cart = Cart::query()->whereKey($cartItem->cart_id)->lockForUpdate()->firstOrFail();
            $cart->load($this->lockedRelations());
            $item = $cart->items->firstWhere('id', $cartItem->id);

            if (! $item instanceof CartItem) {
                abort(404);
            }

            $item->update(['note' => $note]);

            return $cart->refresh();
        });

        return $this->success(
            data: $this->payload($this->cartSummary->fromCart($cart)),
            message: 'Cart updated.',
        );
    }

    /**
     * Remove one or more cart lines.
     *
     * Use this when a line is out of stock or asks for more than the remaining stock. Checkout stays disabled until every remaining line can be fulfilled. Send the cart item ids in `ids`.
     */
    public function remove(RemoveCartItemRequest $request): JsonResponse
    {
        $buyer = $this->buyer($request);
        /** @var list<string> $ids */
        $ids = array_values($request->validated('ids'));

        $cart = DB::transaction(function () use ($buyer, $ids): Cart {
            $cart = Cart::query()->where('user_id', $buyer->id)->lockForUpdate()->first();

            if (! $cart instanceof Cart) {
                abort(404);
            }

            if ($cart->items()->whereIn('id', $ids)->count() !== count($ids)) {
                abort(404);
            }

            $cart->items()->whereIn('id', $ids)->delete();

            return $cart->refresh();
        });

        return $this->success(
            data: $this->payload($this->cartSummary->fromCart($cart)),
            message: 'Cart items removed.',
        );
    }

    /**
     * Apply a voucher to the signed-in buyer's cart.
     *
     * The voucher must be in the current list and eligible for this cart. Applying another voucher replaces the previous one. A shipping voucher needs a selected ongkir greater than 0. A cart voucher can cover merchandise and ongkir.
     */
    public function applyVoucher(ApplyCartVoucherRequest $request): JsonResponse
    {
        $buyer = $this->buyer($request);
        $code = (string) $request->validated('code');
        $voucher = $this->vouchers->findListed($code);

        if (! $voucher instanceof Voucher) {
            return $this->error('The selected voucher is invalid.', 422, [
                'code' => ['The selected voucher is invalid.'],
            ]);
        }

        $cart = DB::transaction(function () use ($buyer, $voucher): Cart {
            $cart = Cart::query()->firstOrCreate(['user_id' => $buyer->id]);
            $cart = Cart::query()->whereKey($cart->id)->lockForUpdate()->firstOrFail();
            $cart->load($this->lockedRelations());
            $summary = $this->cartSummary->fromCart($cart);

            if (! $this->vouchers->isEligible($voucher, $summary)) {
                throw new HttpResponseException(ApiResponse::error('This voucher does not meet the cart requirements.', 422, [
                    'code' => ['This voucher does not meet the cart requirements.'],
                ]));
            }

            $cart->update(['coupon_code' => $voucher->code]);

            return $cart->refresh();
        });

        return $this->success(
            data: $this->payload($this->cartSummary->fromCart($cart)),
            message: 'Voucher applied.',
        );
    }

    /**
     * Remove the voucher from the signed-in buyer's cart.
     *
     * This is the picker's Lepas voucher action. The cart is returned even when no voucher was applied.
     */
    public function removeVoucher(Request $request): JsonResponse
    {
        $buyer = $this->buyer($request);

        $cart = DB::transaction(function () use ($buyer): Cart {
            $cart = Cart::query()->firstOrCreate(['user_id' => $buyer->id]);
            $cart = Cart::query()->whereKey($cart->id)->lockForUpdate()->firstOrFail();
            $cart->update(['coupon_code' => null]);

            return $cart->refresh();
        });

        return $this->success(
            data: $this->payload($this->cartSummary->fromCart($cart)),
            message: 'Voucher removed.',
        );
    }

    /**
     * Apply reward points to the signed-in buyer's cart.
     *
     * Send `points`. One point is worth Rp 100. The points must be within the buyer's balance, and the discount cannot be greater than the cart total after the voucher discount. A remainder below Rp 100 stays payable. The balance is not reduced until checkout.
     */
    public function applyPoints(ApplyCartPointsRequest $request): JsonResponse
    {
        $buyer = $this->buyer($request);
        $points = (int) $request->validated('points');

        $cart = DB::transaction(function () use ($buyer, $points): Cart {
            $lockedBuyer = User::query()->whereKey($buyer->id)->lockForUpdate()->firstOrFail();
            $cart = Cart::query()->where('user_id', $lockedBuyer->id)->lockForUpdate()->first();

            if (! $cart instanceof Cart) {
                throw new HttpResponseException(ApiResponse::error('Add an item to the cart before using reward points.', 422, [
                    'points' => ['Add an item to the cart before using reward points.'],
                ]));
            }

            $cart->load($this->lockedRelations());
            $summary = $this->cartSummary->fromCart($cart);

            if ($summary['items'] === []) {
                throw new HttpResponseException(ApiResponse::error('Add an item to the cart before using reward points.', 422, [
                    'points' => ['Add an item to the cart before using reward points.'],
                ]));
            }

            if ($points > (int) $lockedBuyer->reward_points) {
                throw new HttpResponseException(ApiResponse::error('You do not have enough reward points.', 422, [
                    'points' => ['You do not have enough reward points.'],
                ]));
            }

            if (RewardPoints::discountAmount($points) > max(0, $summary['total'] + $summary['shipping_cost'] - $summary['discount_amount'])) {
                throw new HttpResponseException(ApiResponse::error('Reward points cannot exceed the cart total.', 422, [
                    'points' => ['Reward points cannot exceed the cart total.'],
                ]));
            }

            $cart->update(['reward_points' => $points]);

            return $cart->refresh();
        });

        return $this->success(
            data: $this->payload($this->cartSummary->fromCart($cart)),
            message: 'Cart updated.',
        );
    }

    /**
     * Choose delivery or store pickup for the signed-in buyer's cart.
     *
     * Send `fulfillment` as `delivery` or `pickup`. Delivery also needs `shipping_slot_id` from the slots endpoint: `priority`, or `scheduled_yymmddhhii` such as `scheduled_2612271000`. A full slot stays listed with `available` false and cannot be saved. A closed day stays listed with every slot `available` false and cannot be saved. Priority delivery cannot be saved when today is closed. `address_id` is optional and falls back to the default address. Pickup sets ongkir to 0. Delivery quotes the matching kilometer range from the straight-line distance between the address pin and the store pin.
     */
    public function shipping(UpdateCartShippingRequest $request): JsonResponse
    {
        $buyer = $this->buyer($request);
        $fulfillment = CartFulfillment::from((string) $request->validated('fulfillment'));
        $addressId = $request->validated('address_id');
        $method = null;
        $scheduledOn = null;
        $slotStartsAt = null;

        if ($fulfillment === CartFulfillment::Delivery) {
            $parsed = $this->schedule->parseSlotId((string) $request->validated('shipping_slot_id'));

            if ($parsed === null) {
                return $this->error('The selected shipping slot is invalid.', 422, [
                    'shipping_slot_id' => ['The selected shipping slot is invalid.'],
                ]);
            }

            $method = $parsed['shipping_method'];
            $scheduledOn = $parsed['scheduled_on'];
            $slotStartsAt = $parsed['shipping_slot_starts_at'];
        }

        if (is_string($addressId) && $addressId !== '') {
            $owned = Address::query()
                ->where('user_id', $buyer->id)
                ->whereKey($addressId)
                ->exists();

            if (! $owned) {
                abort(404);
            }
        } else {
            $addressId = null;
        }

        $cart = DB::transaction(function () use ($buyer, $fulfillment, $addressId, $method, $scheduledOn, $slotStartsAt): Cart {
            $cart = Cart::query()->firstOrCreate(['user_id' => $buyer->id]);
            $cart = Cart::query()->whereKey($cart->id)->lockForUpdate()->firstOrFail();
            $cart->load($this->lockedRelations());

            $isScheduled = $fulfillment === CartFulfillment::Delivery
                && $method === ShippingMethod::Scheduled->value;

            $cart->fill([
                'fulfillment' => $fulfillment,
                'address_id' => $fulfillment === CartFulfillment::Delivery ? $addressId : $cart->address_id,
                'shipping_method' => $fulfillment === CartFulfillment::Delivery
                    ? ShippingMethod::from((string) $method)
                    : null,
                'scheduled_on' => $isScheduled ? $scheduledOn : null,
                'shipping_slot_starts_at' => $isScheduled && is_string($slotStartsAt) ? $slotStartsAt.':00' : null,
            ]);

            $quote = $this->shipping->forCart($cart, $buyer);

            if (! $quote['shipping_ready']) {
                throw new HttpResponseException(ApiResponse::error(
                    $this->shippingMessage($quote['shipping_unavailable_reason']),
                    422,
                    [
                        $this->shippingErrorField($quote['shipping_unavailable_reason']) => [
                            $this->shippingMessage($quote['shipping_unavailable_reason']),
                        ],
                    ],
                ));
            }

            if ($fulfillment === CartFulfillment::Delivery) {
                $cart->address_id = $quote['address_id'];
            }

            $cart->save();

            return $cart->refresh();
        });

        return $this->success(
            data: $this->payload($this->cartSummary->fromCart($cart)),
            message: 'Cart updated.',
        );
    }

    /**
     * Create a pending-payment transaction from the signed-in buyer's cart.
     *
     * Requires the Sanctum bearer token and the API signature headers.
     * Send the cart `id` from GET `/user/cart`. Another buyer's cart returns 404. The cart must have items that can be checked out, a ready delivery or pickup choice, and at least one store bank account. An applied voucher is checked again under a lock. If it is expired, not started, fully used, or no longer eligible, checkout returns 422 on `coupon_code` and the buyer must remove the voucher. On success the cart is cleared and the voucher `used_count` is incremented. The response is the payment page: `id` is the buyer-facing order number such as `SJ-20261227-0001`, `created_at` is the order time in Asia/Jakarta, `payable_amount` is the transfer total, `payment_deadline_at` is the earlier of one hour from checkout and the scheduled slot start in Asia/Jakarta, and `bank_accounts` is the current store rekening list. Priority delivery and pickup use the one-hour limit.
     */
    public function checkout(CheckoutCartRequest $request): JsonResponse
    {
        $transaction = $this->checkout->place(
            $this->buyer($request),
            (string) $request->validated('id'),
        );

        return $this->success(
            data: $this->payloads->payment($transaction),
            message: 'Checkout created.',
        );
    }

    /**
     * Remove reward points from the signed-in buyer's cart.
     *
     * The buyer's point balance is unchanged.
     */
    public function removePoints(Request $request): JsonResponse
    {
        $buyer = $this->buyer($request);

        $cart = DB::transaction(function () use ($buyer): ?Cart {
            $cart = Cart::query()->where('user_id', $buyer->id)->lockForUpdate()->first();

            if (! $cart instanceof Cart) {
                return null;
            }

            $cart->update(['reward_points' => 0]);

            return $cart->refresh();
        });

        return $this->success(
            data: $this->payload($cart instanceof Cart
                ? $this->cartSummary->fromCart($cart)
                : $this->cartSummary->forUser($buyer)),
            message: 'Cart updated.',
        );
    }

    private function buyer(Request $request): User
    {
        $user = $request->user();

        if (! $user instanceof User) {
            abort(401);
        }

        return $user;
    }

    private function ownedItem(Request $request, string $id): CartItem
    {
        $cartItem = CartItem::query()->with('cart')->find($id);

        if (! $cartItem instanceof CartItem || $cartItem->cart?->user_id !== $this->buyer($request)->id) {
            abort(404);
        }

        return $cartItem;
    }

    private function product(int $id): ?GfProduct
    {
        return GfProduct::query()->with($this->cartSummary->productRelations())->find($id);
    }

    private function assertStock(Cart $cart, GfProduct $product, string $unit, int $quantity, ?string $ignoreItemId): void
    {
        $locked = GfProduct::query()->whereKey($product->id)->lockForUpdate()->first();

        if (! $locked instanceof GfProduct || $locked->status !== 'Aktif') {
            throw new HttpResponseException(ApiResponse::error('The selected product is not available.', 422, [
                'product_id' => ['The selected product is not available.'],
            ]));
        }

        $locked->load($this->cartSummary->productRelations());
        $conversion = $this->cartSummary->conversion($locked, $unit) ?? 1;
        $needed = $this->cartSummary->neededBaseQuantity($cart, $locked, $ignoreItemId) + ($quantity * $conversion);

        if ($needed > $locked->stock) {
            throw new HttpResponseException(ApiResponse::error('Not enough stock.', 422, [
                'quantity' => ['Not enough stock.'],
            ]));
        }
    }

    /**
     * @param  array{id: string|null, can_checkout: bool, coupon_code: string|null, discount_amount: int, discount_applied_to: string|null, reward_points_used: int, reward_discount: int, reward_points_balance: int, fulfillment: string|null, address_id: string|null, shipping_method: string|null, shipping_slot: array{id: string, date: string, starts_at: string, ends_at: string, label: string}|null, distance_km: float|null, shipping_cost: int, shipping_ready: bool, shipping_quotes: array{priority: int|null, scheduled: int|null}, pickup: array{address: string|null, latitude: float|null, longitude: float|null}, priority_available: bool, items: list<array<string, mixed>>, item_counts: int, total: int}  $summary
     * @return array{id: string|null, can_checkout: bool, coupon_code: string|null, discount_amount: int, discount_applied_to: string|null, reward_points_used: int, reward_discount: int, reward_points_balance: int, fulfillment: string|null, address_id: string|null, shipping_method: string|null, shipping_slot: array{id: string, date: string, starts_at: string, ends_at: string, label: string}|null, distance_km: float|null, shipping_cost: int, shipping_quotes: array{priority: int|null, scheduled: int|null}, priority_available: bool, pickup: array{address: string|null, latitude: float|null, longitude: float|null}, items: list<array{id: string, product_id: int, note: string|null, code: string|null, name: string|null, image_url: string|null, unit: string, quantity: int, available_quantity: int, unit_price: int|null, unit_promo_price: int|null, line_total: int, can_checkout: bool}>, item_counts: int, total: int}
     */
    private function payload(array $summary): array
    {
        return [
            /**
             * @example "01k3examplecart00000000001"
             */
            'id' => $summary['id'],
            /**
             * @example true
             */
            'can_checkout' => $summary['can_checkout'] && ($summary['fulfillment'] === null || $summary['shipping_ready']),
            /**
             * @example null
             */
            'coupon_code' => $summary['coupon_code'],
            /**
             * @example 0
             */
            'discount_amount' => $summary['discount_amount'],
            /**
             * @example null
             */
            'discount_applied_to' => $summary['discount_applied_to'],
            /**
             * @example 10
             */
            'reward_points_used' => $summary['reward_points_used'],
            /**
             * @example 1000
             */
            'reward_discount' => $summary['reward_discount'],
            /**
             * @example 25
             */
            'reward_points_balance' => $summary['reward_points_balance'],
            /**
             * @example "delivery"
             */
            'fulfillment' => $summary['fulfillment'],
            /**
             * @example "01k3exampleaddress00000001"
             */
            'address_id' => $summary['address_id'],
            /**
             * @example "scheduled"
             */
            'shipping_method' => $summary['shipping_method'],
            'shipping_slot' => $summary['shipping_slot'] === null ? null : [
                /**
                 * @example "scheduled_2612271000"
                 */
                'id' => (string) $summary['shipping_slot']['id'],
                /**
                 * @example "2026-12-27"
                 */
                'date' => (string) $summary['shipping_slot']['date'],
                /**
                 * @example "10:00"
                 */
                'starts_at' => (string) $summary['shipping_slot']['starts_at'],
                /**
                 * @example "11:00"
                 */
                'ends_at' => (string) $summary['shipping_slot']['ends_at'],
                /**
                 * @example "10.00–11.00"
                 */
                'label' => (string) $summary['shipping_slot']['label'],
            ],
            /**
             * @example 1.25
             */
            'distance_km' => $summary['distance_km'],
            /**
             * @example 10000
             */
            'shipping_cost' => $summary['shipping_cost'],
            'shipping_quotes' => [
                /**
                 * @example 15000
                 */
                'priority' => $summary['shipping_quotes']['priority'],
                /**
                 * @example 10000
                 */
                'scheduled' => $summary['shipping_quotes']['scheduled'],
            ],
            /**
             * @example true
             */
            'priority_available' => $summary['priority_available'],
            'pickup' => [
                /**
                 * @example "Jl. Ahmad Yani, Pontianak"
                 */
                'address' => $summary['pickup']['address'],
                /**
                 * @example -0.02633
                 */
                'latitude' => $summary['pickup']['latitude'],
                /**
                 * @example 109.3425
                 */
                'longitude' => $summary['pickup']['longitude'],
            ],
            'items' => collect($summary['items'])
                ->map(fn (array $item): array => [
                    /**
                     * @example "01gd4d3tgrrfqeda94gdbtdk5c"
                     */
                    'id' => (string) $item['id'],
                    /**
                     * @example 1
                     */
                    'product_id' => (int) $item['product_id'],
                    /**
                     * @example "tolong pilihkan stok beras yang paling baru"
                     */
                    'note' => $item['note'],
                    /**
                     * @example "SMB0001"
                     */
                    'code' => $item['code'],
                    /**
                     * @example "BERAS PULEN 5 KG"
                     */
                    'name' => $item['name'],
                    /**
                     * @example null
                     */
                    'image_url' => $item['image_url'],
                    /**
                     * @example "PCS"
                     */
                    'unit' => (string) $item['unit'],
                    /**
                     * @example 2
                     */
                    'quantity' => (int) $item['quantity'],
                    /**
                     * @example 415
                     */
                    'available_quantity' => (int) $item['available_quantity'],
                    /**
                     * @example 74400
                     */
                    'unit_price' => $item['unit_price'] === null ? null : (int) $item['unit_price'],
                    /**
                     * @example null
                     */
                    'unit_promo_price' => $item['unit_promo_price'] === null ? null : (int) $item['unit_promo_price'],
                    /**
                     * @example 148800
                     */
                    'line_total' => (int) $item['line_total'],
                    /**
                     * @example true
                     */
                    'can_checkout' => (bool) $item['can_checkout'],
                ])
                ->values()
                ->all(),
            /**
             * @example 2
             */
            'item_counts' => $summary['item_counts'],
            /**
             * @example 148800
             */
            'total' => $summary['total'],
        ];
    }

    /**
     * @return array<int|string, mixed>
     */
    private function lockedRelations(): array
    {
        $relations = [
            'user',
            'address',
            'items.product' => function ($query): void {
                $query->with($this->cartSummary->productRelations());
            },
        ];

        return $relations;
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
            'shipping_method_required' => 'shipping_slot_id',
            'schedule_required', 'schedule_date_invalid', 'store_closed' => 'shipping_slot_id',
            'priority_closed' => 'shipping_slot_id',
            'slot_inactive', 'slot_started', 'slot_full' => 'shipping_slot_id',
            default => 'fulfillment',
        };
    }
}
