<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Admin-facing log of member interactions with digital media.
 * read_at is shared by all admins (it marks the item as "seen by the team").
 */
class MediaActivity extends Model
{
    protected $table = 'media_activities';

    protected $fillable = ['type', 'member_id', 'media_item_id', 'media_comment_id', 'excerpt', 'read_at'];

    protected $casts = [
        'read_at' => 'datetime',
    ];

    public const TYPE_COMMENT = 'comment';
    public const TYPE_REPLY = 'reply';
    public const TYPE_FAVORITE = 'favorite';
    public const TYPE_SAVE = 'save';
    public const TYPE_LIKE = 'like';

    /** Filter tabs shown to admins; replies are grouped under comments. */
    public const GROUPS = [
        'comments' => [self::TYPE_COMMENT, self::TYPE_REPLY],
        'favorites' => [self::TYPE_FAVORITE],
        'saves' => [self::TYPE_SAVE],
        'likes' => [self::TYPE_LIKE],
    ];

    public const META = [
        self::TYPE_COMMENT => ['label' => 'علّق على', 'title' => 'تعليق جديد', 'icon' => 'ki-message-text-2', 'color' => 'primary'],
        self::TYPE_REPLY => ['label' => 'ردّ على تعليق في', 'title' => 'رد جديد', 'icon' => 'ki-messages', 'color' => 'info'],
        self::TYPE_FAVORITE => ['label' => 'أضاف إلى المفضلة', 'title' => 'إضافة للمفضلة', 'icon' => 'ki-heart', 'color' => 'danger'],
        self::TYPE_SAVE => ['label' => 'حفظ', 'title' => 'حفظ محتوى', 'icon' => 'ki-bookmark', 'color' => 'warning'],
        self::TYPE_LIKE => ['label' => 'أعجب بتعليق في', 'title' => 'إعجاب بتعليق', 'icon' => 'ki-like', 'color' => 'success'],
    ];

    public function member()
    {
        return $this->belongsTo(Member::class)->withTrashed();
    }

    public function mediaItem()
    {
        return $this->belongsTo(MediaItem::class)->withTrashed();
    }

    public function scopeUnread($query)
    {
        return $query->whereNull('read_at');
    }

    public function scopeOfGroup($query, ?string $group)
    {
        if ($group && isset(self::GROUPS[$group])) {
            $query->whereIn('type', self::GROUPS[$group]);
        }
        return $query;
    }

    public function meta(): array
    {
        return self::META[$this->type] ?? ['label' => $this->type, 'title' => $this->type, 'icon' => 'ki-notification', 'color' => 'secondary'];
    }

    public static function groupOf(string $type): string
    {
        foreach (self::GROUPS as $group => $types) {
            if (in_array($type, $types, true)) {
                return $group;
            }
        }
        return 'comments';
    }

    /** Unread counts per group + total, used for badges. */
    public static function unreadCounts(): array
    {
        $byType = static::unread()->selectRaw('type, COUNT(*) as c')->groupBy('type')->pluck('c', 'type');
        $out = ['total' => (int) $byType->sum()];
        foreach (self::GROUPS as $group => $types) {
            $out[$group] = (int) collect($types)->sum(fn ($t) => $byType[$t] ?? 0);
        }
        return $out;
    }

    /** Shape shared by the header dropdown (Blade) and the live Pusher payload (JS). */
    public function toFeedArray(): array
    {
        $meta = $this->meta();
        return [
            'id' => $this->id,
            'type' => $this->type,
            'group' => self::groupOf($this->type),
            'title' => $meta['title'],
            'label' => $meta['label'],
            'icon' => $meta['icon'],
            'color' => $meta['color'],
            'member_name' => optional($this->member)->name ?: 'عضو',
            'media_title' => optional($this->mediaItem)->title_ar ?: '—',
            'excerpt' => $this->excerpt,
            'unread' => $this->read_at === null,
            'time' => optional($this->created_at)->diffForHumans(),
            'url' => route('media_activities.view', ['group' => self::groupOf($this->type)]),
        ];
    }
}
