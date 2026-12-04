<?php

namespace App\Models;

use App\Enums\PageStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Registry entry representing an editable public route or template page.
 */
#[Fillable(['route_key', 'template_key', 'page_group', 'status', 'is_system_mandatory', 'current_revision_id'])]
class Page extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'status' => PageStatus::class,
            'is_system_mandatory' => 'boolean',
        ];
    }

    public function currentRevision(): BelongsTo
    {
        return $this->belongsTo(PageRevision::class, 'current_revision_id');
    }

    public function revisions(): HasMany
    {
        return $this->hasMany(PageRevision::class)->orderBy('revision_no');
    }

    public function translations(): HasMany
    {
        return $this->hasMany(PageTranslation::class);
    }

    public function sections(): HasMany
    {
        return $this->hasMany(PageSection::class)->orderBy('sort_order');
    }
}
