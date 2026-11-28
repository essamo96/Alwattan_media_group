<?php

namespace App\Events;

use App\Models\MediaActivity;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class MediaActivityRecorded implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(public MediaActivity $activity)
    {
    }

    public function broadcastOn()
    {
        return new PrivateChannel('admin-notifications');
    }

    public function broadcastAs()
    {
        return 'media-activity';
    }

    public function broadcastWith()
    {
        $this->activity->loadMissing(['member', 'mediaItem']);

        return array_merge($this->activity->toFeedArray(), [
            'counts' => MediaActivity::unreadCounts(),
        ]);
    }
}
