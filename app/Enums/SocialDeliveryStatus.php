<?php

namespace App\Enums;

/**
 * Per-channel social delivery state machine values.
 */
enum SocialDeliveryStatus: string
{
    case Pending = 'pending';
    case Queued = 'queued';
    case Sending = 'sending';
    case Delivered = 'delivered';
    case RetryWait = 'retry_wait';
    case Failed = 'failed';
    case Unknown = 'unknown';
    case Skipped = 'skipped';
}
