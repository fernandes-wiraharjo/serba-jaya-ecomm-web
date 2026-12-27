<?php

namespace App\Enums;

enum PaymentRejectionReason: string
{
    case UnclearProof = 'unclear_proof';
    case AmountMismatch = 'amount_mismatch';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::UnclearProof => 'Bukti transfer tidak jelas',
            self::AmountMismatch => 'Jumlah transfer tidak sesuai',
            self::Other => 'Lainnya',
        };
    }
}
