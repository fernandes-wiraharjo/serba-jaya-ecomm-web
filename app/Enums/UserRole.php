<?php

namespace App\Enums;

enum UserRole: string
{
    case Reguler = 'reguler';
    case Membership = 'membership';
    case Marketing = 'marketing';
}
