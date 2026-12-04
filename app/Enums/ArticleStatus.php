<?php

namespace App\Enums;

/**
 * Approved article publication lifecycle states.
 */
enum ArticleStatus: string
{
    case Draft = 'draft';
    case VerificationPending = 'verification_pending';
    case Verified = 'verified';
    case NeedsReview = 'needs_review';
    case Approved = 'approved';
    case Scheduled = 'scheduled';
    case Published = 'published';
    case Withdrawn = 'withdrawn';
}
