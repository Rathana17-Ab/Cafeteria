<?php

namespace App\Http\Controllers\Counter;

use App\Enums\CounterRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Counter\StoreUserRequest as CounterStoreUserRequest;
use App\Http\Requests\Counter\UpdateUserRoleRequest as CounterUpdateUserRoleRequest;
use App\Models\Counter;
use App\Models\User;
use App\Services\VendorService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class UserController extends Controller
{
    public function index(Request $request, Counter $counter): View
    {
        $query = $counter->users()->withPivot('role');

        if ($request->filled('search')) {
            $search = $request->string('search')->trim()->value();
            $query->where(function ($q) use ($search): void {
                $q->where('users.name', 'like', "%{$search}%")
                    ->orWhere('users.email', 'like', "%{$search}%");
            });
        }

        if (in_array($request->string('role')->value(), ['admin', 'staff'], true)) {
            $query->wherePivot('role', $request->string('role')->value());
        }

        match ($request->string('sort')->value()) {
            'name' => $query->orderBy('users.name'),
            default => $query->orderByPivot('created_at', 'desc'),
        };

        $users = $query->paginate(20)->withQueryString();

        $availableQuery = User::query()
            ->whereDoesntHave('counters', function ($q) use ($counter): void {
                $q->where('counters.id', $counter->id);
            });

        if ($counter->isVendorOperated()) {
            $availableQuery->whereHas('activeVendors', function ($q) use ($counter): void {
                $q->where('vendors.id', $counter->vendor_id);
            });
        } else {
            $availableQuery->whereDoesntHave('activeVendors');
        }

        $availableUsers = $availableQuery->orderBy('name')->get();

        $totalTeam = $counter->users()->count();
        $adminsCount = $counter->users()->wherePivot('role', 'admin')->count();
        $staffCount = max(0, $totalTeam - $adminsCount);

        $staffStats = [
            'total' => $totalTeam,
            'admins' => $adminsCount,
            'staff' => $staffCount,
            'available_to_add' => $availableUsers->count(),
        ];

        return view('counter.users.index', compact('counter', 'users', 'availableUsers', 'staffStats'));
    }

    public function store(CounterStoreUserRequest $request, Counter $counter, VendorService $vendors): RedirectResponse
    {
        $targetUser = User::findOrFail((int) $request->validated('user_id'));
        $role = CounterRole::from((string) $request->validated('role'));

        $vendors->assignUserToCounter($counter, $targetUser, $role);

        return back()->with('success', 'User added to counter successfully!');
    }

    public function updateRole(CounterUpdateUserRoleRequest $request, Counter $counter, User $user): RedirectResponse
    {
        if (! $counter->users()->where('users.id', $user->id)->exists()) {
            abort(404);
        }

        if ($counter->isVendorOperated()
            && $counter->vendor !== null
            && $user->isVendorOwner($counter->vendor)
            && $request->string('role')->value() !== 'admin') {
            return back()->with('error', 'Cannot demote a vendor owner from counter admin access.');
        }

        if ($request->string('role')->value() !== 'admin'
            && $counter->admins()->where('users.id', $user->id)->exists()
            && $counter->admins()->count() === 1) {
            return back()->with('error', 'Cannot demote the last admin!');
        }

        $counter->users()->updateExistingPivot($user->id, ['role' => $request->validated('role')]);

        return back()->with('success', 'User role updated!');
    }

    public function destroy(Counter $counter, User $user): RedirectResponse
    {
        if (! $counter->users()->where('users.id', $user->id)->exists()) {
            abort(404);
        }

        if ($counter->admins()->where('users.id', $user->id)->exists() &&
            $counter->admins()->count() === 1) {
            return back()->with('error', 'Cannot remove the last admin!');
        }

        $counter->users()->detach($user->id);

        return back()->with('success', 'User removed from counter!');
    }
}
