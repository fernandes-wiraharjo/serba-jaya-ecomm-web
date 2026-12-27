<?php

namespace App\Enums;

enum TransactionStatus: string
{
    case PendingPayment = 'pending_payment';
    case PendingConfirmation = 'pending_confirmation';
}
