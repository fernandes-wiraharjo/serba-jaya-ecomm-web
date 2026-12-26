<?php

namespace App\Http\Controllers\Api;

use App\Models\User;
use App\Support\CartSummary;
use App\Support\VoucherApplicator;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

#[Group('Voucher')]
class VoucherController extends ApiController
{
    public function __construct(
        private CartSummary $cartSummary,
        private VoucherApplicator $vouchers,
    ) {}

    /**
     * List vouchers the signed-in buyer can pick for the cart.
     *
     * Requires the Sanctum bearer token and the API signature headers.
     * Expired, not-yet-started, and fully used vouchers are omitted. `eligible` is false when the current cart does not meet the voucher, matching the picker state that cannot be selected. `selected` is true for the voucher already applied to the cart.
     */
    public function index(Request $request): JsonResponse
    {
        $buyer = $request->user();

        if (! $buyer instanceof User) {
            abort(401);
        }

        $summary = $this->cartSummary->forUser($buyer);

        return $this->success(
            data: [
                'vouchers' => collect($this->vouchers->listForCart($summary))
                    ->map(fn (array $voucher): array => [
                        /**
                         * @example "SJNEWYEAR10K"
                         */
                        'code' => $voucher['code'],
                        /**
                         * @example null
                         */
                        'image_url' => $voucher['image_url'],
                        /**
                         * @example "<p>Diskon 10k Minimal Belanja 100k</p>"
                         */
                        'description' => $voucher['description'],
                        /**
                         * @example "cart"
                         */
                        'apply_to' => $voucher['apply_to'],
                        /**
                         * @example "fixed"
                         */
                        'value_type' => $voucher['value_type'],
                        /**
                         * @example 10000
                         */
                        'value' => (int) $voucher['value'],
                        /**
                         * @example null
                         */
                        'max_amount' => $voucher['max_amount'] === null ? null : (int) $voucher['max_amount'],
                        /**
                         * @example 100000
                         */
                        'min_purchase' => $voucher['min_purchase'] === null ? null : (int) $voucher['min_purchase'],
                        /**
                         * @example null
                         */
                        'min_shipping_cost' => $voucher['min_shipping_cost'] === null ? null : (int) $voucher['min_shipping_cost'],
                        /**
                         * @example "2026-12-25"
                         */
                        'starts_on' => $voucher['starts_on'],
                        /**
                         * @example "2027-01-07"
                         */
                        'ends_on' => $voucher['ends_on'],
                        /**
                         * @example false
                         */
                        'selected' => (bool) $voucher['selected'],
                        /**
                         * @example true
                         */
                        'eligible' => (bool) $voucher['eligible'],
                    ])
                    ->values()
                    ->all(),
            ],
            message: 'Vouchers retrieved.',
        );
    }
}
