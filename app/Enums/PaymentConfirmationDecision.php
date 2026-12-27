<?php

namespace App\Enums;

enum PaymentConfirmationDecision: string
{
    case Pending = 'pending';
    case Approved = 'approved';
    case Rejected = 'rejected';
}
