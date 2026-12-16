<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Announcement;
use App\Models\PromoCode;
use App\Models\User;
use App\Support\ApiPayload;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AnnouncementController extends Controller
{
    /**
     * Return active announcements and promotional codes for the mobile home banner & feed.
     */
    public function index(Request $request): JsonResponse
    {
        /** @var User|null $user */
        $user = $request->user('sanctum') ?? $request->user();

        $query = Announcement::query()->active()->latest('published_at');
        if ($user !== null) {
            $query->forUser($user);
        } else {
            $query->whereIn('audience', [Announcement::AUDIENCE_ALL, Announcement::AUDIENCE_CUSTOMERS]);
        }

        $announcements = $query
            ->take(10)
            ->get()
            ->map(fn (Announcement $a): array => ApiPayload::announcement($a))
            ->values();

        $promos = PromoCode::query()
            ->where('is_active', true)
            ->where(function ($q): void {
                $q->whereNull('expires_at')->orWhere('expires_at', '>', now());
            })
            ->orderBy('min_order_amount')
            ->get()
            ->map(fn (PromoCode $p): array => [
                'id' => $p->id,
                'code' => $p->code,
                'description' => $p->description,
                'discount_type' => $p->discount_type,
                'discount_value' => $p->discount_value,
                'min_order_amount' => $p->min_order_amount,
            ])
            ->values();

        return response()->json([
            'announcements' => $announcements,
            'promo_codes' => $promos,
        ]);
    }
}
