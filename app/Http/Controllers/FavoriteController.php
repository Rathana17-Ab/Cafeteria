<?php

namespace App\Http\Controllers;

use App\Models\MenuItem;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class FavoriteController extends Controller
{
    public function toggle(Request $request, MenuItem $menuItem): JsonResponse|RedirectResponse
    {
        $user = $request->user();
        $result = $user->favoriteMenuItems()->toggle([$menuItem->id]);
        $isFavorite = ! empty($result['attached']);

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'favorited' => $isFavorite,
                'menu_item_id' => $menuItem->id,
                'message' => $isFavorite
                    ? "{$menuItem->name} saved to Favourites"
                    : "{$menuItem->name} removed from Favourites",
            ]);
        }

        return back()->with(
            'success',
            $isFavorite ? "{$menuItem->name} saved to Favourites!" : "{$menuItem->name} removed from Favourites."
        );
    }
}
