<?php

namespace App\Http\Middleware;

use App\Models\Counter;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class CounterMiddleware
{
    public function handle(Request $request, Closure $next, string $role = 'staff'): Response
    {
        $user = Auth::user();

        if (! $user) {
            abort(403, 'Unauthorized. Please log in.');
        }

        // Route model binding resolves {counter} to a model; anything else means
        // the counter does not exist, so refuse before touching the pivot.
        $counter = $request->route('counter');

        if (! $counter instanceof Counter) {
            abort(404, 'Counter not found.');
        }

        if (! $user->hasCounterAccess($counter)) {
            abort(403, 'Unauthorized. You do not have access to this counter.');
        }

        if ($role === 'admin' && ! $user->isCounterAdmin($counter)) {
            abort(403, 'Unauthorized. Admin access required for this counter.');
        }

        $request->merge(['current_counter' => $counter]);

        return $next($request);
    }
}
