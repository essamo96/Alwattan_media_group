<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class PortalDatabaseNotification extends Notification
{
    use Queueable;

    public function __construct(
        public string $type,
        public string $titleAr,
        public string $titleEn,
        public string $messageAr,
        public string $messageEn,
        public ?string $url = null
    ) {
    }

    /**
     * Icon / colour per notification type (Metronic keenicons). Mirrored in
     * public/assets/js/portal-notifications.js for live toasts.
     */
    public static function meta(?string $type): array
    {
        $type = (string) $type;
        if ($type === 'comment_reply') {
            return ['icon' => 'ki-messages', 'color' => 'info'];
        }
        if ($type === 'comment_like') {
            return ['icon' => 'ki-like', 'color' => 'success'];
        }
        if (str_starts_with($type, 'purchase_')) {
            return ['icon' => 'ki-handcart', 'color' => $type === 'purchase_rejected' ? 'danger' : 'warning'];
        }
        if ($type === 'membership_approved') {
            return ['icon' => 'ki-check-circle', 'color' => 'success'];
        }
        if ($type === 'membership_rejected') {
            return ['icon' => 'ki-cross-circle', 'color' => 'danger'];
        }
        return ['icon' => 'ki-notification-status', 'color' => 'primary'];
    }

    public function via($notifiable)
    {
        return ['database'];
    }

    public function toArray($notifiable)
    {
        return [
            'type' => $this->type,
            'title_ar' => $this->titleAr,
            'title_en' => $this->titleEn,
            'message_ar' => $this->messageAr,
            'message_en' => $this->messageEn,
            'url' => $this->url,
        ];
    }
}
