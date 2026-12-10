<?php

namespace App\Enums;

enum Role: string
{
    case Requester = 'requester';
    case Handler = 'handler';
    case Supervisor = 'supervisor';
    case Admin = 'admin';
}
