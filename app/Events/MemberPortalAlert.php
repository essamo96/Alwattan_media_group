<?php

namespace App\Events;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class MemberPortalAlert implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public int $memberId,
        public string $type,
        public string $titleAr,
        public string $titleEn,
        public string $messageAr,
        public string $messageEn,
        public ?string $url = null,
        public ?int $unreadCount = null,
        public ?string $openUrl = null
    ) {
    }

    public function broadcastOn()
    {
        return new PrivateChannel('member.' . $this->memberId);
    }

    public function broadcastAs()
    {
        return 'portal-alert';
    }

    public function broadcastWith()
    {
        return [
            'type' => $this->type,
            'title_ar' => $this->titleAr,
            'title_en' => $this->titleEn,
            'message_ar' => $this->messageAr,
            'message_en' => $this->messageEn,
            'url' => $this->url,
            'unread_count' => $this->unreadCount,
            'open_url' => $this->openUrl,
        ];
    }
}
