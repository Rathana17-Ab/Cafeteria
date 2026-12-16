<?php

namespace App\Http\Controllers;

use App\Models\MenuItem;
use App\Models\MenuItemReview;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ReviewController extends Controller
{
    public function store(Request $request, MenuItem $menuItem): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'comment' => ['nullable', 'string', 'max:400'],
            'order_id' => ['nullable', 'integer', 'exists:orders,id'],
        ]);

        MenuItemReview::updateOrCreate(
            [
                'user_id' => $request->user()->id,
                'menu_item_id' => $menuItem->id,
            ],
            [
                'rating' => (int) $validated['rating'],
                'comment' => isset($validated['comment']) && trim($validated['comment']) !== '' ? trim($validated['comment']) : null,
                'order_id' => $validated['order_id'] ?? null,
            ]
        );

        /** @var object{review_count: int|string, avg_rating: float|string|null}|null $stats */
        $stats = $menuItem->reviews()
            ->selectRaw('COUNT(*) as review_count, AVG(rating) as avg_rating')
            ->toBase()
            ->first();

        $count = (int) ($stats->review_count ?? 0);
        $avg = $count > 0 ? round((float) ($stats->avg_rating ?? 0), 2) : 4.60;

        $menuItem->forceFill([
            'rating_avg' => $avg,
            'rating_count' => $count,
        ])->save();

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'rating_avg' => number_format($avg, 1),
                'rating_count' => $count,
                'message' => "Rated {$menuItem->name} {$validated['rating']}/5 stars!",
            ]);
        }

        return back()->with('success', "Thanks! Your {$validated['rating']}-star rating for {$menuItem->name} was saved.");
    }
}
