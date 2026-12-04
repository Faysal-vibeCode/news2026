<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Immutable configuration and content snapshot for an editable page revision.
 */
#[Fillable(['page_id', 'revision_no', 'editor_id', 'config_snapshot_json', 'change_note'])]
class PageRevision extends Model
{
    public const UPDATED_AT = null;

    protected function casts(): array
    {
        return [
            'revision_no' => 'integer',
            'config_snapshot_json' => 'array',
            'created_at' => 'datetime',
        ];
    }

    public function page(): BelongsTo
    {
        return $this->belongsTo(Page::class);
    }

    public function editor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'editor_id');
    }
}
