<?php

namespace App\Services;

use App\Events\MediaActivityRecorded;
use App\Models\MediaActivity;
use App\Models\MediaComment;
use App\Models\MediaItem;
use App\Models\Member;
use Illuminate\Support\Str;

class MediaActivityService
{
    /** Toggle-style actions within this window are logged once (stops on/off spam). */
    private const DEDUPE_MINUTES = 10;

    public static function record(string $type, Member $member, MediaItem $item, ?MediaComment $comment = null): ?MediaActivity
    {
        try {
            $toggles = [MediaActivity::TYPE_FAVORITE, MediaActivity::TYPE_SAVE, MediaActivity::TYPE_LIKE];
            if (in_array($type, $toggles, true)) {
                $recent = MediaActivity::where('type', $type)
                    ->where('member_id', $member->id)
                    ->where('media_item_id', $item->id)
                    ->when($comment, fn ($q) => $q->where('media_comment_id', $comment->id))
                    ->where('created_at', '>=', now()->subMinutes(self::DEDUPE_MINUTES))
                    ->exists();
                if ($recent) {
                    return null;
                }
            }

            $activity = MediaActivity::create([
                'type' => $type,
                'member_id' => $member->id,
                'media_item_id' => $item->id,
                'media_comment_id' => optional($comment)->id,
                'excerpt' => $comment ? Str::limit(trim($comment->body), 180) : null,
            ]);
        } catch (\Throwable $e) {
            // tracking must never block the member's action
            report($e);
            return null;
        }

        $activity->setRelation('member', $member);
        $activity->setRelation('mediaItem', $item);
        Realtime::dispatch(new MediaActivityRecorded($activity));

        return $activity;
    }
}
