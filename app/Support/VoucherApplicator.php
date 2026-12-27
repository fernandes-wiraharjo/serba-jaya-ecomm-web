<?php

namespace App\Support;

use App\Enums\VoucherApplyTo;
use App\Enums\VoucherValueType;
use App\Models\GfProduct;
use App\Models\Voucher;
use Illuminate\Support\Collection;

class VoucherApplicator
{
    /**
     * Shop calendar date. Voucher windows follow Jakarta, not the UTC app timezone.
     */
    public static function shopToday(): string
    {
        return now('Asia/Jakarta')->toDateString();
    }

    /**
     * Vouchers the signed-in buyer can see in the cart picker.
     *
     * @param  array{coupon_code: string|null, items: list<array<string, mixed>>, total: int, shipping_cost?: int}  $summary
     * @return list<array<string, mixed>>
     */
    public function listForCart(array $summary): array
    {
        $today = self::shopToday();

        return Voucher::query()
            ->with(['products:id', 'categories'])
            ->where(fn ($query) => $query->whereNull('starts_on')->orWhere('starts_on', '<=', $today))
            ->where(fn ($query) => $query->whereNull('ends_on')->orWhere('ends_on', '>=', $today))
            ->where(fn ($query) => $query->whereNull('usage_limit')->orWhereColumn('used_count', '<', 'usage_limit'))
            ->get()
            ->map(fn (Voucher $voucher): array => $this->listItem($voucher, $summary))
            ->sortBy(fn (array $voucher): array => [
                ! $voucher['selected'],
                ! $voucher['eligible'],
                $voucher['ends_on'] ?? '9999-12-31',
                $voucher['code'],
            ])
            ->values()
            ->all();
    }

    public function findListed(string $code): ?Voucher
    {
        $today = self::shopToday();

        return Voucher::query()
            ->with(['products:id', 'categories'])
            ->where('code', $code)
            ->where(fn ($query) => $query->whereNull('starts_on')->orWhere('starts_on', '<=', $today))
            ->where(fn ($query) => $query->whereNull('ends_on')->orWhere('ends_on', '>=', $today))
            ->where(fn ($query) => $query->whereNull('usage_limit')->orWhereColumn('used_count', '<', 'usage_limit'))
            ->first();
    }

    /**
     * Whether this voucher is still inside its dates and remaining quota.
     */
    public function isListed(Voucher $voucher): bool
    {
        $today = self::shopToday();
        $startsOn = $voucher->starts_on?->toDateString();
        $endsOn = $voucher->ends_on?->toDateString();

        if (is_string($startsOn) && $startsOn > $today) {
            return false;
        }

        if (is_string($endsOn) && $endsOn < $today) {
            return false;
        }

        if ($voucher->usage_limit !== null && $voucher->used_count >= $voucher->usage_limit) {
            return false;
        }

        return true;
    }

    /**
     * @param  array{coupon_code: string|null}  $summary
     */
    public function appliedVoucher(array $summary): ?Voucher
    {
        $code = $summary['coupon_code'];

        if (! is_string($code) || $code === '') {
            return null;
        }

        return $this->findListed($code);
    }

    /**
     * @param  array{items: list<array<string, mixed>>, total: int, shipping_cost?: int}  $summary
     */
    public function isEligible(Voucher $voucher, array $summary): bool
    {
        $shippingCost = $this->shippingCost($summary);
        $eligibleBase = $this->eligibleBase($voucher, $summary, $this->groupIdsByProductId($summary['items']));
        $minimumBase = $this->minimumBase($voucher, $summary, $eligibleBase);

        if ($voucher->min_purchase !== null && $minimumBase < $voucher->min_purchase) {
            return false;
        }

        if ($voucher->min_shipping_cost !== null && $shippingCost < $voucher->min_shipping_cost) {
            return false;
        }

        if ($voucher->apply_to === VoucherApplyTo::Shipping && $shippingCost < 1) {
            return false;
        }

        if (in_array($voucher->apply_to, [VoucherApplyTo::Items, VoucherApplyTo::Categories], true) && $eligibleBase < 1) {
            return false;
        }

        return true;
    }

    /**
     * Discount for the applied voucher. A cart voucher can cover merchandise and ongkir. A shipping voucher covers ongkir only.
     *
     * @param  array{coupon_code: string|null, items: list<array<string, mixed>>, total: int, shipping_cost?: int}  $summary
     */
    public function discountAmount(array $summary, ?Voucher $voucher = null): int
    {
        $voucher ??= $this->appliedVoucher($summary);

        if (! $voucher instanceof Voucher || ! $this->isEligible($voucher, $summary)) {
            return 0;
        }

        $base = $this->eligibleBase($voucher, $summary, $this->groupIdsByProductId($summary['items']));
        $amount = $voucher->value_type === VoucherValueType::Percentage
            ? intdiv($base * $voucher->value, 100)
            : $voucher->value;

        if ($voucher->value_type === VoucherValueType::Percentage && $voucher->max_amount !== null) {
            $amount = min($amount, $voucher->max_amount);
        }

        return min($amount, $base);
    }

    /**
     * @param  array{coupon_code: string|null, items: list<array<string, mixed>>, total: int, shipping_cost?: int}  $summary
     * @return array<string, mixed>
     */
    private function listItem(Voucher $voucher, array $summary): array
    {
        return [
            'code' => $voucher->code,
            'image_url' => $voucher->image_url,
            'description' => $voucher->description,
            'apply_to' => $voucher->apply_to->value,
            'value_type' => $voucher->value_type->value,
            'value' => $voucher->value,
            'max_amount' => $voucher->max_amount,
            'min_purchase' => $voucher->min_purchase,
            'min_shipping_cost' => $voucher->min_shipping_cost,
            'starts_on' => $voucher->starts_on?->toDateString(),
            'ends_on' => $voucher->ends_on?->toDateString(),
            'selected' => $summary['coupon_code'] === $voucher->code,
            'eligible' => $this->isEligible($voucher, $summary),
        ];
    }

    /**
     * @param  array{items: list<array<string, mixed>>, total: int, shipping_cost?: int}  $summary
     * @param  array<int, int>  $groupIds
     */
    private function eligibleBase(Voucher $voucher, array $summary, array $groupIds): int
    {
        return match ($voucher->apply_to) {
            VoucherApplyTo::Cart => $summary['total'] + $this->shippingCost($summary),
            VoucherApplyTo::Products => $summary['total'],
            VoucherApplyTo::Shipping => $this->shippingCost($summary),
            VoucherApplyTo::Items => $this->sumLines(
                $summary['items'],
                fn (array $item): bool => $voucher->products->contains('id', $item['product_id']),
            ),
            VoucherApplyTo::Categories => $this->sumLines(
                $summary['items'],
                fn (array $item): bool => $voucher->categories->contains(
                    'group_id',
                    $groupIds[$item['product_id']] ?? null,
                ),
            ),
        };
    }

    /**
     * @param  array{total: int}  $summary
     */
    private function minimumBase(Voucher $voucher, array $summary, int $eligibleBase): int
    {
        return in_array($voucher->apply_to, [VoucherApplyTo::Items, VoucherApplyTo::Categories], true)
            ? $eligibleBase
            : $summary['total'];
    }

    /**
     * @param  list<array<string, mixed>>  $items
     * @param  callable(array<string, mixed>): bool  $matches
     */
    private function sumLines(array $items, callable $matches): int
    {
        $total = 0;

        foreach ($items as $item) {
            if ($matches($item)) {
                $total += (int) $item['line_total'];
            }
        }

        return $total;
    }

    /**
     * @param  list<array<string, mixed>>  $items
     * @return array<int, int>
     */
    private function groupIdsByProductId(array $items): array
    {
        $productIds = Collection::make($items)->pluck('product_id')->unique()->filter()->all();

        if ($productIds === []) {
            return [];
        }

        return GfProduct::query()
            ->whereIn('id', $productIds)
            ->pluck('group_id', 'id')
            ->map(fn (mixed $groupId): int => (int) $groupId)
            ->all();
    }

    /**
     * @param  array{shipping_cost?: int}  $summary
     */
    private function shippingCost(array $summary): int
    {
        return max(0, (int) ($summary['shipping_cost'] ?? 0));
    }
}
