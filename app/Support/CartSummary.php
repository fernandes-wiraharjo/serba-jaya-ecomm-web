<?php

namespace App\Support;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\GfProduct;
use App\Models\GfProductPromoPrice;
use App\Models\GfProductSalePrice;
use App\Models\GfProductUnit;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;

class CartSummary
{
    public function __construct(
        private VoucherApplicator $vouchers,
        private ShippingQuote $shipping,
    ) {}

    /**
     * Build the signed-in buyer's cart, including live stock and checkout flags.
     *
     * @return array{id: string|null, can_checkout: bool, coupon_code: string|null, discount_amount: int, discount_applied_to: string|null, reward_points_used: int, reward_discount: int, reward_points_balance: int, fulfillment: string|null, address_id: string|null, shipping_method: string|null, distance_km: float|null, shipping_cost: int, shipping_ready: bool, shipping_quotes: array{priority: int|null, scheduled: int|null}, shipping_unavailable_reason: string|null, pickup: array{address: string|null, latitude: float|null, longitude: float|null}, items: list<array<string, mixed>>, item_counts: int, total: int}
     */
    public function forUser(User $user): array
    {
        $cart = $user->cart()->with($this->itemRelations())->first();

        if (! $cart instanceof Cart) {
            $shipping = $this->shipping->forCart(null, $user);

            return [
                'id' => null,
                'can_checkout' => false,
                'coupon_code' => null,
                'discount_amount' => 0,
                'discount_applied_to' => null,
                'reward_points_used' => 0,
                'reward_discount' => 0,
                'reward_points_balance' => (int) $user->reward_points,
                'fulfillment' => $shipping['fulfillment'],
                'address_id' => $shipping['address_id'],
                'shipping_method' => $shipping['shipping_method'],
                'shipping_slot' => $shipping['shipping_slot'],
                'distance_km' => $shipping['distance_km'],
                'shipping_cost' => $shipping['shipping_cost'],
                'shipping_ready' => $shipping['shipping_ready'],
                'shipping_quotes' => $shipping['shipping_quotes'],
                'shipping_unavailable_reason' => $shipping['shipping_unavailable_reason'],
                'pickup' => $shipping['pickup'],
                'priority_available' => $shipping['priority_available'],
                'items' => [],
                'item_counts' => 0,
                'total' => 0,
            ];
        }

        return $this->fromCart($cart);
    }

    /**
     * @return array{id: string, can_checkout: bool, coupon_code: string|null, discount_amount: int, discount_applied_to: string|null, reward_points_used: int, reward_discount: int, reward_points_balance: int, fulfillment: string|null, address_id: string|null, shipping_method: string|null, distance_km: float|null, shipping_cost: int, shipping_ready: bool, shipping_quotes: array{priority: int|null, scheduled: int|null}, shipping_unavailable_reason: string|null, pickup: array{address: string|null, latitude: float|null, longitude: float|null}, items: list<array<string, mixed>>, item_counts: int, total: int}
     */
    public function fromCart(Cart $cart): array
    {
        $cart->loadMissing($this->itemRelations());

        $neededByProduct = $this->neededBaseQuantityByProduct($cart->items);
        $items = [];
        $itemCounts = 0;
        $total = 0;
        $canCheckout = $cart->items->isNotEmpty();

        foreach ($cart->items as $item) {
            $line = $this->line($item, $neededByProduct);
            $items[] = $line;
            $itemCounts += $line['quantity'];
            $total += $line['line_total'];

            if (! $line['can_checkout']) {
                $canCheckout = false;
            }
        }

        $buyer = $cart->user;
        $shipping = $buyer instanceof User
            ? $this->shipping->forCart($cart, $buyer)
            : $this->shipping->forCart($cart, $cart->user()->firstOrFail());
        $shipping = $this->withoutStartedSlot($cart, $shipping);

        $summary = [
            'id' => $cart->id,
            'can_checkout' => $canCheckout,
            'coupon_code' => $cart->coupon_code,
            'items' => $items,
            'item_counts' => $itemCounts,
            'total' => $total,
            'fulfillment' => $shipping['fulfillment'],
            'address_id' => $shipping['address_id'],
            'shipping_method' => $shipping['shipping_method'],
            'shipping_slot' => $shipping['shipping_slot'],
            'distance_km' => $shipping['distance_km'],
            'shipping_cost' => $shipping['shipping_cost'],
            'shipping_ready' => $shipping['shipping_ready'],
            'shipping_quotes' => $shipping['shipping_quotes'],
            'shipping_unavailable_reason' => $shipping['shipping_unavailable_reason'],
            'pickup' => $shipping['pickup'],
            'priority_available' => $shipping['priority_available'],
        ];

        $voucher = $this->vouchers->appliedVoucher($summary);
        $summary['discount_amount'] = $this->vouchers->discountAmount($summary, $voucher);
        $summary['discount_applied_to'] = $voucher?->apply_to->value;

        $balance = (int) ($cart->user?->reward_points ?? 0);
        $payable = max(0, $total + $summary['shipping_cost'] - $summary['discount_amount']);
        $applied = $this->usablePoints($cart, $payable, $balance);
        $summary['reward_points_used'] = $applied;
        $summary['reward_discount'] = RewardPoints::discountAmount($applied);
        $summary['reward_points_balance'] = $balance;

        return $summary;
    }

    /**
     * A scheduled slot that has already started is no longer a choice. Clear it so the cart asks for another slot.
     *
     * @param  array{fulfillment: string|null, address_id: string|null, shipping_method: string|null, shipping_slot: array{id: string, date: string, starts_at: string, ends_at: string, label: string}|null, distance_km: float|null, shipping_cost: int, shipping_ready: bool, shipping_quotes: array{priority: int|null, scheduled: int|null}, shipping_unavailable_reason: string|null, pickup: array{address: string|null, latitude: float|null, longitude: float|null}, priority_available: bool}  $shipping
     * @return array{fulfillment: string|null, address_id: string|null, shipping_method: string|null, shipping_slot: array{id: string, date: string, starts_at: string, ends_at: string, label: string}|null, distance_km: float|null, shipping_cost: int, shipping_ready: bool, shipping_quotes: array{priority: int|null, scheduled: int|null}, shipping_unavailable_reason: string|null, pickup: array{address: string|null, latitude: float|null, longitude: float|null}, priority_available: bool}
     */
    private function withoutStartedSlot(Cart $cart, array $shipping): array
    {
        if ($shipping['shipping_unavailable_reason'] !== 'slot_started') {
            return $shipping;
        }

        $cart->update([
            'shipping_method' => null,
            'scheduled_on' => null,
            'shipping_slot_starts_at' => null,
        ]);

        $shipping['shipping_method'] = null;
        $shipping['shipping_slot'] = null;
        $shipping['shipping_cost'] = 0;
        $shipping['shipping_ready'] = false;
        $shipping['shipping_unavailable_reason'] = 'shipping_method_required';

        return $shipping;
    }

    /**
     * Keep the stored redemption within the buyer's balance and the amount left after the voucher discount.
     */
    public function usablePoints(Cart $cart, int $payable, int $balance): int
    {
        $applied = min(
            max(0, (int) $cart->reward_points),
            max(0, $balance),
            RewardPoints::pointsForAmount($payable),
        );

        if ($applied !== (int) $cart->reward_points) {
            $cart->update(['reward_points' => $applied]);
        }

        return $applied;
    }

    public function conversion(GfProduct $product, string $unit): ?int
    {
        $matched = $product->units->first(
            fn (GfProductUnit $productUnit): bool => strcasecmp($productUnit->name, $unit) === 0,
        );

        if ($matched instanceof GfProductUnit) {
            return max(1, $matched->conversion);
        }

        if ($product->base_unit !== '' && strcasecmp($product->base_unit, $unit) === 0) {
            return 1;
        }

        return null;
    }

    public function canonicalUnit(GfProduct $product, string $unit): ?string
    {
        $matched = $product->units->first(
            fn (GfProductUnit $productUnit): bool => strcasecmp($productUnit->name, $unit) === 0,
        );

        if ($matched instanceof GfProductUnit) {
            return $matched->name;
        }

        if ($product->base_unit !== '' && strcasecmp($product->base_unit, $unit) === 0) {
            return $product->base_unit;
        }

        return null;
    }

    public function neededBaseQuantity(Cart $cart, GfProduct $product, ?string $ignoreItemId = null): int
    {
        $needed = 0;

        foreach ($cart->items as $item) {
            if ($ignoreItemId !== null && $item->id === $ignoreItemId) {
                continue;
            }

            if ($item->gf_product_id !== $product->id) {
                continue;
            }

            $conversion = $this->conversion($product, $item->unit) ?? 1;
            $needed += $item->quantity * $conversion;
        }

        return $needed;
    }

    /**
     * @return array<int, string>
     */
    public function productRelations(): array
    {
        $relations = [
            'detail',
            'units',
            'salePrices' => function ($query): void {
                $query->whereIn('level', [1, 2]);
            },
        ];

        if (Schema::hasTable('gf_product_promo_prices')) {
            $relations['promoPrices'] = function ($query): void {
                $query->whereIn('level', [1, 2]);
            };
        }

        return $relations;
    }

    /**
     * @return array<int|string, mixed>
     */
    private function itemRelations(): array
    {
        $relations = [
            'user',
            'address',
            'items.product' => function ($query): void {
                $query->with($this->productRelations());
            },
        ];

        return $relations;
    }

    /**
     * @param  Collection<int, CartItem>  $items
     * @return array<int, int>
     */
    private function neededBaseQuantityByProduct(Collection $items): array
    {
        $needed = [];

        foreach ($items as $item) {
            $product = $item->product;
            $conversion = $product instanceof GfProduct
                ? ($this->conversion($product, $item->unit) ?? 1)
                : 1;

            $needed[$item->gf_product_id] = ($needed[$item->gf_product_id] ?? 0) + ($item->quantity * $conversion);
        }

        return $needed;
    }

    /**
     * @param  array<int, int>  $neededByProduct
     * @return array<string, mixed>
     */
    private function line(CartItem $item, array $neededByProduct): array
    {
        $product = $item->product;
        $unitPrice = null;
        $promoPrice = null;
        $stock = 0;
        $availableQuantity = 0;
        $lineCanCheckout = false;
        $conversion = 1;

        if ($product instanceof GfProduct) {
            $resolvedConversion = $this->conversion($product, $item->unit);
            $conversion = $resolvedConversion ?? 1;
            $level = $this->priceLevel($product, $item->unit);
            $unitPrice = $this->priceAmount($product, $level);
            $promoPrice = $this->promoAmount($product, $level);
            $stock = $product->stock;
            $needed = $neededByProduct[$product->id] ?? ($item->quantity * $conversion);
            $remaining = max(0, $stock - ($needed - ($item->quantity * $conversion)));
            $availableQuantity = intdiv($remaining, $conversion);
            $lineCanCheckout = $product->status === 'Aktif'
                && $resolvedConversion !== null
                && $stock > 0
                && $needed <= $stock;
        }

        $charged = $promoPrice ?? $unitPrice ?? 0;

        return [
            'id' => $item->id,
            'product_id' => $item->gf_product_id,
            'note' => $item->note,
            'code' => $product?->code,
            'name' => $product?->name,
            'image_url' => $product?->detail?->image_url,
            'unit' => $item->unit,
            'quantity' => $item->quantity,
            'available_quantity' => $availableQuantity,
            'unit_price' => $unitPrice,
            'unit_promo_price' => $promoPrice,
            'line_total' => $charged * $item->quantity,
            'can_checkout' => $lineCanCheckout,
        ];
    }

    private function priceLevel(GfProduct $product, string $unit): int
    {
        $bulk = $product->salePrices->firstWhere('level', 2);

        if ($bulk instanceof GfProductSalePrice && strcasecmp($bulk->unit, $unit) === 0) {
            return 2;
        }

        return 1;
    }

    private function priceAmount(GfProduct $product, int $level): ?int
    {
        $amount = $product->salePrices->firstWhere('level', $level)?->amount;

        return $amount === null ? null : (int) $amount;
    }

    private function promoAmount(GfProduct $product, int $level): ?int
    {
        if (! $product->relationLoaded('promoPrices')) {
            return null;
        }

        $promo = $product->promoPrices->firstWhere('level', $level);

        if (! $promo instanceof GfProductPromoPrice || ! $promo->isActive()) {
            return null;
        }

        return (int) $promo->amount;
    }
}
