<?php

namespace App\Http\Controllers;

use App\Models\Announcement;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;

class NotificationController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $filter = $request->string('filter')->value() ?: 'all';
        $category = $request->string('category')->value() ?: 'all';

        $query = $user->notifications()->latest();

        if ($filter === 'unread') {
            $query->whereNull('read_at');
        } elseif ($filter === 'read') {
            $query->whereNotNull('read_at');
        }

        if ($category !== 'all') {
            $query->where('data->category', $category);
        }

        $notifications = $query->paginate(20)->withQueryString();
        $unreadCount = $user->unreadNotifications()->count();

        // Preserve default inbox visit behavior: visiting the unfiltered inbox clears unread badges.
        if (! $request->filled('filter') && ! $request->filled('category') && $unreadCount > 0) {
            $user->unreadNotifications->markAsRead();
            $unreadCount = 0;
        }

        $announcements = Announcement::query()
            ->active()
            ->forUser($user)
            ->latest('published_at')
            ->take(4)
            ->get();

        return view('notifications.index', compact(
            'notifications',
            'filter',
            'category',
            'unreadCount',
            'announcements',
        ));
    }

    /**
     * Live JSON feed for navbar dropdown and real-time badge updates.
     */
    public function feed(Request $request): JsonResponse
    {
        $user = $request->user();

        $items = $user->notifications()
            ->latest()
            ->take(8)
            ->get()
            ->map(function (DatabaseNotification $notification): array {
                $data = $notification->data;

                return [
                    'id' => $notification->id,
                    'category' => (string) ($data['category'] ?? 'general'),
                    'title' => (string) ($data['title'] ?? 'Update'),
                    'message' => (string) ($data['message'] ?? 'You have a new notification.'),
                    'amount' => $data['amount'] ?? null,
                    'is_unread' => is_null($notification->read_at),
                    'created_at_human' => $notification->created_at?->diffForHumans() ?? 'Just now',
                    'read_url' => route('notifications.read', $notification->id),
                    'mark_read_url' => route('notifications.mark-read', $notification->id),
                    'delete_url' => route('notifications.destroy', $notification->id),
                ];
            });

        return response()->json([
            'unread_count' => $user->unreadNotifications()->count(),
            'items' => $items,
        ]);
    }

    /**
     * Jump straight to whatever a notification is about, clearing it on the way.
     */
    public function read(Request $request, string $notification): RedirectResponse
    {
        $target = $request->user()->notifications()->findOrFail($notification);

        $target->markAsRead();

        return redirect()->to($this->resolveSafeRedirectUrl($request, $target->data['url'] ?? null));
    }

    /**
     * Resolve internal notification destinations across localhost/port mismatches
     * while blocking open redirects to external origins.
     */
    private function resolveSafeRedirectUrl(Request $request, mixed $rawUrl): string
    {
        $fallback = route('notifications.index');

        if (! is_string($rawUrl) || trim($rawUrl) === '') {
            return $fallback;
        }

        $url = trim($rawUrl);

        if (str_starts_with($url, '/') && ! str_starts_with($url, '//')) {
            return $url;
        }

        $parts = parse_url($url);
        if (! is_array($parts) || empty($parts['host'])) {
            return $fallback;
        }

        $targetHost = strtolower((string) $parts['host']);
        $requestHost = strtolower((string) $request->getHost());
        $localHosts = ['localhost', '127.0.0.1'];

        $sameHost = $targetHost === $requestHost
            || (in_array($targetHost, $localHosts, true) && in_array($requestHost, $localHosts, true));

        if (! $sameHost) {
            return $fallback;
        }

        $targetPort = $parts['port'] ?? null;
        $requestPort = $request->getPort();
        if ($targetPort === $requestPort && str_starts_with($url, $request->getSchemeAndHttpHost())) {
            return $url;
        }

        $path = $parts['path'] ?? '/';
        $query = isset($parts['query']) ? '?'.$parts['query'] : '';
        $fragment = isset($parts['fragment']) ? '#'.$parts['fragment'] : '';

        return $request->getSchemeAndHttpHost().$path.$query.$fragment;
    }

    public function markRead(Request $request, string $notification): JsonResponse|RedirectResponse
    {
        $target = $request->user()->notifications()->findOrFail($notification);
        $target->markAsRead();

        if ($request->wantsJson()) {
            return response()->json([
                'ok' => true,
                'unread_count' => $request->user()->unreadNotifications()->count(),
            ]);
        }

        return back()->with('success', 'Notification marked as read.');
    }

    public function markAllRead(Request $request): JsonResponse|RedirectResponse
    {
        $request->user()->unreadNotifications->markAsRead();

        if ($request->wantsJson()) {
            return response()->json([
                'ok' => true,
                'unread_count' => 0,
            ]);
        }

        return back()->with('success', 'All notifications marked as read.');
    }

    public function destroy(Request $request, string $notification): JsonResponse|RedirectResponse
    {
        $target = $request->user()->notifications()->findOrFail($notification);
        $target->delete();

        if ($request->wantsJson()) {
            return response()->json([
                'ok' => true,
                'unread_count' => $request->user()->unreadNotifications()->count(),
            ]);
        }

        return back()->with('success', 'Notification deleted.');
    }

    public function clearAll(Request $request): JsonResponse|RedirectResponse
    {
        $scope = $request->string('scope')->value() ?: 'all';
        $query = $request->user()->notifications();

        if ($scope === 'read') {
            $query->whereNotNull('read_at');
        }

        $query->delete();

        if ($request->wantsJson()) {
            return response()->json([
                'ok' => true,
                'unread_count' => $request->user()->unreadNotifications()->count(),
            ]);
        }

        return back()->with('success', $scope === 'read' ? 'Read notifications cleared.' : 'All notifications cleared.');
    }
}
