<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Session;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $supported = config('app.supported_locales', ['en', 'am', 'om', 'ti']);

        // 1. Query parameter override (?locale=... or ?lang=...)
        $queryLocale = $request->query('locale') ?? $request->query('lang');
        if ($queryLocale && in_array($queryLocale, $supported, true)) {
            $locale = $queryLocale;
        } else {
            // 2. Primary: Session
            $locale = $request->session()->get('locale');

            // 3. Secondary: Cookie
            if (! $locale || ! in_array($locale, $supported, true)) {
                $locale = $request->cookie('locale');
            }

            // 4. Fallback: Default app locale
            if (! $locale || ! in_array($locale, $supported, true)) {
                $locale = config('app.locale', 'am');
            }
        }

        App::setLocale($locale);

        if (! $request->session()->has('locale') || $request->session()->get('locale') !== $locale) {
            $request->session()->put('locale', $locale);
        }

        cookie()->queue(cookie()->forever('locale', $locale));

        return $next($request);
    }
}
