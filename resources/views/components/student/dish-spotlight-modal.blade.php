@once
@push('modals')
<div id="dishSpotlightModal"
     class="hidden fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/55 backdrop-blur-md"
     role="dialog"
     aria-modal="true"
     aria-labelledby="spotlightTitle"
     onclick="if (event.target === this) closeDishSpotlight()">
    <div class="bg-[var(--app-surface)] border border-[var(--app-border)] rounded-3xl max-w-2xl w-full p-6 sm:p-8 relative shadow-2xl animate-[adminDialogIn_0.2s_cubic-bezier(0.16,1,0.3,1)] max-h-[90vh] overflow-y-auto cafe-scroll">
        <button type="button"
                onclick="closeDishSpotlight()"
                class="absolute top-4 right-4 w-9 h-9 rounded-full bg-[var(--app-surface-2)] text-[var(--app-ink-2)] hover:bg-[#FF6B00] hover:text-white flex items-center justify-center cursor-pointer transition-colors"
                aria-label="Close dish preview">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
        </button>

        <div class="flex flex-col sm:flex-row items-start gap-6">
            <div class="w-36 h-36 sm:w-44 sm:h-44 mx-auto sm:mx-0 rounded-2xl overflow-hidden shrink-0 bg-[#FFF4E6] dark:bg-[#FF7A1A]/15 border border-[var(--app-border)] shadow-sm flex items-center justify-center">
                <img id="spotlightImg" src="data:image/gif;base64,R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7" alt="" class="hidden w-full h-full object-cover">
                <svg id="spotlightFallback" class="w-14 h-14 text-[#FF6B00]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.6" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                </svg>
            </div>

            <div class="flex-1 min-w-0 w-full">
                <div class="flex flex-wrap items-center gap-2 mb-2">
                    <span id="spotlightCounter" class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-[#FFF4E6] dark:bg-[#FF7A1A]/18 text-[#EA580C] dark:text-[#FDBA74]"></span>
                    <span id="spotlightCategory" class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-[var(--app-surface-2)] text-[var(--app-ink-2)]"></span>
                    <span id="spotlightRatingBadge" class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-amber-500/15 text-amber-700 dark:text-amber-300"></span>
                </div>

                <h3 id="spotlightTitle" class="text-2xl font-extrabold text-[var(--app-ink)]"></h3>
                <p id="spotlightDesc" class="text-xs sm:text-sm text-[var(--app-ink-2)] mt-1.5 leading-relaxed"></p>

                @auth
                    <!-- Food Customisation Form -->
                    <form id="spotlightForm" method="POST" action="" class="mt-5 space-y-4">
                        @csrf
                        <input id="spotlightQtyInput" type="hidden" name="quantity" value="1">

                        <!-- Portion Size -->
                        <div>
                            <p class="text-[11px] font-bold uppercase tracking-wider text-[var(--app-ink-3)] mb-1.5">Portion Size</p>
                            <div class="grid grid-cols-2 gap-2">
                                <label class="flex items-center justify-between px-3 py-2 rounded-xl border border-[var(--app-border-strong)] text-xs font-semibold cursor-pointer has-[:checked]:border-[#FF6B00] has-[:checked]:bg-[#FFF4E6] dark:has-[:checked]:bg-[#FF7A1A]/15 has-[:checked]:text-[#EA580C] dark:has-[:checked]:text-[#FDBA74]">
                                    <span class="flex items-center gap-2">
                                        <input type="radio" name="portion" value="regular" checked onchange="syncSpotlightQty()" class="accent-[#FF6B00]">
                                        Regular
                                    </span>
                                    <span class="text-[11px] opacity-75">Included</span>
                                </label>
                                <label class="flex items-center justify-between px-3 py-2 rounded-xl border border-[var(--app-border-strong)] text-xs font-semibold cursor-pointer has-[:checked]:border-[#FF6B00] has-[:checked]:bg-[#FFF4E6] dark:has-[:checked]:bg-[#FF7A1A]/15 has-[:checked]:text-[#EA580C] dark:has-[:checked]:text-[#FDBA74]">
                                    <span class="flex items-center gap-2">
                                        <input type="radio" name="portion" value="large" onchange="syncSpotlightQty()" class="accent-[#FF6B00]">
                                        Large
                                    </span>
                                    <span class="text-[11px] opacity-75">+$1.50</span>
                                </label>
                            </div>
                        </div>

                        <!-- Spice Level -->
                        <div>
                            <p class="text-[11px] font-bold uppercase tracking-wider text-[var(--app-ink-3)] mb-1.5">Spice Level</p>
                            <div class="grid grid-cols-3 gap-2">
                                @foreach(['mild' => 'Mild', 'medium' => 'Medium', 'hot' => 'Spicy Hot'] as $spiceVal => $spiceLabel)
                                    <label class="text-center px-2.5 py-2 rounded-xl border border-[var(--app-border-strong)] text-xs font-semibold cursor-pointer has-[:checked]:border-[#FF6B00] has-[:checked]:bg-[#FF6B00] has-[:checked]:text-white transition-colors">
                                        <input type="radio" name="spice" value="{{ $spiceVal }}" {{ $spiceVal === 'mild' ? 'checked' : '' }} class="sr-only">
                                        {{ $spiceLabel }}
                                    </label>
                                @endforeach
                            </div>
                        </div>

                        <!-- Add-ons -->
                        <div>
                            <p class="text-[11px] font-bold uppercase tracking-wider text-[var(--app-ink-3)] mb-1.5">Optional Add-ons</p>
                            <div class="grid grid-cols-2 gap-2">
                                @foreach(\App\Support\StudentCartSummary::ADDON_LABELS as $addonKey => $addonLabel)
                                    <label class="flex items-center gap-2 px-3 py-2 rounded-xl border border-[var(--app-border-strong)] text-xs font-medium cursor-pointer has-[:checked]:border-[#FF6B00] has-[:checked]:bg-[#FFF4E6] dark:has-[:checked]:bg-[#FF7A1A]/15">
                                        <input type="checkbox"
                                               name="addons[]"
                                               value="{{ $addonKey }}"
                                               data-surcharge="{{ \App\Support\StudentCartSummary::ADDON_SURCHARGES[$addonKey] ?? 0 }}"
                                               onchange="syncSpotlightQty()"
                                               class="accent-[#FF6B00] rounded">
                                        <span class="truncate">{{ $addonLabel }}</span>
                                    </label>
                                @endforeach
                            </div>
                        </div>

                        <!-- Special Note -->
                        <div>
                            <label for="spotlightNoteInput" class="block text-[11px] font-bold uppercase tracking-wider text-[var(--app-ink-3)] mb-1">Kitchen Note</label>
                            <input id="spotlightNoteInput"
                                   type="text"
                                   name="note"
                                   maxlength="120"
                                   placeholder="e.g., Less ice, no cilantro, extra napkins..."
                                   class="w-full h-9 px-3.5 rounded-xl bg-[var(--app-bg)] border border-[var(--app-border-strong)] text-xs text-[var(--app-ink)] placeholder:text-[var(--app-ink-3)] focus:outline-none focus:border-[#FF6B00]">
                        </div>

                        <div class="flex flex-wrap items-center gap-3 pt-1">
                            <div class="inline-flex items-center gap-2 rounded-full bg-[var(--app-bg)] border border-[var(--app-border-strong)] px-2 py-1.5">
                                <button type="button" onclick="stepSpotlightQty(-1)" class="w-7 h-7 rounded-full bg-[var(--app-surface-2)] text-[var(--app-ink)] font-bold text-sm flex items-center justify-center cursor-pointer" aria-label="Decrease quantity">&minus;</button>
                                <span id="spotlightQtyLabel" class="min-w-[24px] text-center text-sm font-extrabold text-[var(--app-ink)] tabular-nums">1</span>
                                <button type="button" onclick="stepSpotlightQty(1)" class="w-7 h-7 rounded-full bg-[#FF6B00] text-white font-bold text-sm flex items-center justify-center cursor-pointer" aria-label="Increase quantity">+</button>
                            </div>

                            <button type="submit" class="flex-1 inline-flex items-center justify-center rounded-full bg-[#FF6B00] hover:bg-[#E55F00] text-white text-xs font-extrabold shadow-md shadow-[#FF6B00]/25 overflow-hidden cursor-pointer transition-colors h-11">
                                <span id="spotlightTotalPrice" class="px-4 py-2.5 border-r border-white/25 tabular-nums"></span>
                                <span class="px-4 py-2.5">Add to Cart</span>
                            </button>
                        </div>
                    </form>

                    <!-- Quick Star Rating Bar (Matches Android Food Detail Rating) -->
                    <div class="mt-5 pt-4 border-t border-[var(--app-border)] flex flex-wrap items-center justify-between gap-2">
                        <span class="text-xs font-bold text-[var(--app-ink-2)]">Rate this food:</span>
                        <div class="flex items-center gap-1" id="spotlightRateStars">
                            @for($star = 1; $star <= 5; $star++)
                                <button type="button"
                                        onclick="submitSpotlightRating({{ $star }})"
                                        data-rate-star="{{ $star }}"
                                        class="w-8 h-8 rounded-full hover:bg-[#FFF4E6] dark:hover:bg-[#FF7A1A]/15 flex items-center justify-center text-slate-300 hover:text-[#FF8A00] transition-colors cursor-pointer"
                                        aria-label="Rate {{ $star }} stars">
                                    <svg class="w-5 h-5 fill-current" viewBox="0 0 20 20"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/></svg>
                                </button>
                            @endfor
                        </div>
                    </div>
                @else
                    <div class="mt-6 flex items-center gap-3">
                        <span id="spotlightGuestPrice" class="text-xl font-extrabold text-[#FF6B00] tabular-nums"></span>
                        <a href="{{ route('login') }}" class="mp-btn mp-btn-terra">
                            Login to customize &amp; order
                        </a>
                    </div>
                @endauth
            </div>
        </div>
    </div>
</div>

<script>
    window.__spotlightUnitCents = 0;
    window.__spotlightQty = 1;
    window.__spotlightReviewUrl = '';
    window.__spotlightDishId = null;

    function formatUsdCents(cents) {
        return '$' + (cents / 100).toFixed(2);
    }

    function openDishSpotlight(data) {
        const modal = document.getElementById('dishSpotlightModal');
        if (!modal) return;

        window.__spotlightUnitCents = Number(data.priceCents || 0);
        window.__spotlightQty = 1;
        window.__spotlightReviewUrl = data.reviewUrl || '';
        window.__spotlightDishId = data.id || null;

        document.getElementById('spotlightTitle').textContent = data.name || '';
        document.getElementById('spotlightDesc').textContent = data.description || 'Prepared fresh at your campus stall.';
        document.getElementById('spotlightCounter').textContent = data.counter || 'Main Counter';
        document.getElementById('spotlightCategory').textContent = data.category || 'Menu';

        const ratingBadge = document.getElementById('spotlightRatingBadge');
        if (ratingBadge) {
            ratingBadge.textContent = '★ ' + (data.rating || '4.6') + ' (' + (data.ratingCount || '12') + ')';
        }

        const img = document.getElementById('spotlightImg');
        const fallback = document.getElementById('spotlightFallback');
        if (data.imageUrl) {
            img.src = data.imageUrl;
            img.alt = data.name || '';
            img.classList.remove('hidden');
            fallback.classList.add('hidden');
        } else {
            img.classList.add('hidden');
            fallback.classList.remove('hidden');
        }

        const form = document.getElementById('spotlightForm');
        if (form && data.addUrl) {
            form.action = data.addUrl;
            form.reset();
            syncSpotlightQty();
        }

        const guestPrice = document.getElementById('spotlightGuestPrice');
        if (guestPrice) {
            guestPrice.textContent = formatUsdCents(window.__spotlightUnitCents);
        }

        modal.classList.remove('hidden');
    }

    function openDishSpotlightFromCard(card) {
        if (!card) return;
        openDishSpotlight({
            id: card.dataset.dishId,
            name: card.dataset.dishName,
            description: card.dataset.dishDesc,
            counter: card.dataset.dishCounter,
            category: card.dataset.dishCategory,
            priceCents: card.dataset.dishPriceCents,
            rating: card.dataset.dishRating,
            ratingCount: card.dataset.dishRatingCount,
            imageUrl: card.dataset.dishImage,
            addUrl: card.dataset.dishAddUrl,
            reviewUrl: card.dataset.dishReviewUrl,
        });
    }

    function closeDishSpotlight() {
        document.getElementById('dishSpotlightModal')?.classList.add('hidden');
    }

    function stepSpotlightQty(delta) {
        window.__spotlightQty = Math.min(99, Math.max(1, window.__spotlightQty + delta));
        syncSpotlightQty();
    }

    function syncSpotlightQty() {
        const form = document.getElementById('spotlightForm');
        let extra = 0;
        if (form) {
            const portion = form.querySelector('input[name="portion"]:checked')?.value;
            if (portion === 'large') extra += 150;
            form.querySelectorAll('input[name="addons[]"]:checked').forEach(function (cb) {
                extra += Number(cb.dataset.surcharge || 0);
            });
        }
        const unit = window.__spotlightUnitCents + extra;
        const input = document.getElementById('spotlightQtyInput');
        const label = document.getElementById('spotlightQtyLabel');
        const totalEl = document.getElementById('spotlightTotalPrice');
        if (input) input.value = window.__spotlightQty;
        if (label) label.textContent = window.__spotlightQty;
        if (totalEl) totalEl.textContent = formatUsdCents(unit * window.__spotlightQty);
    }

    async function submitSpotlightRating(stars) {
        if (!window.__spotlightReviewUrl) return;
        const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
        try {
            const res = await fetch(window.__spotlightReviewUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': token,
                    'Accept': 'application/json',
                },
                body: JSON.stringify({ rating: stars }),
            });
            const data = await res.json();
            if (res.ok && data.success) {
                document.querySelectorAll('#spotlightRateStars button').forEach(function (b) {
                    const s = Number(b.getAttribute('data-rate-star'));
                    b.classList.toggle('text-[#FF8A00]', s <= stars);
                    b.classList.toggle('text-slate-300', s > stars);
                });
                const badge = document.getElementById('spotlightRatingBadge');
                if (badge) badge.textContent = '★ ' + data.rating_avg + ' (' + data.rating_count + ')';
                if (window.CafeteriaToast) window.CafeteriaToast.success(data.message, { title: 'Rating Saved' });
            }
        } catch (e) {}
    }

    async function toggleCardFavorite(btn, url) {
        const card = btn.closest('article');
        const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
        try {
            const res = await fetch(url, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': token,
                    'Accept': 'application/json',
                },
            });
            const data = await res.json();
            if (res.ok && data.success) {
                const fav = Boolean(data.favorited);
                btn.setAttribute('aria-pressed', fav ? 'true' : 'false');
                if (card) card.setAttribute('data-favorite', fav ? '1' : '0');
                const svg = btn.querySelector('svg');
                if (svg) svg.classList.toggle('fill-current', fav);
                if (svg) svg.classList.toggle('fill-none', !fav);
                btn.classList.toggle('bg-rose-500', fav);
                btn.classList.toggle('border-rose-500', fav);
                btn.classList.toggle('text-white', fav);
                btn.classList.toggle('bg-white/92', !fav);
                btn.classList.toggle('text-slate-400', !fav);
                if (window.CafeteriaToast) window.CafeteriaToast.success(data.message, { title: 'Favourites' });
                if (typeof window.applyMenuFilters === 'function') window.applyMenuFilters();
            }
        } catch (e) {}
    }

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') closeDishSpotlight();
    });
</script>
@endpush
@endonce
