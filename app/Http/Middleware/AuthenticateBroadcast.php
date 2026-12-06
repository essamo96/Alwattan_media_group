<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/**
 * Allows either admin or approved member sessions to authorize private channels.
 */
class AuthenticateBroadcast
{
    public function handle(Request $request, Closure $next)
    {
        if (auth('admin')->check()) {
            // Ensure channel callbacks / Auth::user() resolve the admin session
            auth()->shouldUse('admin');
            return $next($request);
        }

        if (auth('member')->check() && auth('member')->user()->isApproved()) {
            auth()->shouldUse('member');
            return $next($request);
        }

        return response('Unauthorized.', 403);
    }
}
