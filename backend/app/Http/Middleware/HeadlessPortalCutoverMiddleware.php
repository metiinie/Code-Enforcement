<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class HeadlessPortalCutoverMiddleware
{
    /**
     * Handle an incoming request.
     * When HEADLESS_PORTAL=true, redirect legacy monolithic portal visits
     * to the modern Next.js Citizen Portal.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (config('app.headless_portal', false)) {
            $citizenUrl = rtrim(config('app.citizen_portal_url', 'http://localhost:3000'), '/');

            if ($request->is('/') || $request->is('home')) {
                return redirect($citizenUrl);
            }

            if ($request->is('complaint*')) {
                return redirect("{$citizenUrl}/complaints/new");
            }

            if ($request->is('tip*')) {
                return redirect("{$citizenUrl}/tips/new");
            }

            if ($request->is('transparency*')) {
                return redirect("{$citizenUrl}/transparency");
            }

            if ($request->is('track*')) {
                return redirect("{$citizenUrl}/track");
            }
        }

        return $next($request);
    }
}
