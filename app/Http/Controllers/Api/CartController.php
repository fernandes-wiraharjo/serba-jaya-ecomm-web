<?php

namespace App\Http\Controllers\Api;

use App\Http\Requests\Api\AddCartItemRequest;
use App\Http\Requests\Api\ApplyCartPointsRequest;
use App\Http\Requests\Api\ApplyCartVoucherRequest;
use App\Http\Requests\Api\RemoveCartItemRequest;
use App\Http\Requests\Api\UpdateCartItemNoteRequest;
use App\Http\Requests\Api\UpdateCartItemRequest;
use App\Http\Responses\ApiResponse;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\GfProduct;
use App\Models\User;
use App\Models\Voucher;
use App\Support\CartSummary;
use App\Support\RewardPoints;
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
    ) {}

    /**
     * Return the signed-in buyer's cart.
     *
     * Requires the Sanctum bearer token and the API signature headers.
     * Carts do not expire. `can_checkout` is false while any line asks for more than the live stock, the product is out of stock, or the product is no longer active. The buyer removes that line before checkout can be enabled. Stock is not reserved. Each line's `available_quantity` is the maximum quantity of that line's unit the buyer can set, already converted from the GF base stock. Each line's `note` is the optional catatan for that product. `discount_applied_to` is the applied voucher `apply_to` value, or null when no current voucher is on the cart.
     * `reward_points_used` is how many points are applied to this cart. Each applied point takes Rp 100 off, returned as `reward_discount`. `total` is the merchandise total before the voucher and point discounts. `reward_points_balance` is the buyer's current point balance. Points stay on the balance until checkout.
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
     * The voucher must be in the current list and eligible for this cart. Applying another voucher replaces the previous one. Shipping is not on the cart yet, so a shipping voucher is stored with `discount_amount` 0.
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

            if (RewardPoints::discountAmount($points) > max(0, $summary['total'] - $summary['discount_amount'])) {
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
     * @param  array{can_checkout: bool, coupon_code: string|null, discount_amount: int, discount_applied_to: string|null, reward_points_used: int, reward_discount: int, reward_points_balance: int, items: list<array<string, mixed>>, item_counts: int, total: int}  $summary
     * @return array{can_checkout: bool, coupon_code: string|null, discount_amount: int, discount_applied_to: string|null, reward_points_used: int, reward_discount: int, reward_points_balance: int, items: list<array{id: string, product_id: int, note: string|null, code: string|null, name: string|null, image_url: string|null, unit: string, quantity: int, available_quantity: int, unit_price: int|null, unit_promo_price: int|null, line_total: int, can_checkout: bool}>, item_counts: int, total: int}
     */
    private function payload(array $summary): array
    {
        return [
            /**
             * @example true
             */
            'can_checkout' => $summary['can_checkout'],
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
        return [
            'user',
            'items.product' => function ($query): void {
                $query->with($this->cartSummary->productRelations());
            },
        ];
    }
}
