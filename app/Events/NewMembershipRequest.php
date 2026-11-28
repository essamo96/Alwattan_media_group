<?php

namespace App\Events;

use App\Models\Member;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class NewMembershipRequest implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(public Member $member)
    {
    }

    public function broadcastOn()
    {
        return new PrivateChannel('admin-notifications');
    }

    public function broadcastAs()
    {
        return 'new-membership-request';
    }

    public function broadcastWith()
    {
        return [
            'id' => $this->member->id,
            'name' => $this->member->name,
            'email' => $this->member->email,
            'phone' => $this->member->phone,
            'pending_count' => Member::pendingCount(),
            'created_at' => optional($this->member->created_at)->format('Y-m-d H:i'),
        ];
    }
}
