<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AgreementStatus;
use App\Enums\VendorStatus;
use App\Enums\VendorUserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AssignVendorUserRequest;
use App\Http\Requests\Admin\StoreVendorRequest;
use App\Http\Requests\Admin\UpdateVendorRequest;
use App\Models\User;
use App\Models\Vendor;
use App\Services\VendorService;
use DomainException;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class VendorController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Vendor::class);

        $query = Vendor::query()
            ->withCount([
                'counters',
                'users as active_users_count' => fn ($q) => $q->where('vendor_users.is_active', true),
                'agreements as active_agreements_count' => fn ($q) => $q->where('status', AgreementStatus::Active->value),
            ])
            ->with(['counters:id,vendor_id,name,slug,status']);

        if ($request->filled('search')) {
            $search = $request->string('search')->trim()->value();
            $query->where(function ($q) use ($search): void {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('slug', 'like', "%{$search}%")
                    ->orWhere('contact_name', 'like', "%{$search}%")
                    ->orWhere('contact_email', 'like', "%{$search}%");
            });
        }

        $statusFilter = $request->string('status')->value();
        if ($statusFilter !== '' && VendorStatus::tryFrom($statusFilter) !== null) {
            $query->where('status', $statusFilter);
        }

        match ($request->string('sort')->value()) {
            'counters' => $query->orderByDesc('counters_count')->orderBy('name'),
            'recent' => $query->latest(),
            default => $query->orderBy('name'),
        };

        $vendors = $query->paginate(15)->withQueryString();

        $summary = [
            'total' => Vendor::count(),
            'active' => Vendor::where('status', VendorStatus::Active->value)->count(),
            'suspended' => Vendor::where('status', VendorStatus::Suspended->value)->count(),
            'inactive' => Vendor::where('status', VendorStatus::Inactive->value)->count(),
        ];

        return view('admin.vendors.index', compact('vendors', 'summary'));
    }

    public function create(): View
    {
        Gate::authorize('create', Vendor::class);

        $eligibleOwners = User::query()
            ->where('is_admin', false)
            ->whereNull('university_role')
            ->whereDoesntHave('activeVendors')
            ->orderBy('name')
            ->get(['id', 'name', 'email']);

        return view('admin.vendors.create', compact('eligibleOwners'));
    }

    public function store(StoreVendorRequest $request, VendorService $vendors): RedirectResponse
    {
        $validated = $request->validated();
        $owner = ! empty($validated['owner_user_id'])
            ? User::findOrFail((int) $validated['owner_user_id'])
            : null;

        try {
            $vendor = $vendors->createVendor($validated, $request->user(), $owner);
        } catch (DomainException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()
            ->route('admin.vendors.show', $vendor)
            ->with('success', "Vendor '{$vendor->name}' created successfully.");
    }

    public function show(Vendor $vendor): View
    {
        Gate::authorize('view', $vendor);

        $vendor->load([
            'creator:id,name',
            'counters' => fn ($q) => $q->withCount(['menuItems', 'orders'])->orderBy('name'),
            'agreements' => fn ($q) => $q->with('counter:id,name,slug')->latest('effective_from'),
            'users' => fn ($q) => $q->orderBy('name'),
        ]);

        $availableUsers = User::query()
            ->whereDoesntHave('activeVendors')
            ->orderBy('name')
            ->get(['id', 'name', 'email']);

        $vendorOrdersCount = $vendor->orders()->count();
        $vendorSalesCents = (int) $vendor->orders()
            ->where('status', 'completed')
            ->sum('total_amount');

        return view('admin.vendors.show', compact(
            'vendor',
            'availableUsers',
            'vendorOrdersCount',
            'vendorSalesCents',
        ));
    }

    public function edit(Vendor $vendor): View
    {
        Gate::authorize('update', $vendor);

        return view('admin.vendors.edit', compact('vendor'));
    }

    public function update(UpdateVendorRequest $request, Vendor $vendor, VendorService $vendors): RedirectResponse
    {
        try {
            $vendors->updateVendor($vendor, $request->validated());
        } catch (DomainException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()
            ->route('admin.vendors.show', $vendor)
            ->with('success', 'Vendor profile updated successfully.');
    }

    public function assignUser(AssignVendorUserRequest $request, Vendor $vendor, VendorService $vendors): RedirectResponse
    {
        $validated = $request->validated();
        $targetUser = User::findOrFail((int) $validated['user_id']);
        $role = VendorUserRole::from((string) $validated['role']);
        $isActive = array_key_exists('is_active', $validated) ? (bool) $validated['is_active'] : true;

        try {
            $vendors->assignUser($vendor, $targetUser, $role, $request->user(), $isActive);
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "{$targetUser->name} assigned to {$vendor->name} as {$role->label()}.");
    }

    public function removeUser(Vendor $vendor, User $user, VendorService $vendors): RedirectResponse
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
