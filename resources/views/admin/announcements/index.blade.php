<x-admin.layouts.app title="University Announcements">
    <x-admin.page-header
        eyebrow="CAMPUS COMMUNICATIONS"
        title="University Announcements"
        description="Create, schedule, and publish dining notices, promos, and alerts to targeted roles."
        tone="cyan"
        scope="Broadcast Hub"
    >
        <x-slot:actions>
            <button
                type="button"
                onclick="document.getElementById('createAnnouncementDialog')?.showModal()"
                class="btn-primary rounded-full px-4 py-2 text-xs font-semibold cursor-pointer"
            >
                New Announcement
            </button>
        </x-slot:actions>
    </x-admin.page-header>

    @php
        $annTotal = $announcements->total();
        $annPublished = \App\Models\Announcement::query()->active()->count();
        $annDrafts = \App\Models\Announcement::query()->where('is_published', false)->count();
        $annPromos = \App\Models\Announcement::query()->where('category', 'promotion')->count();
        $annLivePct = $annTotal > 0 ? (int) round(($annPublished / $annTotal) * 100) : 0;
    @endphp
    <div class="kpi-grid">
        <div class="kpi-card kpi-card-indigo">
            <div>
                <div class="kpi-header">
                    <div class="kpi-title-wrap">
                        <span class="kpi-label">Total Notices</span>
                        <span class="kpi-caption">Campus-wide communication log</span>
                    </div>
                    <div class="kpi-icon" style="color: #4F46E5;">
                        <svg style="width: 1.15em; height: 1.15em;" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5.882V19.24a1.76 1.76 0 01-3.417.592l-2.147-6.15M18 13a3 3 0 100-6M5.436 13.683A4.001 4.001 0 017 6h1.832c4.1 0 7.625-1.234 9.168-3v14c-1.543-1.766-5.067-3-9.168-3H7a3.988 3.988 0 01-1.564-.317z"/></svg>
                    </div>
                </div>
                <div class="kpi-main-row">
                    <div class="kpi-value">{{ number_format($annTotal) }}</div>
                    <span class="kpi-pill-chip kpi-chip-indigo">Broadcast Hub</span>
                </div>
            </div>
            <div class="kpi-sub">
                <span>{{ $annPublished }} active &middot; {{ $annDrafts }} drafts</span>
            </div>
        </div>

        <div class="kpi-card kpi-card-emerald">
            <div>
                <div class="kpi-header">
                    <div class="kpi-title-wrap">
                        <span class="kpi-label">Live Published</span>
                        <span class="kpi-caption">Currently visible in inboxes</span>
                    </div>
                    <div class="kpi-icon" style="color: #059669;">
                        <svg style="width: 1.15em; height: 1.15em;" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    </div>
                </div>
                <div class="kpi-main-row">
                    <div class="kpi-value">{{ number_format($annPublished) }}</div>
                    <span class="kpi-pill-chip kpi-chip-emerald">{{ $annLivePct }}% Live</span>
                </div>
            </div>
            <div>
                <div class="kpi-meter-track" aria-hidden="true">
                    <span class="kpi-meter-seg" style="width: {{ $annLivePct }}%; background: var(--color-emerald);"></span>
                </div>
                <div class="kpi-sub">
                    <span>Non-expired active notices</span>
                </div>
            </div>
        </div>

        <div class="kpi-card kpi-card-amber">
            <div>
                <div class="kpi-header">
                    <div class="kpi-title-wrap">
                        <span class="kpi-label">Saved Drafts</span>
                        <span class="kpi-caption">Ready for review &amp; publish</span>
                    </div>
                    <div class="kpi-icon" style="color: #D97706;">
                        <svg style="width: 1.15em; height: 1.15em;" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                    </div>
                </div>
                <div class="kpi-main-row">
                    <div class="kpi-value">{{ number_format($annDrafts) }}</div>
                    <span class="kpi-pill-chip kpi-chip-amber">Unpublished</span>
                </div>
            </div>
            <div class="kpi-sub">
                <span>Publish sends instant alerts</span>
            </div>
        </div>

        <div class="kpi-card kpi-card-cyan">
            <div>
                <div class="kpi-header">
                    <div class="kpi-title-wrap">
                        <span class="kpi-label">Promotions</span>
                        <span class="kpi-caption">Student deals &amp; specials</span>
                    </div>
                    <div class="kpi-icon" style="color: #0891B2;">
                        <svg style="width: 1.15em; height: 1.15em;" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"/></svg>
                    </div>
                </div>
                <div class="kpi-main-row">
                    <div class="kpi-value">{{ number_format($annPromos) }}</div>
                    <span class="kpi-pill-chip kpi-chip-cyan">Campaigns</span>
                </div>
            </div>
            <div class="kpi-sub">
                <span>Respects user promo opt-in</span>
            </div>
        </div>
    </div>

    <!-- Rich Modern Filter Dock -->
    @php
        $annSearch = (string) request('search', '');
        $annCat = (string) request('category', '');
        $annAud = (string) request('audience', '');
        $annStatus = (string) request('status', '');
        $annSort = (string) request('sort', 'newest');
    @endphp
    <div class="saas-filter-hub">
        <form method="GET" action="{{ route('admin.announcements.index') }}" class="space-y-3">
            <div class="saas-filter-row">
                <div class="saas-search-wrap">
                    <svg class="saas-search-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                    </svg>
                    <input
                        type="search"
                        name="search"
                        value="{{ $annSearch }}"
                        placeholder="Search announcements by title or content..."
                        class="saas-search-input"
                    >
                </div>

                <div class="saas-select-wrap">
                    <select name="status" onchange="this.form.submit()" aria-label="Status" class="saas-select">
                        <option value="">All Statuses</option>
                        <option value="published" @selected($annStatus === 'published')>Live Published</option>
                        <option value="draft" @selected($annStatus === 'draft')>Saved Drafts</option>
                        <option value="expired" @selected($annStatus === 'expired')>Expired</option>
                    </select>
                    <svg class="saas-select-caret" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                </div>

                <div class="saas-select-wrap">
                    <select name="category" onchange="this.form.submit()" aria-label="Category" class="saas-select">
                        <option value="">All Categories</option>
                        @foreach ($categories as $k => $v)
                            <option value="{{ $k }}" @selected($annCat === $k)>{{ $v }}</option>
                        @endforeach
                    </select>
                    <svg class="saas-select-caret" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                </div>

                <div class="saas-select-wrap">
                    <select name="audience" onchange="this.form.submit()" aria-label="Target Audience" class="saas-select">
                        <option value="">All Audiences</option>
                        @foreach ($audiences as $k => $v)
                            <option value="{{ $k }}" @selected($annAud === $k)>{{ $v }}</option>
                        @endforeach
                    </select>
                    <svg class="saas-select-caret" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                </div>

                <div class="saas-select-wrap">
                    <select name="sort" onchange="this.form.submit()" aria-label="Sort Order" class="saas-select">
                        <option value="newest" @selected($annSort === 'newest' || $annSort === '')>Sort: Newest</option>
                        <option value="expiring" @selected($annSort === 'expiring')>Expiring Soonest</option>
                        <option value="oldest" @selected($annSort === 'oldest')>Sort: Oldest</option>
                    </select>
                    <svg class="saas-select-caret" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                </div>

                <a href="{{ route('admin.announcements.index') }}" class="saas-reset-icon-btn" title="Reset filters" aria-label="Reset filters">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.9" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                </a>
            </div>

            <div class="saas-presets-row">
                <a href="{{ route('admin.announcements.index') }}" class="saas-preset-pill {{ $annStatus === '' && $annCat === '' && $annAud === '' ? 'is-active' : '' }}">All Broadcasts</a>
                <a href="{{ route('admin.announcements.index', ['status' => 'published']) }}" class="saas-preset-pill {{ $annStatus === 'published' ? 'is-active' : '' }}">Live Now</a>
                <a href="{{ route('admin.announcements.index', ['status' => 'draft']) }}" class="saas-preset-pill {{ $annStatus === 'draft' ? 'is-active' : '' }}">Saved Drafts</a>
                <a href="{{ route('admin.announcements.index', ['category' => 'promotion']) }}" class="saas-preset-pill {{ $annCat === 'promotion' ? 'is-active' : '' }}">Promotions</a>
                <a href="{{ route('admin.announcements.index', ['sort' => 'expiring', 'status' => 'published']) }}" class="saas-preset-pill {{ $annSort === 'expiring' ? 'is-active' : '' }}">Expiring Soon</a>
            </div>
        </form>
    </div>

    <x-table-card
        title="University Announcements"
        subtitle="Broadcast updates to students, counter staff, and administrators"
        :badge="$announcements->total() . ' ' . \Illuminate\Support\Str::plural('notice', $announcements->total())"
        accent="amber"
    >
        <x-slot:icon>
            <svg class="w-4.5 h-4.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M11 5.882V19.24a1.76 1.76 0 01-3.417.592l-2.147-6.15M18 13a3 3 0 100-6M5.436 13.683A4.001 4.001 0 017 6h1.832c4.1 0 7.625-1.234 9.168-3v14c-1.543-1.766-5.067-3-9.168-3H7a3.988 3.988 0 01-1.564-.317z"/></svg>
        </x-slot:icon>
        <div class="cafe-table-scroll cafe-scroll">
            <table class="w-full text-left text-xs">
                <thead>
                    <tr class="border-b border-black/10 dark:border-white/10 bg-black/[0.02] dark:bg-white/[0.02] uppercase tracking-wider text-[11px]" style="color: var(--color-muted)">
                        <th class="px-4 py-3 font-semibold">Title</th>
                        <th class="px-3 py-3 font-semibold">Category</th>
                        <th class="px-3 py-3 font-semibold">Audience</th>
                        <th class="px-3 py-3 font-semibold">Status</th>
                        <th class="px-3 py-3 font-semibold">Schedule</th>
                        <th class="px-4 py-3 text-right font-semibold">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-black/6 dark:divide-white/8">
                    @forelse ($announcements as $item)
                        <tr class="hover:bg-black/[0.02] dark:hover:bg-white/[0.02] transition-colors">
                            <td class="py-3.5 pl-4 pr-3 max-w-xs">
                                <p class="font-semibold" style="color: var(--color-text)">{{ $item->title }}</p>
                                <p class="text-[11px] mt-0.5 line-clamp-1" style="color: var(--color-muted)">{{ $item->body }}</p>
                            </td>
                            <td class="py-3.5 px-3">
                                <span class="px-2.5 py-1 rounded-full text-[11px] font-semibold bg-indigo-500/12 text-indigo-700 dark:text-indigo-300">
                                    {{ $item->categoryLabel() }}
                                </span>
                            </td>
                            <td class="py-3.5 px-3" style="color: var(--color-body)">
                                {{ $item->audienceLabel() }}
                            </td>
                            <td class="py-3.5 px-3">
                                @php
                                    $isExpired = $item->is_published && $item->expires_at?->isPast();
                                    $isLiveActive = $item->isActive();
                                    $annState = $isLiveActive ? 'published' : ($isExpired ? 'expired' : 'draft');
                                    $annTone = $isLiveActive ? 'emerald' : ($isExpired ? 'neutral' : 'amber');
                                    $annAction = $isLiveActive ? route('admin.announcements.unpublish', $item) : route('admin.announcements.publish', $item);
                                @endphp
                                <form method="POST" action="{{ $annAction }}" class="inline"
                                      data-publish-url="{{ route('admin.announcements.publish', $item) }}"
                                      data-unpublish-url="{{ route('admin.announcements.unpublish', $item) }}">
                                    @csrf
                                    <div class="status-select-wrap">
                                        <select
                                            aria-label="Status for {{ $item->title }}"
                                            onchange="if (this.value === 'published' || this.value === 'draft') { const f = this.form; f.action = this.value === 'published' ? f.dataset.publishUrl : f.dataset.unpublishUrl; f.submit(); }"
                                            class="status-select status-tone-{{ $annTone }} {{ $isLiveActive ? 'status-badge--live' : '' }}"
                                        >
                                            @if($isExpired)
                                                <option value="expired" data-tone="neutral" data-live="0" selected disabled>Expired</option>
                                            @endif
                                            <option value="published" data-tone="emerald" data-live="1" @selected($annState === 'published')>Published</option>
                                            <option value="draft" data-tone="amber" data-live="0" @selected($annState === 'draft')>Draft</option>
                                        </select>
                                    </div>
                                </form>
                            </td>
                            <td class="py-3.5 px-3 text-[11px]" style="color: var(--color-muted)">
                                <div>Pub: {{ $item->published_at?->format('M d, H:i') ?? 'Not set' }}</div>
                                <div>Exp: {{ $item->expires_at?->format('M d, H:i') ?? 'Never' }}</div>
                            </td>
                            <td class="py-3.5 pl-3 text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-1.5">

                                    <form method="POST" action="{{ route('admin.announcements.destroy', $item) }}"
                                          data-confirm-title="Delete Announcement"
                                          data-confirm-item-label="Announcement"
                                          data-confirm-item="{{ $item->title }}"
                                          data-confirm-message="This permanently deletes the university announcement and removes it from the student and staff broadcast feed."
                                          data-confirm-impact="This action cannot be undone."
                                          data-confirm-action="Delete Announcement">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" title="Delete announcement" aria-label="Delete {{ $item->title }}" class="cafe-icon-btn cafe-icon-btn--delete">
                                            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.9" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                            <span class="sr-only">Delete</span>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-10 text-center text-xs" style="color: var(--color-muted)">
                                No announcements created yet. Click "New Announcement" to notify students or stall owners.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($announcements->hasPages())
            <x-slot:footer>
                <div class="cafe-table-footer cafe-pagination-sticky">
                    {{ $announcements->links() }}
                </div>
            </x-slot:footer>
        @endif
    </x-table-card>

    <dialog id="createAnnouncementDialog" class="rounded-3xl p-0 max-w-lg w-[calc(100%-2rem)] overflow-visible backdrop:bg-slate-950/60 backdrop:backdrop-blur-md">
        <form method="POST" action="{{ route('admin.announcements.store') }}" class="p-6 space-y-4 rounded-3xl bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100">
            @csrf
            <div class="flex items-center justify-between">
                <h3 class="text-base font-bold">New University Announcement</h3>
                <button type="button" onclick="this.closest('dialog').close()" class="text-xs font-semibold text-slate-500 hover:text-slate-800 dark:hover:text-white cursor-pointer">Close</button>
            </div>

            <div class="space-y-3">
                <div>
                    <label for="ann_title" class="block text-xs font-semibold mb-1">Title</label>
                    <input id="ann_title" name="title" type="text" required maxlength="180" placeholder="e.g. Extended Exam Week Cafeteria Hours" class="w-full rounded-xl border border-slate-200 dark:border-white/15 bg-white dark:bg-slate-800 px-3 py-2 text-xs" />
                </div>

                <div>
                    <label for="ann_body" class="block text-xs font-semibold mb-1">Description</label>
                    <textarea id="ann_body" name="body" rows="3" required maxlength="2000" placeholder="Write the full announcement details..." class="w-full rounded-xl border border-slate-200 dark:border-white/15 bg-white dark:bg-slate-800 px-3 py-2 text-xs"></textarea>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label for="ann_category" class="block text-xs font-semibold mb-1">Category</label>
                        <select id="ann_category" name="category" class="w-full rounded-xl border border-slate-200 dark:border-white/15 bg-white dark:bg-slate-800 px-3 py-2 text-xs">
                            @foreach ($categories as $k => $v)
                                <option value="{{ $k }}">{{ $v }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="ann_audience" class="block text-xs font-semibold mb-1">Target Audience</label>
                        <select id="ann_audience" name="audience" class="w-full rounded-xl border border-slate-200 dark:border-white/15 bg-white dark:bg-slate-800 px-3 py-2 text-xs">
                            @foreach ($audiences as $k => $v)
                                <option value="{{ $k }}">{{ $v }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div>
                    <label for="ann_expires" class="block text-xs font-semibold mb-1">Optional Expiration Date</label>
                    <input id="ann_expires" name="expires_at" type="datetime-local" data-placeholder="Never expires (optional)" class="w-full rounded-xl border border-slate-200 dark:border-white/15 bg-white dark:bg-slate-800 px-3 py-2 text-xs" />
                </div>

                <label class="inline-flex items-center gap-2 text-xs font-semibold cursor-pointer">
                    <input type="checkbox" name="publish_now" value="1" checked class="rounded border-slate-300 text-emerald-600" />
                    <span>Publish immediately and send notifications</span>
                </label>
            </div>

            <div class="flex justify-end gap-2 pt-2">
                <button type="button" onclick="this.closest('dialog').close()" class="px-4 py-2 rounded-xl border border-slate-200 dark:border-white/15 text-xs font-semibold cursor-pointer">Cancel</button>
                <button type="submit" class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold cursor-pointer">Save Announcement</button>
            </div>
        </form>
    </dialog>

    @if (request()->boolean('create'))
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                document.getElementById('createAnnouncementDialog')?.showModal();
            });
        </script>
    @endif
</x-admin.layouts.app>
