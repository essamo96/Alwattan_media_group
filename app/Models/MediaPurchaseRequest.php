<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class MediaPurchaseRequest extends Model
{
    use SoftDeletes;

    protected $table = 'media_purchase_requests';

    protected $fillable = [
        'member_id', 'media_item_id', 'status', 'member_note',
        'admin_note', 'reviewed_by', 'reviewed_at',
    ];

    protected $casts = [
        'reviewed_at' => 'datetime',
    ];

    public const STATUSES = ['new', 'in_review', 'approved', 'rejected'];

    public function member()
    {
        return $this->belongsTo(Member::class);
    }

    public function mediaItem()
    {
        return $this->belongsTo(MediaItem::class);
    }

    public function reviewer()
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function getSearch($status = null)
    {
        return $this->newQuery()
            ->with(['member', 'mediaItem'])
            ->when($status, fn ($q) => $q->where('status', $status))
            ->orderByDesc('id')
            ->get();
    }

    public static function openCount(): int
    {
        return static::whereIn('status', ['new', 'in_review'])->count();
    }
}
