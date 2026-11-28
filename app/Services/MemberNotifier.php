<?php

namespace App\Services;

use App\Events\MemberPortalAlert;
use App\Models\Member;
use App\Notifications\PortalDatabaseNotification;
use Illuminate\Support\Str;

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
        $notification = new PortalDatabaseNotification($type, $titleAr, $titleEn, $messageAr, $messageEn, $url);
        // NotificationSender keeps a pre-set id, so the live alert can link to this exact row
        $notification->id = (string) Str::uuid();

        try {
            $member->notify($notification);
        } catch (\Throwable $e) {
            report($e);
            return;
        }

        Realtime::dispatch(new MemberPortalAlert(
            $member->id,
            $type,
            $titleAr,
            $titleEn,
            $messageAr,
            $messageEn,
            $url,
            $member->unreadNotifications()->count(),
            route('portal.notifications.open', $notification->id)
        ));
    }
}
