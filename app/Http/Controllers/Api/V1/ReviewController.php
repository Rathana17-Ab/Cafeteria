<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\MenuItem;
use App\Models\MenuItemReview;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ReviewController extends Controller
{
    /**
     * Submit or update a 1-5 star rating for a menu item.
     */
    public function store(Request $request, MenuItem $menuItem): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $validated = $request->validate([
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'comment' => ['nullable', 'string', 'max:400'],
            'order_id' => ['nullable', 'integer', 'exists:orders,id'],
        ]);

        MenuItemReview::updateOrCreate(
            [
                'user_id' => $user->id,
                'menu_item_id' => $menuItem->id,
            ],
            [
                'rating' => (int) $validated['rating'],
                'comment' => isset($validated['comment']) && trim((string) $validated['comment']) !== ''
                    ? trim((string) $validated['comment'])
                    : null,
                'order_id' => $validated['order_id'] ?? null,
            ],
        );

        /** @var object{review_count: int|string, avg_rating: float|string|null}|null $stats */
        $stats = $menuItem->reviews()
            ->selectRaw('COUNT(*) as review_count, AVG(rating) as avg_rating')
            ->first();

        $count = (int) ($stats->review_count ?? 0);
        $avg = $count > 0 ? round((float) ($stats->avg_rating ?? 0), 2) : 4.60;

        $menuItem->forceFill([
            'rating_avg' => $avg,
            'rating_count' => $count,
        ])->save();

        return response()->json([
            'success' => true,
            'menu_item_id' => $menuItem->id,
            'rating_avg' => round($avg, 1),
            'rating_count' => $count,
            'message' => "Rated {$menuItem->name} {$validated['rating']}/5 stars!",
        ]);
    }
}
