@php
    $isAdminInbox = (bool) auth()->user()?->is_admin;
@endphp
@component($isAdminInbox ? 'components.admin.layouts.app' : 'components.layouts.public', ['title' => 'Notifications'])
    @php
        $categories = [
            'all' => 'All',
            'order' => 'Orders',
            'payment' => 'Payments',
            'announcement' => 'Announcements',
            'reward' => 'Rewards',
            'security' => 'Security',
            'system' => 'System',
        ];
        $inboxCardClass = $isAdminInbox ? 'cafe-card' : 'student-glass-card rounded-2xl';
        $backRoute = $isAdminInbox ? route('admin.dashboard') : route('menu.index');
        $backLabel = $isAdminInbox ? '← Back to dashboard' : '← Back to menu';
    @endphp

    @if($isAdminInbox)
        <x-admin.page-header
            eyebrow="Operations / Inbox"
            title="Notification Center"
            description="Review real-time order updates, payments, security alerts, and university notices."
            tone="cyan"
            scope="Admin Inbox"
        >
            <x-slot:actions>
                <a href="{{ route('notifications.settings') }}" class="btn-ghost rounded-full px-3.5 py-2 text-xs font-semibold">
                    Preferences
                </a>
                <a href="{{ $backRoute }}" class="btn-ghost rounded-full px-3.5 py-2 text-xs font-semibold">
                    {{ $backLabel }}
                </a>
            </x-slot:actions>
        </x-admin.page-header>
    @else
        <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
            <div>
                <p class="text-xs font-extrabold uppercase tracking-wider text-[#FF6B00] mb-1">CampusBite &middot; Inbox</p>
                <h1 class="text-2xl sm:text-3xl font-extrabold text-[var(--app-ink)] tracking-tight">Notification Center</h1>
                <p class="text-xs sm:text-sm mt-1 text-[var(--app-ink-2)]">Real-time order updates, payments, rewards, security alerts, and university notices.</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('notifications.settings') }}" class="px-4 py-2 rounded-full student-glass-card text-[var(--app-ink)] hover:border-[#FF6B00] hover:text-[#FF6B00] text-xs font-bold transition-colors">
                    Preferences
                </a>
                <a href="{{ $backRoute }}" class="px-4 py-2 rounded-full student-glass-card text-[var(--app-ink)] hover:border-[#FF6B00] hover:text-[#FF6B00] text-xs font-bold transition-colors">
                    {{ $backLabel }}
                </a>
            </div>
        </div>
    @endif

    {{-- Active University Announcements --}}
    @if ($announcements->isNotEmpty())
        <div class="mb-6 grid gap-3 sm:grid-cols-2">
            @foreach ($announcements as $announcement)
                <div class="{{ $isAdminInbox ? 'rounded border border-[#2A6B6E]/25 bg-[#2A6B6E]/10' : 'rounded-2xl border border-[#FF6B00]/25 bg-[#FFF4E6] dark:bg-[#FF6B00]/12' }} p-4 space-y-1.5">
                    <div class="flex items-center justify-between gap-2">
                        <span class="inline-flex items-center {{ $isAdminInbox ? 'rounded bg-[#2A6B6E] text-[#F5EFE0]' : 'rounded-full bg-[#FF6B00] text-white' }} px-2.5 py-0.5 text-[10px] font-extrabold uppercase tracking-wider">
                            {{ $announcement->categoryLabel() }}
                        </span>
                        <span class="text-[11px] text-slate-500 dark:text-slate-400">
                            {{ $announcement->published_at?->diffForHumans() ?? $announcement->created_at->diffForHumans() }}
                        </span>
                    </div>
                    <h2 class="text-sm font-bold text-slate-900 dark:text-white">{{ $announcement->title }}</h2>
                    <p class="text-xs text-slate-600 dark:text-slate-300 leading-relaxed">{{ $announcement->body }}</p>
                </div>
            @endforeach
        </div>
    @endif

    {{-- Filter & Bulk Action Toolbar --}}
    <div class="{{ $inboxCardClass }} p-4 mb-5 flex flex-col gap-3">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="inline-flex items-center rounded-full bg-slate-100 dark:bg-white/6 p-1 gap-1">
                @foreach (['all' => 'All', 'unread' => 'Unread', 'read' => 'Read'] as $fKey => $fLabel)
                    <a
                        href="{{ route('notifications.index', array_filter(['filter' => $fKey, 'category' => $category !== 'all' ? $category : null])) }}"
                        class="px-3.5 py-1.5 rounded-full text-xs font-bold transition-colors {{ $filter === $fKey ? ($isAdminInbox ? 'bg-white dark:bg-[#1E2534] text-slate-900 dark:text-white shadow-2xs' : 'bg-[#FF6B00] text-white shadow-xs') : 'text-slate-500 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white' }}"
                    >
                        {{ $fLabel }}
                    </a>
                @endforeach
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <form method="POST" action="{{ route('notifications.mark-all-read') }}">
                    @csrf
                    <button type="submit" class="{{ $isAdminInbox ? 'btn-ghost rounded-full px-3.5 py-1.5 text-xs font-semibold' : 'rounded-full border border-[var(--app-line-2)] px-3.5 py-1.5 text-xs font-bold text-[var(--app-ink)] hover:border-[#FF6B00] hover:text-[#FF6B00] transition' }} cursor-pointer">
                        Mark all as read
                    </button>
                </form>

                @if ($notifications->isNotEmpty())
                    <form method="POST" action="{{ route('notifications.clear-all') }}"
                          data-confirm-title="Clear All Notifications"
                          data-confirm-item-label="Inbox"
                          data-confirm-item="All notifications"
                          data-confirm-message="This permanently clears every notification from your CampusBite inbox."
                          data-confirm-impact="Cleared notifications cannot be recovered, though your orders and wallet history remain untouched."
                          data-confirm-action="Clear All">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="rounded-full border border-rose-500/25 bg-rose-500/10 px-3.5 py-1.5 text-xs font-semibold text-rose-600 dark:text-rose-400 hover:bg-rose-500/15 transition cursor-pointer">
                            Clear all
                        </button>
                    </form>
                @endif
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-1.5 pt-2.5 border-t border-slate-200/70 dark:border-white/10">
            @foreach ($categories as $cKey => $cLabel)
                <a
                    href="{{ route('notifications.index', array_filter(['filter' => $filter !== 'all' ? $filter : null, 'category' => $cKey !== 'all' ? $cKey : null])) }}"
                    class="px-3 py-1 text-xs font-bold transition-colors {{ $isAdminInbox ? ($category === $cKey ? 'rounded-full bg-indigo-600 text-white shadow-xs' : 'rounded-full bg-slate-100 dark:bg-white/8 text-slate-700 dark:text-slate-200 hover:bg-indigo-500/12') : ($category === $cKey ? 'rounded-full bg-[#FF6B00] text-white shadow-xs' : 'rounded-full bg-[var(--app-bg)] border border-[var(--app-line)] text-[var(--app-ink-2)] hover:border-[#FF6B00] hover:text-[#FF6B00]') }}"
                >
                    {{ $cLabel }}
                </a>
            @endforeach
        </div>
    </div>

    {{-- Notification List --}}
    @if ($notifications->isEmpty())
        <div class="{{ $inboxCardClass }} py-16 px-6 text-center">
            <div class="mx-auto mb-4 flex h-14 w-14 items-center justify-center {{ $isAdminInbox ? 'rounded-2xl bg-indigo-500/12 text-indigo-600 dark:text-indigo-300 ring-1 ring-indigo-500/25' : 'rounded-2xl bg-[#FFF4E6] dark:bg-[#FF6B00]/15 text-[#FF6B00]' }}">
                <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15 17h5l-1.4-1.4A2 2 0 0118 14.2V11a6 6 0 10-12 0v3.2c0 .5-.2 1-.6 1.4L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
                </svg>
            </div>
            <p class="text-base font-extrabold text-slate-900 dark:text-white mb-1">You’re all caught up.</p>
            <p class="mx-auto max-w-sm text-xs sm:text-sm text-slate-500 dark:text-slate-400 leading-relaxed">
                No notifications match this filter right now. Order progress, payments, and campus notices will appear here automatically.
            </p>
        </div>
    @else
        <div class="{{ $inboxCardClass }} divide-y divide-slate-200/80 dark:divide-white/8 overflow-hidden">
            @foreach ($notifications as $notification)
                @php
                    $payload = $notification->data;
                    $isUnread = is_null($notification->read_at);
                    $cat = $payload['category'] ?? ($payload['type'] ?? 'general');
                    $badgeColor = match ($cat) {
                        'security', 'security_alert' => 'bg-rose-50 text-rose-600 dark:bg-rose-500/15 dark:text-rose-300',
                        'payment' => 'bg-sky-50 text-sky-600 dark:bg-sky-500/15 dark:text-sky-300',
                        'reward' => 'bg-emerald-50 text-emerald-600 dark:bg-emerald-500/15 dark:text-emerald-300',
                        'announcement', 'promotion' => 'bg-violet-50 text-violet-600 dark:bg-violet-500/15 dark:text-violet-300',
                        default => $isAdminInbox ? 'bg-[#2A6B6E]/12 text-[#2A6B6E]' : 'bg-[#FFF4E6] text-[#FF6B00] dark:bg-[#FF6B00]/15',
                    };
                @endphp
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 p-4 sm:p-5 transition-colors hover:bg-slate-50/80 dark:hover:bg-white/4">
                    <a href="{{ route('notifications.read', $notification->id) }}" class="flex items-start gap-3.5 min-w-0 flex-1 no-underline">
                        <span class="mt-0.5 flex h-9 w-9 shrink-0 items-center justify-center rounded-xl {{ $badgeColor }}">
                            @if ($cat === 'security' || $cat === 'security_alert')
                                <svg class="h-4.5 w-4.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
                            @elseif ($cat === 'payment')
                                <svg class="h-4.5 w-4.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect width="20" height="14" x="2" y="5" rx="2"/><line x1="2" x2="22" y1="10" y2="10"/></svg>
                            @elseif ($cat === 'reward')
                                <svg class="h-4.5 w-4.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>
                            @elseif ($cat === 'announcement' || $cat === 'promotion')
                                <svg class="h-4.5 w-4.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m3 11 18-5v12L3 14v-3z"/><path d="M11.6 16.8a3 3 0 1 1-5.8-1.6"/></svg>
                            @else
                                <svg class="h-4.5 w-4.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2"/><rect width="6" height="4" x="9" y="3" rx="1"/></svg>
                            @endif
                        </span>
                        <div class="min-w-0 space-y-1">
                            <div class="flex flex-wrap items-center gap-2">
                                @if ($isUnread)
                                    <span class="h-2 w-2 shrink-0 rounded-full {{ $isAdminInbox ? 'bg-indigo-600 dark:bg-indigo-400' : 'bg-[#FF6B00]' }}"></span>
                                @endif
                                @if (! empty($payload['title']))
                                    <span class="text-xs font-bold text-slate-900 dark:text-white">{{ $payload['title'] }}</span>
                                @endif
                                <span class="text-[11px] text-slate-500 dark:text-slate-400">{{ $notification->created_at->diffForHumans() }}</span>
                            </div>
                            <p class="text-xs sm:text-sm text-slate-700 dark:text-slate-200">{{ $payload['message'] ?? 'Update' }}</p>
                        </div>
                    </a>

                    <div class="flex items-center gap-2 pl-12 sm:pl-0 shrink-0">
                        @if (! empty($payload['amount']))
                            <span class="font-extrabold text-xs {{ $isAdminInbox ? 'text-indigo-600 dark:text-indigo-300' : 'text-[#FF6B00]' }} tabular-nums mr-1">{{ $payload['amount'] }}</span>
                        @endif

                        @if ($isUnread)
                            <form method="POST" action="{{ route('notifications.mark-read', $notification->id) }}">
                                @csrf
                                <button type="submit" class="{{ $isAdminInbox ? 'btn-ghost rounded-full px-3 py-1 text-[11px] font-semibold' : 'rounded-full border border-[var(--app-line-2)] px-3 py-1 text-[11px] font-bold text-[var(--app-ink)] hover:border-[#FF6B00] hover:text-[#FF6B00]' }} cursor-pointer">
                                    Mark read
                                </button>
                            </form>
                        @endif

                        <form method="POST" action="{{ route('notifications.destroy', $notification->id) }}">
                            @csrf
                            @method('DELETE')
                            <button type="submit" aria-label="Delete notification" class="rounded-full p-1.5 text-slate-400 hover:bg-rose-500/10 hover:text-rose-500 transition cursor-pointer">
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 6h18"/><path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6"/><path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2"/></svg>
                            </button>
                        </form>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="mt-6 cafe-pagination-sticky">
            {{ $notifications->links() }}
        </div>
    @endif
@endcomponent
