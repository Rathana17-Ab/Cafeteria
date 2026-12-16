<?php

namespace App\Http\Controllers\Admin;

use App\Enums\CounterOwnershipType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AssignCounterUserRequest;
use App\Http\Requests\Admin\StoreCounterRequest;
use App\Http\Requests\Admin\UpdateCounterRequest;
use App\Http\Requests\Admin\UpdateCounterUserRoleRequest;
use App\Models\Counter;
use App\Models\User;
use App\Models\Vendor;
use App\Services\VendorService;
use App\Support\ImageUpload;
use DomainException;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class CounterController extends Controller
{
    public function index(Request $request): View
    {
        $query = Counter::withCount([
            'menuItems',
            'users',
            'orders',
            'orders as active_orders_count' => function ($q) {
                $q->kitchenVisible()->whereIn('status', [\App\Enums\OrderStatus::Pending, \App\Enums\OrderStatus::Preparing]);
            },
            'users as staff_count' => function ($q) {
                $q->where('counter_users.role', 'staff');
            },
        ])->with([
            'vendor:id,name,slug',
            'menuItems' => function ($q) {
                $q->select('id', 'counter_id', 'name')->take(4);
            },
        ]);

        if ($request->filled('search')) {
            $search = $request->string('search')->trim()->value();
            $query->where(fn ($q) => $q
                ->where('name', 'like', "%{$search}%")
                ->orWhere('slug', 'like', "%{$search}%"));
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $ownershipFilter = $request->string('ownership')->value();
        if ($ownershipFilter !== '' && CounterOwnershipType::tryFrom($ownershipFilter) !== null) {
            $query->where('ownership_type', $ownershipFilter);
        }

        $sort = (string) $request->input('sort', 'name');
        if ($sort === 'dishes') {
            $query->orderByDesc('menu_items_count')->orderBy('name');
        } elseif ($sort === 'orders') {
            $query->orderByDesc('orders_count')->orderBy('name');
        } else {
            $query->orderBy('name');
        }

        $counters = $query->paginate(15)->withQueryString();

        return view('admin.counters.index', compact('counters'));
    }

    public function create(): View
    {
        $vendors = Vendor::query()->active()->orderBy('name')->get(['id', 'name', 'slug']);

        return view('admin.counters.create', compact('vendors'));
    }

    public function store(StoreCounterRequest $request, VendorService $vendorService): RedirectResponse
    {
        $validated = $request->validated();
        $ownershipType = isset($validated['ownership_type'])
            ? CounterOwnershipType::from((string) $validated['ownership_type'])
            : CounterOwnershipType::UniversityOwned;

        if ($ownershipType === CounterOwnershipType::VendorOperated && ! ($request->user()?->isSuperAdmin() ?? false)) {
            abort(403, 'Only Super Admins can assign vendor counter ownership.');
        }

        $data = collect($validated)->except(['image', 'remove_image', 'ownership_type', 'vendor_id'])->all();
        $data['image_url'] = ImageUpload::resolve($request, 'counters');

        $counter = Counter::create($data);

        if ($ownershipType === CounterOwnershipType::VendorOperated && ! empty($validated['vendor_id'])) {
            try {
                $vendor = Vendor::findOrFail((int) $validated['vendor_id']);
                $vendorService->assignCounterToVendor($counter, $vendor);
            } catch (DomainException $e) {
                return redirect()->route('admin.counters.show', $counter)->with('error', $e->getMessage());
            }
        }

        return redirect()->route('admin.counters.index')->with('success', 'Counter created successfully!');
    }

    public function show(Counter $counter): View
    {
        $counter->loadCount(['menuItems', 'users', 'orders']);
        $counter->load([
            'vendor:id,name,slug,status,contact_name',
            'agreements' => fn ($q) => $q->with('vendor:id,name,slug')->latest('effective_from'),
            'users' => function ($q) {
                $q->withPivot('role')->orderBy('role', 'desc');
            },
        ]);

        $activeAgreement = $counter->effectiveAgreementForDate();

        $recentOrders = $counter->orders()
            ->with(['user:id,name,email', 'items.menuItem:id,name'])
            ->latest()
            ->limit(8)
            ->get();

        $menuItems = $counter->menuItems()
            ->with('category:id,name')
            ->latest()
            ->limit(8)
            ->get();

        $revenueCents = (int) $counter->orders()->where('status', 'completed')->sum('total_amount');
        $activeQueueCount = (int) $counter->orders()->whereIn('status', ['pending', 'preparing', 'ready'])->count();
        $availableItemsCount = (int) $counter->menuItems()->where('is_available', true)->count();

        return view('admin.counters.show', compact(
            'counter',
            'activeAgreement',
            'recentOrders',
            'menuItems',
            'revenueCents',
            'activeQueueCount',
            'availableItemsCount',
        ));
    }

    public function edit(Counter $counter): View
    {
        $vendors = Vendor::query()->active()->orderBy('name')->get(['id', 'name', 'slug']);

        return view('admin.counters.edit', compact('counter', 'vendors'));
    }

    public function update(UpdateCounterRequest $request, Counter $counter, VendorService $vendorService): RedirectResponse
    {
        $validated = $request->validated();
        $data = collect($validated)->except(['image', 'remove_image', 'ownership_type', 'vendor_id'])->all();
        $data['image_url'] = ImageUpload::resolve($request, 'counters', $counter->image_url);

        $requestedOwnership = isset($validated['ownership_type'])
            ? CounterOwnershipType::from((string) $validated['ownership_type'])
            : $counter->ownership_type;
        $requestedVendorId = $requestedOwnership === CounterOwnershipType::VendorOperated && ! empty($validated['vendor_id'])
            ? (int) $validated['vendor_id']
            : null;

        $ownershipChanged = $requestedOwnership !== $counter->ownership_type
            || $requestedVendorId !== $counter->vendor_id;

        if ($ownershipChanged) {
            Gate::authorize('manageOwnership', $counter);

            try {
                if ($requestedOwnership === CounterOwnershipType::VendorOperated && $requestedVendorId !== null) {
                    $vendor = Vendor::findOrFail($requestedVendorId);
                    $vendorService->assignCounterToVendor($counter, $vendor);
                } else {
                    $vendorService->convertCounterToUniversityOwned($counter);
                }
            } catch (DomainException $e) {
                return back()->withInput()->with('error', $e->getMessage());
            }
        }

        $counter->refresh()->update($data);

        return redirect()->route('admin.counters.index')->with('success', 'Counter updated successfully!');
    }

    public function updateStatus(Request $request, Counter $counter): JsonResponse|RedirectResponse
    {
        Gate::authorize('update', $counter);

        $validated = $request->validate([
            'status' => ['required', Rule::in(['active', 'maintenance', 'inactive'])],
        ]);

        $counter->update(['status' => $validated['status']]);

        $label = match ($validated['status']) {
            'active' => 'Active',
            'maintenance' => 'Maintenance',
            default => 'Inactive',
        };

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'status' => $counter->status,
                'label' => $label,
            ]);
        }

        return back()->with('success', "{$counter->name} status updated to {$label}.");
    }

    public function destroy(Counter $counter): RedirectResponse
    {
        if ($counter->menuItems()->count() > 0 || $counter->orders()->count() > 0) {
            return back()->with('error', 'Cannot delete counter with existing menu items or orders!');
        }

        ImageUpload::deleteLocalIfOwned($counter->image_url);
        $counter->delete();

        return redirect()->route('admin.counters.index')->with('success', 'Counter deleted successfully!');
    }

    public function assignUser(AssignCounterUserRequest $request, Counter $counter): RedirectResponse
    {

        $counter->users()->syncWithoutDetaching([
            $request->user_id => ['role' => $request->role],
        ]);

        return back()->with('success', 'User assigned to counter!');
    }

    public function updateUserRole(UpdateCounterUserRoleRequest $request, Counter $counter, User $user): RedirectResponse
    {

        $counter->users()->updateExistingPivot($user->id, ['role' => $request->role]);

        return back()->with('success', 'User role updated!');
    }

    public function removeUser(Counter $counter, User $user): RedirectResponse
    {
        if ($counter->admins()->where('users.id', $user->id)->exists() &&
            $counter->admins()->count() === 1) {
            return back()->with('error', 'Cannot remove the last admin!');
        }

        $counter->users()->detach($user->id);

        return back()->with('success', 'User removed from counter!');
    }
}
