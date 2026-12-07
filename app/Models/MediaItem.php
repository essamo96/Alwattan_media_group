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
        'show_in_hero_slider',
        'hero_sort_order',
        'hero_subtitle_ar',
        'hero_subtitle_en',
    ];

    protected $casts = [
        'is_purchasable' => 'boolean',
        'price' => 'decimal:2',
        'duration' => 'integer',
        'sort_order' => 'integer',
        'views_count' => 'integer',
        'show_in_hero_slider' => 'boolean',
        'hero_sort_order' => 'integer',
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

    public function localizedDescription(?string $locale = null): string
    {
        $locale = $locale ?: app()->getLocale();
        if ($locale === 'en' && !empty($this->description_en)) {
            return (string) $this->description_en;
        }
        return (string) $this->description_ar;
    }

    /** Hero slider subtitle; falls back to the category name. */
    public function localizedHeroSubtitle(?string $locale = null): string
    {
        $locale = $locale ?: app()->getLocale();
        $subtitle = $locale === 'en' && !empty($this->hero_subtitle_en)
            ? $this->hero_subtitle_en
            : $this->hero_subtitle_ar;

        return (string) ($subtitle ?: optional($this->category)->localizedName());
    }

    /** Cover image URL (or the site's default media image). */
    public function thumbnailUrl(): string
    {
        $path = (string) $this->thumbnail;
        if ($path === '') {
            return asset('assets/front/images/misc/1.jpg');
        }
        if (\Illuminate\Support\Str::startsWith($path, ['http://', 'https://'])) {
            return $path;
        }
        return url(ltrim($path, '/'));
    }

    /**
     * Light WebP versions of the cover for the front end (src/srcset/small), so a phone on a
     * weak connection downloads ~40 KB instead of a multi-megabyte original.
     *
     * @return array{src:string, srcset:string, small:string}
     */
    public function posterSet(): array
    {
        return \App\Support\ResponsiveImage::set($this->thumbnail);
    }

    /** "m:ss" / "h:mm:ss", or null when the duration is unknown. */
    public function durationLabel(): ?string
    {
        $seconds = (int) $this->duration;
        if ($seconds <= 0) {
            return null;
        }
        $hours = intdiv($seconds, 3600);
        $minutes = intdiv($seconds % 3600, 60);
        $secs = $seconds % 60;

        return $hours > 0
            ? sprintf('%d:%02d:%02d', $hours, $minutes, $secs)
            : sprintf('%d:%02d', $minutes, $secs);
    }

    public function isEncryptedHls(): bool
    {
        return $this->source_type === 'upload'
            && !empty($this->hls_playlist_path)
            && $this->status === 'published';
    }

    /** An uploaded original kept unencrypted (published while encryption was off). */
    public function hasDirectFile(): bool
    {
        return $this->source_type === 'upload' && !empty($this->raw_file_path);
    }

    public function scopePublished($query)
    {
        return $query->where('status', 'published');
    }

    /** Videos chosen for the homepage video slider, in their slider order. */
    public function scopeForHeroSlider($query)
    {
        return $query->published()
            ->where('show_in_hero_slider', true)
            ->where('media_type', 'video')
            ->orderBy('hero_sort_order')
            ->orderByDesc('id');
    }

    public function getSearch($title = null, $status = null, $categoryId = null, bool $heroOnly = false, $subtitle = null)
    {
        return $this->newQuery()
            ->with(['category', 'tags'])
            ->when($title, function ($q) use ($title) {
                $q->where(function ($inner) use ($title) {
                    $inner->where('title_ar', 'like', '%' . $title . '%')
                        ->orWhere('title_en', 'like', '%' . $title . '%');
                });
            })
            ->when($subtitle, function ($q) use ($subtitle) {
                $q->where('hero_subtitle_ar', 'like', '%' . $subtitle . '%');
            })
            ->when($status, fn ($q) => $q->where('status', $status))
            ->when($categoryId, fn ($q) => $q->where('category_id', $categoryId))
            ->when($heroOnly, fn ($q) => $q->where('show_in_hero_slider', true)->where('media_type', 'video'))
            ->when($heroOnly, fn ($q) => $q->orderBy('hero_sort_order'), fn ($q) => $q->orderBy('sort_order'))
            ->orderByDesc('id')
            ->get();
    }
}
