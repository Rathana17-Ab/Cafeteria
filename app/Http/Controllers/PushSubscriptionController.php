<?php

namespace App\Http\Controllers;

use App\Models\NotificationPreference;
use App\Models\PushSubscription;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PushSubscriptionController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'endpoint' => ['required', 'url', 'max:2000'],
            'keys.p256dh' => ['required', 'string', 'max:255'],
            'keys.auth' => ['required', 'string', 'max:255'],
            'content_encoding' => ['nullable', 'string', 'max:32'],
        ]);

        $user = $request->user();
        $endpointHash = hash('sha256', $validated['endpoint']);

        PushSubscription::updateOrCreate(
            ['endpoint_hash' => $endpointHash],
            [
                'user_id' => $user->id,
                'endpoint' => $validated['endpoint'],
                'public_key' => $validated['keys']['p256dh'],
                'auth_token' => $validated['keys']['auth'],
                'content_encoding' => $validated['content_encoding'] ?? 'aes128gcm',
                'user_agent' => mb_substr((string) $request->userAgent(), 0, 255),
                'last_used_at' => now(),
            ],
        );

        NotificationPreference::forUser($user)->update(['browser_push_enabled' => true]);

        return response()->json([
            'ok' => true,
            'message' => 'Browser push notifications enabled.',
        ]);
    }

    public function destroy(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'endpoint' => ['nullable', 'string', 'max:2000'],
        ]);

        $user = $request->user();
        $query = $user->pushSubscriptions();

        if (! empty($validated['endpoint'])) {
            $query->where('endpoint_hash', hash('sha256', $validated['endpoint']));
        }

        $query->delete();

        if (! $user->pushSubscriptions()->exists()) {
            NotificationPreference::forUser($user)->update(['browser_push_enabled' => false]);
        }

        return response()->json([
            'ok' => true,
            'message' => 'Browser push notifications disabled.',
        ]);
    }
}
