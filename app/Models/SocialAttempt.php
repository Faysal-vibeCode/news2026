<?php

namespace App\Models;

use App\Enums\SocialAttemptResult;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Append-only diagnostic attempt record for a social delivery job.
 */
#[Fillable(['social_delivery_id', 'attempt_no', 'result_category', 'http_status', 'redacted_response'])]
class SocialAttempt extends Model
{
    public const UPDATED_AT = null;

    protected function casts(): array
    {
        return [
            'attempt_no' => 'integer',
            'result_category' => SocialAttemptResult::class,
            'http_status' => 'integer',
            'created_at' => 'datetime',
        ];
    }

    public function delivery(): BelongsTo
    {
        return $this->belongsTo(SocialDelivery::class, 'social_delivery_id');
    }
}
