<?php

namespace App\Enums;

enum VoucherValueType: string
{
    case Fixed = 'fixed';
    case Percentage = 'percentage';

    public function label(): string
    {
        return match ($this) {
            self::Fixed => 'Nominal tetap',
            self::Percentage => 'Persentase',
        };
    }
}
