<?php

namespace App\Enums;

enum AccessRole: string
{
    case SuperAdmin = 'super_admin';
    case Owner = 'owner';
    case Employee = 'employee';
}
