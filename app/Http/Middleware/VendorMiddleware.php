<?php

namespace App\Http\Middleware;

use App\Enums\VendorUserRole;
use App\Models\Vendor;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Enforces strict multi-vendor tenant isolation on vendor-scoped routes.
 */
class VendorMiddleware
{
    public function handle(Request $request, Closure $next, string $minimumRole = 'staff'): Response
    {
        $user = $request->user();

        if ($user === null) {
            abort(403, 'Unauthorized. Please log in.');
        }

        $vendor = $request->route('vendor');

        if (! $vendor instanceof Vendor) {
            abort(404, 'Vendor not found.');
        }

        if (! $user->isSuperAdmin()) {
            $role = $user->vendorRole($vendor);

            if ($role === null) {
                abort(403, 'Unauthorized. You do not have access to this vendor.');
            }

            $allowed = match ($minimumRole) {
                'owner' => $role === VendorUserRole::Owner,
                'manager' => in_array($role, [VendorUserRole::Owner, VendorUserRole::Manager], true),
                default => true,
            };

            if (! $allowed) {
                abort(403, 'Unauthorized. Insufficient vendor permissions.');
            }
        }

        $request->merge(['current_vendor' => $vendor]);

        return $next($request);
    }
}
