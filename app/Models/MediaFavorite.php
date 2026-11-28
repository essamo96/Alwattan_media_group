<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MediaFavorite extends Model
{
    protected $table = 'media_favorites';

    protected $fillable = ['member_id', 'media_item_id'];

    public function member()
    {
        return $this->belongsTo(Member::class);
    }

    public function mediaItem()
    {
        return $this->belongsTo(MediaItem::class);
    }
}
