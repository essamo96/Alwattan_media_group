<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class MediaComment extends Model
{
    use SoftDeletes;

    protected $table = 'media_comments';

    protected $fillable = [
        'member_id', 'media_item_id', 'parent_id', 'body', 'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function member()
    {
        return $this->belongsTo(Member::class);
    }

    public function mediaItem()
    {
        return $this->belongsTo(MediaItem::class);
    }

    public function parent()
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function replies()
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    public function likes()
    {
        return $this->hasMany(MediaCommentLike::class);
    }
}
