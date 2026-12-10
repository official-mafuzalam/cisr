<?php

namespace App\Enums;

enum RequesterType: string
{
    case Student = 'student';
    case Faculty = 'faculty';
    case Staff = 'staff';
}
