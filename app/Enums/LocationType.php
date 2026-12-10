<?php

namespace App\Enums;

enum LocationType: string
{
    case Building = 'building';
    case Hostel = 'hostel';
    case Ground = 'ground';
    case Other = 'other';
}
