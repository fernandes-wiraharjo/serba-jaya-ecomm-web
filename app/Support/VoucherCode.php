<?php

namespace App\Support;

use App\Models\Voucher;
use Illuminate\Support\Str;

class VoucherCode
{
    /**
     * Make an unused voucher code the admin can still edit.
     */
    public static function generate(): string
    {
        do {
            $code = 'SJ'.Str::upper(Str::random(8));
        } while (Voucher::query()->where('code', $code)->exists());

        return $code;
    }
}
