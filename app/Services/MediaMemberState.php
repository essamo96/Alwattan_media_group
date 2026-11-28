<?php

namespace App\Services;

use App\Models\MediaFavorite;
use App\Models\MediaSave;

/**
 * Favorite / saved media ids of the signed-in member, loaded once per request
 * so every media card can render its initial state without extra queries.
 */
class MediaMemberState
{
    private static ?array $state = null;

    public static function get(): array
    {
        if (self::$state !== null) {
            return self::$state;
        }

        $member = auth('member')->user();
        if (!$member || !$member->isApproved()) {
            return self::$state = ['favorites' => [], 'saves' => []];
        }

        try {
            return self::$state = [
                'favorites' => array_flip(MediaFavorite::where('member_id', $member->id)->pluck('media_item_id')->all()),
                'saves' => array_flip(MediaSave::where('member_id', $member->id)->pluck('media_item_id')->all()),
            ];
        } catch (\Throwable $e) {
            report($e);
            return self::$state = ['favorites' => [], 'saves' => []];
        }
    }

    public static function isFavorite(int $mediaId): bool
    {
        return isset(self::get()['favorites'][$mediaId]);
    }

    public static function isSaved(int $mediaId): bool
    {
        return isset(self::get()['saves'][$mediaId]);
    }
}
