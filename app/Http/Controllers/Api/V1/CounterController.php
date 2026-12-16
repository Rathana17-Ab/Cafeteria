<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Counter;
use App\Models\Order;
use App\Support\ApiPayload;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CounterController extends Controller
{
    /**
     * Return active cafeteria stalls/counters with live queue congestion metrics.
     */
    public function index(Request $request): JsonResponse
    {
        $counters = Counter::query()
            ->where('status', 'active')
            ->withCount(['menuItems as available_dishes_count' => fn ($q) => $q->where('is_available', true)])
            ->orderBy('name')
            ->get();

        $metrics = Order::liveQueueMetricsForCounters($counters->pluck('id')->all());

        $payload = $counters->map(function (Counter $counter) use ($request, $metrics): array {
            $metric = $metrics->get($counter->id, ['orders_ahead' => 0, 'est_wait_mins' => 4]);

            return [
                'id' => $counter->id,
                'name' => $counter->name,
                'slug' => $counter->slug,
                'description' => $counter->description,
                'location' => $counter->location,
                'status' => $counter->status,
                'operating_hours' => $counter->operating_hours,
                'resolved_image_url' => ApiPayload::resolveUrl($request, $counter->image_url),
                'available_dishes_count' => (int) ($counter->available_dishes_count ?? 0),
                'orders_ahead' => $metric['orders_ahead'],
                'est_wait_mins' => $metric['est_wait_mins'],
            ];
        });

        return response()->json($payload);
    }
}
