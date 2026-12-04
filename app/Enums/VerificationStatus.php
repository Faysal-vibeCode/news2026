<?php

namespace App\Enums;

/**
 * Evidence and source verification states.
 */
enum VerificationStatus: string
{
    case Pending = 'pending';
    case Verified = 'verified';
    case Conflicting = 'conflicting';
    case Failed = 'failed';
    case Rejected = 'rejected';
}
