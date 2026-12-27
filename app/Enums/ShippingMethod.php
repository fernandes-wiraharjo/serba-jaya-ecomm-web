<?php

namespace App\Enums;

enum ShippingMethod: string
{
    case Priority = 'priority';
    case Scheduled = 'scheduled';
}
