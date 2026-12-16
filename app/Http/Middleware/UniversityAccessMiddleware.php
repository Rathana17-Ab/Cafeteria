<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Permits Super Admins and University Managers onto shared university-level
 * administrative routes without weakening Super-Admin-only endpoints.
 */
class UniversityAccessMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user === null || ! $user->canAccessAdminConsole()) {
            abort(403, 'Unauthorized. University administration access required.');
        }

        return $next($request);
    }
}
