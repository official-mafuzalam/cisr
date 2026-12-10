<?php

namespace App\Enums;

enum CategoryType: string
{
    case Issue = 'issue';
    case Service = 'service';
    case Both = 'both';
}
