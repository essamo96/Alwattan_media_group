<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/**
 * Anti-hotlink / anti-IDM gate for HLS playlist, segments, and AES keys.
 * Relies on signed URLs + session + Referer checks.
 */
class ProtectMediaStream
{
    public function handle(Request $request, Closure $next)
    {
        if (!$request->hasValidSignature()) {
            abort(403, 'Invalid or expired stream signature.');
        }

        if (!$request->hasSession() || !$request->session()->isStarted()) {
            abort(403, 'Streaming requires an active session.');
        }

        $referer = (string) $request->headers->get('Referer', '');
        $origin = (string) $request->headers->get('Origin', '');
        $appHost = parse_url(config('app.url'), PHP_URL_HOST);
        $allowedHosts = array_filter([
            $appHost,
            $request->getHost(),
        ]);

        $refererHost = $referer !== '' ? parse_url($referer, PHP_URL_HOST) : null;
        $originHost = $origin !== '' ? parse_url($origin, PHP_URL_HOST) : null;

        // Allow same-host Referer/Origin; reject obvious external downloaders with foreign hosts.
        if ($refererHost && !in_array($refererHost, $allowedHosts, true)) {
            abort(403, 'Hotlinking is not allowed.');
        }
        if ($originHost && !in_array($originHost, $allowedHosts, true)) {
            abort(403, 'Cross-origin streaming is not allowed.');
        }

        $ua = strtolower((string) $request->userAgent());
        $blockedAgents = ['idm', 'internet download manager', 'libwww-perl', 'wget', 'curl/'];
        foreach ($blockedAgents as $needle) {
            if ($needle !== '' && str_contains($ua, $needle)) {
                abort(403, 'Downloader agents are blocked.');
            }
        }

        return $next($request);
    }
}
