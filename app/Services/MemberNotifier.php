<?php

namespace App\Services;

use App\Events\MemberPortalAlert;
use App\Models\Member;
use App\Notifications\PortalDatabaseNotification;

/**
 * One call = stored notification (notification centre) + live alert
 * (toast/badge on the portal and the public site).
 */
class MemberNotifier
{
    public static function send(
        Member $member,
        string $type,
        string $titleAr,
        string $titleEn,
        string $messageAr,
        string $messageEn,
        ?string $url = null
    ): void {
        try {
            $member->notify(new PortalDatabaseNotification($type, $titleAr, $titleEn, $messageAr, $messageEn, $url));
        } catch (\Throwable $e) {
            report($e);
            return;
        }

        $latestId = $member->notifications()->latest()->value('id');

        Realtime::dispatch(new MemberPortalAlert(
            $member->id,
            $type,
            $titleAr,
            $titleEn,
            $messageAr,
            $messageEn,
            $url,
            $member->unreadNotifications()->count(),
            $latestId ? route('portal.notifications.open', $latestId) : null
        ));
    }
}
