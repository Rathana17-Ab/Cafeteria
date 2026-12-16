<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreMenuItemRequest as AdminStoreMenuItemRequest;
use App\Http\Requests\Admin\UpdateMenuItemRequest as AdminUpdateMenuItemRequest;
use App\Models\Category;
use App\Models\Counter;
use App\Models\MenuItem;
use App\Support\ImageUpload;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class MenuItemController extends Controller
{
    public function index(Request $request): View
    {
        $summaryRow = MenuItem::query()
            ->selectRaw('COUNT(*) as total')
            ->selectRaw('COALESCE(SUM(CASE WHEN is_available THEN 1 ELSE 0 END), 0) as available')
            ->selectRaw('COALESCE(AVG(price), 0) as avg_price')
            ->first();

        $totalCount = (int) ($summaryRow->total ?? 0);
        $availableCount = (int) ($summaryRow->available ?? 0);

        $stats = [
            'total' => $totalCount,
            'available' => $availableCount,
            'sold_out' => max(0, $totalCount - $availableCount),
            'avg_price' => (int) round((float) ($summaryRow->avg_price ?? 0)),
        ];

        $query = MenuItem::with(['category', 'counter']);

        if ($request->filled('search')) {
            $search = $request->string('search')->trim()->value();
            $query->where(function ($q) use ($search): void {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        if ($request->filled('category')) {
            $query->where('category_id', $request->integer('category'));
        }

        if ($request->filled('counter')) {
            $query->where('counter_id', $request->integer('counter'));
        }

        $stock = $request->string('stock')->value();
        if ($stock === 'available') {
            $query->where('is_available', true);
        } elseif ($stock === 'sold_out') {
            $query->where('is_available', false);
        }

        $sort = $request->string('sort')->value();
        if ($sort === 'price_asc') {
            $query->orderBy('price')->orderBy('name');
        } elseif ($sort === 'price_desc') {
            $query->orderByDesc('price')->orderBy('name');
        } elseif ($sort === 'newest') {
            $query->latest()->orderBy('name');
        } else {
            $query->orderBy('name');
        }

        $menuItems = $query->paginate(15)->withQueryString();
        $categories = Category::withCount('menuItems')->orderBy('name')->get();
        $counters = Counter::orderBy('name')->get();

        return view('admin.menu-items.index', compact('menuItems', 'categories', 'counters', 'stats'));
    }

    public function create(): View
    {
        $categories = Category::orderBy('name')->get();
        $counters = Counter::orderBy('name')->get();

        return view('admin.menu-items.create', compact('categories', 'counters'));
    }

    public function store(AdminStoreMenuItemRequest $request): RedirectResponse
    {
        $data = collect($request->validated())->except(['image', 'remove_image'])->all();
        $data['image_url'] = ImageUpload::resolve($request, 'menu-items');

        MenuItem::create($data);

        return redirect()->route('admin.menu-items.index')->with('success', 'Menu item created successfully!');
    }

    public function edit(MenuItem $menuItem): View
    {
        $categories = Category::orderBy('name')->get();
        $counters = Counter::orderBy('name')->get();

        return view('admin.menu-items.edit', compact('menuItem', 'categories', 'counters'));
    }

    public function update(AdminUpdateMenuItemRequest $request, MenuItem $menuItem): RedirectResponse
    {
        $data = collect($request->validated())->except(['image', 'remove_image'])->all();
        $data['image_url'] = ImageUpload::resolve($request, 'menu-items', $menuItem->image_url);

        $menuItem->update($data);

        return redirect()->route('admin.menu-items.index')->with('success', 'Menu item updated successfully!');
    }

    public function destroy(MenuItem $menuItem): RedirectResponse
    {
        ImageUpload::deleteLocalIfOwned($menuItem->image_url);
        $menuItem->delete();

        return redirect()->route('admin.menu-items.index')->with('success', 'Menu item deleted successfully!');
    }

    public function toggleAvailability(MenuItem $menuItem): mixed
    {
        $menuItem->update(['is_available' => ! $menuItem->is_available]);

        if (request()->wantsJson()) {
            return response()->json([
                'success' => true,
                'is_available' => $menuItem->is_available,
                'name' => $menuItem->name,
            ]);
        }

        return back()->with('success', 'Availability updated!');
    }
}
