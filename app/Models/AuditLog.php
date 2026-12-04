<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Immutable security and editorial audit trail record.
 */
#[Fillable([
    'actor_id',
    'actor_type',
    'action',
    'entity_type',
    'entity_id',
    'changes_summary_json',
    'correlation_id',
    'ip_address',
])]
class AuditLog extends Model
{
    public const UPDATED_AT = null;

    protected function casts(): array
    {
        return [
            'entity_id' => 'integer',
            'changes_summary_json' => 'array',
            'created_at' => 'datetime',
        ];
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}
