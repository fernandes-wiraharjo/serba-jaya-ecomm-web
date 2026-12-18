<?php

namespace App\Http\Controllers\Api;

use App\Models\ReferralCommissionHistory;
use App\Models\ReferralPayoutHistory;
use App\Models\User;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

#[Group('Referral')]
class ReferralCommissionController extends ApiController
{
    /**
     * Return the signed-in marketing user's commission balance, sales history, and payout history.
     *
     * The balance row and history rows are written later, when a referred member's purchase is recorded.
     */
    public function show(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $commission = $user->referralCommission()
            ->with([
                'histories' => function ($query): void {
                    $query->with('referred:id,name')->latest()->orderByDesc('id');
                },
                'payoutHistories' => function ($query): void {
                    $query->latest('paid_at')->orderByDesc('id');
                },
            ])
            ->first();

        $histories = $commission?->histories ?? collect();
        $payouts = $commission?->payoutHistories ?? collect();

        return $this->success(
            data: [
                /**
                 * @example 1100
                 */
                'balance' => $this->rupiah($commission?->balance),
                /**
                 * @example 1500
                 */
                'total_earned' => $this->rupiah($commission?->total_earned),
                /**
                 * @example 400
                 */
                'total_payouts' => $this->rupiah($commission?->total_payouts),
                'history' => $histories->map(fn (ReferralCommissionHistory $history): array => [
                    /**
                     * @example 1
                     */
                    'id' => (int) $history->id,
                    /**
                     * @example "Buyer"
                     */
                    'referred_name' => $history->referred?->name,
                    /**
                     * @example 100000
                     */
                    'sale_amount' => $this->rupiah($history->sale_amount),
                    /**
                     * @example 1000
                     */
                    'commission_amount' => $this->rupiah($history->commission_amount),
                    /**
                     * @example 2026-12-10T09:00:00+07:00
                     */
                    'created_at' => $history->created_at?->toIso8601String(),
                ])->all(),
                'payout_history' => $payouts->map(fn (ReferralPayoutHistory $payout): array => [
                    /**
                     * @example 1
                     */
                    'id' => (int) $payout->id,
                    /**
                     * @example 400
                     */
                    'amount' => $this->rupiah($payout->amount),
                    /**
                     * @example 2026-12-10T09:00:00+07:00
                     */
                    'paid_at' => $payout->paid_at?->toIso8601String(),
                ])->all(),
            ],
            message: 'Referral commission retrieved.',
        );
    }

    /**
     * Cast a stored rupiah amount to an integer.
     */
    private function rupiah(mixed $amount): int
    {
        return (int) ($amount ?? 0);
    }
}
