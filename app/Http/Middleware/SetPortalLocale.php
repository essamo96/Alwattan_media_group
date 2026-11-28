<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;

/**
 * Portal auth routes live outside the LaravelLocalization URL prefix, so they
 * would always render in the default locale. This reads the same `locale`
 * session key the public site writes (LocaleSessionRedirect), and lets
 * `?lang=ar|en` switch it — which also carries back to the public site.
 */
class SetPortalLocale
{
    private const SUPPORTED = ['ar', 'en'];

    public function handle(Request $request, Closure $next)
    {
        $requested = $request->query('lang');
        if (is_string($requested) && in_array($requested, self::SUPPORTED, true)) {
            $request->session()->put('locale', $requested);
        }

        $locale = $request->session()->get('locale', config('app.locale'));
        if (in_array($locale, self::SUPPORTED, true)) {
            App::setLocale($locale);
        }

        return $next($request);
    }
}
