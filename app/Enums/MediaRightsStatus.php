<?php

namespace App\Enums;

/**
 * Copyright and usage rights clearance states for media assets.
 */
enum MediaRightsStatus: string
{
    case Pending = 'pending';
    case Cleared = 'cleared';
    case Restricted = 'restricted';
}
