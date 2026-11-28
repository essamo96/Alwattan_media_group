<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Broadcast;

class BroadcastServiceProvider extends ServiceProvider
{
    /**
     * Bootstrap any application services.
     *
     * @return void
     */
    public function boot()
    {
        // Default app guard is "teacher"; admin panel uses "admin", portal uses
        // "member". Private channel auth must accept either active session.
        Broadcast::routes(['middleware' => ['web', \App\Http\Middleware\AuthenticateBroadcast::class]]);

        require base_path('routes/channels.php');
    }
}
