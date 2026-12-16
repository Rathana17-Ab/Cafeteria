<?php

namespace App\Http\Controllers\Counter;

use App\Http\Controllers\Controller;
use App\Http\Requests\Counter\StoreMenuItemRequest as CounterStoreMenuItemRequest;
use App\Http\Requests\Counter\UpdateMenuItemRequest as CounterUpdateMenuItemRequest;
use App\Models\Category;
use App\Models\Counter;
use App\Models\MenuItem;
use App\Services\NotificationDispatcher;
use App\Support\ImageUpload;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class MenuItemController extends Controller
{
    public function index(Request $request, Counter $counter): View
    {
        $query = $counter->menuItems()->with('category');

        if ($request->filled('search')) {
            $search = $request->string('search')->trim()->value();
            $query->where(function ($q) use ($search): void {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        if ($request->filled('category')) {
            $query->where('category_id', (int) $request->input('category'));
        }

        if ($request->input('stock') === 'available') {
            $query->where('is_available', true);
        } elseif ($request->input('stock') === 'sold_out') {
            $query->where('is_available', false);
        }

        match ($request->string('sort')->value()) {
            'price_asc' => $query->orderBy('price'),
            'price_desc' => $query->orderByDesc('price'),
            'newest' => $query->latest(),
            default => $query->orderBy('name'),
        };

        $menuItems = $query->paginate(15)->withQueryString();

        $total = $counter->menuItems()->count();
        $available = $counter->menuItems()->where('is_available', true)->count();
        $stats = [
            'total' => $total,
            'available' => $available,
            'sold_out' => max(0, $total - $available),
            'avg_price' => (int) round((float) ($counter->menuItems()->avg('price') ?? 0)),
        ];

        $categories = Category::withCount(['menuItems' => fn ($q) => $q->where('counter_id', $counter->id)])
            ->orderBy('name')
            ->get();

        return view('counter.menu-items.index', compact('counter', 'menuItems', 'stats', 'categories'));
    }

    public function create(Counter $counter): View
    {
        $categories = Category::orderBy('name')->get();

        return view('counter.menu-items.create', compact('counter', 'categories'));
    }

    public function store(CounterStoreMenuItemRequest $request, Counter $counter): RedirectResponse
    {
        $data = collect($request->validated())->except(['image', 'remove_image'])->all();
        $data['image_url'] = ImageUpload::resolve($request, 'menu-items');

        $counter->menuItems()->create($data);

        return redirect()->route('counter.menu-items.index', $counter)->with('success', 'Menu item created successfully!');
    }

    public function edit(Counter $counter, MenuItem $menuItem): View
    {
        $this->authorizeMenuItem($counter, $menuItem);

        $categories = Category::orderBy('name')->get();

        return view('counter.menu-items.edit', compact('counter', 'menuItem', 'categories'));
    }

    public function update(CounterUpdateMenuItemRequest $request, Counter $counter, MenuItem $menuItem): RedirectResponse
    {
        $this->authorizeMenuItem($counter, $menuItem);

        $data = collect($request->validated())->except(['image', 'remove_image'])->all();
        $data['image_url'] = ImageUpload::resolve($request, 'menu-items', $menuItem->image_url);

        $menuItem->update($data);

        return redirect()->route('counter.menu-items.index', $counter)->with('success', 'Menu item updated successfully!');
    }

    public function destroy(Counter $counter, MenuItem $menuItem): RedirectResponse
    {
        $this->authorizeMenuItem($counter, $menuItem);

        ImageUpload::deleteLocalIfOwned($menuItem->image_url);
        $menuItem->delete();

        return redirect()->route('counter.menu-items.index', $counter)->with('success', 'Menu item deleted successfully!');
    }

    public function toggleAvailability(Request $request, Counter $counter, MenuItem $menuItem, NotificationDispatcher $notifications): JsonResponse|RedirectResponse
    {
        $this->authorizeMenuItem($counter, $menuItem);

        $newState = ! $menuItem->is_available;
        $menuItem->update(['is_available' => $newState]);

        if (! $newState) {
            $notifications->notifyStockAlert($menuItem, 'out_of_stock');
        }

        if ($request->wantsJson()) {
            return response()->json(['is_available' => $newState]);
        }

        return back()->with('success', 'Availability updated!');
    }

    private function authorizeMenuItem(Counter $counter, MenuItem $menuItem): void
    {
        if ($menuItem->counter_id !== $counter->id) {
            abort(403, 'This menu item does not belong to this counter.');
        }
    }
}
