<?php

namespace App\Enums;

enum TransactionStatus: string
{
    case PendingPayment = 'pending_payment';
    case PendingConfirmation = 'pending_confirmation';
    case PaymentRejected = 'payment_rejected';
    case PaymentConfirmed = 'payment_confirmed';
    case Shipped = 'shipped';
    case ReadyForPickup = 'ready_for_pickup';
    case Finished = 'finished';
}
