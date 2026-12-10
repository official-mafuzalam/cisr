<?php

namespace App\Enums;

enum ItemCategory: string
{
    case Electronics = 'electronics';
    case Keys = 'keys';
    case Identification = 'identification';
    case Bags = 'bags';
    case Clothing = 'clothing';
    case Books = 'books';
    case Accessories = 'accessories';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Electronics => 'Electronics',
            self::Keys => 'Keys',
            self::Identification => 'ID cards',
            self::Bags => 'Bags',
            self::Clothing => 'Clothing',
            self::Books => 'Books',
            self::Accessories => 'Accessories',
            self::Other => 'Other',
        };
    }
}
