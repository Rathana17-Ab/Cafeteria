@props([
    'variant' => 'student', // student | admin | counter
])

@php
    $user = auth()->user();
    $initialUnread = $user ? $user->unreadNotifications()->count() : 0;
    $isCrystal = in_array($variant, ['admin', 'counter'], true);
@endphp

@if ($user)
    <div class="relative" x-data="{
        open: false,
        loading: false,
        error: null,
        unread: {{ (int) $initialUnread }},
        items: [],
        seenIds: new Set(),
        initialized: false,
        csrfToken() {
            return document.querySelector('meta[name=csrf-token]')?.content || '';
        },
        async fetchFeed(silent = false) {
            if (!silent) {
                this.loading = true;
                this.error = null;
            }
            try {
                const res = await fetch('{{ route('notifications.feed') }}', {
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                });
                if (!res.ok) throw new Error('Unable to load notifications.');
                const data = await res.json();
                const incoming = Array.isArray(data.items) ? data.items : [];
    
                if (this.initialized && incoming.length > 0) {
                    for (const item of incoming) {
                        if (item.is_unread && !this.seenIds.has(item.id)) {
                            if (typeof window.cafeToast === 'function') {
                                window.cafeToast(item.message, 'info', item.title);
                            }
                            break;
                        }
                    }
                }
    
                incoming.forEach((i) => this.seenIds.add(i.id));
                this.items = incoming;
                this.unread = Number(data.unread_count || 0);
                this.initialized = true;
            } catch (e) {
                if (!silent) {
                    this.error = 'Could not load notifications. Please retry.';
                }
            } finally {
                if (!silent) this.loading = false;
            }
        },
        async toggle() {
            this.open = !this.open;
            if (this.open) {
                document.getElementById('admin-profile-menu')?.classList.add('hidden');
                document.getElementById('admin-theme-menu')?.classList.add('hidden');
                await this.fetchFeed(false);
            }
        },
        async markRead(item) {
            if (!item || !item.is_unread || !item.mark_read_url) return;
            item.is_unread = false;
            this.unread = Math.max(0, this.unread - 1);
            try {
                const res = await fetch(item.mark_read_url, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-CSRF-TOKEN': this.csrfToken(),
                    },
                });
                if (res.ok) {
                    const data = await res.json();
                    this.unread = Number(data.unread_count ?? this.unread);
                }
            } catch (_) {}
        },
        async dismissItem(item) {
            if (!item || !item.delete_url) return;
            const wasUnread = Boolean(item.is_unread);
            this.items = this.items.filter((i) => i.id !== item.id);
            if (wasUnread) this.unread = Math.max(0, this.unread - 1);
            try {
                const res = await fetch(item.delete_url, {
                    method: 'DELETE',
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-CSRF-TOKEN': this.csrfToken(),
                    },
                });
                if (res.ok) {
                    const data = await res.json();
                    this.unread = Number(data.unread_count ?? this.unread);
                }
            } catch (_) {}
        },
        async markAllRead() {
            try {
                const res = await fetch('{{ route('notifications.mark-all-read') }}', {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-CSRF-TOKEN': this.csrfToken(),
                    },
                });
                if (res.ok) {
                    this.unread = 0;
                    this.items = this.items.map((i) => ({ ...i, is_unread: false }));
                }
            } catch (_) {}
        },
        categoryTone(cat) {
            if (cat === 'security' || cat === 'security_alert') return 'is-rose';
            if (cat === 'payment' || cat === 'finance') return 'is-cyan';
            if (cat === 'reward' || cat === 'inventory') return 'is-amber';
            if (cat === 'announcement' || cat === 'promotion') return 'is-indigo';
            return 'is-emerald';
        },
        init() {
            // Subscribe to Laravel Echo private notification channel when Reverb/Pusher is configured
            if (window.Echo && typeof window.Echo.private === 'function') {
                window.Echo.private('App.Models.User.{{ $user->id }}')
                    .notification((notification) => {
                        this.unread += 1;
                        if (typeof window.cafeToast === 'function') {
                            window.cafeToast(notification.message || 'New notification', 'info', notification.title || 'Update');
                        }
                        this.fetchFeed(true);
                    });
            }
    
            // Real-time fallback polling every 15s + on tab focus
            setInterval(() => {
                if (!document.hidden) this.fetchFeed(true);
            }, 15000);
            document.addEventListener('visibilitychange', () => {
                if (!document.hidden) this.fetchFeed(true);
            });
        }
    }" @keydown.escape.window="open = false"
        @close-notification-bell.window="open = false" @click.outside="open = false">
        @if ($variant === 'admin')
            <button type="button" @click="toggle()" class="crystal-bell relative cursor-pointer" aria-label="Notifications"
                aria-haspopup="true" :aria-expanded="open" title="Notifications">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.9"
                        d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6 6 0 10-12 0v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                </svg>
                <span x-show="unread > 0" x-cloak class="crystal-bell-dot" aria-hidden="true"></span>
                <span class="sr-only" x-text="unread + ' unread notifications'"></span>
            </button>
        @else
            <button type="button" @click="toggle()"
                class="relative w-9 h-9 rounded-full inline-flex items-center justify-center {{ $variant === 'student' ? 'bg-white/18 border border-white/30 text-white hover:bg-white/28 dark:bg-white/8 dark:border-white/15 dark:hover:border-[#FF6B00]' : 'bg-slate-50 dark:bg-white/6 border border-slate-200 dark:border-white/12 text-slate-600 dark:text-slate-300 hover:border-indigo-400/50' }} transition-colors cursor-pointer"
                aria-label="Notifications" aria-haspopup="true" :aria-expanded="open" title="Notifications"
                data-notifications-bell="true">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                        d="M15 17h5l-1.4-1.4A2 2 0 0118 14.2V11a6 6 0 10-12 0v3.2c0 .5-.2 1-.6 1.4L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                </svg>
                @if ($initialUnread > 0)
                    <span x-show="unread > 0" x-text="unread > 99 ? '99+' : unread"
                        class="absolute -top-0.5 -right-0.5 min-w-[17px] h-[17px] px-1 inline-flex items-center justify-center bg-rose-600 text-white text-[10px] font-extrabold badge rounded-pill rounded-full shadow-xs">
                        {{ $initialUnread }}
                    </span>
                @else
                    <template x-if="unread > 0">
                        <span x-text="unread > 99 ? '99+' : unread"
                            class="absolute -top-0.5 -right-0.5 min-w-[17px] h-[17px] px-1 inline-flex items-center justify-center bg-rose-600 text-white text-[10px] font-extrabold rounded-full shadow-xs"></span>
                    </template>
                @endif
            </button>
        @endif

        {{-- Live Dropdown Panel --}}
        <div x-show="open" x-cloak x-transition:enter="transition ease-out duration-150"
            x-transition:enter-start="opacity-0 translate-y-1 scale-95"
            x-transition:enter-end="opacity-100 translate-y-0 scale-100"
            x-transition:leave="transition ease-in duration-100"
            x-transition:leave-start="opacity-100 translate-y-0 scale-100"
            x-transition:leave-end="opacity-0 translate-y-1 scale-95"
            class="notification-dropdown {{ $isCrystal ? 'is-crystal' : 'is-student' }} absolute right-0 mt-3 w-[340px] sm:w-[392px] max-w-[calc(100vw-1.5rem)] z-50"
            role="dialog" aria-label="Notifications">
            {{-- Header --}}
            <div class="notification-dropdown-header flex items-center justify-between gap-3 px-4 py-3.5">
                <div class="flex items-center gap-2 min-w-0">
                    <span class="notification-header-icon shrink-0" aria-hidden="true">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.9"
                                d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6 6 0 10-12 0v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                        </svg>
                    </span>
                    <div class="flex items-center gap-2 min-w-0">
                        <span
                            class="notification-dropdown-title text-sm font-bold tracking-tight truncate">Notifications</span>
                        <span x-show="unread > 0" x-text="unread + ' new'" class="notification-unread-badge"></span>
                    </div>
                </div>
                <div class="flex items-center gap-1.5 shrink-0">
                    <button type="button" x-show="unread > 0" @click="markAllRead()"
                        class="notification-action-btn is-accent cursor-pointer">
                        Mark all read
                    </button>
                    <a href="{{ route('notifications.settings') }}" class="notification-action-btn">
                        Settings
                    </a>
                </div>
            </div>

            {{-- Body --}}
            <div class="notification-dropdown-list max-h-[340px] overflow-y-auto cafe-scroll">
                <template x-if="loading && items.length === 0">
                    <div class="notification-empty-state py-10 px-6 text-center">
                        <span class="notification-empty-badge mx-auto mb-3 animate-pulse" aria-hidden="true">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                                    d="M15 17h5l-1.4-1.4A2 2 0 0118 14.2V11a6 6 0 10-12 0v3.2c0 .5-.2 1-.6 1.4L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                            </svg>
                        </span>
                        <p class="notification-empty-title">Checking notifications…</p>
                    </div>
                </template>

                <template x-if="error">
                    <div class="notification-empty-state py-8 px-6 text-center space-y-2.5">
                        <p class="text-xs font-semibold text-rose-600 dark:text-rose-400" x-text="error"></p>
                        <button type="button" @click="fetchFeed(false)"
                            class="notification-action-btn is-accent cursor-pointer">
                            Retry
                        </button>
                    </div>
                </template>

                <template x-if="!loading && !error && items.length === 0">
                    <div class="notification-empty-state py-9 px-6 text-center">
                        <span class="notification-empty-badge mx-auto mb-3" aria-hidden="true">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                        </span>
                        <p class="notification-empty-title">All caught up</p>
                        <p class="notification-empty-subtitle">New order updates and campus notices appear here live.
                        </p>
                    </div>
                </template>

                <template x-for="item in items" :key="item.id">
                    <div class="notification-item-row" :class="item.is_unread ? 'is-unread' : ''">
                        <a :href="item.read_url" class="notification-item-link">
                            <span class="notification-cat-icon shrink-0" :class="categoryTone(item.category)"
                                aria-hidden="true">
                                <svg x-show="item.category === 'security' || item.category === 'security_alert'"
                                    class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.9"
                                        d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z" />
                                </svg>
                                <svg x-show="item.category === 'payment' || item.category === 'finance'"
                                    class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <rect width="20" height="14" x="2" y="5" rx="2"
                                        stroke-width="1.9" />
                                    <line x1="2" x2="22" y1="10" y2="10"
                                        stroke-width="1.9" />
                                </svg>
                                <svg x-show="item.category === 'reward' || item.category === 'inventory'"
                                    class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <polygon
                                        points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"
                                        stroke-width="1.9" />
                                </svg>
                                <svg x-show="item.category === 'announcement' || item.category === 'promotion'"
                                    class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.9"
                                        d="M11 5.882V19.24a1.76 1.76 0 01-3.417.592l-2.147-6.15M18 13a3 3 0 100-6M5.436 13.683A4.001 4.001 0 017 6h1.832c4.1 0 7.625-1.234 9.168-3v14c-1.543-1.766-5.067-3-9.168-3H7a3.988 3.988 0 01-1.564-.317z" />
                                </svg>
                                <svg x-show="!['security','security_alert','payment','finance','reward','inventory','announcement','promotion'].includes(item.category)"
                                    class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.9"
                                        d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                                </svg>
                            </span>
                            <div class="min-w-0 flex-1 space-y-0.5">
                                <div class="flex items-center gap-1.5 min-w-0">
                                    <span x-show="item.is_unread" class="notification-unread-dot shrink-0"
                                        aria-hidden="true"></span>
                                    <p class="notification-item-title truncate" x-text="item.title"></p>
                                </div>
                                <p class="notification-item-message line-clamp-2" x-text="item.message"></p>
                                <div class="flex items-center gap-2 pt-0.5">
                                    <span class="notification-item-time" x-text="item.created_at_human"></span>
                                    <span x-show="item.amount" class="notification-item-amount"
                                        x-text="item.amount"></span>
                                </div>
                            </div>
                        </a>

                        <div class="notification-row-actions shrink-0">
                            <button type="button" x-show="item.is_unread" @click.prevent.stop="markRead(item)"
                                class="notification-row-action" title="Mark as read" aria-label="Mark as read">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2"
                                        d="M5 13l4 4L19 7" />
                                </svg>
                            </button>
                            <button type="button" @click.prevent.stop="dismissItem(item)"
                                class="notification-row-action is-danger" title="Dismiss notification"
                                aria-label="Dismiss notification">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M6 18L18 6M6 6l12 12" />
                                </svg>
                            </button>
                        </div>
                    </div>
                </template>
            </div>

            {{-- Footer --}}
            <div class="notification-dropdown-footer px-4 py-3">
                <a href="{{ route('notifications.index') }}" class="notification-footer-link">
                    <span>Open Notification Center</span>
                    <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                        aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M13 7l5 5m0 0l-5 5m5-5H6" />
                    </svg>
                </a>
            </div>
        </div>
    </div>
@endif
