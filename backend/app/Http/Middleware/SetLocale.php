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
            // 2. Custom X-Locale or Accept-Language headers (for API requests)
            $header = $request->header('X-Locale');
            if (! $header && $request->header('Accept-Language')) {
                $langs = explode(',', $request->header('Accept-Language'));
                $first = strtolower(trim(explode(';', $langs[0])[0]));
                $code = substr($first, 0, 2);
                if (in_array($code, $supported, true)) {
                    $header = $code;
                }
            }

            if ($header && in_array($header, $supported, true)) {
                $locale = $header;
            } else {
                // 3. Primary: Session
                $locale = $request->hasSession() ? $request->session()->get('locale') : null;

                // 4. Secondary: Cookie
                if (! $locale || ! in_array($locale, $supported, true)) {
                    $locale = $request->cookie('locale');
                }

                // 5. Fallback: Default app locale
                if (! $locale || ! in_array($locale, $supported, true)) {
                    $locale = config('app.locale', 'am');
                }
            }
        }

        App::setLocale($locale);

        if ($request->hasSession()) {
            if (! $request->session()->has('locale') || $request->session()->get('locale') !== $locale) {
                $request->session()->put('locale', $locale);
            }
        }

        cookie()->queue(cookie()->forever('locale', $locale));

        return $next($request);
    }
}
