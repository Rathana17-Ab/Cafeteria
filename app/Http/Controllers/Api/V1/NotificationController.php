<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Announcement;
use App\Models\User;
use App\Support\ApiPayload;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;

class NotificationController extends Controller
{
    /**
     * Return user notifications and active campus announcements for the mobile inbox.
     */
    public function index(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $notifications = $user->notifications()
            ->latest()
            ->take(30)
            ->get()
            ->map(fn (DatabaseNotification $n): array => ApiPayload::notification($n))
            ->values();

        $announcements = Announcement::query()
            ->active()
            ->forUser($user)
            ->latest('published_at')
            ->take(5)
            ->get()
            ->map(fn (Announcement $a): array => ApiPayload::announcement($a))
            ->values();

        return response()->json([
            'unread_count' => $user->unreadNotifications()->count(),
            'notifications' => $notifications,
            'announcements' => $announcements,
        ]);
    }

    /**
     * Mark a single notification as read.
     */
    public function markRead(Request $request, string $notification): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        /** @var DatabaseNotification $target */
        $target = $user->notifications()->findOrFail($notification);
        $target->markAsRead();

        return response()->json([
            'ok' => true,
            'unread_count' => $user->unreadNotifications()->count(),
        ]);
    }

    /**
     * Mark all unread notifications as read.
     */
    public function markAllRead(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $user->unreadNotifications->markAsRead();

        return response()->json([
            'ok' => true,
            'unread_count' => 0,
        ]);
    }

    /**
     * Delete a single notification (or clear all when id === 'all').
     */
    public function destroy(Request $request, string $notification): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        if ($notification === 'all') {
            $user->notifications()->delete();
        } else {
            /** @var DatabaseNotification $target */
            $target = $user->notifications()->findOrFail($notification);
            $target->delete();
        }

        return response()->json([
            'ok' => true,
            'unread_count' => $user->unreadNotifications()->count(),
        ]);
    }
}
