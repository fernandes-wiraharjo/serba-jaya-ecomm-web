<?php

namespace App\Support;

class RewardPoints
{
    public const int RUPIAH_PER_POINT = 20_000;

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
}
