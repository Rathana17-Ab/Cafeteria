<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\MenuItem;
use App\Models\User;
use App\Support\ApiPayload;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class FavoriteController extends Controller
{
    /**
     * List the authenticated user's favorite menu items.
     */
    public function index(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $items = $user->favoriteMenuItems()
            ->with(['category', 'counter'])
            ->orderBy('name')
            ->get();

        $lookup = $items->pluck('id')->mapWithKeys(fn ($id): array => [(int) $id => (int) $id])->all();

        return response()->json([
            'favorite_ids' => array_values($lookup),
            'items' => $items->map(fn (MenuItem $item): array => ApiPayload::menuItem($request, $item, $lookup))->values(),
        ]);
    }

    /**
     * Toggle a menu item in the authenticated user's favorites.
     */
    public function toggle(Request $request, MenuItem $menuItem): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $result = $user->favoriteMenuItems()->toggle([$menuItem->id]);
        $isFavorite = ! empty($result['attached']);

        return response()->json([
            'success' => true,
            'favorited' => $isFavorite,
            'menu_item_id' => $menuItem->id,
            'message' => $isFavorite
                ? "{$menuItem->name} saved to Favourites."
                : "{$menuItem->name} removed from Favourites.",
        ]);
    }
}
