<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Eagerly loads the authenticated user's roles, permissions, and role-permissions
 * once per request. Without this, Spatie's HasRoles trait lazily loads these
 * relations on every hasRole()/can() call, causing 11+ duplicate SELECT queries
 * across Filament resources and widgets within a single page render.
 */
class EagerLoadUserRelations
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user) {
            $user->loadMissing(['roles', 'permissions', 'roles.permissions']);
        }

        return $next($request);
    }
}
