@php
    $drawerCounters = \App\Models\Counter::query()
        ->where('status', 'active')
        ->orderBy('name')
        ->get(['id', 'name', 'slug']);
@endphp

<div
    id="pickupBoardDrawer"
    class="fixed inset-0 z-50 hidden"
    role="dialog"
    aria-modal="true"
    aria-labelledby="pickupDrawerTitle"
>
    {{-- Frosted Backdrop --}}
    <div
        id="pickupDrawerBackdrop"
        onclick="window.closePickupBoardDrawer()"
        class="fixed inset-0 bg-slate-950/55 backdrop-blur-sm opacity-0 transition-opacity duration-200"
    ></div>

    {{-- Right Slide-Over Drawer --}}
    <div
        id="pickupDrawerPanel"
        class="fixed inset-y-0 right-0 z-10 w-full max-w-2xl bg-[var(--app-bg)] border-l border-[var(--app-border)] shadow-2xl flex flex-col translate-x-full transition-transform duration-250 ease-out overscroll-contain"
    >
        {{-- Drawer Header (Android Brand Orange) --}}
        <div class="px-5 sm:px-6 py-4 bg-gradient-to-r from-[#FF6B00] to-[#FF8A00] text-white flex items-center justify-between gap-3 shrink-0">
            <div class="flex items-center gap-3 min-w-0">
                <span class="w-10 h-10 rounded-2xl bg-white/20 text-white flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                    </svg>
                </span>
                <div class="min-w-0">
                    <div class="flex items-center gap-2">
                        <h2 id="pickupDrawerTitle" class="text-base font-extrabold text-white truncate">
                            Live Pickup Board
                        </h2>
                        <span class="inline-flex items-center gap-1 rounded-full bg-white text-[#FF6B00] px-2.5 py-0.5 text-[10px] font-extrabold uppercase tracking-wider">
                            <span class="h-1.5 w-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
                            LIVE
                        </span>
                    </div>
                    <p class="text-[11px] text-white/85 truncate">
                        Auto-syncing kitchen queue every 3 seconds
                    </p>
                </div>
            </div>

            <div class="flex items-center gap-1.5 shrink-0">
                <a
                    id="pickupDrawerTvLink"
                    href="{{ route('orders.pickup-board', ['kiosk' => 1]) }}"
                    target="_blank"
                    class="inline-flex items-center gap-1.5 rounded-full border border-white/30 bg-white/15 px-3 py-1.5 text-[11px] font-bold text-white hover:bg-white/25 transition-colors"
                    title="Open full-screen Dining Hall TV Display"
                >
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 3H5a2 2 0 00-2 2v3m18 0V5a2 2 0 00-2-2h-3m0 18h3a2 2 0 002-2v-3M3 16v3a2 2 0 002 2h3"/>
                    </svg>
                    <span class="hidden sm:inline">TV Mode</span>
                </a>

                <button
                    type="button"
                    onclick="window.closePickupBoardDrawer()"
                    class="w-8 h-8 rounded-full inline-flex items-center justify-center text-white/90 hover:bg-white/20 transition-colors cursor-pointer"
                    aria-label="Close pickup board drawer"
                >
                    <svg class="w-4.5 h-4.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>
        </div>

        {{-- Counter Filter Strip --}}
        <div class="px-5 sm:px-6 py-3 bg-[var(--app-surface)] border-b border-[var(--app-border)] flex items-center gap-2 overflow-x-auto shrink-0">
            <button
                type="button"
                data-drawer-counter=""
                onclick="window.setPickupDrawerCounter('')"
                class="pickup-drawer-pill px-3.5 py-1.5 rounded-full text-xs font-bold whitespace-nowrap transition-colors cursor-pointer bg-[#FF6B00] text-white"
            >
                All Counters
            </button>
            @foreach ($drawerCounters as $dc)
                <button
                    type="button"
                    data-drawer-counter="{{ $dc->slug }}"
                    onclick="window.setPickupDrawerCounter('{{ $dc->slug }}')"
                    class="pickup-drawer-pill px-3.5 py-1.5 rounded-full text-xs font-bold whitespace-nowrap transition-colors cursor-pointer bg-[var(--app-surface-2)] text-[var(--app-ink-2)] hover:text-[#FF6B00]"
                >
                    {{ $dc->name }}
                </button>
            @endforeach
        </div>

        {{-- Live Content Body --}}
        <div class="flex-1 overflow-y-auto p-5 sm:p-6 space-y-5 cafe-scroll">
            {{-- Ready for Pickup Section --}}
            <section class="space-y-3">
                <div class="flex items-center justify-between">
                    <h3 class="text-xs font-extrabold uppercase tracking-wider text-emerald-600 dark:text-emerald-400 flex items-center gap-2">
                        <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                        Ready for Pickup
                    </h3>
                    <span id="drawerReadyCount" class="rounded-full bg-emerald-500/12 px-2.5 py-0.5 text-[11px] font-bold text-emerald-700 dark:text-emerald-300 tabular-nums">
                        0 ready
                    </span>
                </div>

                <div id="drawerSpotlight"></div>
                <div id="drawerReadyGrid" class="grid grid-cols-2 sm:grid-cols-3 gap-3"></div>
            </section>

            {{-- Now Preparing Section --}}
            <section class="space-y-3 pt-4 border-t border-[var(--app-border)]">
                <div class="flex items-center justify-between">
                    <h3 class="text-xs font-extrabold uppercase tracking-wider text-[#FF6B00] flex items-center gap-2">
                        <span class="w-2 h-2 rounded-full bg-[#FF6B00]"></span>
                        Now Preparing
                    </h3>
                    <span id="drawerPrepCount" class="rounded-full bg-[#FFF4E6] dark:bg-[#FF7A1A]/15 px-2.5 py-0.5 text-[11px] font-bold text-[#EA580C] dark:text-[#FDBA74] tabular-nums">
                        0 cooking
                    </span>
                </div>

                <div id="drawerPrepGrid" class="grid grid-cols-2 sm:grid-cols-3 gap-3"></div>
            </section>
        </div>

        {{-- Drawer Footer --}}
        <div class="px-5 sm:px-6 py-3 bg-[var(--app-surface)] border-t border-[var(--app-border)] flex items-center justify-between gap-2 text-[11px] text-[var(--app-ink-2)] shrink-0">
            <span>Show your short <strong class="text-[var(--app-ink)]">Pickup Code</strong> at the stall pass.</span>
            <span id="drawerLastSync" class="font-mono tabular-nums">--:--:--</span>
        </div>
    </div>
</div>

<script>
    (function () {
        const baseApiUrl = @json(route('api.pickup-board'));
        const baseTvUrl = @json(route('orders.pickup-board'));
        let activeCounter = '';
        let pollTimer = null;
        let isOpen = false;

        function esc(str) {
            return String(str ?? '').replace(/[&<>"']/g, (m) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[m]));
        }

        function updateCounterPills() {
            document.querySelectorAll('.pickup-drawer-pill').forEach((btn) => {
                const selected = (btn.dataset.drawerCounter || '') === activeCounter;
                btn.classList.toggle('bg-[#FF6B00]', selected);
                btn.classList.toggle('text-white', selected);
                btn.classList.toggle('bg-[var(--app-surface-2)]', !selected);
                btn.classList.toggle('text-[var(--app-ink-2)]', !selected);
            });
            const tvLink = document.getElementById('pickupDrawerTvLink');
            if (tvLink) {
                const params = new URLSearchParams({ kiosk: '1' });
                if (activeCounter) params.set('counter', activeCounter);
                tvLink.href = `${baseTvUrl}?${params.toString()}`;
            }
        }

        function renderDrawer(data) {
            const ready = Array.isArray(data.ready) ? data.ready : [];
            const prep = Array.isArray(data.preparing) ? data.preparing : [];

            const readyCount = document.getElementById('drawerReadyCount');
            const prepCount = document.getElementById('drawerPrepCount');
            const lastSync = document.getElementById('drawerLastSync');
            if (readyCount) readyCount.textContent = `${ready.length} ready`;
            if (prepCount) prepCount.textContent = `${prep.length} cooking`;
            if (lastSync) lastSync.textContent = data.server_time || new Date().toLocaleTimeString();

            const spotlightEl = document.getElementById('drawerSpotlight');
            const readyGrid = document.getElementById('drawerReadyGrid');
            const prepGrid = document.getElementById('drawerPrepGrid');

            const firstReady = ready[0] || null;
            const restReady = ready.slice(1);

            if (spotlightEl) {
                spotlightEl.innerHTML = firstReady ? `
                    <div class="rounded-2xl p-4 sm:p-5 bg-emerald-600 text-white shadow-lg flex items-center justify-between gap-4">
                        <div>
                            <div class="inline-flex items-center gap-1.5 text-[10px] font-extrabold uppercase tracking-widest text-emerald-100">
                                <span class="h-1.5 w-1.5 rounded-full bg-white animate-pulse"></span>
                                Now Calling
                            </div>
                            <div class="font-mono text-3xl sm:text-4xl font-black tracking-wide mt-0.5">${esc(firstReady.code)}</div>
                        </div>
                        <div class="text-right min-w-0">
                            <p class="text-sm font-bold truncate">${esc(firstReady.counter)}</p>
                            <p class="text-[11px] text-white/80 truncate">${firstReady.location ? esc(firstReady.location) + ' · ' : ''}#${esc(firstReady.ref)}</p>
                        </div>
                    </div>
                ` : '';
            }

            if (readyGrid) {
                readyGrid.innerHTML = restReady.length === 0
                    ? (firstReady ? '' : '<div class="col-span-full rounded-2xl border border-dashed border-[var(--app-border-strong)] p-6 text-center text-xs text-[var(--app-ink-3)]">No orders waiting for pickup right now.</div>')
                    : restReady.map((o) => `
                        <div class="rounded-2xl bg-[var(--app-surface)] border border-emerald-500/35 p-3.5 text-center shadow-2xs">
                            <div class="font-mono text-2xl font-extrabold text-emerald-600 dark:text-emerald-400 tracking-wide">${esc(o.code)}</div>
                            <p class="text-[11px] font-bold text-[var(--app-ink)] truncate mt-1">${esc(o.counter)}</p>
                            <p class="font-mono text-[10px] text-[var(--app-ink-3)] truncate">#${esc(o.ref)}</p>
                        </div>
                    `).join('');
            }

            if (prepGrid) {
                prepGrid.innerHTML = prep.length === 0
                    ? '<div class="col-span-full rounded-2xl border border-dashed border-[var(--app-border-strong)] p-6 text-center text-xs text-[var(--app-ink-3)]">No orders currently being prepared.</div>'
                    : prep.map((o) => `
                        <div class="rounded-2xl bg-[var(--app-surface)] border border-[#FF6B00]/30 p-3.5 text-center shadow-2xs">
                            <div class="font-mono text-2xl font-extrabold text-[#FF6B00] tracking-wide">${esc(o.code)}</div>
                            <p class="text-[11px] font-bold text-[var(--app-ink)] truncate mt-1">${esc(o.counter)}</p>
                            <p class="font-mono text-[10px] text-[var(--app-ink-3)] truncate">#${esc(o.ref)}</p>
                        </div>
                    `).join('');
            }
        }

        async function fetchPickupData() {
            try {
                const url = activeCounter ? `${baseApiUrl}?counter=${encodeURIComponent(activeCounter)}` : baseApiUrl;
                const res = await fetch(url, { headers: { 'Accept': 'application/json' } });
                if (!res.ok) return;
                renderDrawer(await res.json());
            } catch (_) {}
        }

        window.setPickupDrawerCounter = function (slug) {
            activeCounter = slug || '';
            updateCounterPills();
            fetchPickupData();
        };

        window.openPickupBoardDrawer = function (counterSlug = '') {
            const root = document.getElementById('pickupBoardDrawer');
            const backdrop = document.getElementById('pickupDrawerBackdrop');
            const panel = document.getElementById('pickupDrawerPanel');
            if (!root || !backdrop || !panel) return;

            if (typeof window.toggleStudentSidebar === 'function') {
                window.toggleStudentSidebar(false);
            }

            if (counterSlug) {
                activeCounter = counterSlug;
            }
            updateCounterPills();

            root.classList.remove('hidden');
            requestAnimationFrame(() => {
                backdrop.classList.remove('opacity-0');
                panel.classList.remove('translate-x-full');
            });

            isOpen = true;
            fetchPickupData();
            clearInterval(pollTimer);
            pollTimer = setInterval(() => {
                if (isOpen && !document.hidden) fetchPickupData();
            }, 3000);
        };

        window.closePickupBoardDrawer = function () {
            const root = document.getElementById('pickupBoardDrawer');
            const backdrop = document.getElementById('pickupDrawerBackdrop');
            const panel = document.getElementById('pickupDrawerPanel');
            if (!root || !backdrop || !panel) return;

            isOpen = false;
            clearInterval(pollTimer);
            backdrop.classList.add('opacity-0');
            panel.classList.add('translate-x-full');
            setTimeout(() => {
                if (!isOpen) root.classList.add('hidden');
            }, 220);
        };

        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && isOpen) {
                window.closePickupBoardDrawer();
            }
        });
    })();
</script>
