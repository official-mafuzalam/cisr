<?php

namespace App\Enums;

enum ItemReportStatus: string
{
    case Open = 'open';
    case Returned = 'returned';
    case Closed = 'closed';
}
