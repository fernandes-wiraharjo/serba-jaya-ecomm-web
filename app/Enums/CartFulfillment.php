<?php

namespace App\Enums;

enum CartFulfillment: string
{
    case Delivery = 'delivery';
    case Pickup = 'pickup';
}
