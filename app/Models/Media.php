<?php

namespace App\Models;

use App\Enums\MediaRightsStatus;
use App\Enums\MediaVisibility;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Metadata and usage-rights record for local or Cloudflare R2 media objects.
 */
#[Fillable([
    'disk',
    'storage_key',
    'original_filename',
    'mime_type',
    'byte_size',
    'width',
    'height',
    'checksum_sha256',
    'visibility',
    'alt_text',
    'caption',
    'attribution',
    'rights_source',
    'rights_status',
    'uploaded_by',
    'variants_json',
    'retired_objects_json',
    'processing_status',
    'lock_version',
    'upload_key',
])]
class Media extends Model
{
    use HasFactory;

    protected $table = 'media';

    protected function casts(): array
    {
        return [
            'byte_size' => 'integer',
            'width' => 'integer',
            'height' => 'integer',
            'visibility' => MediaVisibility::class,
            'rights_status' => MediaRightsStatus::class,
            'variants_json' => 'array',
            'retired_objects_json' => 'array',
            'lock_version' => 'integer',
        ];
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function featuredInArticles(): HasMany
    {
        return $this->hasMany(Article::class, 'featured_media_id');
    }

    public function articles(): BelongsToMany
    {
        return $this->belongsToMany(Article::class, 'article_media')
            ->withPivot(['role', 'sort_order', 'caption_override'])
            ->withTimestamps();
    }
}
