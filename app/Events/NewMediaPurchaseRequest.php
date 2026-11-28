<?php

namespace App\Events;

use App\Models\MediaPurchaseRequest;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class NewMediaPurchaseRequest implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(public MediaPurchaseRequest $request)
    {
    }

    public function broadcastOn()
    {
        return new PrivateChannel('admin-notifications');
    }

    public function broadcastAs()
    {
        return 'new-media-purchase-request';
    }

    public function broadcastWith()
    {
        $this->request->loadMissing(['member', 'mediaItem']);

        return [
            'id' => $this->request->id,
            'member_name' => optional($this->request->member)->name,
            'media_title' => optional($this->request->mediaItem)->title_ar,
            'open_count' => MediaPurchaseRequest::openCount(),
            'created_at' => optional($this->request->created_at)->format('Y-m-d H:i'),
        ];
    }
}
