<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MediaCommentLike extends Model
{
    protected $table = 'media_comment_likes';

    protected $fillable = ['media_comment_id', 'member_id'];

    public function comment()
    {
        return $this->belongsTo(MediaComment::class, 'media_comment_id');
    }

    public function member()
    {
        return $this->belongsTo(Member::class);
    }
}
