<?php

namespace App\Enums;

enum RequestType: string
{
    case Issue = 'issue';
    case Service = 'service';
}
