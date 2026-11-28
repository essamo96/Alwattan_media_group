<?php

namespace App\Services;

/**
 * Fire a broadcast event without letting a Pusher/network failure break the
 * user's request. With QUEUE_DRIVER=sync, ShouldBroadcast events are sent
 * inline, so an unreachable broadcaster would otherwise surface as a 500.
 */
class Realtime
{
    public static function dispatch(object $event): void
    {
        try {
            event($event);
        } catch (\Throwable $e) {
            report($e);
        }
    }
}
