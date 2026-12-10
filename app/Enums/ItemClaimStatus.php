<?php

namespace App\Enums;

enum ItemClaimStatus: string
{
    case Pending = 'pending';
    case Returned = 'returned';
    case NotSelected = 'not_selected';
}
