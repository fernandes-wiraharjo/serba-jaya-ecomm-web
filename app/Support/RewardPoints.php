<?php

namespace App\Support;

class RewardPoints
{
    public const int RUPIAH_PER_POINT = 20_000;

    public const int RUPIAH_PER_REDEEMED_POINT = 100;

    /**
     * One point for every full Rp 20.000 of the unit price the shop charges.
     */
    public static function fromUnitPrice(?int $amount): int
    {
        if ($amount === null || $amount < self::RUPIAH_PER_POINT) {
            return 0;
        }

        return intdiv($amount, self::RUPIAH_PER_POINT);
    }

    /**
     * Rupiah taken off the cart for the points the buyer chose to redeem.
     */
    public static function discountAmount(int $points): int
    {
        return max(0, $points) * self::RUPIAH_PER_REDEEMED_POINT;
    }

    /**
     * Whole points that can cover this merchandise total. A remainder below Rp 100 is left unpaid by points.
     */
    public static function pointsForAmount(int $amount): int
    {
        if ($amount < self::RUPIAH_PER_REDEEMED_POINT) {
            return 0;
        }

        return intdiv($amount, self::RUPIAH_PER_REDEEMED_POINT);
    }
}
