<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>{{ $selectedCounter ? $selectedCounter->name.' — ' : '' }}USEA Cafeteria — Order Pickup Display</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=JetBrains+Mono:wght@600;700;800&display=swap" rel="stylesheet">
  <style>
    :root {
      --bg-main: #070B12;
      --bg-surface: #0F1624;
      --bg-elevated: #151F32;
      --border-subtle: rgba(255, 255, 255, 0.08);
      --color-cyan: #06B6D4;
      --color-emerald: #10B981;
      --color-amber: #F59E0B;
      --color-indigo: #6366F1;
    }

    * { box-sizing: border-box; margin: 0; padding: 0; }

    body {
      background: var(--bg-main);
      color: #F8FAFC;
      display: flex;
      flex-direction: column;
      height: 100vh;
      overflow: hidden;
      font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
    }

    /* Ambient Glow */
    .ambient-glow {
      position: fixed;
      inset: 0;
      pointer-events: none;
      z-index: 0;
      overflow: hidden;
    }
    .glow-cyan {
      position: absolute;
      top: 12%;
      left: 8%;
      width: 520px;
      height: 520px;
      border-radius: 50%;
      background: radial-gradient(circle, rgba(6, 182, 212, 0.12) 0%, transparent 70%);
      filter: blur(80px);
    }
    .glow-emerald {
      position: absolute;
      top: 10%;
      right: 8%;
      width: 580px;
      height: 580px;
      border-radius: 50%;
      background: radial-gradient(circle, rgba(16, 185, 129, 0.16) 0%, transparent 70%);
      filter: blur(80px);
    }

    /* Top Suite Bar (auto-hidden in Kiosk / Fullscreen mode) */
    .top-suite-bar {
      position: relative;
      z-index: 20;
      background: rgba(10, 15, 26, 0.92);
      border-bottom: 1px solid rgba(255, 255, 255, 0.07);
      padding: 0.45rem 2rem;
      font-size: 0.775rem;
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 1rem;
      flex-wrap: wrap;
      color: #94A3B8;
      backdrop-filter: blur(14px);
    }
    body.is-kiosk .top-suite-bar,
    body.is-kiosk .counter-filter-bar {
      display: none !important;
    }

    .top-suite-links {
      display: flex;
      align-items: center;
      gap: 0.45rem;
      flex-wrap: wrap;
    }
    .top-btn {
      display: inline-flex;
      align-items: center;
      gap: 0.4rem;
      padding: 0.3rem 0.75rem;
      border-radius: 8px;
      text-decoration: none;
      color: #CBD5E1;
      background: rgba(255, 255, 255, 0.05);
      border: 1px solid rgba(255, 255, 255, 0.08);
      font-size: 0.75rem;
      font-weight: 600;
      cursor: pointer;
      transition: all 0.18s ease;
    }
    .top-btn:hover {
      background: rgba(255, 255, 255, 0.12);
      color: #FFFFFF;
    }
    .top-btn.is-active {
      background: rgba(16, 185, 129, 0.2);
      border-color: rgba(16, 185, 129, 0.45);
      color: #6EE7B7;
    }

    /* Floating Kiosk Hover Bar (only shown on mouse move while in Kiosk/Fullscreen) */
    .kiosk-hover-bar {
      position: fixed;
      top: 1rem;
      right: 1.5rem;
      z-index: 50;
      display: none;
      align-items: center;
      gap: 0.5rem;
      padding: 0.4rem 0.55rem;
      border-radius: 9999px;
      background: rgba(15, 22, 36, 0.9);
      border: 1px solid rgba(255, 255, 255, 0.16);
      backdrop-filter: blur(16px);
      box-shadow: 0 12px 32px rgba(0, 0, 0, 0.55);
      opacity: 0;
      pointer-events: none;
      transition: opacity 0.25s ease;
    }
    body.is-kiosk .kiosk-hover-bar {
      display: flex;
    }
    body.is-kiosk.cursor-active .kiosk-hover-bar {
      opacity: 1;
      pointer-events: auto;
    }

    /* Board Header */
    .board-header {
      position: relative;
      z-index: 10;
      background: rgba(15, 22, 36, 0.8);
      border-bottom: 1px solid var(--border-subtle);
      padding: 1rem 2.25rem;
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 1.5rem;
      backdrop-filter: blur(16px);
    }
    .board-title-wrap {
      display: flex;
      align-items: center;
      gap: 1.1rem;
      min-width: 0;
    }
    .brand-mark {
      width: 48px;
      height: 48px;
      border-radius: 14px;
      background: linear-gradient(135deg, #10B981 0%, #059669 100%);
      display: flex;
      align-items: center;
      justify-content: center;
      color: #FFFFFF;
      flex-shrink: 0;
      box-shadow: 0 0 24px rgba(16, 185, 129, 0.4);
    }
    .board-title h1 {
      font-size: clamp(1.25rem, 2vw, 1.65rem);
      font-weight: 800;
      letter-spacing: -0.02em;
      color: #FFFFFF;
      display: flex;
      align-items: center;
      gap: 0.65rem;
      flex-wrap: wrap;
    }
    .counter-scope-pill {
      font-size: 0.78rem;
      font-weight: 700;
      padding: 0.22rem 0.7rem;
      border-radius: 9999px;
      background: rgba(16, 185, 129, 0.18);
      border: 1px solid rgba(16, 185, 129, 0.4);
      color: #6EE7B7;
      letter-spacing: 0.01em;
    }
    .board-title p {
      font-size: 0.82rem;
      color: #94A3B8;
      margin-top: 2px;
    }
    .live-clock-badge {
      text-align: right;
      flex-shrink: 0;
    }
    .live-clock {
      font-family: 'JetBrains Mono', monospace;
      font-size: clamp(1.35rem, 2.2vw, 1.75rem);
      font-weight: 800;
      color: #38BDF8;
      letter-spacing: 0.02em;
      font-variant-numeric: tabular-nums;
    }
    .live-status {
      display: inline-flex;
      align-items: center;
      gap: 0.45rem;
      font-size: 0.72rem;
      color: #34D399;
      font-weight: 700;
      text-transform: uppercase;
      letter-spacing: 0.06em;
      margin-top: 2px;
    }
    .pulse-dot {
      width: 7px;
      height: 7px;
      border-radius: 50%;
      background: #10B981;
      box-shadow: 0 0 10px #10B981;
      animation: pulse 1.8s infinite;
    }
    @keyframes pulse {
      0%, 100% { opacity: 1; transform: scale(1); }
      50% { opacity: 0.35; transform: scale(0.85); }
    }

    /* Counter Filter Bar */
    .counter-filter-bar {
      position: relative;
      z-index: 10;
      display: flex;
      align-items: center;
      gap: 0.5rem;
      padding: 0.65rem 2.25rem 0;
      overflow-x: auto;
    }
    .counter-pill {
      display: inline-flex;
      align-items: center;
      gap: 0.35rem;
      padding: 0.32rem 0.85rem;
      border-radius: 9999px;
      text-decoration: none;
      font-size: 0.76rem;
      font-weight: 600;
      color: #94A3B8;
      background: rgba(255, 255, 255, 0.04);
      border: 1px solid rgba(255, 255, 255, 0.08);
      white-space: nowrap;
      transition: all 0.18s ease;
    }
    .counter-pill:hover {
      color: #FFFFFF;
      border-color: rgba(255, 255, 255, 0.22);
    }
    .counter-pill.is-active {
      background: rgba(16, 185, 129, 0.18);
      border-color: rgba(16, 185, 129, 0.48);
      color: #6EE7B7;
    }

    /* Main Split Grid */
    .board-grid {
      position: relative;
      z-index: 10;
      flex: 1;
      min-height: 0;
      display: grid;
      grid-template-columns: 0.95fr 1.45fr;
      gap: 1.75rem;
      padding: 1.25rem 2.25rem 1.4rem;
      overflow: hidden;
    }

    .board-col {
      background: rgba(15, 22, 36, 0.76);
      border: 1.5px solid var(--border-subtle);
      border-radius: 22px;
      padding: 1.35rem 1.5rem;
      display: flex;
      flex-direction: column;
      min-height: 0;
      backdrop-filter: blur(14px);
      box-shadow: 0 24px 48px -18px rgba(0, 0, 0, 0.55);
    }
    .col-prep {
      border-color: rgba(6, 182, 212, 0.3);
    }
    .col-ready {
      border-color: rgba(16, 185, 129, 0.42);
      background: linear-gradient(180deg, rgba(16, 185, 129, 0.07) 0%, rgba(15, 22, 36, 0.84) 100%);
    }

    .col-header-box {
      display: flex;
      align-items: center;
      justify-content: space-between;
      border-bottom: 1px solid rgba(255, 255, 255, 0.09);
      padding-bottom: 0.9rem;
      margin-bottom: 1.15rem;
      flex-shrink: 0;
    }
    .col-header-title {
      font-size: clamp(1.25rem, 1.8vw, 1.65rem);
      font-weight: 800;
      display: flex;
      align-items: center;
      gap: 0.65rem;
      letter-spacing: -0.02em;
    }
    .col-count-pill {
      font-size: 0.92rem;
      font-weight: 700;
      padding: 0.25rem 0.85rem;
      border-radius: 9999px;
      font-variant-numeric: tabular-nums;
    }
    .pill-prep {
      background: rgba(6, 182, 212, 0.16);
      color: #38BDF8;
      border: 1px solid rgba(6, 182, 212, 0.35);
    }
    .pill-ready {
      background: rgba(16, 185, 129, 0.18);
      color: #34D399;
      border: 1px solid rgba(16, 185, 129, 0.45);
    }

    /* NOW CALLING Spotlight */
    .spotlight-banner {
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 1.25rem;
      padding: 1.1rem 1.5rem;
      margin-bottom: 1.15rem;
      border-radius: 18px;
      background: linear-gradient(135deg, rgba(16, 185, 129, 0.28) 0%, rgba(5, 150, 105, 0.16) 100%);
      border: 2px solid rgba(52, 211, 153, 0.72);
      box-shadow: 0 0 36px rgba(16, 185, 129, 0.25);
      flex-shrink: 0;
      animation: spotlightPulse 2.4s ease-in-out infinite;
    }
    @keyframes spotlightPulse {
      0%, 100% { box-shadow: 0 0 28px rgba(16, 185, 129, 0.24); border-color: rgba(52, 211, 153, 0.65); }
      50% { box-shadow: 0 0 46px rgba(16, 185, 129, 0.45); border-color: rgba(110, 231, 183, 0.95); }
    }
    .spotlight-eyebrow {
      display: inline-flex;
      align-items: center;
      gap: 0.45rem;
      font-size: 0.72rem;
      font-weight: 800;
      text-transform: uppercase;
      letter-spacing: 0.1em;
      color: #6EE7B7;
      margin-bottom: 0.2rem;
    }
    .spotlight-code {
      font-family: 'JetBrains Mono', monospace;
      font-size: clamp(2.5rem, 4.2vw, 3.8rem);
      font-weight: 800;
      line-height: 1;
      letter-spacing: 0.03em;
      color: #FFFFFF;
      white-space: nowrap;
    }
    .spotlight-meta {
      text-align: right;
    }
    .spotlight-counter {
      font-size: 1.05rem;
      font-weight: 700;
      color: #ECFDF5;
    }
    .spotlight-sub {
      font-size: 0.78rem;
      color: #A7F3D0;
      margin-top: 0.2rem;
      font-family: 'JetBrains Mono', monospace;
    }

    /* Queue Cards */
    .numbers-wrap {
      flex: 1;
      min-height: 0;
      display: grid;
      grid-template-columns: repeat(auto-fill, minmax(195px, 1fr));
      gap: 1rem;
      align-content: start;
      overflow-y: auto;
      padding-right: 0.35rem;
    }
    .numbers-wrap::-webkit-scrollbar { width: 5px; }
    .numbers-wrap::-webkit-scrollbar-thumb { background: rgba(255, 255, 255, 0.12); border-radius: 99px; }

    .number-card {
      border-radius: 16px;
      padding: 1.15rem 1rem;
      text-align: center;
      display: flex;
      flex-direction: column;
      align-items: center;
      justify-content: center;
      gap: 0.35rem;
      transition: transform 0.25s ease, box-shadow 0.25s ease;
    }
    .card-prep {
      background: rgba(6, 182, 212, 0.09);
      border: 1.5px solid rgba(6, 182, 212, 0.3);
    }
    .card-ready {
      background: rgba(16, 185, 129, 0.13);
      border: 1.5px solid rgba(16, 185, 129, 0.52);
      box-shadow: 0 8px 24px -10px rgba(16, 185, 129, 0.35);
    }
    .card-code {
      font-family: 'JetBrains Mono', monospace;
      font-size: clamp(2rem, 2.8vw, 2.75rem);
      font-weight: 800;
      letter-spacing: 0.03em;
      line-height: 1.05;
      white-space: nowrap;
    }
    .card-prep .card-code { color: #38BDF8; }
    .card-ready .card-code { color: #34D399; }

    .card-counter {
      font-size: 0.82rem;
      font-weight: 600;
      color: #CBD5E1;
      max-width: 100%;
      overflow: hidden;
      text-overflow: ellipsis;
      white-space: nowrap;
    }
    .card-ref {
      font-family: 'JetBrains Mono', monospace;
      font-size: 0.68rem;
      color: #64748B;
      letter-spacing: 0.03em;
    }

    .empty-state {
      grid-column: 1 / -1;
      text-align: center;
      padding: 3.5rem 1rem;
      color: #64748B;
      font-size: 0.95rem;
      font-weight: 500;
    }

    /* Footer */
    .board-footer {
      position: relative;
      z-index: 10;
      padding: 0.7rem 2.25rem;
      background: rgba(10, 15, 26, 0.9);
      border-top: 1px solid rgba(255, 255, 255, 0.06);
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 1rem;
      font-size: 0.8rem;
      color: #94A3B8;
    }
    .footer-highlight {
      color: #FBBF24;
      font-weight: 700;
    }

    @media (max-width: 960px) {
      .board-grid {
        grid-template-columns: 1fr;
        overflow-y: auto;
      }
      body { height: auto; min-height: 100vh; overflow-y: auto; }
    }
  </style>
</head>
<body class="{{ $kioskMode ? 'is-kiosk' : '' }}">
  <div class="ambient-glow" aria-hidden="true">
    <div class="glow-cyan"></div>
    <div class="glow-emerald"></div>
  </div>

  <!-- Floating Kiosk Controls (appear on mouse move in Fullscreen/Kiosk mode) -->
  <div class="kiosk-hover-bar" id="kioskHoverBar">
    <button type="button" class="top-btn" onclick="toggleSound()" id="kioskSoundBtn">Sound: ON</button>
    <button type="button" class="top-btn" onclick="toggleFullscreen()">Exit Fullscreen</button>
  </div>

  <!-- Top Controls Bar (hidden automatically in Fullscreen / ?kiosk=1) -->
  <div class="top-suite-bar">
    <div style="display:flex; align-items:center; gap:0.6rem;">
      <strong style="color:#F8FAFC;">Campus Dining</strong>
      <span>&middot;</span>
      <span>Order Status Display</span>
    </div>
    <div class="top-suite-links">
      <a href="{{ route('menu.index') }}" class="top-btn">Student Ordering App</a>
      <button type="button" class="top-btn is-active" onclick="toggleFullscreen()" id="fullscreenBtn">
        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M8 3H5a2 2 0 0 0-2 2v3m18 0V5a2 2 0 0 0-2-2h-3m0 18h3a2 2 0 0 0 2-2v-3M3 16v3a2 2 0 0 0 2 2h3"/></svg>
        <span>Fullscreen Kiosk</span>
      </button>
      <button type="button" class="top-btn" onclick="toggleSound()" id="soundBtn">Sound: ON</button>
    </div>
  </div>

  <!-- TV Display Header -->
  <header class="board-header">
    <div class="board-title-wrap">
      <div class="brand-mark" aria-hidden="true">
        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
          <path d="M3 2v7c0 1.1.9 2 2 2h4a2 2 0 0 0 2-2V2"/><path d="M7 2v20"/><path d="M21 15V2a5 5 0 0 0-5 5v6c0 1.1.9 2 2 2h3Zm0 0v7"/>
        </svg>
      </div>
      <div class="board-title">
        <h1>
          <span>USEA Dining Hall &mdash; Order Pickup Display</span>
          @if ($selectedCounter)
            <span class="counter-scope-pill">{{ $selectedCounter->name }}</span>
          @endif
        </h1>
        <p>Match your short Pickup Code (e.g. A-042) on your phone ticket when it moves to Ready for Pickup</p>
      </div>
    </div>

    <div class="live-clock-badge">
      <div class="live-clock" id="liveClock">{{ now()->format('h:i:s A') }}</div>
      <div class="live-status">
        <span class="pulse-dot"></span>
        <span>Kitchen Live Sync</span>
      </div>
    </div>
  </header>

  <!-- Per-Counter TV Filter Strip (hidden in Kiosk/Fullscreen) -->
  @if ($counters->isNotEmpty())
    <nav class="counter-filter-bar" aria-label="Filter pickup board by stall">
      <a href="{{ route('orders.pickup-board') }}" class="counter-pill {{ ! $selectedCounter ? 'is-active' : '' }}">
        All Counters
      </a>
      @foreach ($counters as $c)
        <a href="{{ route('orders.pickup-board', ['counter' => $c->slug]) }}"
           class="counter-pill {{ $selectedCounter?->id === $c->id ? 'is-active' : '' }}">
          {{ $c->name }}
        </a>
      @endforeach
    </nav>
  @endif

  @php
      $spotlightOrder = $readyOrders->first();
      $otherReadyOrders = $readyOrders->slice(1);
  @endphp

  <!-- Split Queue Board -->
  <main class="board-grid">
    <!-- Left Column: Now Preparing -->
    <section class="board-col col-prep" aria-label="Now Preparing">
      <div class="col-header-box">
        <div class="col-header-title" style="color: #38BDF8;">
          <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
            <circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>
          </svg>
          <span>Now Preparing</span>
        </div>
        <span class="col-count-pill pill-prep" id="prepCount">{{ $preparingOrders->count() }} cooking</span>
      </div>

      <div class="numbers-wrap" id="prepList">
        @forelse ($preparingOrders as $order)
          <div class="number-card card-prep">
            <div class="card-code">{{ $order->pickupCode() }}</div>
            <div class="card-counter">
              {{ $order->counter?->name ?? 'Main Counter' }}
              @if ($order->counter?->location)
                &middot; {{ $order->counter->location }}
              @endif
            </div>
            <div class="card-ref">#{{ $order->reference_no ?? $order->id }}</div>
          </div>
        @empty
          <div class="empty-state">No orders currently cooking.</div>
        @endforelse
      </div>
    </section>

    <!-- Right Column: Ready for Pickup -->
    <section class="board-col col-ready" aria-label="Ready for Pickup">
      <div class="col-header-box">
        <div class="col-header-title" style="color: #34D399;">
          <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
            <path d="M15 17h5l-1.4-1.4A2 2 0 0 1 18 14.2V11a6 6 0 1 0-12 0v3.2c0 .5-.2 1-.6 1.4L4 17h5m6 0v1a3 3 0 1 1-6 0v-1m6 0H9"/>
          </svg>
          <span>Ready for Pickup</span>
        </div>
        <span class="col-count-pill pill-ready" id="readyCount">{{ $readyOrders->count() }} ready</span>
      </div>

      <!-- NOW CALLING Spotlight -->
      <div id="spotlightWrap">
        @if ($spotlightOrder)
          <div class="spotlight-banner">
            <div>
              <div class="spotlight-eyebrow">
                <span class="pulse-dot"></span>
                <span>Now Calling</span>
              </div>
              <div class="spotlight-code">{{ $spotlightOrder->pickupCode() }}</div>
            </div>
            <div class="spotlight-meta">
              <div class="spotlight-counter">
                {{ $spotlightOrder->counter?->name ?? 'Main Counter' }}
              </div>
              <div class="spotlight-sub">
                {{ $spotlightOrder->counter?->location ? $spotlightOrder->counter->location.' · ' : '' }}#{{ $spotlightOrder->reference_no ?? $spotlightOrder->id }}
              </div>
            </div>
          </div>
        @endif
      </div>

      <div class="numbers-wrap" id="readyList">
        @forelse ($otherReadyOrders as $order)
          <div class="number-card card-ready">
            <div class="card-code">{{ $order->pickupCode() }}</div>
            <div class="card-counter">
              {{ $order->counter?->name ?? 'Main Counter' }}
              @if ($order->counter?->location)
                &middot; {{ $order->counter->location }}
              @endif
            </div>
            <div class="card-ref">#{{ $order->reference_no ?? $order->id }}</div>
          </div>
        @empty
          @if (! $spotlightOrder)
            <div class="empty-state">No orders waiting for pickup right now.</div>
          @endif
        @endforelse
      </div>
    </section>
  </main>

  <!-- Footer -->
  <footer class="board-footer">
    <span>Show your short <strong style="color:#F8FAFC;">Pickup Code</strong> or Student ID at the stall pass to collect your tray.</span>
    <span class="footer-highlight">Fresh meals prepared live &middot; Auto-refreshing every 3s</span>
  </footer>

  <script>
    (function () {
      const apiUrl = @json(route('api.pickup-board', array_filter(['counter' => $selectedCounter?->slug])));
      let soundOn = true;
      let knownReadyIds = new Set(@json($readyOrders->pluck('id')->values()));
      let cursorTimer = null;

      function esc(str) {
        return String(str ?? '').replace(/[&<>"']/g, (m) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[m]));
      }

      function playChime() {
        if (!soundOn) return;
        try {
          const ctx = new (window.AudioContext || window.webkitAudioContext)();
          const now = ctx.currentTime;
          [587.33, 880].forEach((freq, idx) => {
            const osc = ctx.createOscillator();
            const gain = ctx.createGain();
            osc.type = 'sine';
            osc.frequency.setValueAtTime(freq, now + idx * 0.14);
            gain.gain.setValueAtTime(0.14, now + idx * 0.14);
            gain.gain.exponentialRampToValueAtTime(0.001, now + idx * 0.14 + 0.35);
            osc.connect(gain);
            gain.connect(ctx.destination);
            osc.start(now + idx * 0.14);
            osc.stop(now + idx * 0.14 + 0.38);
          });
        } catch (_) {}
      }

      window.toggleSound = function () {
        soundOn = !soundOn;
        const label = soundOn ? 'Sound: ON' : 'Sound: OFF';
        ['soundBtn', 'kioskSoundBtn'].forEach((id) => {
          const el = document.getElementById(id);
          if (el) el.textContent = label;
        });
      };

      window.toggleFullscreen = function () {
        if (!document.fullscreenElement) {
          document.documentElement.requestFullscreen?.().catch(() => {});
        } else {
          document.exitFullscreen?.().catch(() => {});
        }
      };

      document.addEventListener('fullscreenchange', () => {
        const isFs = Boolean(document.fullscreenElement);
        document.body.classList.toggle('is-kiosk', isFs || {{ $kioskMode ? 'true' : 'false' }});
      });

      document.addEventListener('mousemove', () => {
        if (!document.body.classList.contains('is-kiosk')) return;
        document.body.classList.add('cursor-active');
        clearTimeout(cursorTimer);
        cursorTimer = setTimeout(() => document.body.classList.remove('cursor-active'), 3000);
      });

      function renderClock() {
        const el = document.getElementById('liveClock');
        if (!el) return;
        el.textContent = new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit', second: '2-digit' });
      }

      function renderBoard(data) {
        const prep = Array.isArray(data.preparing) ? data.preparing : [];
        const ready = Array.isArray(data.ready) ? data.ready : [];

        const prepCount = document.getElementById('prepCount');
        const readyCount = document.getElementById('readyCount');
        if (prepCount) prepCount.textContent = `${prep.length} cooking`;
        if (readyCount) readyCount.textContent = `${ready.length} ready`;

        const prepList = document.getElementById('prepList');
        if (prepList) {
          prepList.innerHTML = prep.length === 0
            ? '<div class="empty-state">No orders currently cooking.</div>'
            : prep.map((o) => `
                <div class="number-card card-prep">
                  <div class="card-code">${esc(o.code)}</div>
                  <div class="card-counter">${esc(o.counter)}${o.location ? ' &middot; ' + esc(o.location) : ''}</div>
                  <div class="card-ref">#${esc(o.ref)}</div>
                </div>
              `).join('');
        }

        const spotlightWrap = document.getElementById('spotlightWrap');
        const readyList = document.getElementById('readyList');
        const spotlight = ready[0] || null;
        const restReady = ready.slice(1);

        if (spotlightWrap) {
          spotlightWrap.innerHTML = spotlight ? `
            <div class="spotlight-banner">
              <div>
                <div class="spotlight-eyebrow">
                  <span class="pulse-dot"></span>
                  <span>Now Calling</span>
                </div>
                <div class="spotlight-code">${esc(spotlight.code)}</div>
              </div>
              <div class="spotlight-meta">
                <div class="spotlight-counter">${esc(spotlight.counter)}</div>
                <div class="spotlight-sub">${spotlight.location ? esc(spotlight.location) + ' &middot; ' : ''}#${esc(spotlight.ref)}</div>
              </div>
            </div>
          ` : '';
        }

        if (readyList) {
          readyList.innerHTML = restReady.length === 0
            ? (spotlight ? '' : '<div class="empty-state">No orders waiting for pickup right now.</div>')
            : restReady.map((o) => `
                <div class="number-card card-ready">
                  <div class="card-code">${esc(o.code)}</div>
                  <div class="card-counter">${esc(o.counter)}${o.location ? ' &middot; ' + esc(o.location) : ''}</div>
                  <div class="card-ref">#${esc(o.ref)}</div>
                </div>
              `).join('');
        }

        // Play chime when a brand-new ticket enters Ready
        let hasNewReady = false;
        const nextIds = new Set();
        ready.forEach((o) => {
          nextIds.add(o.id);
          if (!knownReadyIds.has(o.id)) {
            hasNewReady = true;
          }
        });
        knownReadyIds = nextIds;
        if (hasNewReady) {
          playChime();
        }
      }

      async function poll() {
        try {
          const res = await fetch(apiUrl, { headers: { 'Accept': 'application/json' } });
          if (!res.ok) return;
          const data = await res.json();
          renderBoard(data);
        } catch (_) {}
      }

      setInterval(renderClock, 1000);
      setInterval(poll, 3000);
    })();
  </script>
</body>
</html>
