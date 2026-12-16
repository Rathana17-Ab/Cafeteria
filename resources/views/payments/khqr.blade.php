<x-layouts.public :title="'Pay via Bakong KHQR · '.$payment->reference">
    <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
        <div>
            <p class="text-xs font-extrabold uppercase tracking-wider text-[#FF6B00] mb-1">CampusBite &middot; Secure Checkout</p>
            <h1 class="text-2xl sm:text-3xl font-extrabold text-[var(--app-ink)] tracking-tight">Scan to Pay with Bakong KHQR</h1>
            <p class="text-xs sm:text-sm text-[var(--app-ink-2)] mt-1">
                Your kitchen ticket is held until payment is verified. Scan using Bakong, ABA, ACLEDA, Wing, or any KHQR banking app.
            </p>
        </div>
        <a href="{{ route('orders.index') }}"
           class="inline-flex items-center gap-1.5 px-4 py-2 rounded-full student-glass-card text-xs font-bold text-[var(--app-ink)] hover:border-[#FF6B00] hover:text-[#FF6B00] transition-colors">
            <span>View My Orders</span>
            <span aria-hidden="true">&rarr;</span>
        </a>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        {{-- Left Column: Authentic KHQR Card --}}
        <div class="lg:col-span-5">
            <div class="overflow-hidden rounded-[24px] bg-[var(--app-surface)] border border-[var(--app-line)] shadow-lg">
                {{-- KHQR Brand Header --}}
                <div class="relative bg-[#E1232E] px-6 py-4 text-white flex items-center justify-between">
                    <div class="flex items-center gap-2.5">
                        <span class="inline-flex h-7 w-7 items-center justify-center rounded-lg bg-white/15 font-black text-xs tracking-tight">KH</span>
                        <span class="text-lg font-black tracking-widest">KHQR</span>
                    </div>
                    <span class="text-[11px] font-semibold uppercase tracking-wider text-white/90">
                        {{ $isLiveConfigured ? 'Live Bakong' : 'Sandbox QR' }}
                    </span>
                </div>

                <div class="p-6 text-center space-y-5">
                    <div class="text-left border-b border-dashed border-[var(--app-line-2)] pb-4">
                        <p class="text-xs font-bold uppercase tracking-wider text-[var(--app-ink-3)]">
                            {{ config('services.bakong.merchant_name', 'Campus Dining') }}
                        </p>
                        <div class="mt-1 flex items-baseline justify-between gap-2">
                            <p class="text-2xl font-extrabold tracking-tight text-[var(--app-ink)] tabular-nums">
                                {{ \App\Support\Money::format($payment->amount) }}
                            </p>
                            <p class="text-sm font-extrabold text-[#FF6B00] tabular-nums">
                                {{ \App\Support\Money::formatKhr($payment->amount) }}
                            </p>
                        </div>
                        <p class="mt-1 font-mono text-[11px] text-[var(--app-ink-3)]">Ref: {{ $payment->reference }}</p>
                    </div>

                    @if ($payment->isPending() && $qrSvg)
                        <div class="mx-auto inline-flex flex-col items-center rounded-2xl bg-white p-3.5 shadow-sm ring-1 ring-slate-200">
                            <div class="w-[228px] h-[228px] [&>svg]:w-full [&>svg]:h-full">
                                {!! $qrSvg !!}
                            </div>
                        </div>

                        {{-- Countdown & Polling Status --}}
                        <div class="space-y-2">
                            <div class="inline-flex items-center gap-2 rounded-full bg-[#FFF4E6] dark:bg-[#FF6B00]/15 px-3.5 py-1.5 text-xs font-bold text-[#C2410C] dark:text-[#FDBA74]">
                                <span class="h-2 w-2 rounded-full bg-[#FF6B00] animate-pulse"></span>
                                <span id="khqrStatusText">Waiting for bank confirmation</span>
                                <span class="font-mono font-extrabold tabular-nums" id="khqrCountdown">--:--</span>
                            </div>
                            <p id="khqrPollFeedback" class="text-[11px] text-[var(--app-ink-3)]">
                                Automatically checks every 4 seconds once paid.
                            </p>
                        </div>

                        <div class="flex flex-wrap items-center justify-center gap-2.5 pt-1">
                            <button
                                type="button"
                                id="khqrCheckBtn"
                                class="inline-flex items-center gap-2 rounded-full border border-[var(--app-line-2)] bg-[var(--app-bg)] px-4 py-2 text-xs font-extrabold text-[var(--app-ink)] hover:border-[#FF6B00] hover:text-[#FF6B00] transition cursor-pointer"
                            >
                                Check Payment Status
                            </button>

                            <form method="POST" action="{{ route('payments.khqr.cancel', $payment) }}">
                                @csrf
                                <button
                                    type="submit"
                                    class="inline-flex items-center rounded-full border border-rose-500/25 bg-rose-500/8 px-4 py-2 text-xs font-bold text-rose-600 dark:text-rose-400 hover:bg-rose-500/15 transition cursor-pointer"
                                >
                                    Cancel Bill
                                </button>
                            </form>
                        </div>
                    @else
                        <div class="rounded-2xl bg-rose-500/10 border border-rose-500/25 p-5 space-y-2">
                            <p class="text-sm font-extrabold text-rose-700 dark:text-rose-300">
                                {{ $payment->status === \App\Models\Payment::STATUS_EXPIRED ? 'KHQR Code Expired' : 'Payment Cancelled' }}
                            </p>
                            <p class="text-xs text-rose-600/90 dark:text-rose-300/80">
                                This bill is no longer active and was not sent to the kitchen. Place a new order from the menu to generate a fresh QR code.
                            </p>
                            <div class="pt-2">
                                <a href="{{ route('menu.index') }}" class="mp-btn mp-btn-terra">
                                    Return to Menu
                                </a>
                            </div>
                        </div>
                    @endif
                </div>
            </div>

            {{-- Local Sandbox Settlement Panel (Hidden automatically when BAKONG_TOKEN is set or in production) --}}
            @if ($payment->isPending() && $isSandboxAvailable)
                <div class="mt-4 rounded-2xl border border-emerald-500/25 bg-emerald-500/10 p-4 space-y-3">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <p class="text-xs font-extrabold uppercase tracking-wider text-emerald-700 dark:text-emerald-300">Local Sandbox Mode</p>
                            <p class="text-xs text-[var(--app-ink-2)] mt-0.5 leading-relaxed">
                                No live <code class="font-mono text-[11px]">BAKONG_TOKEN</code> is set in <code class="font-mono text-[11px]">.env</code>. You can simulate a confirmed bank transfer below to test live ticket release to the kitchen.
                            </p>
                        </div>
                    </div>
                    <form method="POST" action="{{ route('payments.khqr.simulate', $payment) }}">
                        @csrf
                        <button
                            type="submit"
                            data-test="simulate-khqr-payment"
                            class="w-full mp-btn mp-btn-terra cursor-pointer"
                        >
                            Simulate Confirmed Bakong Transfer
                        </button>
                    </form>
                </div>
            @endif
        </div>

        {{-- Right Column: Order Breakdown & How It Works --}}
        <div class="lg:col-span-7 space-y-5">
            <div class="student-glass-card rounded-3xl p-6 space-y-4">
                <div class="flex items-center justify-between gap-2">
                    <h2 class="text-base font-extrabold text-[var(--app-ink)]">
                        Included Kitchen Tickets ({{ $payment->orders->count() }})
                    </h2>
                    <span class="rounded-full bg-[#FFF4E6] dark:bg-[#FF6B00]/15 px-3 py-0.5 text-[11px] font-extrabold text-[#FF6B00]">
                        Held until paid
                    </span>
                </div>

                <div class="divide-y divide-[var(--app-line)]">
                    @foreach ($payment->orders as $order)
                        <div class="py-4 first:pt-0 last:pb-0 space-y-2.5">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div class="flex items-center gap-2">
                                    <span class="font-mono text-xs font-extrabold text-[var(--app-ink)]">#{{ $order->reference_no }}</span>
                                    <span class="rounded-full bg-[#FFF4E6] dark:bg-[#FF6B00]/15 px-2.5 py-0.5 text-[11px] font-bold text-[#FF6B00]">
                                        {{ $order->counter?->name ?? 'Main Counter' }}
                                    </span>
                                </div>
                                <span class="text-sm font-extrabold text-[var(--app-ink)] tabular-nums">
                                    {{ $order->formatted_total }}
                                </span>
                            </div>

                            <ul class="space-y-1 text-xs text-[var(--app-ink-2)]">
                                @foreach ($order->items as $item)
                                    <li class="flex items-center justify-between">
                                        <span>{{ $item->quantity }}x {{ $item->menuItem?->name ?? 'Dish' }}</span>
                                        <span class="tabular-nums font-medium text-[var(--app-ink-3)]">
                                            {{ \App\Support\Money::format($item->price * $item->quantity) }}
                                        </span>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="student-glass-card rounded-3xl p-5 space-y-2.5">
                <h3 class="text-xs font-extrabold uppercase tracking-wider text-[#FF6B00]">How Real-Time KHQR Settlement Works</h3>
                <ol class="space-y-1.5 text-xs text-[var(--app-ink-2)] list-decimal list-inside leading-relaxed">
                    <li>Open Bakong, ABA Mobile, ACLEDA Mobile, or any KHQR-compatible bank app and scan the code.</li>
                    <li>Verify the exact total ({{ \App\Support\Money::formatDual($payment->amount) }}) and confirm payment.</li>
                    <li>This page automatically polls the bank API and immediately sends your ticket to the kitchen upon confirmation.</li>
                </ol>
            </div>
        </div>
    </div>

    @if ($payment->isPending())
        <script>
            (function () {
                let remaining = {{ (int) $secondsRemaining }};
                const countdownEl = document.getElementById('khqrCountdown');
                const statusEl = document.getElementById('khqrStatusText');
                const feedbackEl = document.getElementById('khqrPollFeedback');
                const checkBtn = document.getElementById('khqrCheckBtn');
                const statusUrl = @json(route('payments.khqr.status', $payment));

                function renderTime() {
                    if (!countdownEl) return;
                    const mins = Math.floor(Math.max(0, remaining) / 60);
                    const secs = Math.max(0, remaining) % 60;
                    countdownEl.textContent = String(mins).padStart(2, '0') + ':' + String(secs).padStart(2, '0');
                }

                async function pollPayment(manual = false) {
                    try {
                        if (manual && checkBtn) {
                            checkBtn.disabled = true;
                            checkBtn.textContent = 'Checking...';
                        }
                        const res = await fetch(statusUrl, {
                            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                        });
                        if (!res.ok) return;
                        const data = await res.json();

                        if (typeof data.seconds_remaining === 'number') {
                            remaining = data.seconds_remaining;
                            renderTime();
                        }

                        if (data.status === 'paid' && data.redirect_url) {
                            if (statusEl) statusEl.textContent = 'Payment confirmed! Redirecting...';
                            window.location.href = data.redirect_url;
                            return;
                        }

                        if (data.status === 'expired' || data.payment_status === 'expired') {
                            window.location.reload();
                            return;
                        }

                        if (manual && feedbackEl) {
                            feedbackEl.textContent = data.message || 'Not received yet. Complete transfer in your banking app and try again.';
                        }
                    } catch (_) {
                        // Silent retry on next tick
                    } finally {
                        if (manual && checkBtn) {
                            checkBtn.disabled = false;
                            checkBtn.textContent = 'Check Payment Status';
                        }
                    }
                }

                renderTime();
                const tickTimer = setInterval(() => {
                    remaining = Math.max(0, remaining - 1);
                    renderTime();
                    if (remaining <= 0) {
                        clearInterval(tickTimer);
                        pollPayment(false);
                    }
                }, 1000);

                setInterval(() => pollPayment(false), 4000);
                if (checkBtn) {
                    checkBtn.addEventListener('click', () => pollPayment(true));
                }
            })();
        </script>
    @endif
</x-layouts.public>
