<?php

namespace App\Enums;

/**
 * Administrative user account status values matching users.status column.
 */
enum UserStatus: string
{
    case Active = 'active';
    case Disabled = 'disabled';
    case Suspended = 'suspended';
}
