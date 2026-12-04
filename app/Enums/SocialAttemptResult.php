<?php

namespace App\Enums;

/**
 * Categorized outcome types for append-only social delivery attempts.
 */
enum SocialAttemptResult: string
{
    case Success = 'success';
    case RateLimited = 'rate_limited';
    case TransientError = 'transient_error';
    case PermanentError = 'permanent_error';
    case Timeout = 'timeout';
    case UnknownOutcome = 'unknown_outcome';
    case MediaPreparation = 'media_preparation';
}
