<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Announcement;
use App\Services\NotificationDispatcher;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AnnouncementController extends Controller
{
    public function index(Request $request): View
    {
        $query = Announcement::query()->with('creator');

        if ($request->filled('search')) {
            $term = trim($request->string('search')->value());
            $query->where(function ($q) use ($term) {
                $q->where('title', 'like', "%{$term}%")
                    ->orWhere('body', 'like', "%{$term}%");
            });
        }

        if ($request->filled('category')) {
            $query->where('category', $request->string('category')->value());
        }

        if ($request->filled('audience')) {
            $query->where('audience', $request->string('audience')->value());
        }

        if ($request->filled('status')) {
            $status = $request->string('status')->value();
            if ($status === 'published') {
                $query->where('is_published', true)
                    ->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()));
            } elseif ($status === 'draft') {
                $query->where('is_published', false);
            } elseif ($status === 'expired') {
                $query->where('is_published', true)->where('expires_at', '<=', now());
            }
        }

        $sort = $request->string('sort', 'newest')->value();
        if ($sort === 'oldest') {
            $query->oldest();
        } elseif ($sort === 'expiring') {
            $query->orderByRaw('expires_at IS NULL ASC')->orderBy('expires_at');
        } else {
            $query->latest();
        }

        $announcements = $query->paginate(15)->withQueryString();
        $categories = Announcement::categoryOptions();
        $audiences = Announcement::audienceOptions();

        return view('admin.announcements.index', compact('announcements', 'categories', 'audiences'));
    }

    public function store(Request $request, NotificationDispatcher $notifications): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'body' => ['required', 'string', 'max:2000'],
            'category' => ['required', 'string', Rule::in(array_keys(Announcement::categoryOptions()))],
            'audience' => ['required', 'string', Rule::in(array_keys(Announcement::audienceOptions()))],
            'publish_now' => ['nullable', 'boolean'],
            'published_at' => ['nullable', 'date'],
            'expires_at' => ['nullable', 'date', 'after:now'],
        ]);

        $publishNow = (bool) ($validated['publish_now'] ?? false);

        $announcement = Announcement::create([
            'title' => $validated['title'],
            'body' => $validated['body'],
            'category' => $validated['category'],
            'audience' => $validated['audience'],
            'is_published' => $publishNow,
            'published_at' => $publishNow ? ($validated['published_at'] ?? now()) : ($validated['published_at'] ?? null),
            'expires_at' => $validated['expires_at'] ?? null,
            'created_by' => $request->user()->id,
        ]);

        if ($publishNow) {
            $sent = $notifications->notifyAnnouncement($announcement);

            return redirect()
                ->route('admin.announcements.index')
                ->with('success', "Announcement published and delivered to {$sent} user(s).");
        }

        return redirect()
            ->route('admin.announcements.index')
            ->with('success', 'Announcement saved as draft.');
    }

    public function update(Request $request, Announcement $announcement): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'body' => ['required', 'string', 'max:2000'],
            'category' => ['required', 'string', Rule::in(array_keys(Announcement::categoryOptions()))],
            'audience' => ['required', 'string', Rule::in(array_keys(Announcement::audienceOptions()))],
            'expires_at' => ['nullable', 'date'],
        ]);

        $announcement->update($validated);

        return redirect()
            ->route('admin.announcements.index')
            ->with('success', 'Announcement updated.');
    }

    public function publish(Announcement $announcement, NotificationDispatcher $notifications): RedirectResponse
    {
        $announcement->forceFill([
            'is_published' => true,
            'published_at' => $announcement->published_at ?? now(),
        ])->save();

        $sent = $notifications->notifyAnnouncement($announcement);

        return back()->with('success', "Announcement published and delivered to {$sent} user(s).");
    }

    public function unpublish(Announcement $announcement): RedirectResponse
    {
        $announcement->forceFill(['is_published' => false])->save();

        return back()->with('success', 'Announcement moved back to draft.');
    }

    public function destroy(Announcement $announcement): RedirectResponse
    {
        $announcement->delete();

        return back()->with('success', 'Announcement deleted.');
    }
}
