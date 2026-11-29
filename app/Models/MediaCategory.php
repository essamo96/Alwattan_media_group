<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class MediaCategory extends Model
{
    use SoftDeletes;

    protected $table = 'media_categories';

    protected $fillable = [
        'slug',
        'type',
        'name_ar',
        'name_en',
        'description_ar',
        'description_en',
        'sort_order',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'sort_order' => 'integer',
    ];

    public const TYPES = [
        'podcast' => ['ar' => 'بودكاست', 'en' => 'Podcast'],
        'audio' => ['ar' => 'الصوتيات', 'en' => 'Audio'],
        'live' => ['ar' => 'بث مباشر', 'en' => 'Live'],
        'short_video' => ['ar' => 'فيديوهات قصيرة', 'en' => 'Short Videos'],
        'long_video' => ['ar' => 'فيديوهات طويلة', 'en' => 'Long Videos'],
    ];

    protected static function boot()
    {
        parent::boot();

        static::creating(function (MediaCategory $category) {
            if (empty($category->slug)) {
                $category->slug = static::uniqueSlug($category->name_en ?: $category->name_ar);
            }
        });
    }

    public static function uniqueSlug(string $value): string
    {
        $base = Str::slug($value) ?: 'category';
        $slug = $base;
        $i = 1;
        while (static::withTrashed()->where('slug', $slug)->exists()) {
            $slug = $base . '-' . $i++;
        }
        return $slug;
    }

    public function mediaItems()
    {
        return $this->hasMany(MediaItem::class, 'category_id');
    }

    public function localizedName(?string $locale = null): string
    {
        $locale = $locale ?: app()->getLocale();
        if ($locale === 'en' && !empty($this->name_en)) {
            return $this->name_en;
        }
        return $this->name_ar;
    }

    public function getSearch($name = null, $type = null)
    {
        return $this->newQuery()
            ->when($name, function ($q) use ($name) {
                $q->where(function ($inner) use ($name) {
                    $inner->where('name_ar', 'like', '%' . $name . '%')
                        ->orWhere('name_en', 'like', '%' . $name . '%');
                });
            })
            ->when($type, fn ($q) => $q->where('type', $type))
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();
    }

    public function getAllActive()
    {
        return $this->where('is_active', true)->orderBy('sort_order')->orderBy('id')->get();
    }
}
