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
        $supported = config('app.supported_locales', ['en', 'am']);

        // 1. Primary: Session
        $locale = $request->session()->get('locale');

        // 2. Secondary: Cookie
        if (! $locale || ! in_array($locale, $supported, true)) {
            $locale = $request->cookie('locale');
        }

        // 3. Fallback: Default app locale
        if (! $locale || ! in_array($locale, $supported, true)) {
            $locale = config('app.locale', 'am');
        }

        App::setLocale($locale);

        if (! $request->session()->has('locale') || $request->session()->get('locale') !== $locale) {
            $request->session()->put('locale', $locale);
        }

        return $next($request);
    }
}
