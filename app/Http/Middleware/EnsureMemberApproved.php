<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class EnsureMemberApproved
{
    public function handle(Request $request, Closure $next)
    {
        $member = auth('member')->user();

        if (!$member) {
            return redirect()->route('portal.login');
        }

        if (!$member->isApproved()) {
            auth('member')->logout();
            return redirect()->route('portal.login')
                ->with('danger', 'حسابك غير مفعّل بعد. انتظر موافقة الإدارة.');
        }

        if ($member->must_change_password
            && !$request->routeIs('portal.password.*')
            && !$request->routeIs('portal.logout')) {
            return redirect()->route('portal.password.change');
        }

        return $next($request);
    }
}
