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
        $locale = $request->cookie('himasi_locale');

        if (! $locale && $request->hasSession()) {
            $locale = $request->session()->get('locale');
        }

        $locale ??= config('app.locale');

        if (in_array($locale, ['id', 'en'], true)) {
            App::setLocale($locale);
        }

        return $next($request);
    }
}
