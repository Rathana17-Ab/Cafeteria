<?php

namespace App\Http\Controllers\Vendor;

use App\Enums\CounterRole;
use App\Enums\VendorUserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Vendor\StoreVendorStaffRequest;
use App\Models\Counter;
use App\Models\User;
use App\Models\Vendor;
use App\Services\VendorService;
use DomainException;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

class UserController extends Controller
{
    public function index(Vendor $vendor): View
    {
        Gate::authorize('manageUsers', $vendor);

        $team = $vendor->users()
            ->with(['counters' => fn ($q) => $q->where('counters.vendor_id', $vendor->id)])
            ->orderBy('name')
            ->get();

        $vendorCounters = $vendor->counters()->orderBy('name')->get(['id', 'name', 'slug']);

        $availableUsers = User::query()
            ->where('is_admin', false)
            ->whereNull('university_role')
            ->whereDoesntHave('activeVendors')
            ->orderBy('name')
            ->get(['id', 'name', 'email']);

        return view('vendor.users.index', compact('vendor', 'team', 'vendorCounters', 'availableUsers'));
    }

    public function store(StoreVendorStaffRequest $request, Vendor $vendor, VendorService $vendors): RedirectResponse
    {
        $validated = $request->validated();
        $targetUser = User::findOrFail((int) $validated['user_id']);
        $role = VendorUserRole::from((string) $validated['role']);

        try {
            $vendors->assignUser($vendor, $targetUser, $role, $request->user(), true);

            if (! empty($validated['counter_id'])) {
                $counter = Counter::findOrFail((int) $validated['counter_id']);
                $counterRole = $role === VendorUserRole::Staff ? CounterRole::Staff : CounterRole::Admin;
                $vendors->assignUserToCounter($counter, $targetUser, $counterRole);
            }
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "{$targetUser->name} updated on {$vendor->name} roster.");
    }

    public function destroy(Vendor $vendor, User $user, VendorService $vendors): RedirectResponse
    {
        Gate::authorize('manageUsers', $vendor);

        if (! $vendor->users()->where('users.id', $user->id)->exists()) {
            abort(404);
        }

        try {
            $vendors->removeUser($vendor, $user);
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "{$user->name} removed from vendor team.");
    }
}
