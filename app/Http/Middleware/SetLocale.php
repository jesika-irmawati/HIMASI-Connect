<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    /**
     * Apply the locale stored in the session or cookie to the current request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Guest authentication pages are intentionally Indonesian-only and have no language switcher.
        if ($request->routeIs('auth.login', 'auth.login.store', 'auth.password.*')) {
            App::setLocale(config('app.locale'));

            return $next($request);
        }

        $locale = $request->hasSession() ? $request->session()->get('locale') : null;

        $locale ??= $request->cookie('himasi_locale');

        $locale ??= config('app.locale');

        if (in_array($locale, ['id', 'en'], true)) {
            App::setLocale($locale);
        }

        return $next($request);
    }
}
