<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Tag extends Model
{
    use SoftDeletes;

    protected $table = 'tags';

    protected $fillable = [
        'name_ar',
        'name_en',
        'slug',
    ];

    protected static function boot()
    {
        parent::boot();

        static::creating(function (Tag $tag) {
            if (empty($tag->slug)) {
                $tag->slug = static::uniqueSlug($tag->name_en ?: $tag->name_ar);
            }
        });
    }

    public static function uniqueSlug(string $value): string
    {
        $base = Str::slug($value) ?: 'tag';
        $slug = $base;
        $i = 1;
        while (static::withTrashed()->where('slug', $slug)->exists()) {
            $slug = $base . '-' . $i++;
        }
        return $slug;
    }

    public function mediaItems()
    {
        return $this->belongsToMany(MediaItem::class, 'media_tag', 'tag_id', 'media_item_id')
            ->withTimestamps();
    }

    public function localizedName(?string $locale = null): string
    {
        $locale = $locale ?: app()->getLocale();
        if ($locale === 'en' && !empty($this->name_en)) {
            return $this->name_en;
        }
        return $this->name_ar;
    }

    public function getSearch($name = null)
    {
        return $this->newQuery()
            ->when($name, function ($q) use ($name) {
                $q->where(function ($inner) use ($name) {
                    $inner->where('name_ar', 'like', '%' . $name . '%')
                        ->orWhere('name_en', 'like', '%' . $name . '%')
                        ->orWhere('slug', 'like', '%' . $name . '%');
                });
            })
            ->orderBy('name_ar')
            ->get();
    }
}
