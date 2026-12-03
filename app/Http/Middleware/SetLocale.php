<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Sets the application locale (ar / en) from session, user preference, or Accept-Language header.
 */
class SetLocale
{
    private const SUPPORTED = ['ar', 'en'];

    public function handle(Request $request, Closure $next): Response
    {
        $locale = session('locale')
            ?? Auth::user()?->locale
            ?? $request->header('Accept-Language')
            ?? config('app.locale', 'ar');

        $locale = strtolower(substr((string) $locale, 0, 2));

        if (! in_array($locale, self::SUPPORTED, true)) {
            $locale = 'ar';
        }

        App::setLocale($locale);

        return $next($request);
    }
}
