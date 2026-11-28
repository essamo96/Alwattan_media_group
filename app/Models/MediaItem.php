<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class MediaItem extends Model
{
    use SoftDeletes;

    protected $table = 'media_items';

    protected $fillable = [
        'category_id',
        'title_ar',
        'title_en',
        'description_ar',
        'description_en',
        'source_type',
        'external_url',
        'media_type',
        'raw_file_path',
        'hls_playlist_path',
        'encryption_key_path',
        'thumbnail',
        'duration',
        'is_purchasable',
        'price',
        'sort_order',
        'status',
        'processing_error',
        'views_count',
    ];

    protected $casts = [
        'is_purchasable' => 'boolean',
        'price' => 'decimal:2',
        'duration' => 'integer',
        'sort_order' => 'integer',
        'views_count' => 'integer',
    ];

    public const STATUSES = ['draft', 'processing', 'published', 'failed'];
    public const SOURCE_TYPES = ['upload', 'external'];
    public const MEDIA_TYPES = ['video', 'audio'];

    public function category()
    {
        return $this->belongsTo(MediaCategory::class, 'category_id');
    }

    public function tags()
    {
        return $this->belongsToMany(Tag::class, 'media_tag', 'media_item_id', 'tag_id')
            ->withTimestamps();
    }

    public function localizedTitle(?string $locale = null): string
    {
        $locale = $locale ?: app()->getLocale();
        if ($locale === 'en' && !empty($this->title_en)) {
            return $this->title_en;
        }
        return $this->title_ar;
    }

    public function isEncryptedHls(): bool
    {
        return $this->source_type === 'upload'
            && !empty($this->hls_playlist_path)
            && $this->status === 'published';
    }

    public function getSearch($title = null, $status = null, $categoryId = null)
    {
        return $this->newQuery()
            ->with(['category', 'tags'])
            ->when($title, function ($q) use ($title) {
                $q->where(function ($inner) use ($title) {
                    $inner->where('title_ar', 'like', '%' . $title . '%')
                        ->orWhere('title_en', 'like', '%' . $title . '%');
                });
            })
            ->when($status, fn ($q) => $q->where('status', $status))
            ->when($categoryId, fn ($q) => $q->where('category_id', $categoryId))
            ->orderBy('sort_order')
            ->orderByDesc('id')
            ->get();
    }
}
