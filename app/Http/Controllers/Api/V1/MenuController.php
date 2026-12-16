<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\MenuItem;
use App\Models\MenuItemReview;
use App\Models\User;
use App\Support\ApiPayload;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MenuController extends Controller
{
    /**
     * Return menu items with dual-currency formatting, counter metadata, and user favorite state.
     * Supports ?category_id=X, ?counter_id=X, ?search=..., and ?include_unavailable=1.
     */
    public function index(Request $request): JsonResponse
    {
        $query = MenuItem::with(['category', 'counter']);

        if (! $request->boolean('include_unavailable')) {
            $query->where('is_available', true);
        }

        if ($request->filled('category_id')) {
            $query->where('category_id', $request->integer('category_id'));
        }

        if ($request->filled('counter_id')) {
            $query->where('counter_id', $request->integer('counter_id'));
        }

        if ($request->filled('search')) {
            $search = $request->string('search')->trim()->value();
            $query->where(function ($q) use ($search): void {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        $favoriteLookup = $this->resolveFavoriteLookup($request);

        $menuItems = $query
            ->orderBy('name')
            ->get()
            ->map(fn (MenuItem $item): array => ApiPayload::menuItem($request, $item, $favoriteLookup));

        return response()->json($menuItems);
    }

    /**
     * Return a single menu item with its recent student reviews.
     */
    public function show(Request $request, MenuItem $menuItem): JsonResponse
    {
        $menuItem->load([
            'category',
            'counter',
            'reviews' => fn ($q) => $q->with('user:id,name')->latest()->limit(15),
        ]);

        $favoriteLookup = $this->resolveFavoriteLookup($request);
        $payload = ApiPayload::menuItem($request, $menuItem, $favoriteLookup);

        $payload['reviews'] = $menuItem->reviews->map(fn (MenuItemReview $review): array => [
            'id' => $review->id,
            'rating' => (int) $review->rating,
            'comment' => $review->comment,
            'user_name' => $review->user?->name ?? 'Student',
            'created_at_human' => $review->created_at?->diffForHumans() ?? 'Recently',
        ])->values()->all();

        return response()->json($payload);
    }

    /**
     * @return array<int, int>
     */
    private function resolveFavoriteLookup(Request $request): array
    {
        /** @var User|null $user */
        $user = $request->user('sanctum') ?? $request->user();

        if ($user === null) {
            return [];
        }

        return $user->favoriteMenuItems()
            ->pluck('menu_items.id')
            ->mapWithKeys(fn ($id): array => [(int) $id => (int) $id])
            ->all();
    }
}
