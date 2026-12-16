<x-admin.layouts.app title="Dashboard">
<style>
    :root {
      --bg-main: var(--color-bg);
      --bg-surface: var(--color-surface);
      --bg-surface-elevated: rgba(255, 255, 255, 0.72);
      --bg-surface-subtle: rgba(255, 255, 255, 0.88);
      --border-subtle: var(--color-border);
      --border-hairline: var(--color-border-subtle);
      --border-focus: rgba(79, 70, 229, 0.35);
      --primary: var(--color-indigo);
      --primary-hover: #4338CA;
      --primary-light: var(--color-indigo-tint);
      --success: var(--color-emerald);
      --success-fg: var(--color-completed-fg);
      --success-light: var(--color-completed-bg);
      --warning: var(--color-amber);
      --warning-fg: var(--color-pending-fg);
      --warning-light: var(--color-pending-bg);
      --danger: var(--color-red);
      --danger-fg: var(--color-cancelled-fg);
      --danger-light: var(--color-cancelled-bg);
      --info: var(--color-cyan);
      --info-fg: var(--color-ready-fg);
      --info-light: var(--color-ready-bg);
      --text-main: var(--color-text);
      --text-muted: var(--color-body);
      --text-dim: var(--color-muted);
      --radius-sm: 12px;
      --radius-md: 18px;
      --radius-lg: 22px;
      --shadow-card: var(--glass-shadow);
      --transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
    }

    .dark {
      --bg-main: var(--color-bg);
      --bg-surface: var(--color-surface);
      --bg-surface-elevated: rgba(255, 255, 255, 0.06);
      --bg-surface-subtle: rgba(255, 255, 255, 0.11);
      --border-subtle: var(--color-border);
      --border-hairline: var(--color-border-subtle);
      --primary: var(--color-indigo);
      --primary-light: var(--color-indigo-tint);
      --success: var(--color-emerald);
      --success-fg: var(--color-completed-fg);
      --success-light: var(--color-completed-bg);
      --warning: var(--color-amber);
      --warning-fg: var(--color-pending-fg);
      --warning-light: var(--color-pending-bg);
      --danger: var(--color-red);
      --danger-fg: var(--color-cancelled-fg);
      --danger-light: var(--color-cancelled-bg);
      --info: var(--color-cyan);
      --info-fg: var(--color-ready-fg);
      --info-light: var(--color-ready-bg);
      --text-main: var(--color-text);
      --text-muted: var(--color-body);
      --text-dim: var(--color-muted);
      --shadow-card: var(--glass-shadow);
    }

    /* Modern 3-Row Frosted Glass Command & Filter Hub */
    .ops-command-hub {
      position: sticky;
      top: calc(var(--header-height, 64px) + 22px);
      z-index: 25;
      background: var(--color-surface);
      backdrop-filter: blur(var(--glass-blur)) saturate(165%);
      -webkit-backdrop-filter: blur(var(--glass-blur)) saturate(165%);
      border: 1px solid var(--color-border);
      border-radius: 20px;
      box-shadow: var(--glass-shadow);
      padding: 1rem 1.15rem;
      margin-bottom: 1.25rem;
      display: flex;
      flex-direction: column;
      gap: 0.78rem;
    }

    .cmd-top-row {
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 0.75rem;
      flex-wrap: wrap;
    }

    .cmd-tabs {
      display: flex;
      align-items: center;
      gap: 0.45rem;
      flex-wrap: wrap;
    }

    .cmd-tab-pill {
      display: inline-flex;
      align-items: center;
      gap: 0.45rem;
      padding: 0.44rem 0.9rem;
      border-radius: 12px;
      font-size: 0.78rem;
      font-weight: 600;
      color: var(--text-dim);
      background: rgba(var(--color-fg-rgb), 0.055);
      border: 1px solid var(--color-border);
      cursor: pointer;
      transition: var(--transition);
      text-decoration: none;
      white-space: nowrap;
      outline: none;
    }

    .cmd-tab-pill:hover {
      color: var(--text-main);
      background: rgba(var(--color-fg-rgb), 0.09);
    }

    .cmd-tab-pill.active {
      background: rgba(79, 70, 229, 0.12);
      border-color: rgba(79, 70, 229, 0.34);
      color: var(--color-indigo);
      box-shadow: 0 4px 14px rgba(79, 70, 229, 0.12);
    }

    .dark .cmd-tab-pill.active {
      background: rgba(56, 189, 248, 0.18);
      border-color: rgba(56, 189, 248, 0.48);
      color: #E0F2FE;
      box-shadow: 0 4px 16px rgba(14, 165, 233, 0.18);
    }

    .cmd-tab-badge {
      padding: 0.08rem 0.44rem;
      border-radius: 9999px;
      font-size: 0.68rem;
      font-weight: 700;
      background: rgba(79, 70, 229, 0.14);
      color: var(--color-indigo);
      font-variant-numeric: tabular-nums;
    }

    .dark .cmd-tab-badge {
      background: rgba(56, 189, 248, 0.22);
      color: #BAE6FD;
    }

    .cmd-tab-kiosk {
      background: rgba(16, 185, 129, 0.12);
      border-color: rgba(16, 185, 129, 0.3);
      color: #047857;
    }

    .dark .cmd-tab-kiosk {
      background: rgba(16, 185, 129, 0.18);
      border-color: rgba(16, 185, 129, 0.38);
      color: #6EE7B7;
    }

    .cmd-right-meta {
      display: flex;
      align-items: center;
      gap: 0.55rem;
      flex-wrap: wrap;
    }

    /* Currency Toggle */
    .currency-switch {
      display: inline-flex;
      background: rgba(var(--color-fg-rgb), 0.055);
      border: 1px solid var(--color-border);
      border-radius: 12px;
      padding: 3px;
      font-size: 0.74rem;
      font-weight: 600;
    }

    .currency-btn {
      background: transparent;
      border: none;
      color: var(--text-dim);
      padding: 0.32rem 0.68rem;
      border-radius: 9px;
      cursor: pointer;
      transition: var(--transition);
      white-space: nowrap;
    }

    .currency-btn:hover { color: var(--text-main); }

    .currency-btn.active {
      background: var(--glass-active-pill-bg);
      color: var(--glass-active-pill-fg);
      box-shadow: var(--glass-active-pill-shadow);
    }

    /* Row 2: Search + Rounded Glass Dropdowns + More Filters */
    .cmd-filter-wrap {
      display: flex;
      flex-direction: column;
      gap: 0.68rem;
    }

    .cmd-filter-wrap.hidden {
      display: none;
    }

    .cmd-search-row {
      display: flex;
      align-items: center;
      gap: 0.55rem;
      flex-wrap: wrap;
    }

    .cmd-search-box {
      position: relative;
      flex: 1 1 260px;
      min-width: 200px;
      display: flex;
      align-items: center;
    }

    .cmd-search-icon {
      position: absolute;
      left: 13px;
      width: 0.98em;
      height: 0.98em;
      color: var(--text-dim);
      pointer-events: none;
    }

    .cmd-search-input {
      width: 100%;
      height: 38px;
      padding: 0 0.9rem 0 2.3rem;
      border-radius: 11px;
      background: rgba(var(--color-fg-rgb), 0.045);
      border: 1px solid var(--color-border);
      color: var(--text-main);
      font-size: 0.79rem;
      outline: none;
      transition: var(--transition);
    }

    .cmd-search-input::placeholder {
      color: var(--text-dim);
    }

    .cmd-search-input:focus {
      border-color: var(--primary);
      box-shadow: 0 0 0 3px var(--color-indigo-tint);
      background: var(--glass-input-bg);
    }

    .cmd-select-wrap {
      position: relative;
      display: inline-flex;
      align-items: center;
    }

    .cmd-select {
      appearance: none;
      height: 38px;
      padding: 0 2rem 0 0.85rem;
      border-radius: 11px;
      background: rgba(var(--color-fg-rgb), 0.06);
      border: 1px solid var(--color-border);
      color: var(--text-main);
      font-size: 0.77rem;
      font-weight: 600;
      outline: none;
      cursor: pointer;
      transition: var(--transition);
    }

    .cmd-select:hover {
      background: rgba(var(--color-fg-rgb), 0.09);
    }

    .cmd-select:focus {
      border-color: var(--primary);
      box-shadow: 0 0 0 3px var(--color-indigo-tint);
    }

    .cmd-select-caret {
      position: absolute;
      right: 10px;
      width: 0.85em;
      height: 0.85em;
      color: var(--text-dim);
      pointer-events: none;
    }

    /* Row 3: Quick Status & Batch Filter Chips */
    .cmd-chips-row {
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 0.65rem;
      flex-wrap: wrap;
      padding-top: 0.15rem;
    }

    .cmd-status-group,
    .cmd-batch-group {
      display: flex;
      align-items: center;
      gap: 0.4rem;
      flex-wrap: wrap;
    }

    .cmd-group-label {
      font-size: 0.68rem;
      font-weight: 700;
      text-transform: uppercase;
      letter-spacing: 0.06em;
      color: var(--text-dim);
      margin-right: 0.15rem;
    }

    .cmd-chip {
      display: inline-flex;
      align-items: center;
      gap: 0.4rem;
      padding: 0.3rem 0.72rem;
      border-radius: 9999px;
      font-size: 0.73rem;
      font-weight: 600;
      color: var(--text-dim);
      background: rgba(var(--color-fg-rgb), 0.055);
      border: 1px solid var(--color-border);
      cursor: pointer;
      transition: var(--transition);
      white-space: nowrap;
      outline: none;
    }

    .cmd-chip-count {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      min-width: 1.25rem;
      padding: 0.06rem 0.38rem;
      border-radius: 9999px;
      font-size: 0.66rem;
      font-weight: 700;
      font-variant-numeric: tabular-nums;
      background: rgba(var(--color-fg-rgb), 0.08);
      color: inherit;
    }

    .cmd-chip.active .cmd-chip-count,
    .cmd-chip.is-active .cmd-chip-count {
      background: rgba(255, 255, 255, 0.22);
    }

    .cmd-chip:hover {
      color: var(--text-main);
      background: rgba(var(--color-fg-rgb), 0.1);
    }

    .cmd-chip.active,
    .cmd-chip.is-active {
      background: var(--glass-active-pill-bg);
      color: var(--glass-active-pill-fg);
      border-color: transparent;
      box-shadow: var(--glass-active-pill-shadow);
    }

    .dark .cmd-chip.active,
    .dark .cmd-chip.is-active {
      background: rgba(56, 189, 248, 0.2);
      border-color: rgba(56, 189, 248, 0.45);
      color: #E0F2FE;
    }

    .cmd-chip-sep {
      width: 1px;
      height: 16px;
      background: var(--color-border);
      margin: 0 0.15rem;
    }

    .cmd-extra-batch.hidden {
      display: none;
    }

    /* Slide-Over More Filters Drawer (Admin Root Portal) */
    .adv-drawer-backdrop {
      position: fixed;
      inset: 0;
      z-index: 1200;
      display: flex;
      justify-content: flex-end;
      background: rgba(2, 6, 23, 0.56);
      backdrop-filter: blur(5px);
      -webkit-backdrop-filter: blur(5px);
    }

    .adv-drawer-backdrop.hidden {
      display: none;
    }

    .adv-drawer-panel {
      width: 100%;
      max-width: 470px;
      height: 100%;
      display: flex;
      flex-direction: column;
      background: rgba(255, 255, 255, 0.96);
      backdrop-filter: blur(28px) saturate(165%);
      -webkit-backdrop-filter: blur(28px) saturate(165%);
      border-left: 1px solid rgba(15, 23, 42, 0.1);
      box-shadow: -20px 0 60px rgba(15, 23, 42, 0.18);
      transform: translateX(100%);
      transition: transform 0.22s cubic-bezier(0.22, 1, 0.36, 1);
    }

    .dark .adv-drawer-panel {
      background: rgba(12, 24, 46, 0.97);
      border-left-color: rgba(148, 163, 184, 0.18);
      box-shadow: -24px 0 64px rgba(2, 6, 23, 0.65);
    }

    .adv-drawer-panel.is-open {
      transform: translateX(0);
    }

    .adv-drawer-header {
      padding: 1.35rem 1.5rem 1.15rem;
      border-bottom: 1px solid var(--border-hairline);
      display: flex;
      align-items: flex-start;
      justify-content: space-between;
      gap: 1rem;
      flex-shrink: 0;
    }

    .adv-eyebrow {
      font-size: 0.66rem;
      font-weight: 700;
      letter-spacing: 0.08em;
      text-transform: uppercase;
      color: var(--color-indigo);
      margin-bottom: 0.25rem;
    }

    .dark .adv-eyebrow {
      color: #38BDF8;
    }

    .adv-title {
      font-size: 1.15rem;
      font-weight: 800;
      color: var(--text-main);
      letter-spacing: -0.015em;
    }

    .adv-subtitle {
      font-size: 0.78rem;
      color: var(--text-dim);
      margin-top: 0.2rem;
    }

    .adv-close-btn {
      width: 34px;
      height: 34px;
      border-radius: 10px;
      background: rgba(var(--color-fg-rgb), 0.06);
      border: 1px solid var(--color-border);
      color: var(--text-dim);
      display: inline-flex;
      align-items: center;
      justify-content: center;
      cursor: pointer;
      transition: var(--transition);
      flex-shrink: 0;
    }

    .adv-close-btn:hover {
      color: var(--text-main);
      background: rgba(var(--color-fg-rgb), 0.12);
    }

    .adv-drawer-body {
      flex: 1;
      overflow-y: auto;
      padding: 1.25rem 1.5rem;
      display: flex;
      flex-direction: column;
      gap: 1.35rem;
    }

    .adv-section-title {
      font-size: 0.68rem;
      font-weight: 700;
      letter-spacing: 0.08em;
      text-transform: uppercase;
      color: var(--text-dim);
      margin-bottom: 0.7rem;
    }

    .adv-grid-2 {
      display: grid;
      grid-template-columns: repeat(2, minmax(0, 1fr));
      gap: 0.85rem;
    }

    @media (max-width: 480px) {
      .adv-grid-2 {
        grid-template-columns: 1fr;
      }
    }

    .adv-field-label {
      display: block;
      font-size: 0.68rem;
      font-weight: 600;
      letter-spacing: 0.05em;
      text-transform: uppercase;
      color: var(--text-dim);
      margin-bottom: 0.35rem;
    }

    .adv-control {
      width: 100%;
      height: 40px;
      padding: 0 0.85rem;
      border-radius: 11px;
      background: rgba(var(--color-fg-rgb), 0.045);
      border: 1px solid var(--color-border);
      color: var(--text-main);
      font-size: 0.82rem;
      font-weight: 500;
      outline: none;
      transition: var(--transition);
    }

    .dark .adv-control {
      background: rgba(255, 255, 255, 0.055);
      border-color: rgba(148, 163, 184, 0.22);
    }

    .adv-control:focus {
      border-color: var(--primary);
      box-shadow: 0 0 0 3px var(--color-indigo-tint);
    }

    .adv-control option:not(:hover):not(:checked):not(:focus-visible) {
      background: #FFFFFF;
      color: #0F172A;
    }

    .dark .adv-control option:not(:hover):not(:checked):not(:focus-visible) {
      background: #0C182E;
      color: #F8FAFC;
    }

    .adv-drawer-footer {
      padding: 1rem 1.5rem;
      border-top: 1px solid var(--border-hairline);
      background: rgba(var(--color-fg-rgb), 0.02);
      display: flex;
      align-items: center;
      justify-content: flex-end;
      gap: 0.65rem;
      flex-shrink: 0;
    }

    .adv-btn-clear {
      padding: 0.55rem 1.1rem;
      border-radius: 11px;
      font-size: 0.8rem;
      font-weight: 600;
      background: rgba(var(--color-fg-rgb), 0.07);
      border: 1px solid var(--color-border);
      color: var(--text-main);
      cursor: pointer;
      transition: var(--transition);
    }

    .adv-btn-clear:hover {
      background: rgba(var(--color-fg-rgb), 0.13);
    }

    .adv-btn-apply {
      padding: 0.55rem 1.35rem;
      border-radius: 11px;
      font-size: 0.8rem;
      font-weight: 700;
      background: #10B981;
      border: 1px solid rgba(16, 185, 129, 0.5);
      color: #FFFFFF;
      box-shadow: 0 4px 14px rgba(16, 185, 129, 0.28);
      cursor: pointer;
      transition: var(--transition);
    }

    .adv-btn-apply:hover {
      background: #059669;
    }

    .btn {
      display: inline-flex;
      align-items: center;
      gap: 0.375rem;
      font-size: 0.8rem;
      font-weight: 600;
      padding: 0.45rem 0.9rem;
      border-radius: 9999px;
      border: 1px solid transparent;
      cursor: pointer;
      transition: var(--transition);
      text-decoration: none;
      white-space: nowrap;
    }

    .btn-primary {
      background: linear-gradient(135deg, var(--color-indigo), var(--color-cyan));
      color: #ffffff;
      box-shadow: 0 4px 16px rgba(79, 70, 229, 0.28);
    }

    .btn-primary:hover { filter: brightness(1.06); transform: translateY(-1px); }

    .btn-secondary {
      background: var(--glass-icon-plate-bg);
      color: var(--text-main);
      border-color: var(--glass-icon-plate-border);
      box-shadow: var(--glass-icon-plate-shadow);
    }

    .btn-secondary:hover {
      background: var(--bg-surface-subtle);
      transform: translateY(-1px);
    }

    .btn-kiosk,
    .dark .btn-kiosk {
      background: linear-gradient(135deg, #059669 0%, #10b981 100%) !important;
      color: #ffffff !important;
      border-color: rgba(16, 185, 129, 0.5) !important;
      font-weight: 600;
      box-shadow: 0 4px 14px rgba(16, 185, 129, 0.28);
    }

    .btn-sm {
      padding: 0.34rem 0.78rem;
      font-size: 0.75rem;
    }

    /* Main Container */
    .dashboard-shell-main {
      width: 100%;
    }

    /* View Switcher Tabs */
    .view-navigation {
      display: flex;
      align-items: center;
      justify-content: space-between;
      margin-bottom: 1.15rem;
      gap: 0.875rem;
      flex-wrap: wrap;
    }

    .nav-tabs {
      display: inline-flex;
      gap: 3px;
      background: rgba(var(--color-fg-rgb), 0.05);
      padding: 3px;
      border-radius: 9999px;
      border: 1px solid var(--color-border);
    }

    .tab-btn {
      background: transparent;
      border: none;
      color: var(--text-dim);
      padding: 0.38rem 0.85rem;
      font-size: 0.775rem;
      font-weight: 600;
      border-radius: 9999px;
      cursor: pointer;
      transition: var(--transition);
      display: inline-flex;
      align-items: center;
      gap: 0.4rem;
      white-space: nowrap;
      outline: none;
    }

    .tab-btn:focus-visible {
      box-shadow: 0 0 0 2px rgba(79, 70, 229, 0.35);
    }

    .tab-btn:hover { color: var(--text-main); }

    .tab-btn.active {
      background: var(--glass-active-pill-bg);
      color: var(--glass-active-pill-fg);
      box-shadow: var(--glass-active-pill-shadow);
    }

    .tab-badge {
      background: rgba(79, 70, 229, 0.14);
      color: var(--color-indigo);
      padding: 0.1rem 0.46rem;
      border-radius: 9999px;
      font-size: 0.68rem;
      font-weight: 700;
      font-variant-numeric: tabular-nums;
    }

    .dark .tab-badge {
      color: var(--color-indigo-soft);
    }

    /* KPI Summary Row (Showcase Centerpiece) */
    .kpi-grid {
      display: grid;
      grid-template-columns: repeat(4, minmax(0, 1fr));
      gap: 1.125rem;
      margin-bottom: 1.15rem;
    }

    @media (max-width: 1200px) {
      .kpi-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
      }
    }

    @media (max-width: 640px) {
      .kpi-grid {
        grid-template-columns: 1fr;
      }
    }

    .kpi-card {
      position: relative;
      overflow: hidden;
      display: flex;
      flex-direction: column;
      justify-content: space-between;
      min-height: 162px;
      background: linear-gradient(155deg, rgba(255, 255, 255, 0.72) 0%, rgba(255, 255, 255, 0.44) 100%);
      backdrop-filter: blur(26px) saturate(165%);
      -webkit-backdrop-filter: blur(26px) saturate(165%);
      border: 1px solid rgba(255, 255, 255, 0.86);
      border-radius: 24px;
      padding: 1.25rem 1.35rem 1.15rem;
      box-shadow:
        0 18px 40px -12px rgba(15, 23, 42, 0.085),
        0 2px 10px rgba(15, 23, 42, 0.03),
        inset 0 1.5px 0 rgba(255, 255, 255, 0.95);
      transition: transform 0.25s cubic-bezier(0.22, 1, 0.36, 1), box-shadow 0.25s ease, border-color 0.25s ease;
    }

    .dark .kpi-card {
      background: linear-gradient(155deg, rgba(255, 255, 255, 0.085) 0%, rgba(15, 23, 42, 0.54) 100%);
      border: 1px solid rgba(255, 255, 255, 0.14);
      box-shadow:
        0 20px 44px -12px rgba(2, 6, 23, 0.58),
        inset 0 1px 0 rgba(255, 255, 255, 0.16);
    }

    .kpi-card::before {
      content: "";
      position: absolute;
      top: -36px;
      right: -36px;
      width: 130px;
      height: 130px;
      border-radius: 9999px;
      pointer-events: none;
      opacity: 0.75;
      filter: blur(22px);
      transition: opacity 0.25s ease, transform 0.25s ease;
    }

    .kpi-card-emerald::before { background: radial-gradient(circle, rgba(16, 185, 129, 0.24) 0%, transparent 72%); }
    .kpi-card-indigo::before  { background: radial-gradient(circle, rgba(99, 102, 241, 0.24) 0%, transparent 72%); }
    .kpi-card-cyan::before    { background: radial-gradient(circle, rgba(6, 182, 212, 0.24) 0%, transparent 72%); }
    .kpi-card-amber::before   { background: radial-gradient(circle, rgba(245, 158, 11, 0.24) 0%, transparent 72%); }

    .dark .kpi-card-emerald::before { background: radial-gradient(circle, rgba(16, 185, 129, 0.32) 0%, transparent 72%); }
    .dark .kpi-card-indigo::before  { background: radial-gradient(circle, rgba(99, 102, 241, 0.34) 0%, transparent 72%); }
    .dark .kpi-card-cyan::before    { background: radial-gradient(circle, rgba(6, 182, 212, 0.32) 0%, transparent 72%); }
    .dark .kpi-card-amber::before   { background: radial-gradient(circle, rgba(245, 158, 11, 0.3) 0%, transparent 72%); }

    .kpi-card:hover {
      transform: translateY(-3px);
      box-shadow:
        0 24px 48px -12px rgba(15, 23, 42, 0.13),
        inset 0 1.5px 0 rgba(255, 255, 255, 1);
    }

    .dark .kpi-card:hover {
      border-color: rgba(255, 255, 255, 0.24);
      box-shadow:
        0 26px 52px -12px rgba(2, 6, 23, 0.72),
        inset 0 1px 0 rgba(255, 255, 255, 0.22);
    }

    .kpi-card:hover::before {
      opacity: 1;
      transform: scale(1.1);
    }

    .kpi-card > * {
      position: relative;
      z-index: 1;
    }

    .kpi-header {
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 0.75rem;
      margin-bottom: 0.55rem;
    }

    .kpi-title-wrap {
      display: flex;
      flex-direction: column;
      gap: 2px;
      min-width: 0;
    }

    .kpi-label {
      font-size: 0.72rem;
      text-transform: uppercase;
      letter-spacing: 0.08em;
      color: var(--text-dim);
      font-weight: 700;
    }

    .kpi-caption {
      font-size: 0.68rem;
      color: var(--text-dim);
      font-weight: 500;
    }

    .kpi-icon {
      width: 40px;
      height: 40px;
      border-radius: 9999px;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 1rem;
      font-weight: 800;
      flex-shrink: 0;
      background: var(--glass-icon-plate-bg);
      border: 1px solid var(--glass-icon-plate-border);
      box-shadow: 0 6px 16px rgba(15, 23, 42, 0.08);
    }

    .dark .kpi-icon {
      box-shadow: 0 6px 18px rgba(0, 0, 0, 0.35);
    }

    .kpi-main-row {
      display: flex;
      align-items: flex-end;
      justify-content: space-between;
      gap: 0.75rem;
      margin: 0.2rem 0 0.7rem;
    }

    .kpi-value {
      font-size: 2rem;
      font-weight: 800;
      color: var(--text-main);
      letter-spacing: -0.04em;
      line-height: 1.05;
      font-variant-numeric: tabular-nums;
      margin: 0;
    }

    .kpi-pill-chip {
      display: inline-flex;
      align-items: center;
      gap: 4px;
      padding: 0.22rem 0.6rem;
      border-radius: 9999px;
      font-size: 0.7rem;
      font-weight: 700;
      letter-spacing: 0.01em;
      white-space: nowrap;
      backdrop-filter: blur(8px);
    }

    .kpi-chip-emerald { background: var(--color-completed-bg); color: var(--color-completed-fg); border: 1px solid var(--color-completed-line); }
    .kpi-chip-indigo  { background: var(--color-preparing-bg); color: var(--color-preparing-fg); border: 1px solid var(--color-preparing-line); }
    .kpi-chip-cyan    { background: var(--color-ready-bg);     color: var(--color-ready-fg);     border: 1px solid var(--color-ready-line); }
    .kpi-chip-amber   { background: var(--color-pending-bg);   color: var(--color-pending-fg);   border: 1px solid var(--color-pending-line); }

    /* Card 1: 7-day pill bar sparkline */
    .kpi-sparkline {
      display: flex;
      align-items: flex-end;
      gap: 5px;
      height: 36px;
      padding-top: 4px;
    }

    .kpi-spark-bar {
      flex: 1;
      min-width: 6px;
      border-radius: 9999px;
      background: rgba(16, 185, 129, 0.22);
      transition: transform 0.2s ease, background 0.2s ease;
    }

    .dark .kpi-spark-bar {
      background: rgba(52, 211, 153, 0.22);
    }

    .kpi-spark-bar.is-peak {
      background: linear-gradient(180deg, #10B981 0%, #06B6D4 100%);
      box-shadow: 0 3px 10px rgba(16, 185, 129, 0.35);
    }

    .kpi-card:hover .kpi-spark-bar.is-peak {
      transform: scaleY(1.06);
      transform-origin: bottom;
    }

    /* Card 2 & 4: Segmented / Progress Meter */
    .kpi-meter-track {
      height: 7px;
      width: 100%;
      border-radius: 9999px;
      background: rgba(var(--color-fg-rgb), 0.08);
      overflow: hidden;
      display: flex;
      gap: 2px;
      margin-bottom: 0.6rem;
    }

    .kpi-meter-seg {
      height: 100%;
      border-radius: 9999px;
      transition: width 0.35s ease;
    }

    /* Card 3: Circular Gauge Ring */
    .kpi-gauge-wrap {
      position: relative;
      width: 60px;
      height: 60px;
      flex-shrink: 0;
    }

    .kpi-gauge-wrap svg {
      width: 60px;
      height: 60px;
      transform: rotate(-90deg);
    }

    .kpi-gauge-track {
      fill: none;
      stroke: rgba(var(--color-fg-rgb), 0.09);
      stroke-width: 5.5;
    }

    .kpi-gauge-fill {
      fill: none;
      stroke-width: 5.5;
      stroke-linecap: round;
      filter: drop-shadow(0 0 6px rgba(6, 182, 212, 0.45));
      transition: stroke-dashoffset 0.5s ease;
    }

    .kpi-gauge-center {
      position: absolute;
      inset: 0;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 0.72rem;
      font-weight: 800;
      color: var(--text-main);
      font-variant-numeric: tabular-nums;
    }

    .kpi-sub {
      font-size: 0.73rem;
      color: var(--text-dim);
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 0.4rem;
      flex-wrap: wrap;
    }

    .kpi-sub-left {
      display: inline-flex;
      align-items: center;
      gap: 0.4rem;
      flex-wrap: wrap;
    }

    .trend-pos { color: var(--success-fg); font-weight: 700; }
    .trend-neutral { color: var(--info-fg); font-weight: 700; }
    .trend-warn { color: var(--warning-fg); font-weight: 700; }

    /* Operational Hub Layout */
    .dashboard-grid {
      display: grid;
      grid-template-columns: 1fr 360px;
      gap: 1.15rem;
      align-items: start;
    }

    @media (max-width: 960px) {
      .dashboard-grid {
        grid-template-columns: 1fr;
      }
    }

    /* Left Column: Separated Filter Card + Clean Queue Table */
    .queue-column {
      display: flex;
      flex-direction: column;
      gap: 1rem;
      min-width: 0;
    }

    .queue-filter-card {
      background: var(--color-surface);
      backdrop-filter: blur(var(--glass-blur)) saturate(160%);
      -webkit-backdrop-filter: blur(var(--glass-blur)) saturate(160%);
      border: 1px solid var(--color-border);
      border-radius: var(--radius-lg);
      box-shadow: var(--glass-shadow);
      overflow: hidden;
    }

    .queue-filter-body {
      padding: 0.95rem 1.2rem;
      display: flex;
      flex-direction: column;
      gap: 0.75rem;
    }

    .queue-panel {
      background: var(--color-surface);
      backdrop-filter: blur(var(--glass-blur)) saturate(155%);
      -webkit-backdrop-filter: blur(var(--glass-blur)) saturate(155%);
      border: 1px solid var(--color-border);
      border-radius: var(--radius-lg);
      box-shadow: var(--glass-shadow);
      overflow: hidden;
    }

    .panel-header {
      padding: 0.9rem 1.25rem;
      border-bottom: 1px solid var(--border-hairline);
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 0.75rem;
      flex-wrap: wrap;
    }

    .panel-top-row {
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 0.75rem;
      flex-wrap: wrap;
    }

    .panel-title-group {
      display: flex;
      align-items: center;
      gap: 0.6rem;
      flex-wrap: wrap;
    }

    .panel-title {
      font-size: 0.95rem;
      font-weight: 700;
      color: var(--text-main);
      display: flex;
      align-items: center;
      gap: 0.5rem;
      letter-spacing: -0.01em;
    }

    .queue-match-pill {
      display: inline-flex;
      align-items: center;
      gap: 0.35rem;
      padding: 0.2rem 0.6rem;
      border-radius: 9999px;
      font-size: 0.7rem;
      font-weight: 600;
      background: rgba(var(--color-fg-rgb), 0.05);
      border: 1px solid var(--color-border);
      color: var(--text-dim);
      font-variant-numeric: tabular-nums;
    }

    .queue-clear-btn {
      display: inline-flex;
      align-items: center;
      gap: 0.25rem;
      padding: 0.2rem 0.6rem;
      border-radius: 9999px;
      font-size: 0.7rem;
      font-weight: 600;
      background: rgba(239, 68, 68, 0.1);
      color: var(--danger);
      border: 1px solid rgba(239, 68, 68, 0.22);
      cursor: pointer;
      transition: var(--transition);
    }

    .queue-clear-btn:hover {
      background: rgba(239, 68, 68, 0.18);
    }

    .queue-clear-btn.hidden,
    #queueEmptyFilter.hidden {
      display: none;
    }

    .queue-controls {
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 0.6rem;
      flex-wrap: wrap;
    }

    .queue-select-group {
      display: flex;
      align-items: center;
      gap: 0.45rem;
      flex-wrap: wrap;
    }

    .queue-filter-select {
      appearance: none;
      background: var(--glass-input-bg);
      border: 1px solid var(--glass-input-border);
      color: var(--text-main);
      padding: 0.36rem 1.85rem 0.36rem 0.75rem;
      border-radius: 9999px;
      font-size: 0.74rem;
      font-weight: 600;
      outline: none;
      cursor: pointer;
      transition: var(--transition);
    }

    .queue-filter-select:focus {
      border-color: var(--primary);
      box-shadow: 0 0 0 3px var(--color-indigo-tint);
    }

    .queue-select-wrap {
      position: relative;
      display: inline-flex;
      align-items: center;
    }

    .queue-select-caret {
      position: absolute;
      right: 10px;
      width: 0.85em;
      height: 0.85em;
      color: var(--text-dim);
      pointer-events: none;
    }

    .search-input {
      background: var(--glass-input-bg);
      border: 1px solid var(--glass-input-border);
      color: var(--text-main);
      padding: 0.4rem 0.9rem;
      border-radius: 9999px;
      font-size: 0.78rem;
      outline: none;
      width: 100%;
      transition: var(--transition);
    }

    .search-input::placeholder { color: var(--text-dim); }

    .search-input:focus {
      border-color: var(--primary);
      box-shadow: 0 0 0 3px var(--color-indigo-tint);
    }

    .status-filters {
      display: inline-flex;
      gap: 0.2rem;
      background: rgba(var(--color-fg-rgb), 0.05);
      border: 1px solid var(--color-border);
      padding: 3px;
      border-radius: 9999px;
      flex-wrap: wrap;
    }

    .filter-chip {
      background: transparent;
      border: none;
      color: var(--text-dim);
      font-size: 0.73rem;
      font-weight: 600;
      padding: 0.3rem 0.68rem;
      border-radius: 9999px;
      cursor: pointer;
      transition: var(--transition);
      white-space: nowrap;
      outline: none;
    }

    .filter-chip:hover { color: var(--text-main); }

    .filter-chip.active {
      background: var(--glass-active-pill-bg);
      color: var(--glass-active-pill-fg);
      box-shadow: 0 2px 8px rgba(15, 23, 42, 0.12);
    }

    /* Batch Cook Aggregator Bar (inside Filter Card) */
    .batch-prep-banner {
      background: linear-gradient(90deg, rgba(99, 102, 241, 0.08) 0%, rgba(6, 182, 212, 0.05) 100%);
      border-top: 1px solid var(--border-hairline);
      padding: 0.65rem 1.2rem;
      display: flex;
      align-items: center;
      gap: 0.65rem;
      flex-wrap: wrap;
    }

    .dark .batch-prep-banner {
      background: linear-gradient(90deg, rgba(79, 70, 229, 0.2) 0%, rgba(15, 23, 42, 0.42) 100%);
    }

    .batch-title {
      font-size: 0.74rem;
      font-weight: 700;
      color: var(--color-indigo);
      display: inline-flex;
      align-items: center;
      gap: 0.35rem;
      white-space: nowrap;
    }

    .dark .batch-title {
      color: var(--color-indigo-soft);
    }

    .batch-tags {
      display: flex;
      gap: 0.4rem;
      flex-wrap: wrap;
      align-items: center;
    }

    .batch-item {
      background: var(--glass-icon-plate-bg);
      border: 1px solid var(--glass-icon-plate-border);
      padding: 0.24rem 0.62rem;
      border-radius: 9999px;
      font-size: 0.72rem;
      font-weight: 600;
      color: var(--text-main);
      box-shadow: 0 2px 6px rgba(15, 23, 42, 0.04);
      transition: var(--transition);
    }

    .batch-item:hover {
      border-color: var(--primary);
    }

    .batch-item.is-active {
      background: var(--primary);
      border-color: var(--primary);
      color: #ffffff;
      box-shadow: 0 3px 10px rgba(79, 70, 229, 0.26);
    }

    .batch-item.is-active .batch-count {
      color: #e0e7ff;
    }

    .batch-count {
      font-weight: 700;
      color: var(--info-fg);
    }

    /* Order Cards List */
    .order-list {
      padding: 1rem 1.25rem;
      display: flex;
      flex-direction: column;
      gap: 0.75rem;
      max-height: 640px;
      overflow-y: auto;
    }

    .order-card {
      background: var(--bg-surface-elevated);
      border: 1px solid var(--color-border);
      border-radius: var(--radius-md);
      padding: 0.9rem 1.15rem 0.9rem 1.35rem;
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 0.875rem;
      transition: var(--transition);
      position: relative;
      box-shadow: 0 4px 14px rgba(15, 23, 42, 0.04);
    }

    .order-card:hover {
      background: var(--bg-surface-subtle);
      box-shadow: var(--glass-shadow);
      transform: translateY(-1px);
    }

    .order-card::before {
      content: "";
      position: absolute;
      left: 0;
      top: 10px;
      bottom: 10px;
      width: 4px;
      border-radius: 0 9999px 9999px 0;
    }

    .order-card.status-pending::before { background: var(--warning); }
    .order-card.status-preparing::before { background: var(--info); }
    .order-card.status-ready::before { background: var(--success); }
    .order-card.status-completed::before { background: var(--text-dim); }

    .order-meta {
      display: flex;
      flex-direction: column;
      gap: 0.25rem;
      min-width: 120px;
    }

    .order-num {
      font-weight: 800;
      font-size: 0.9375rem;
      color: var(--text-main);
      letter-spacing: -0.01em;
      font-variant-numeric: tabular-nums;
      font-family: 'Inter', ui-monospace, monospace;
    }

    .pickup-slot {
      font-size: 0.6875rem;
      padding: 0.15rem 0.55rem;
      border-radius: 9999px;
      font-weight: 600;
      display: inline-block;
      text-align: center;
      letter-spacing: 0.01em;
    }

    .slot-urgent { background: var(--danger-light); color: var(--danger-fg); border: 1px solid var(--color-cancelled-line); }
    .slot-normal { background: var(--primary-light); color: var(--color-preparing-fg); border: 1px solid var(--color-preparing-line); }
    .slot-ready { background: var(--success-light); color: var(--success-fg); border: 1px solid var(--color-completed-line); }

    .order-customer {
      flex: 1;
      min-width: 0;
    }

    .customer-name {
      font-size: 0.875rem;
      font-weight: 600;
      color: var(--text-main);
      white-space: nowrap;
      overflow: hidden;
      text-overflow: ellipsis;
    }

    .customer-details {
      font-size: 0.72rem;
      color: var(--text-dim);
      margin-top: 0.125rem;
      white-space: nowrap;
      overflow: hidden;
      text-overflow: ellipsis;
    }

    .order-items-preview {
      font-size: 0.75rem;
      color: var(--text-muted);
      margin-top: 0.4rem;
      display: flex;
      align-items: center;
      gap: 0.4rem;
      flex-wrap: wrap;
    }

    .item-tag {
      background: rgba(var(--color-fg-rgb), 0.05);
      border: 1px solid var(--border-hairline);
      padding: 0.15rem 0.55rem;
      border-radius: 9999px;
      font-size: 0.72rem;
      display: inline-flex;
      align-items: center;
      gap: 0.25rem;
      font-weight: 500;
    }

    .dietary-tag {
      font-size: 0.68rem;
      padding: 0.05rem 0.35rem;
      border-radius: 9999px;
      font-weight: 600;
    }
    .tag-halal { background: var(--success-light); color: var(--success-fg); }
    .tag-spicy { background: var(--danger-light); color: var(--danger-fg); }
    .tag-veg { background: var(--success-light); color: var(--success-fg); }

    .order-price-status {
      display: flex;
      flex-direction: column;
      align-items: flex-end;
      gap: 0.35rem;
      min-width: 130px;
      flex-shrink: 0;
    }

    .order-total {
      font-size: 1rem;
      font-weight: 800;
      color: var(--text-main);
      letter-spacing: -0.02em;
      font-variant-numeric: tabular-nums;
    }

    .badge {
      display: inline-flex;
      align-items: center;
      gap: 0.3rem;
      padding: 0.2rem 0.65rem;
      border-radius: 9999px;
      font-size: 0.7rem;
      font-weight: 600;
      text-transform: capitalize;
      letter-spacing: 0.01em;
      white-space: nowrap;
    }

    .badge-pending  { background: var(--warning-light); color: var(--warning-fg); border: 1px solid var(--color-pending-line); }
    .badge-preparing{ background: var(--info-light);    color: var(--info-fg); border: 1px solid var(--color-ready-line); }
    .badge-ready    { background: var(--success-light); color: var(--success-fg); border: 1px solid var(--color-completed-line); }
    .badge-completed{ background: rgba(var(--color-fg-rgb), 0.06); color: var(--text-dim); border: 1px solid var(--border-hairline); }

    .order-actions {
      display: flex;
      gap: 0.45rem;
      margin-top: 0.2rem;
    }

    /* Right Column Widgets */
    .sidebar-stack {
      display: flex;
      flex-direction: column;
      gap: 1rem;
    }

    .side-widget {
      background: var(--color-surface);
      backdrop-filter: blur(var(--glass-blur)) saturate(155%);
      -webkit-backdrop-filter: blur(var(--glass-blur)) saturate(155%);
      border: 1px solid var(--color-border);
      border-radius: var(--radius-lg);
      padding: 1.15rem 1.25rem;
      box-shadow: var(--glass-shadow);
    }

    .widget-title {
      font-size: 0.9rem;
      font-weight: 700;
      color: var(--text-main);
      letter-spacing: -0.01em;
      display: flex;
      align-items: center;
      justify-content: space-between;
      margin-bottom: 0.85rem;
    }

    /* Counter Status Cards */
    .counter-item {
      display: flex;
      align-items: center;
      justify-content: space-between;
      padding: 0.65rem 0.85rem;
      background: var(--bg-surface-elevated);
      border-radius: var(--radius-sm);
      border: 1px solid var(--color-border);
      margin-bottom: 0.5rem;
    }
    .counter-item:last-child { margin-bottom: 0; }

    .counter-info h4 { font-size: 0.8125rem; font-weight: 600; color: var(--text-main); letter-spacing: -0.005em; }
    .counter-info p  { font-size: 0.7rem; color: var(--text-dim); margin-top: 2px; }

    .counter-status-badge {
      font-size: 0.7rem;
      padding: 0.2rem 0.55rem;
      border-radius: 9999px;
      font-weight: 600;
    }

    .counter-active { background: var(--success-light); color: var(--success-fg); }
    .counter-busy { background: var(--warning-light); color: var(--warning-fg); }
    .counter-closed { background: rgba(var(--color-fg-rgb), 0.08); color: var(--text-dim); }

    /* Stock Toggles */
    .stock-item {
      display: flex;
      align-items: center;
      justify-content: space-between;
      padding: 0.55rem 0;
      border-bottom: 1px solid var(--border-hairline);
    }
    .stock-item:last-child { border-bottom: none; padding-bottom: 0; }

    .stock-info h4   { font-size: 0.825rem; font-weight: 600; color: var(--text-main); }
    .stock-info span { font-size: 0.7rem; color: var(--text-dim); margin-top: 2px; display: block; font-weight: 500; }

    .switch {
      position: relative;
      display: inline-block;
      width: 38px;
      height: 22px;
    }
    .switch input { opacity: 0; width: 0; height: 0; }
    .slider {
      position: absolute; cursor: pointer; top: 0; left: 0; right: 0; bottom: 0;
      background-color: rgba(var(--color-fg-rgb), 0.16); transition: .25s; border-radius: 9999px;
    }
    .slider:before {
      position: absolute; content: ""; height: 16px; width: 16px; left: 3px; bottom: 3px;
      background-color: white; transition: .25s; border-radius: 50%; box-shadow: 0 2px 4px rgba(0,0,0,0.18);
    }
    input:checked + .slider { background-color: var(--success); }
    input:checked + .slider:before { transform: translateX(16px); }

    /* Campus Wallet & Payment Split */
    .wallet-card {
      background: linear-gradient(135deg, rgba(255, 255, 255, 0.76) 0%, rgba(224, 231, 255, 0.62) 100%);
      border: 1px solid rgba(255, 255, 255, 0.88);
    }
    .dark .wallet-card {
      background: linear-gradient(135deg, rgba(30, 27, 75, 0.78) 0%, rgba(23, 37, 84, 0.78) 100%);
      border-color: rgba(99, 102, 241, 0.34);
    }
    .wallet-title-text { color: var(--text-main); font-weight: 700; }
    .dark .wallet-title-text { color: #e0e7ff; }
    .wallet-audit-link { color: var(--color-indigo-soft); font-weight: 600; }
    .dark .wallet-audit-link { color: #a5b4fc; }
    .wallet-stat-big {
      font-size: 1.75rem;
      font-weight: 800;
      color: var(--text-main);
      margin: 0.3rem 0;
      font-variant-numeric: tabular-nums;
      line-height: 1.15;
      letter-spacing: -0.03em;
    }
    .wallet-desc-text { font-size: 0.72rem; color: var(--text-dim); }
    .wallet-legend-wallet { color: var(--color-indigo-soft); font-weight: 600; }
    .wallet-legend-khqr { color: var(--info-fg); font-weight: 600; }
    .wallet-legend-cash { color: var(--success-fg); font-weight: 600; }

    .payment-split-bar {
      height: 8px;
      width: 100%;
      background: rgba(var(--color-fg-rgb), 0.1);
      border-radius: 9999px;
      overflow: hidden;
      display: flex;
      margin: 0.8rem 0 0.55rem 0;
    }

    .split-seg { height: 100%; }

    /* Analytics View */
    .analytics-view {
      display: none;
      grid-template-columns: 2fr 1fr;
      gap: 1.15rem;
    }

    @media (max-width: 960px) {
      .analytics-view { grid-template-columns: 1fr; }
    }

    .chart-panel {
      background: var(--color-surface);
      backdrop-filter: blur(var(--glass-blur)) saturate(155%);
      -webkit-backdrop-filter: blur(var(--glass-blur)) saturate(155%);
      border: 1px solid var(--color-border);
      border-radius: var(--radius-lg);
      padding: 1.35rem;
      box-shadow: var(--glass-shadow);
    }

    .chart-container {
      margin-top: 1rem;
      width: 100%;
      height: 230px;
    }

    .table-responsive {
      width: 100%;
      overflow-x: auto;
      margin-top: 0.75rem;
    }

    .chart-panel table {
      width: 100%;
      border-collapse: collapse;
      font-size: 0.825rem;
      text-align: left;
    }

    .chart-panel th {
      padding: 0.65rem 0.75rem;
      color: var(--text-dim);
      border-bottom: 1px solid var(--border-hairline);
      font-weight: 600;
      text-transform: uppercase;
      font-size: 0.7rem;
    }

    .chart-panel td {
      padding: 0.75rem;
      border-bottom: 1px solid var(--border-hairline);
      color: var(--text-main);
    }
    .chart-panel tr:last-child td { border-bottom: none; }

    /* Student Pickup Monitor (Kiosk Modal) */
    .kiosk-overlay {
      position: fixed;
      inset: 0;
      background: rgba(var(--color-bg-rgb, 226, 231, 240), 0.92);
      backdrop-filter: blur(24px);
      -webkit-backdrop-filter: blur(24px);
      z-index: 100;
      display: none;
      flex-direction: column;
      padding: 2rem;
    }

    .kiosk-header {
      display: flex;
      justify-content: space-between;
      align-items: center;
      border-bottom: 1px solid var(--border-hairline);
      padding-bottom: 1rem;
      margin-bottom: 2rem;
    }

    .kiosk-grid {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 2rem;
      flex: 1;
    }

    .kiosk-column {
      background: var(--color-surface);
      border: 2px solid var(--color-border);
      border-radius: var(--radius-lg);
      padding: 1.5rem;
      display: flex;
      flex-direction: column;
      box-shadow: var(--glass-shadow);
    }

    .kiosk-col-title {
      font-size: 1.5rem;
      font-weight: 700;
      margin-bottom: 1rem;
      display: flex;
      align-items: center;
      gap: 0.5rem;
    }

    .kiosk-number-grid {
      display: grid;
      grid-template-columns: repeat(auto-fill, minmax(140px, 1fr));
      gap: 1rem;
    }

    .kiosk-number-card {
      padding: 1rem;
      border-radius: var(--radius-md);
      text-align: center;
      font-size: 2rem;
      font-weight: 800;
    }

    .kiosk-preparing {
      background: var(--info-light);
      border: 2px solid var(--info);
      color: var(--info-fg);
    }

    .kiosk-ready {
      background: var(--success-light);
      border: 2px solid var(--success);
      color: var(--success-fg);
      animation: pulse 2s infinite;
    }

</style>

  <!-- Student Pickup TV Display Modal (Kiosk Mode) -->
  <div id="kioskModal" class="kiosk-overlay">
    <div class="kiosk-header">
      <div>
        <h2 style="font-size: 1.8rem; font-weight: 800; color: var(--text-main);">USEA Cafeteria - Student Pickup Display</h2>
        <p style="color: var(--text-muted);">Please collect your meal at your designated counter when your number is Ready</p>
      </div>
      <button class="btn btn-secondary" onclick="toggleKioskMode()">
        <svg style="width: 1em; height: 1em;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
        <span>Exit Fullscreen Display</span>
      </button>
    </div>
    <div class="kiosk-grid">
      <div class="kiosk-column" style="border-color: rgba(6, 182, 212, 0.4);">
        <div class="kiosk-col-title" style="color: var(--info-fg);"><svg style="width: 1.25em; height: 1.25em; display: inline-block; vertical-align: text-bottom; flex-shrink: 0;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/></svg> Now Preparing</div>
        <div class="kiosk-number-grid" id="kioskPrepGrid">
          @forelse($recentOrders->filter(fn ($o) => $o->status->value === 'preparing') as $prepOrder)
            <div class="kiosk-number-card kiosk-preparing">#{{ $prepOrder->reference_no ?? $prepOrder->id }}</div>
          @empty
            <span style="font-size: 0.9rem; color: var(--text-muted);">No orders currently preparing</span>
          @endforelse
        </div>
      </div>
      <div class="kiosk-column" style="border-color: rgba(16, 185, 129, 0.5);">
        <div class="kiosk-col-title" style="color: var(--success-fg);"><svg style="width: 1.1em; height: 1.1em; display: inline-block; vertical-align: text-bottom; flex-shrink: 0;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/></svg> Ready for Pickup!</div>
        <div class="kiosk-number-grid" id="kioskReadyGrid">
          @forelse($recentOrders->filter(fn ($o) => $o->status->value === 'ready') as $readyOrder)
            <div class="kiosk-number-card kiosk-ready">#{{ $readyOrder->reference_no ?? $readyOrder->id }}</div>
          @empty
            <span style="font-size: 0.9rem; color: var(--text-muted);">No orders waiting pickup</span>
          @endforelse
        </div>
      </div>
    </div>
  </div>

  <!-- Main Work Area -->
  <div class="dashboard-shell-main">
    @php
        $pendingCount = (int) ($stats['pending_orders'] ?? 0);
        $preparingCount = (int) ($stats['preparing_orders'] ?? 0);
        $readyCount = (int) ($stats['ready_orders'] ?? 0);
        $activeQueueCount = $pendingCount + $preparingCount + $readyCount;
        $queueDenominator = max(1, $activeQueueCount);
        $pendingShare = round(($pendingCount / $queueDenominator) * 100, 1);
        $preparingShare = round(($preparingCount / $queueDenominator) * 100, 1);
        $readyShare = max(0, 100 - $pendingShare - $preparingShare);

        $todayRevCents = (float) ($stats['today_revenue'] ?? 0);
        $todayRevDollars = $todayRevCents / 100;
        $weekRevDollars = ((float) ($dailyRevenueTotal ?? 0)) / 100;
        $maxDayRev = max(1.0, (float) $dailyRevenue->max('revenue'));

        $activeCounters = (int) ($stats['active_counters'] ?? 0);
        $totalCounters = max(1, (int) ($stats['total_counters'] ?? 0));
        $availableItems = (int) ($stats['available_items'] ?? 0);
        $totalMenuItems = max(1, (int) ($stats['total_menu_items'] ?? 0));
        $menuReadyPct = (int) round(($availableItems / $totalMenuItems) * 100);

        $ringCircumference = 157.08;
        $ringOffset = round($ringCircumference * (1 - (max(0, min(100, (int) $fulfilmentRate)) / 100)), 2);
    @endphp

    <!-- Page Intro Header -->
    <x-admin.page-header
      eyebrow="CAFETERIA OPERATIONS"
      title="Campus Operations Dashboard"
      description="Monitor live kitchen queues, daily sales velocity, counter readiness, and hybrid revenue."
      tone="cyan"
      :pulse="$activeQueueCount > 0"
      :scope="'Live Shift · ' . now()->format('D, M j')"
    />

    <!-- Top KPI Showcase Row -->
    <div class="kpi-grid">
      <!-- 1. Revenue Showcase -->
      <div class="kpi-card kpi-card-emerald">
        <div>
          <div class="kpi-header">
            <div class="kpi-title-wrap">
              <span class="kpi-label">Today's Revenue</span>
              <span class="kpi-caption">Lifetime: {{ \App\Support\Money::format($stats['total_revenue'] ?? 0) }}</span>
            </div>
            <div class="kpi-icon" style="color: #059669;">$</div>
          </div>

          <div class="kpi-main-row">
            <div>
              <div class="kpi-value" id="kpiRevenueVal" data-base-usd="{{ number_format($todayRevDollars, 2, '.', '') }}" data-week-usd="{{ number_format($weekRevDollars, 2, '.', '') }}">{{ \App\Support\Money::format($todayRevCents) }}</div>
            </div>
            <div class="kpi-sparkline" aria-hidden="true">
              @foreach ($dailyRevenue as $dayRow)
                @php
                  $dayRev = (float) ($dayRow['revenue'] ?? 0);
                  $barPct = $dayRev > 0 ? max(22, (int) round(($dayRev / $maxDayRev) * 100)) : 16;
                  $isPeakDay = $loop->last || ($dayRev > 0 && $dayRev >= $maxDayRev);
                @endphp
                <span class="kpi-spark-bar {{ $isPeakDay ? 'is-peak' : '' }}" style="height: {{ $barPct }}%;"></span>
              @endforeach
            </div>
          </div>
        </div>

        <div class="kpi-sub">
          <span class="kpi-pill-chip kpi-chip-emerald">7d {{ \App\Support\Money::format($dailyRevenueTotal ?? 0) }}</span>
          <span id="kpiSubRev" style="font-variant-numeric: tabular-nums;">≈ {{ \App\Support\Money::formatKhr($todayRevCents) }}</span>
        </div>
      </div>

      <!-- 2. Active Kitchen Queue Showcase -->
      <div class="kpi-card kpi-card-indigo">
        <div>
          <div class="kpi-header">
            <div class="kpi-title-wrap">
              <span class="kpi-label">Active Kitchen Queue</span>
              <span class="kpi-caption">{{ number_format((int) ($stats['total_orders'] ?? 0)) }} lifetime orders</span>
            </div>
            <div class="kpi-icon" style="color: #4F46E5;"><svg style="width: 1.15em; height: 1.15em;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/></svg></div>
          </div>

          <div class="kpi-main-row">
            <div class="kpi-value" id="kpiActiveOrders">{{ $activeQueueCount }}</div>
            <span class="kpi-pill-chip kpi-chip-indigo">Live Pipeline</span>
          </div>
        </div>

        <div>
          <div class="kpi-meter-track" aria-hidden="true">
            @if ($activeQueueCount > 0)
              <span class="kpi-meter-seg" style="width: {{ $pendingShare }}%; background: var(--warning);"></span>
              <span class="kpi-meter-seg" style="width: {{ $preparingShare }}%; background: var(--primary);"></span>
              <span class="kpi-meter-seg" style="width: {{ $readyShare }}%; background: var(--success);"></span>
            @else
              <span class="kpi-meter-seg" style="width: 100%; background: rgba(var(--color-fg-rgb), 0.1);"></span>
            @endif
          </div>
          <div class="kpi-sub">
            <div class="kpi-sub-left">
              <span class="trend-warn"><span id="kpiPendingNum">{{ $pendingCount }}</span> Pending</span>
              <span>•</span>
              <span class="trend-neutral"><span id="kpiCookingNum">{{ $preparingCount }}</span> Cooking</span>
              <span>•</span>
              <span class="trend-pos"><span id="kpiReadyNum">{{ $readyCount }}</span> Ready</span>
            </div>
          </div>
        </div>
      </div>

      <!-- 3. Fulfilment Velocity Ring Showcase -->
      <div class="kpi-card kpi-card-cyan">
        <div>
          <div class="kpi-header">
            <div class="kpi-title-wrap">
              <span class="kpi-label">Fulfilment Rate</span>
              <span class="kpi-caption">{{ number_format((int) ($stats['week_orders'] ?? 0)) }} orders past 7 days</span>
            </div>
            <div class="kpi-icon" style="color: #0891B2;"><svg style="width: 1.15em; height: 1.15em;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg></div>
          </div>

          <div class="kpi-main-row" style="align-items: center;">
            <div>
              <div class="kpi-value">{{ $fulfilmentRate }}%</div>
            </div>
            <div class="kpi-gauge-wrap" aria-hidden="true">
              <svg viewBox="0 0 60 60">
                <defs>
                  <linearGradient id="kpiVelocityGrad" x1="0%" y1="0%" x2="100%" y2="100%">
                    <stop offset="0%" stop-color="#06B6D4"/>
                    <stop offset="100%" stop-color="#4F46E5"/>
                  </linearGradient>
                </defs>
                <circle class="kpi-gauge-track" cx="30" cy="30" r="25"/>
                <circle class="kpi-gauge-fill" cx="30" cy="30" r="25" stroke="url(#kpiVelocityGrad)" stroke-dasharray="{{ $ringCircumference }}" stroke-dashoffset="{{ $ringOffset }}"/>
              </svg>
              <span class="kpi-gauge-center">{{ $fulfilmentRate }}%</span>
            </div>
          </div>
        </div>

        <div class="kpi-sub">
          <span class="kpi-pill-chip kpi-chip-cyan">~8.4m avg prep</span>
          <span>{{ number_format((int) ($stats['completed_orders'] ?? 0)) }} fulfilled</span>
        </div>
      </div>

      <!-- 4. Counter & Menu Readiness Showcase -->
      <div class="kpi-card kpi-card-amber">
        <div>
          <div class="kpi-header">
            <div class="kpi-title-wrap">
              <span class="kpi-label">Counter &amp; Menu Load</span>
              <span class="kpi-caption">{{ $activeCounters === (int) ($stats['total_counters'] ?? 0) ? 'All stations online' : 'Partial capacity active' }}</span>
            </div>
            <div class="kpi-icon" style="color: #D97706;"><svg style="width: 1.15em; height: 1.15em;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg></div>
          </div>

          <div class="kpi-main-row">
            <div class="kpi-value" id="kpiCounterCount">{{ $activeCounters }} / {{ (int) ($stats['total_counters'] ?? 0) }}</div>
            <span class="kpi-pill-chip kpi-chip-amber">{{ $menuReadyPct }}% Stock</span>
          </div>
        </div>

        <div>
          <div class="kpi-meter-track" aria-hidden="true">
            <span class="kpi-meter-seg" style="width: {{ $menuReadyPct }}%; background: linear-gradient(90deg, #F59E0B, #10B981);"></span>
          </div>
          <div class="kpi-sub">
            <span><strong>{{ $availableItems }} / {{ (int) ($stats['total_menu_items'] ?? 0) }}</strong> menu dishes live</span>
          </div>
        </div>
      </div>
    </div>

    <!-- Hybrid Business Model Summary Strip -->
    <div class="cafe-card px-4 py-3 mb-4 flex flex-wrap items-center justify-between gap-3 text-xs">
      <div class="flex flex-wrap items-center gap-4">
        <div>
          <span class="block text-[10px] font-bold uppercase tracking-wider" style="color: var(--color-muted)">University-Owned Revenue</span>
          <strong class="text-sm text-emerald-600 dark:text-emerald-400 tabular-nums">{{ \App\Support\Money::format($stats['university_revenue'] ?? 0) }}</strong>
          <span class="text-[11px] ml-1" style="color: var(--color-muted)">({{ (int) ($stats['university_counters'] ?? 0) }} counters)</span>
        </div>
        <div class="h-6 w-px bg-black/10 dark:bg-white/10 hidden sm:block"></div>
        <div>
          <span class="block text-[10px] font-bold uppercase tracking-wider" style="color: var(--color-muted)">Vendor Sales (Separate Book)</span>
          <strong class="text-sm text-indigo-600 dark:text-indigo-400 tabular-nums">{{ \App\Support\Money::format($stats['vendor_revenue'] ?? 0) }}</strong>
          <span class="text-[11px] ml-1" style="color: var(--color-muted)">({{ (int) ($stats['vendor_counters'] ?? 0) }} vendor counters &middot; excluded from uni sales)</span>
        </div>
      </div>

      <div class="flex items-center gap-2">
        <a href="{{ route('admin.reports') }}" class="btn-ghost rounded-full px-3 py-1 text-[11px] font-semibold">Executive Reports</a>
        <a href="{{ route('admin.finance.index') }}" class="btn-ghost rounded-full px-3 py-1 text-[11px] font-semibold">Finance Hub</a>
        <a href="{{ route('admin.finance.settlements.index') }}" class="btn-ghost rounded-full px-3 py-1 text-[11px] font-semibold">Settlements</a>
      </div>
    </div>

    <!-- Dedicated 3-Row Frosted Glass Command & Filter Hub (Below KPI Cards) -->
    @php
        $counterFilterOptions = $recentOrders
            ->map(fn ($o) => $o->counter?->name ?? 'Main Counter')
            ->unique()
            ->sort()
            ->values();
        $doneCount = $recentOrders
            ->filter(fn ($o) => in_array($o->status->value, ['completed', 'cancelled'], true))
            ->count();
        $pickupSlotFilterOptions = \App\Models\Order::pickupSlotOptions();
    @endphp
    <section class="ops-command-hub" role="region" aria-label="Operations filter bar">
      <!-- Row 1: View Mode Tabs + Date/Shift Capsule & Currency -->
      <div class="cmd-top-row">
        <div class="cmd-tabs" role="tablist">
          <button type="button" role="tab" class="cmd-tab-pill active" id="tabLiveBtn" onclick="switchView('live')">
            <svg style="width: 1em; height: 1em; flex-shrink: 0;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h10"/></svg>
            <span>Live Queue</span>
            <span class="cmd-tab-badge" id="liveCountBadge">{{ $activeQueueCount }}</span>
          </button>

          <button type="button" role="tab" class="cmd-tab-pill" id="tabAnalyticsBtn" onclick="switchView('analytics')">
            <svg style="width: 1em; height: 1em; flex-shrink: 0;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
            <span>Sales &amp; Reports</span>
          </button>

          <button type="button" class="cmd-tab-pill" onclick="toggleKioskMode()">
            <svg style="width: 1em; height: 1em; flex-shrink: 0;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
            <span>TV Display</span>
          </button>

          <a href="{{ route('orders.pickup-board') }}" target="_blank" class="cmd-tab-pill cmd-tab-kiosk">
            <svg style="width: 1em; height: 1em; flex-shrink: 0;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
            <span>Pickup Board</span>
          </a>
        </div>

        <div class="cmd-right-meta">
          <div class="currency-switch" aria-label="Display currency">
            <button type="button" class="currency-btn active" id="currUSD" onclick="setCurrency('USD')">$ USD</button>
            <button type="button" class="currency-btn" id="currKHR" onclick="setCurrency('KHR')">៛ Riel</button>
          </div>
        </div>
      </div>

      <!-- Rows 2 & 3: Search, Glass Dropdowns & Quick Filter Chips -->
      <div id="cmdFilterSection" class="cmd-filter-wrap">
        <div class="cmd-search-row">
          <div class="cmd-search-box">
            <svg class="cmd-search-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
            <input type="text" id="orderSearchInput" class="cmd-search-input" style="padding-right: 2.15rem;" placeholder="Search order #, student, counter, dish..." oninput="currentPage = 1; applyFilters()">
            <button type="button" id="orderSearchClearBtn" class="saas-search-clear hidden" onclick="clearSingleDashboardFilter('search')" aria-label="Clear search">
              <svg style="width: 11px; height: 11px;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.4" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
          </div>

          <div class="cmd-select-wrap">
            <label for="counterFilterSelect" class="sr-only">Filter by counter</label>
            <select id="counterFilterSelect" class="cmd-select" onchange="currentPage = 1; applyFilters()">
              <option value="all">All Counters</option>
              @foreach($counterFilterOptions as $cname)
                <option value="{{ strtolower($cname) }}">{{ $cname }}</option>
              @endforeach
            </select>
            <svg class="cmd-select-caret" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
          </div>

          <div class="cmd-select-wrap">
            <label for="statusFilterSelect" class="sr-only">Filter by status</label>
            <select id="statusFilterSelect" class="cmd-select" onchange="syncStatusFromDropdown(this.value)">
              <option value="all">All Statuses</option>
              <option value="pending">Pending ({{ $pendingCount }})</option>
              <option value="preparing">In Prep ({{ $preparingCount }})</option>
              <option value="ready">Ready ({{ $readyCount }})</option>
              @if($doneCount > 0)
                <option value="completed">History ({{ $doneCount }})</option>
              @endif
            </select>
            <svg class="cmd-select-caret" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
          </div>

          <div class="cmd-select-wrap">
            <label for="slotFilterSelect" class="sr-only">Filter by pickup slot</label>
            <select id="slotFilterSelect" class="cmd-select" onchange="currentPage = 1; applyFilters()">
              <option value="all">All Slots</option>
              @foreach($pickupSlotFilterOptions as $slotKey => $slotTitle)
                <option value="{{ $slotKey }}">{{ $slotKey === 'asap' ? 'ASAP Slot' : $slotKey }}</option>
              @endforeach
            </select>
            <svg class="cmd-select-caret" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
          </div>

          <button type="button" id="moreFiltersBtn" class="cmd-tab-pill" onclick="openMoreFiltersDrawer()">
            <svg style="width: 1em; height: 1em; flex-shrink: 0;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6V4m0 2a2 2 0 100 4m0-4a2 2 0 110 4m-6 8a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4m6 6v10m6-2a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4"/></svg>
            <span>More Filters</span>
            <span class="cmd-tab-badge hidden" id="moreFiltersBadge">0</span>
          </button>
        </div>

        <div class="cmd-chips-row">
          <div class="cmd-status-group status-filters" role="group" aria-label="Queue status filters">
            <button type="button" class="cmd-chip filter-chip active" data-status-filter="all" onclick="filterStatus('all', this)">
              <span>All</span>
              <span class="cmd-chip-count" id="countAll">{{ $recentOrders->count() }}</span>
            </button>
            <button type="button" class="cmd-chip filter-chip" data-status-filter="pending" onclick="filterStatus('pending', this)">
              <span>Pending</span>
              <span class="cmd-chip-count" id="countPending">{{ $pendingCount }}</span>
            </button>
            <button type="button" class="cmd-chip filter-chip" data-status-filter="preparing" onclick="filterStatus('preparing', this)">
              <span>In Prep</span>
              <span class="cmd-chip-count" id="countPreparing">{{ $preparingCount }}</span>
            </button>
            <button type="button" class="cmd-chip filter-chip" data-status-filter="ready" onclick="filterStatus('ready', this)">
              <span>Ready</span>
              <span class="cmd-chip-count" id="countReady">{{ $readyCount }}</span>
            </button>
            @if($doneCount > 0)
              <button type="button" class="cmd-chip filter-chip" data-status-filter="completed" onclick="filterStatus('completed', this)">
                <span>History</span>
                <span class="cmd-chip-count">{{ $doneCount }}</span>
              </button>
            @endif
          </div>

          <div class="cmd-batch-group">
            @if($batchPrepItems->isNotEmpty())
              <span class="cmd-group-label">Batch Focus</span>
              @foreach($batchPrepItems as $idx => $batchItem)
                <button type="button"
                        class="cmd-chip batch-item {{ $idx >= 3 ? 'cmd-extra-batch hidden' : '' }}"
                        data-batch-dish="{{ strtolower($batchItem->name) }}"
                        onclick="filterBatchDish(@js($batchItem->name), this)"
                        title="Filter queue by {{ $batchItem->name }}">
                  <span>{{ $batchItem->name }}</span>
                  <span class="cmd-chip-count batch-count">{{ (int) $batchItem->total_qty }}x</span>
                </button>
              @endforeach
            @endif

            <span id="queueClearAllBtn" class="hidden items-center gap-2 ml-1">
              <button type="button" class="cmd-chip" onclick="resetAllQueueFilters()">
                <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                <span>Clear all</span>
              </button>
            </span>
          </div>
        </div>

        <!-- Hidden legacy container kept for JS null-safety -->
        <div id="activeFilterChipsBar" class="hidden" style="display: none !important;" role="status" aria-live="polite">
          <div id="activeFilterChipsList"></div>
          <span id="activeFilterMatchText"></span>
        </div>
      </div>
    </section>

    <!-- VIEW 1: Live Kitchen & Order Queue Operations -->
    <div id="liveView" class="dashboard-grid">
      
      <!-- Left Column: Clean Dedicated Order Processing List -->
      <section class="queue-panel">
        <div class="panel-header">
          <div class="panel-title">
            <span>Order Processing Queue</span>
          </div>
          <span class="queue-match-pill" id="queueFilterSummary">All {{ $recentOrders->count() }} tickets</span>
        </div>

        <div class="order-list" id="orderListContainer">
          @foreach($recentOrders as $order)
              @php
                  $statusVal = match($order->status->value) {
                      'pending' => 'pending',
                      'preparing' => 'preparing',
                      'ready' => 'ready',
                      'completed', 'cancelled' => 'completed',
                      default => 'pending'
                  };
                  $pickupSlotClass = match($statusVal) {
                      'pending' => 'slot-urgent',
                      'preparing' => 'slot-normal',
                      'ready' => 'slot-ready',
                      default => 'slot-normal'
                  };
                  $orderRef = $order->reference_no ?? (string) $order->id;
                  $itemNames = $order->items->map(fn ($i) => $i->menuItem->name ?? 'Dish')->implode(' | ');
              @endphp
              <div class="order-card status-{{ $statusVal }}" data-status="{{ $statusVal }}" data-id="{{ $order->id }}" data-ref="{{ $orderRef }}" data-name="{{ $order->user->name ?? 'Guest' }}" data-counter="{{ $order->counter?->name ?? 'Main Counter' }}" data-slot="{{ $order->pickup_slot ?? 'asap' }}" data-payment="{{ $order->user?->wallet ? 'wallet' : 'cash' }}" data-has-notes="{{ filled($order->notes) ? '1' : '0' }}" data-items="{{ $itemNames }}" data-price="{{ $order->total_amount }}">
                  <div class="order-meta">
                      <a href="{{ route('admin.orders.show', $order) }}" class="order-num hover:underline" style="text-decoration: none;">#{{ $orderRef }}</a>
                      <div class="pickup-slot {{ $pickupSlotClass }}">
                          {{ $statusVal === 'ready' ? 'Ready at Counter' : ($statusVal === 'completed' ? 'Picked Up' : $order->pickupSlotLabel()) }}
                      </div>
                  </div>

                  <div class="order-customer">
                      <div class="customer-name">
                          {{ $order->user->name ?? 'Customer' }}
                          <span style="font-weight: 400; color: var(--text-dim); font-size: 0.75rem;">(ID: USEA-{{ str_pad($order->user_id ?? 1, 4, '0', STR_PAD_LEFT) }})</span>
                      </div>
                      <div class="customer-details">
                          {{ $order->counter?->name ?? 'Main Counter' }} • Paid via <strong>{{ $order->user?->wallet ? 'Campus Wallet' : 'KHQR / Cash' }}</strong>
                          @if(filled($order->notes))
                              • <span style="color: var(--warning-fg); font-weight: 600;">Note: {{ $order->notes }}</span>
                          @endif
                      </div>
                      <div class="order-items-preview">
                          @foreach($order->items as $item)
                              <span class="item-tag">{{ $item->quantity }}x {{ $item->menuItem->name ?? 'Dish' }}</span>
                          @endforeach
                      </div>
                  </div>

                  <div class="order-price-status">
                      <div class="order-total" data-base="{{ number_format(($order->total_amount ?? 0) / 100, 2, '.', '') }}">{{ $order->formatted_total }}</div>
                      @if($statusVal === 'pending')
                          <span class="badge badge-pending">Pending</span>
                      @elseif($statusVal === 'preparing')
                          <span class="badge badge-preparing">Cooking</span>
                      @elseif($statusVal === 'ready')
                          <span class="badge badge-ready">Ready</span>
                      @elseif($order->status->value === 'cancelled')
                          <span class="badge badge-completed">Cancelled</span>
                      @else
                          <span class="badge badge-completed">Completed</span>
                      @endif
                      <div class="order-actions" style="display: flex; gap: 0.35rem; align-items: center;">
                          @if($statusVal === 'pending')
                              <button class="btn btn-primary btn-sm" onclick="advanceOrderStatus({{ $order->id }}, 'preparing')">Start Prep</button>
                              <button class="btn btn-secondary btn-sm" style="color: var(--danger); border-color: rgba(239, 68, 68, 0.25);" onclick="advanceOrderStatus({{ $order->id }}, 'cancelled')" title="Cancel order and refund wallet">Cancel</button>
                          @elseif($statusVal === 'preparing')
                              <button class="btn btn-secondary btn-sm" style="background: var(--success-light); color: var(--success-fg); border-color: var(--color-completed-line);" onclick="advanceOrderStatus({{ $order->id }}, 'ready')">Mark Ready</button>
                          @elseif($statusVal === 'ready')
                              <button class="btn btn-secondary btn-sm" onclick="advanceOrderStatus({{ $order->id }}, 'completed')">Hand Over</button>
                          @else
                              <span style="font-size: 0.75rem; color: var(--text-dim);">{{ ucfirst($order->status->value) }}</span>
                          @endif
                      </div>
                  </div>
              </div>
          @endforeach

          <div id="queueEmptyFilter" class="hidden" style="text-align: center; padding: 2.5rem 1.25rem; border: 1px dashed var(--color-border); border-radius: var(--radius-md);">
            <p style="font-size: 0.9rem; font-weight: 700; color: var(--text-main);">No orders match your active filters</p>
            <p style="font-size: 0.78rem; color: var(--text-dim); margin-top: 0.3rem;">Try clearing one of the counter, slot, dish, or status filters.</p>
            <button type="button" class="btn btn-secondary btn-sm" style="margin-top: 0.85rem;" onclick="resetAllQueueFilters()">Reset all filters</button>
          </div>
        </div>
        
        <!-- Pagination -->
        <div id="dashboardPaginationWrap" class="pagination-controls cafe-table-footer cafe-pagination-sticky flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
          <div class="text-xs font-medium shrink-0" style="color: var(--color-muted)">
            Showing <span id="pageStart" class="font-bold" style="color: var(--color-text)">0</span>–<span id="pageEnd" class="font-bold" style="color: var(--color-text)">0</span> of <span id="totalVisible" class="font-bold" style="color: var(--color-text)">0</span>
          </div>
          <nav aria-label="Pagination Navigation" class="cafe-pagination-nav sm:justify-end">
            <div class="cafe-pagination-bar backdrop-blur-md">
              <button type="button" id="prevBtn" onclick="prevPage()" disabled class="cafe-page-btn is-disabled" aria-label="Previous page">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18" />
                </svg>
                <span>Prev</span>
              </button>
              <div id="pageNumbers" class="flex items-center gap-0.5 sm:gap-1 px-1"></div>
              <button type="button" id="nextBtn" onclick="nextPage()" disabled class="cafe-page-btn is-disabled" aria-label="Next page">
                <span>Next</span>
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3" />
                </svg>
              </button>
            </div>
          </nav>
        </div>
        
      </section>

      <!-- Right Column: Operational Controls -->
      <aside class="sidebar-stack">
        
        <!-- Live Counters -->
        <div class="side-widget">
          <div class="widget-title">
            <span>Counter Load & Routing</span>
            <a href="{{ route('admin.counters.index') }}" style="font-size: 0.75rem; color: var(--primary); text-decoration: none;">Manage &gt;</a>
          </div>

          @forelse($liveCounters as $counter)
            @php
              $counterState = strtolower((string) ($counter->status ?: 'active'));
              $activeCount = (int) ($counter->active_orders_count ?? 0);
              $isClosed = in_array($counterState, ['closed', 'inactive', 'maintenance'], true);
              $isBusy = ! $isClosed && ($counterState === 'busy' || $activeCount >= 5);
              $badgeClass = $isClosed ? 'counter-closed' : ($isBusy ? 'counter-busy' : 'counter-active');
              $badgeLabel = $isClosed ? ucfirst($counterState) : ($isBusy ? 'Busy' : 'Active');
            @endphp
            <a href="{{ route('counter.dashboard', $counter) }}" class="counter-item" style="text-decoration: none;">
              <div class="counter-info">
                <h4>{{ $counter->name }}</h4>
                <p>
                  @if($isClosed)
                    Paused{{ $counter->location ? ' • '.$counter->location : '' }}
                  @else
                    {{ $activeCount }} active {{ $activeCount === 1 ? 'order' : 'orders' }} in queue
                  @endif
                </p>
              </div>
              <span class="counter-status-badge {{ $badgeClass }}">{{ $badgeLabel }}</span>
            </a>
          @empty
            <p style="font-size: 0.8rem; color: var(--text-muted);">No counters configured yet. <a href="{{ route('admin.counters.index', ['create' => 1]) }}" style="color: var(--primary);">Add counter</a></p>
          @endforelse
        </div>

        <!-- Real-time Item Availability Toggles -->
        <div class="side-widget">
          <div class="widget-title">
            <span>Live Inventory Availability</span>
            <span style="font-size: 0.75rem; color: var(--text-dim);">Syncs to Student App</span>
          </div>

          @forelse($stockMenuItems->take(5) as $stockItem)
            <div class="stock-item">
              <div class="stock-info">
                <h4>{{ $stockItem->name }}</h4>
                <span id="stockStatus-{{ $stockItem->id }}" style="color: {{ $stockItem->is_available ? 'var(--success)' : 'var(--danger)' }};">
                  {{ $stockItem->is_available ? 'In Stock • ' . $stockItem->formatted_price : 'Sold Out (Disabled)' }}
                </span>
              </div>
              <label class="switch">
                <input
                  type="checkbox"
                  @checked($stockItem->is_available)
                  onchange="toggleStock({{ $stockItem->id }}, @js(route('admin.menu-items.toggle', $stockItem)), @js($stockItem->name), @js($stockItem->formatted_price), this, 'stockStatus-{{ $stockItem->id }}')"
                >
                <span class="slider"></span>
              </label>
            </div>
          @empty
            <p style="font-size: 0.8rem; color: var(--text-muted);">No menu dishes yet. <a href="{{ route('admin.menu-items.index', ['create' => 1]) }}" style="color: var(--primary);">Add dish</a></p>
          @endforelse
        </div>

        <!-- Payment Breakdown & Campus Digital Wallet -->
        <div class="side-widget wallet-card">
          <div class="widget-title" style="margin-bottom: 0.25rem;">
            <span class="wallet-title-text">Campus Digital Wallets</span>
            <a href="{{ route('admin.users.index') }}" class="wallet-audit-link" style="font-size: 0.75rem; text-decoration: none;">Audit &gt;</a>
          </div>
          @php
            $walletCents = (float) ($stats['total_wallet_balance'] ?? 0);
            $walletUsersCount = (int) ($stats['wallet_users'] ?? 0);
          @endphp
          <div class="wallet-stat-big" id="walletTotal" data-base-usd="{{ number_format($walletCents / 100, 2, '.', '') }}">{{ \App\Support\Money::format($walletCents) }}</div>
          <p class="wallet-desc-text">{{ number_format($walletUsersCount) }} active prepaid student {{ $walletUsersCount === 1 ? 'wallet' : 'wallets' }}</p>

          @if(! empty($walletLeaders))
            <div class="wallet-user-list">
              @foreach(array_slice($walletLeaders, 0, 3) as $walletRow)
                <div class="wallet-user-row">
                  <span>{{ $walletRow['name'] ?? 'Student' }}</span>
                  <strong style="font-variant-numeric: tabular-nums;">{{ \App\Support\Money::format($walletRow['balance'] ?? 0) }}</strong>
                </div>
              @endforeach
            </div>
          @endif
        </div>

      </aside>
    </div>

    <!-- VIEW 2: Sales & Daily Analytics (Toggled via Tabs) -->
    <div id="analyticsView" class="analytics-view">
      
      <!-- Hourly Demand / Rush Hour Distribution -->
      <div class="chart-panel">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.5rem;">
          <div>
            <h3 style="font-size: 1rem; font-weight: 600;">Hourly Order Volume & Break Rush Peaks</h3>
            <p style="font-size: 0.775rem; color: var(--text-muted);">Predictive kitchen preparation schedule based on university timetable</p>
          </div>
          <span style="font-size: 0.75rem; background: var(--bg-surface-elevated); padding: 0.25rem 0.6rem; border-radius: 4px; border: 1px solid var(--border-subtle);">Today: {{ now()->format('M j, Y') }}</span>
        </div>

        <!-- SVG Bar Chart -->
        <div class="chart-container">
          <svg viewBox="0 0 700 220" style="width: 100%; height: 100%;">
            <line x1="40" y1="180" x2="680" y2="180" stroke="var(--border-hairline)" stroke-width="1"/>
            <line x1="40" y1="120" x2="680" y2="120" stroke="var(--border-hairline)" stroke-width="1" stroke-dasharray="4"/>
            <line x1="40" y1="60" x2="680" y2="60" stroke="var(--border-hairline)" stroke-width="1" stroke-dasharray="4"/>
            
            <text x="15" y="185" fill="var(--text-dim)" font-size="11">0</text>
            <text x="15" y="125" fill="var(--text-dim)" font-size="11">30</text>
            <text x="15" y="65" fill="var(--text-dim)" font-size="11">60</text>

            <rect x="55" y="155" width="35" height="25" rx="6" fill="#4f46e5" opacity="0.55"/>
            <text x="65" y="200" fill="var(--text-dim)" font-size="11">7 AM</text>

            <rect x="110" y="130" width="35" height="50" rx="6" fill="#4f46e5" opacity="0.7"/>
            <text x="120" y="200" fill="var(--text-dim)" font-size="11">8 AM</text>

            <!-- 9:30 AM Morning Break -->
            <rect x="165" y="80" width="35" height="100" rx="6" fill="#6366f1"/>
            <text x="174" y="70" fill="var(--color-indigo-soft)" font-size="11" font-weight="bold">48</text>
            <text x="168" y="200" fill="var(--text-dim)" font-size="11">10 AM</text>

            <rect x="220" y="100" width="35" height="80" rx="6" fill="#6366f1"/>
            <text x="225" y="200" fill="var(--text-dim)" font-size="11">11 AM</text>

            <!-- 11:30 - 12:30 PM (Main Lunch Rush) -->
            <rect x="275" y="30" width="45" height="150" rx="8" fill="url(#rushGrad)"/>
            <text x="288" y="22" fill="var(--info-fg)" font-size="12" font-weight="bold">72</text>
            <text x="282" y="200" fill="var(--info-fg)" font-size="11" font-weight="bold">12 PM</text>

            <rect x="340" y="85" width="35" height="95" rx="6" fill="#6366f1"/>
            <text x="348" y="200" fill="var(--text-dim)" font-size="11">1 PM</text>

            <rect x="395" y="140" width="35" height="40" rx="6" fill="#4f46e5" opacity="0.55"/>
            <text x="402" y="200" fill="var(--text-dim)" font-size="11">2 PM</text>

            <!-- 3:30 PM Afternoon Break -->
            <rect x="450" y="90" width="35" height="90" rx="6" fill="#6366f1"/>
            <text x="458" y="80" fill="var(--color-indigo-soft)" font-size="11" font-weight="bold">42</text>
            <text x="458" y="200" fill="var(--text-dim)" font-size="11">3 PM</text>

            <rect x="505" y="130" width="35" height="50" rx="6" fill="#4f46e5" opacity="0.55"/>
            <text x="512" y="200" fill="var(--text-dim)" font-size="11">4 PM</text>

            <!-- 5:00 PM Evening Rush -->
            <rect x="560" y="70" width="40" height="110" rx="6" fill="#6366f1"/>
            <text x="572" y="60" fill="var(--color-indigo-soft)" font-size="11" font-weight="bold">52</text>
            <text x="568" y="200" fill="var(--text-dim)" font-size="11">5 PM</text>

            <defs>
              <linearGradient id="rushGrad" x1="0" y1="0" x2="0" y2="1">
                <stop offset="0%" stop-color="#06b6d4"/>
                <stop offset="100%" stop-color="#6366f1"/>
              </linearGradient>
            </defs>
          </svg>
        </div>
      </div>

      <!-- Top Selling Items Ranking -->
      <div class="chart-panel">
        <div style="display: flex; align-items: center; justify-content: space-between; gap: 0.75rem; padding-bottom: 0.75rem; margin-bottom: 0.75rem; border-bottom: 1px solid var(--border-subtle, rgba(148,163,184,0.16));">
          <div style="display: flex; align-items: center; gap: 0.75rem; min-width: 0;">
            <span class="w-9 h-9 rounded-xl border bg-amber-500/12 border-amber-500/20 text-amber-600 dark:text-amber-300 inline-flex items-center justify-center shrink-0">
              <svg class="w-4.5 h-4.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M5 3v4M3 5h4M6 17v4m-2-2h4m5-16l2.286 6.857L21 12l-5.714 2.143L13 21l-2.286-6.857L5 12l5.714-2.143L13 3z"/></svg>
            </span>
            <div>
              <h3 style="font-size: 0.95rem; font-weight: 700; color: var(--text-main); margin: 0;">Top Selling Campus Dishes</h3>
              <p style="font-size: 0.75rem; color: var(--text-dim); margin: 0;">Highest demand items during today's service</p>
            </div>
          </div>
          <span class="text-[11px] font-semibold px-2.5 py-1 rounded-full bg-black/5 dark:bg-white/6 shrink-0" style="color: var(--text-dim);">Live Ranking</span>
        </div>

        <div class="table-responsive cafe-table-scroll cafe-scroll">
          <table>
            <thead>
              <tr>
                <th>Item</th>
                <th>Category</th>
                <th>Qty</th>
                <th>Revenue</th>
              </tr>
            </thead>
            <tbody>
              <tr>
                <td><strong>Mineral Water</strong></td>
                <td><span class="status-badge status-tone-indigo">Beverage</span></td>
                <td>145</td>
                <td class="table-price" data-base="72.50">$72.50</td>
              </tr>
              <tr>
                <td><strong>Grilled Pork Rice</strong></td>
                <td><span class="status-badge status-tone-emerald">Hot Rice</span></td>
                <td>98</td>
                <td class="table-price" data-base="245.00">$245.00</td>
              </tr>
              <tr>
                <td><strong>Iced Coffee (Cafe)</strong></td>
                <td><span class="status-badge status-tone-cyan">Beverage</span></td>
                <td>92</td>
                <td class="table-price" data-base="138.00">$138.00</td>
              </tr>
              <tr>
                <td><strong>Fried Rice Noodles</strong></td>
                <td><span class="status-badge status-tone-amber">Noodles</span></td>
                <td>74</td>
                <td class="table-price" data-base="185.00">$185.00</td>
              </tr>
              <tr>
                <td><strong>Mango Sticky Rice</strong></td>
                <td><span class="status-badge status-tone-rose">Dessert</span></td>
                <td>46</td>
                <td class="table-price" data-base="115.00">$115.00</td>
              </tr>
            </tbody>
          </table>
        </div>

      </div>

    </div>

  </div>

  <script>
    let activeCurrency = 'USD';
    const KHR_RATE = 4100;

    // Currency Switcher
    function setCurrency(curr) {
      activeCurrency = curr;
      document.getElementById('currUSD').classList.toggle('active', curr === 'USD');
      document.getElementById('currKHR').classList.toggle('active', curr === 'KHR');

      // Update Revenue KPI using real backend USD value
      const revVal = document.getElementById('kpiRevenueVal');
      const subRev = document.getElementById('kpiSubRev');
      const walletTotal = document.getElementById('walletTotal');
      const baseUsd = revVal ? parseFloat(revVal.dataset.baseUsd || '0') : 0;
      const baseUsdFormatted = '$' + baseUsd.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
      const baseKhrFormatted = Math.round(baseUsd * KHR_RATE).toLocaleString('en-US') + ' ៛';

      if (curr === 'KHR') {
        if (revVal) revVal.textContent = baseKhrFormatted;
        if (subRev) subRev.textContent = '≈ ' + baseUsdFormatted + ' USD';
        if (walletTotal) {
          const walletBase = parseFloat(walletTotal.dataset.baseUsd || '5119.75');
          walletTotal.textContent = Math.round(walletBase * KHR_RATE).toLocaleString('en-US') + ' ៛';
        }
      } else {
        if (revVal) revVal.textContent = baseUsdFormatted;
        if (subRev) subRev.textContent = '≈ ' + baseKhrFormatted;
        if (walletTotal) {
          const walletBase = parseFloat(walletTotal.dataset.baseUsd || '5119.75');
          walletTotal.textContent = '$' + walletBase.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        }
      }

      // Update Order Totals
      document.querySelectorAll('.order-total').forEach(el => {
        const base = parseFloat(el.getAttribute('data-base') || '0');
        if (curr === 'KHR') {
          el.textContent = Math.round(base * KHR_RATE).toLocaleString('en-US') + ' ៛';
        } else {
          el.textContent = '$' + base.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        }
      });

      // Update Table Prices
      document.querySelectorAll('.table-price').forEach(el => {
        const base = parseFloat(el.getAttribute('data-base') || '0');
        if (curr === 'KHR') {
          el.textContent = Math.round(base * KHR_RATE).toLocaleString('en-US') + ' ៛';
        } else {
          el.textContent = '$' + base.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        }
      });

      showToast(`Switched currency display to ${curr}`);
    }

    // Toggle Kiosk TV Mode
    function toggleKioskMode() {
      const modal = document.getElementById('kioskModal');
      const isVisible = modal.style.display === 'flex';
      modal.style.display = isVisible ? 'none' : 'flex';
    }

    // View Switcher (Live Ops vs Analytics)
    function switchView(viewName) {
      const liveView = document.getElementById('liveView');
      const analyticsView = document.getElementById('analyticsView');
      const tabLiveBtn = document.getElementById('tabLiveBtn');
      const tabAnalyticsBtn = document.getElementById('tabAnalyticsBtn');
      const filterWrap = document.getElementById('cmdFilterSection');

      if (viewName === 'live') {
        liveView.style.display = 'grid';
        analyticsView.style.display = 'none';
        tabLiveBtn.classList.add('active');
        tabAnalyticsBtn.classList.remove('active');
        if (filterWrap) filterWrap.classList.remove('hidden');
      } else {
        liveView.style.display = 'none';
        analyticsView.style.display = 'grid';
        tabLiveBtn.classList.remove('active');
        tabAnalyticsBtn.classList.add('active');
        if (filterWrap) filterWrap.classList.add('hidden');
      }
    }

    // Combined Multi-Criteria Queue Filter Engine
    let currentPage = 1;
    let currentStatus = 'all';
    let currentBatchDish = '';
    let currentPaymentFilter = 'all';
    let currentMinCents = null;
    let currentMaxCents = null;
    let currentNotesOnly = 'all';
    const ITEMS_PER_PAGE = 7;

    function matchesOrderCard(card, criteria) {
      const status = card.getAttribute('data-status');
      const id = (card.getAttribute('data-id') || '').toLowerCase();
      const ref = (card.getAttribute('data-ref') || '').toLowerCase();
      const name = (card.getAttribute('data-name') || '').toLowerCase();
      const counter = (card.getAttribute('data-counter') || '').toLowerCase();
      const slot = card.getAttribute('data-slot') || 'asap';
      const payment = card.getAttribute('data-payment') || 'wallet';
      const hasNotes = card.getAttribute('data-has-notes') === '1';
      const priceCents = parseInt(card.getAttribute('data-price') || '0', 10);
      const items = (card.getAttribute('data-items') || '').toLowerCase();

      return (criteria.status === 'all' || status === criteria.status)
        && (criteria.counter === 'all' || counter === criteria.counter)
        && (criteria.slot === 'all' || slot === criteria.slot)
        && (criteria.payment === 'all' || payment === criteria.payment)
        && (criteria.minCents === null || priceCents >= criteria.minCents)
        && (criteria.maxCents === null || priceCents <= criteria.maxCents)
        && (criteria.notes === 'all' || (criteria.notes === 'yes' && hasNotes))
        && (!criteria.batch || items.includes(criteria.batch))
        && (!criteria.query || id.includes(criteria.query) || ref.includes(criteria.query) || name.includes(criteria.query) || counter.includes(criteria.query) || items.includes(criteria.query));
    }

    function escapeChipHtml(str) {
      return String(str)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;');
    }

    function clearSingleDashboardFilter(key) {
      if (key === 'search') {
        const el = document.getElementById('orderSearchInput');
        if (el) el.value = '';
      } else if (key === 'status') {
        currentStatus = 'all';
        const el = document.getElementById('statusFilterSelect');
        if (el) el.value = 'all';
        document.querySelectorAll('.status-filters .filter-chip').forEach(c => {
          c.classList.toggle('active', c.getAttribute('data-status-filter') === 'all');
        });
      } else if (key === 'counter') {
        const el = document.getElementById('counterFilterSelect');
        if (el) el.value = 'all';
      } else if (key === 'slot') {
        const el = document.getElementById('slotFilterSelect');
        if (el) el.value = 'all';
      } else if (key === 'payment') {
        currentPaymentFilter = 'all';
      } else if (key === 'min') {
        currentMinCents = null;
      } else if (key === 'max') {
        currentMaxCents = null;
      } else if (key === 'notes') {
        currentNotesOnly = 'all';
      } else if (key === 'batch') {
        currentBatchDish = '';
        document.querySelectorAll('.batch-item[data-batch-dish]').forEach(el => el.classList.remove('is-active'));
      }
      currentPage = 1;
      applyFilters();
    }

    function renderDashboardActiveChips(criteria, visibleCount, totalCount) {
      const bar = document.getElementById('activeFilterChipsBar');
      const list = document.getElementById('activeFilterChipsList');
      const matchText = document.getElementById('activeFilterMatchText');
      if (!bar || !list) return;

      const chips = [];
      if (criteria.query) chips.push({ key: 'search', label: 'Search', value: `"${criteria.rawQuery}"` });
      if (criteria.status !== 'all') {
        const statusLabels = { pending: 'Pending', preparing: 'In Prep', ready: 'Ready', completed: 'History' };
        chips.push({ key: 'status', label: 'Status', value: statusLabels[criteria.status] || criteria.status });
      }
      if (criteria.counter !== 'all') {
        const sel = document.getElementById('counterFilterSelect');
        const txt = sel && sel.selectedIndex >= 0 ? sel.options[sel.selectedIndex].text : criteria.counter;
        chips.push({ key: 'counter', label: 'Counter', value: txt });
      }
      if (criteria.slot !== 'all') {
        chips.push({ key: 'slot', label: 'Slot', value: criteria.slot === 'asap' ? 'ASAP' : criteria.slot });
      }
      if (criteria.payment !== 'all') {
        chips.push({ key: 'payment', label: 'Payment', value: criteria.payment === 'wallet' ? 'Campus Wallet' : 'KHQR / Cash' });
      }
      if (criteria.minCents !== null) {
        chips.push({ key: 'min', label: 'Min', value: `$${(criteria.minCents / 100).toFixed(2)}` });
      }
      if (criteria.maxCents !== null) {
        chips.push({ key: 'max', label: 'Max', value: `$${(criteria.maxCents / 100).toFixed(2)}` });
      }
      if (criteria.notes === 'yes') {
        chips.push({ key: 'notes', label: 'Notes', value: 'Has Kitchen Notes' });
      }
      if (criteria.batch) {
        chips.push({ key: 'batch', label: 'Dish', value: criteria.batch });
      }

      if (chips.length === 0) {
        bar.classList.add('hidden');
        list.innerHTML = '';
        return;
      }

      list.innerHTML = `<span class="text-[11px] font-semibold uppercase tracking-wider mr-1" style="color: var(--color-muted)">Active (${chips.length}):</span>` +
        chips.map(ch => `
          <button type="button" class="saas-active-chip" onclick="clearSingleDashboardFilter('${ch.key}')" title="Remove ${escapeChipHtml(ch.label)} filter">
            <span class="saas-active-chip-key">${escapeChipHtml(ch.label)}:</span>
            <span>${escapeChipHtml(ch.value)}</span>
            <span class="saas-active-chip-x" aria-hidden="true">
              <svg style="width: 10px; height: 10px;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/>
              </svg>
            </span>
          </button>
        `).join('');

      if (matchText) {
        matchText.innerHTML = `<strong style="color: var(--color-text)">${visibleCount}</strong> of ${totalCount} matching`;
      }
      bar.classList.remove('hidden');
    }

    function applyFilters() {
      const rawQuery = (document.getElementById('orderSearchInput')?.value || '').trim();
      const query = rawQuery.toLowerCase();
      const counterFilter = (document.getElementById('counterFilterSelect')?.value || 'all').toLowerCase();
      const slotFilter = document.getElementById('slotFilterSelect')?.value || 'all';
      const cards = Array.from(document.querySelectorAll('.order-card'));
      let visibleCards = [];

      const searchClearBtn = document.getElementById('orderSearchClearBtn');
      if (searchClearBtn) {
        searchClearBtn.classList.toggle('hidden', rawQuery.length === 0);
      }

      const criteria = {
        rawQuery,
        query,
        status: currentStatus,
        counter: counterFilter,
        slot: slotFilter,
        payment: currentPaymentFilter,
        minCents: currentMinCents,
        maxCents: currentMaxCents,
        notes: currentNotesOnly,
        batch: currentBatchDish,
      };

      cards.forEach(card => {
        if (matchesOrderCard(card, criteria)) {
          visibleCards.push(card);
        } else {
          card.style.display = 'none';
        }
      });

      const emptyBox = document.getElementById('queueEmptyFilter');
      if (emptyBox) {
        emptyBox.classList.toggle('hidden', visibleCards.length > 0);
      }

      const advCount =
        (currentPaymentFilter !== 'all' ? 1 : 0) +
        (currentMinCents !== null ? 1 : 0) +
        (currentMaxCents !== null ? 1 : 0) +
        (currentNotesOnly !== 'all' ? 1 : 0);

      const moreBadge = document.getElementById('moreFiltersBadge');
      const moreBtn = document.getElementById('moreFiltersBtn');
      if (moreBadge) {
        moreBadge.textContent = advCount;
        moreBadge.classList.toggle('hidden', advCount === 0);
      }
      if (moreBtn) {
        moreBtn.classList.toggle('active', advCount > 0);
      }

      const activeFiltersCount =
        (currentStatus !== 'all' ? 1 : 0) +
        (counterFilter !== 'all' ? 1 : 0) +
        (slotFilter !== 'all' ? 1 : 0) +
        (currentBatchDish ? 1 : 0) +
        (query ? 1 : 0) +
        advCount;

      const summary = document.getElementById('queueFilterSummary');
      if (summary) {
        summary.textContent = activeFiltersCount > 0
          ? `${visibleCards.length} matching (${activeFiltersCount} active)`
          : `All ${cards.length} tickets`;
      }

      const clearBtn = document.getElementById('queueClearAllBtn');
      if (clearBtn) {
        clearBtn.classList.toggle('hidden', activeFiltersCount === 0);
        clearBtn.classList.toggle('inline-flex', activeFiltersCount > 0);
      }

      renderDashboardActiveChips(criteria, visibleCards.length, cards.length);
      paginateOrders(visibleCards);
    }

    function filterBatchDish(dishName, btnEl) {
      const normalized = (dishName || '').toLowerCase();
      currentBatchDish = currentBatchDish === normalized ? '' : normalized;

      document.querySelectorAll('.batch-item[data-batch-dish]').forEach(el => {
        el.classList.toggle('is-active', el.getAttribute('data-batch-dish') === currentBatchDish);
      });

      currentPage = 1;
      applyFilters();
    }

    function openMoreFiltersDrawer() {
      const backdrop = document.getElementById('moreFiltersDrawer');
      const panel = document.getElementById('moreFiltersDrawerPanel');
      if (!backdrop || !panel) return;

      const advStatus = document.getElementById('advStatusSelect');
      const advCounter = document.getElementById('advCounterSelect');
      const advSlot = document.getElementById('advSlotSelect');
      const advPayment = document.getElementById('advPaymentSelect');
      const advMin = document.getElementById('advMinAmount');
      const advMax = document.getElementById('advMaxAmount');
      const advNotes = document.getElementById('advNotesSelect');

      if (advStatus) advStatus.value = currentStatus;
      if (advCounter) advCounter.value = document.getElementById('counterFilterSelect')?.value || 'all';
      if (advSlot) advSlot.value = document.getElementById('slotFilterSelect')?.value || 'all';
      if (advPayment) advPayment.value = currentPaymentFilter;
      if (advMin) advMin.value = currentMinCents !== null ? (currentMinCents / 100).toFixed(2) : '';
      if (advMax) advMax.value = currentMaxCents !== null ? (currentMaxCents / 100).toFixed(2) : '';
      if (advNotes) advNotes.value = currentNotesOnly;

      backdrop.classList.remove('hidden');
      document.body.style.overflow = 'hidden';
      previewDrawerMatches();
      requestAnimationFrame(() => panel.classList.add('is-open'));
    }

    function previewDrawerMatches() {
      const advMinRaw = (document.getElementById('advMinAmount')?.value || '').trim();
      const advMaxRaw = (document.getElementById('advMaxAmount')?.value || '').trim();
      const query = (document.getElementById('orderSearchInput')?.value || '').toLowerCase().trim();

      const previewCriteria = {
        query,
        status: document.getElementById('advStatusSelect')?.value || 'all',
        counter: (document.getElementById('advCounterSelect')?.value || 'all').toLowerCase(),
        slot: document.getElementById('advSlotSelect')?.value || 'all',
        payment: document.getElementById('advPaymentSelect')?.value || 'all',
        minCents: advMinRaw !== '' && !isNaN(parseFloat(advMinRaw)) ? Math.round(parseFloat(advMinRaw) * 100) : null,
        maxCents: advMaxRaw !== '' && !isNaN(parseFloat(advMaxRaw)) ? Math.round(parseFloat(advMaxRaw) * 100) : null,
        notes: document.getElementById('advNotesSelect')?.value || 'all',
        batch: currentBatchDish,
      };

      const matched = Array.from(document.querySelectorAll('.order-card'))
        .filter(card => matchesOrderCard(card, previewCriteria))
        .length;

      const applyBtn = document.getElementById('advApplyBtn');
      if (applyBtn) {
        applyBtn.textContent = `Apply Filters (${matched} matching)`;
      }
    }

    function closeMoreFiltersDrawer() {
      const backdrop = document.getElementById('moreFiltersDrawer');
      const panel = document.getElementById('moreFiltersDrawerPanel');
      if (!backdrop || !panel) return;
      panel.classList.remove('is-open');
      document.body.style.overflow = '';
      setTimeout(() => backdrop.classList.add('hidden'), 200);
    }

    function applyAdvancedFilters() {
      const advStatus = document.getElementById('advStatusSelect')?.value || 'all';
      const advCounter = document.getElementById('advCounterSelect')?.value || 'all';
      const advSlot = document.getElementById('advSlotSelect')?.value || 'all';
      const advPayment = document.getElementById('advPaymentSelect')?.value || 'all';
      const advMinRaw = (document.getElementById('advMinAmount')?.value || '').trim();
      const advMaxRaw = (document.getElementById('advMaxAmount')?.value || '').trim();
      const advNotes = document.getElementById('advNotesSelect')?.value || 'all';

      currentStatus = advStatus;
      const statusEl = document.getElementById('statusFilterSelect');
      if (statusEl) statusEl.value = advStatus;

      const counterEl = document.getElementById('counterFilterSelect');
      if (counterEl) counterEl.value = advCounter;

      const slotEl = document.getElementById('slotFilterSelect');
      if (slotEl) slotEl.value = advSlot;

      document.querySelectorAll('.status-filters .filter-chip').forEach(el => {
        el.classList.toggle('active', el.getAttribute('data-status-filter') === currentStatus);
      });

      currentPaymentFilter = advPayment;
      currentMinCents = advMinRaw !== '' && !isNaN(parseFloat(advMinRaw)) ? Math.round(parseFloat(advMinRaw) * 100) : null;
      currentMaxCents = advMaxRaw !== '' && !isNaN(parseFloat(advMaxRaw)) ? Math.round(parseFloat(advMaxRaw) * 100) : null;
      currentNotesOnly = advNotes;

      currentPage = 1;
      applyFilters();
      closeMoreFiltersDrawer();
    }

    function syncStatusFromDropdown(status) {
      currentStatus = status || 'all';
      currentPage = 1;
      document.querySelectorAll('.status-filters .filter-chip').forEach(el => {
        el.classList.toggle('active', el.getAttribute('data-status-filter') === currentStatus);
      });
      applyFilters();
    }

    function resetAllQueueFilters() {
      currentStatus = 'all';
      currentBatchDish = '';
      currentPaymentFilter = 'all';
      currentMinCents = null;
      currentMaxCents = null;
      currentNotesOnly = 'all';
      currentPage = 1;

      ['orderSearchInput', 'advMinAmount', 'advMaxAmount'].forEach(id => {
        const el = document.getElementById(id);
        if (el) el.value = '';
      });

      ['statusFilterSelect', 'counterFilterSelect', 'slotFilterSelect', 'advStatusSelect', 'advCounterSelect', 'advSlotSelect', 'advPaymentSelect', 'advNotesSelect'].forEach(id => {
        const el = document.getElementById(id);
        if (el) el.value = 'all';
      });

      document.querySelectorAll('.status-filters .filter-chip').forEach(el => {
        el.classList.toggle('active', el.getAttribute('data-status-filter') === 'all');
      });

      document.querySelectorAll('.batch-item[data-batch-dish]').forEach(el => el.classList.remove('is-active'));

      applyFilters();
    }

    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape') closeMoreFiltersDrawer();
    });

    function paginateOrders(visibleCards) {
      const total = visibleCards.length;
      document.getElementById('totalVisible').textContent = total;
      
      const totalPages = Math.ceil(total / ITEMS_PER_PAGE) || 1;
      if (currentPage > totalPages) currentPage = totalPages;
      if (currentPage < 1) currentPage = 1;

      const startIndex = (currentPage - 1) * ITEMS_PER_PAGE;
      const endIndex = Math.min(startIndex + ITEMS_PER_PAGE, total);

      visibleCards.forEach((card, index) => {
        if (index >= startIndex && index < endIndex) {
          card.style.display = 'flex';
          // Smooth animation trigger
          card.style.opacity = '0';
          card.style.transform = 'translateY(10px)';
          setTimeout(() => {
              card.style.opacity = '1';
              card.style.transform = 'translateY(0)';
          }, (index - startIndex) * 30);
        } else {
          card.style.display = 'none';
        }
      });

      document.getElementById('pageStart').textContent = total === 0 ? 0 : startIndex + 1;
      document.getElementById('pageEnd').textContent = endIndex;

      const wrapEl = document.getElementById('dashboardPaginationWrap');
      if (wrapEl) {
        wrapEl.classList.toggle('hidden', total === 0);
      }

      const prevBtn = document.getElementById('prevBtn');
      const nextBtn = document.getElementById('nextBtn');
      const isFirst = currentPage <= 1;
      const isLast = currentPage >= totalPages;

      if (prevBtn) {
        prevBtn.disabled = isFirst;
        prevBtn.classList.toggle('is-disabled', isFirst);
      }
      if (nextBtn) {
        nextBtn.disabled = isLast;
        nextBtn.classList.toggle('is-disabled', isLast);
      }

      renderPageNumbers(totalPages);
    }

    function renderPageNumbers(totalPages) {
      const container = document.getElementById('pageNumbers');
      if (!container) return;
      container.innerHTML = '';

      let entries = [];
      if (totalPages <= 7) {
        for (let i = 1; i <= totalPages; i++) entries.push(i);
      } else if (currentPage <= 3) {
        entries = [1, 2, 3, 4, 5, '...', totalPages];
      } else if (currentPage >= totalPages - 2) {
        entries = [1, '...', totalPages - 4, totalPages - 3, totalPages - 2, totalPages - 1, totalPages];
      } else {
        entries = [1, '...', currentPage - 1, currentPage, currentPage + 1, '...', totalPages];
      }

      entries.forEach((entry) => {
        if (entry === '...') {
          const dots = document.createElement('span');
          dots.className = 'cafe-page-dots';
          dots.setAttribute('aria-hidden', 'true');
          dots.textContent = '...';
          container.appendChild(dots);
          return;
        }

        const btn = document.createElement('button');
        btn.type = 'button';
        btn.textContent = entry;
        btn.className = 'cafe-page-num' + (entry === currentPage ? ' is-active' : '');
        btn.setAttribute('aria-label', `Go to page ${entry}`);
        if (entry === currentPage) {
          btn.setAttribute('aria-current', 'page');
        }
        btn.onclick = () => { currentPage = entry; applyFilters(); };
        container.appendChild(btn);
      });
    }

    function prevPage() {
      if (currentPage > 1) { currentPage--; applyFilters(); }
    }

    function nextPage() {
      const totalPages = Math.ceil((parseInt(document.getElementById('totalVisible')?.textContent || '0', 10) || 0) / ITEMS_PER_PAGE) || 1;
      if (currentPage < totalPages) {
        currentPage++;
        applyFilters();
      }
    }

    function filterStatus(status, btnElement) {
      document.querySelectorAll('.status-filters .filter-chip').forEach(el => el.classList.remove('active'));
      if (btnElement) btnElement.classList.add('active');
      const statusSelect = document.getElementById('statusFilterSelect');
      if (statusSelect) statusSelect.value = status;
      currentStatus = status;
      currentPage = 1;
      applyFilters();
    }

    // Call on load to setup pagination initially
    document.addEventListener('DOMContentLoaded', () => {
        applyFilters();
    });

    function getCsrfToken() {
      return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '{{ csrf_token() }}';
    }

    async function advanceOrderStatus(orderId, newStatus) {
      const card = document.querySelector(`.order-card[data-id="${orderId}"]`);
      if (!card) return;

      const orderRef = card.getAttribute('data-ref') || orderId;

      if (newStatus === 'cancelled') {
        const confirmed = window.CampusConfirm
          ? await window.CampusConfirm.open({
              title: 'Cancel Order & Refund Wallet',
              eyebrow: 'Order Cancellation',
              tone: 'warning',
              itemLabel: 'Order',
              item: `#${orderRef}`,
              message: 'This will cancel the active kitchen order and notify the student immediately.',
              impact: 'If paid via Campus Wallet, the full amount will be refunded automatically. Cancelled orders cannot be reopened.',
              confirmLabel: 'Cancel Order',
              cancelLabel: 'Keep Order',
            })
          : true;
        if (!confirmed) return;
      }

      const buttons = card.querySelectorAll('.order-actions button');
      buttons.forEach(b => { b.disabled = true; });

      fetch(`/admin/orders/${orderId}/status`, {
          method: 'PUT',
          headers: {
              'Content-Type': 'application/json',
              'X-CSRF-TOKEN': getCsrfToken(),
              'Accept': 'application/json'
          },
          body: JSON.stringify({ status: newStatus })
      }).then(async r => {
          const data = await r.json().catch(() => ({}));
          if (!r.ok || !data.success) {
              showToast(data.message || 'Failed to update order status', { variant: 'error', title: 'Update Failed' });
              buttons.forEach(b => { b.disabled = false; });
              return;
          }

          const actionsDiv = card.querySelector('.order-actions');
          const badge = card.querySelector('.badge');
          const slot = card.querySelector('.pickup-slot');

          if (newStatus === 'preparing') {
            card.setAttribute('data-status', 'preparing');
            card.className = 'order-card status-preparing';
            badge.className = 'badge badge-preparing';
            badge.textContent = 'Cooking';
            actionsDiv.innerHTML = `<button class="btn btn-secondary btn-sm" style="background: var(--success-light); color: var(--success-fg); border-color: var(--color-completed-line);" onclick="advanceOrderStatus(${orderId}, 'ready')">Mark Ready</button>`;
            showToast(`Order #${orderRef} moved to Preparation`);
          } else if (newStatus === 'ready') {
            card.setAttribute('data-status', 'ready');
            card.className = 'order-card status-ready';
            badge.className = 'badge badge-ready';
            badge.textContent = 'Ready';
            if (slot) {
              slot.className = 'pickup-slot slot-ready';
              slot.textContent = 'Ready at Counter';
            }
            actionsDiv.innerHTML = `<button class="btn btn-secondary btn-sm" onclick="advanceOrderStatus(${orderId}, 'completed')">Hand Over</button>`;
            showToast(`Order #${orderRef} ready! Student app & Pickup Board notified.`);
          } else if (newStatus === 'completed') {
            card.setAttribute('data-status', 'completed');
            card.className = 'order-card status-completed';
            card.style.opacity = '0.5';
            if (slot) {
              slot.className = 'pickup-slot slot-normal';
              slot.textContent = 'Picked Up';
            }
            actionsDiv.innerHTML = `<span style="font-size: 0.75rem; color: var(--text-dim);">Completed</span>`;
            badge.className = 'badge badge-completed';
            badge.textContent = 'Completed';
            showToast(`Order #${orderRef} handed over & settled`);
          } else if (newStatus === 'cancelled') {
            card.setAttribute('data-status', 'completed');
            card.className = 'order-card status-completed';
            card.style.opacity = '0.5';
            actionsDiv.innerHTML = `<span style="font-size: 0.75rem; color: var(--text-dim);">Cancelled</span>`;
            badge.className = 'badge badge-completed';
            badge.textContent = 'Cancelled';
            showToast(`Order #${orderRef} cancelled & refunded to wallet`);
          }

          updateCounts();
          updateKioskCards();
          applyFilters();
      }).catch(err => {
          console.error(err);
          showToast('Network error while updating order', { variant: 'error', title: 'Network Error' });
          buttons.forEach(b => { b.disabled = false; });
      });
    }

    // Update Kiosk Board Numbers from real active order cards
    function updateKioskCards() {
      const prepGrid = document.getElementById('kioskPrepGrid');
      const readyGrid = document.getElementById('kioskReadyGrid');
      if (!prepGrid || !readyGrid) return;

      prepGrid.innerHTML = '';
      readyGrid.innerHTML = '';

      const prepCards = document.querySelectorAll('.order-card[data-status="preparing"]');
      const readyCards = document.querySelectorAll('.order-card[data-status="ready"]');

      if (prepCards.length === 0) {
        prepGrid.innerHTML = '<span style="font-size: 0.9rem; color: var(--text-muted);">No orders currently preparing</span>';
      } else {
        prepCards.forEach(card => {
          const ref = card.getAttribute('data-ref') || card.getAttribute('data-id');
          prepGrid.innerHTML += `<div class="kiosk-number-card kiosk-preparing">#${ref}</div>`;
        });
      }

      if (readyCards.length === 0) {
        readyGrid.innerHTML = '<span style="font-size: 0.9rem; color: var(--text-muted);">No orders waiting pickup</span>';
      } else {
        readyCards.forEach(card => {
          const ref = card.getAttribute('data-ref') || card.getAttribute('data-id');
          readyGrid.innerHTML += `<div class="kiosk-number-card kiosk-ready">#${ref}</div>`;
        });
      }
    }

    // Update Counter Counts
    function updateCounts() {
      const pending = document.querySelectorAll('.order-card[data-status="pending"]').length;
      const preparing = document.querySelectorAll('.order-card[data-status="preparing"]').length;
      const ready = document.querySelectorAll('.order-card[data-status="ready"]').length;
      const total = pending + preparing + ready;

      const elCountPending = document.getElementById('countPending');
      const elCountPreparing = document.getElementById('countPreparing');
      const elCountReady = document.getElementById('countReady');
      const elCountAll = document.getElementById('countAll');
      const elLiveBadge = document.getElementById('liveCountBadge');
      const elKpiActive = document.getElementById('kpiActiveOrders');
      const elKpiPending = document.getElementById('kpiPendingNum');
      const elKpiCooking = document.getElementById('kpiCookingNum');
      const elKpiReady = document.getElementById('kpiReadyNum');

      if (elCountPending) elCountPending.textContent = pending;
      if (elCountPreparing) elCountPreparing.textContent = preparing;
      if (elCountReady) elCountReady.textContent = ready;
      if (elCountAll) elCountAll.textContent = total;
      if (elLiveBadge) elLiveBadge.textContent = total;
      if (elKpiActive) elKpiActive.textContent = total;
      if (elKpiPending) elKpiPending.textContent = pending;
      if (elKpiCooking) elKpiCooking.textContent = preparing;
      if (elKpiReady) elKpiReady.textContent = ready;
    }

    // Toggle Menu Item Stock in DB (syncs immediately to Student Menu)
    function toggleStock(itemId, toggleUrl, itemName, formattedPrice, checkbox, statusElemId) {
      const statusElem = document.getElementById(statusElemId);
      const nextChecked = checkbox.checked;
      checkbox.disabled = true;

      fetch(toggleUrl, {
        method: 'POST',
        headers: {
          'X-CSRF-TOKEN': getCsrfToken(),
          'Accept': 'application/json'
        }
      }).then(async r => {
        const data = await r.json().catch(() => ({}));
        if (!r.ok || !data.success) {
          checkbox.checked = !nextChecked;
          showToast(`Unable to update ${itemName}`, { variant: 'error', title: 'Stock Update Failed' });
          return;
        }
        const live = Boolean(data.is_available);
        checkbox.checked = live;
        if (statusElem) {
          statusElem.textContent = live ? `In Stock • ${formattedPrice}` : 'Sold Out (Disabled)';
          statusElem.style.color = live ? 'var(--success)' : 'var(--danger)';
        }
        showToast(`${itemName} ${live ? 'marked In Stock (Live)' : 'marked Sold Out'}`, { variant: 'success', title: 'Stock Updated' });
      }).catch(() => {
        checkbox.checked = !nextChecked;
        showToast(`Network error updating ${itemName}`, { variant: 'error', title: 'Network Error' });
      }).finally(() => {
        checkbox.disabled = false;
      });
    }

    function openGlobalSearch() {
      if (typeof openSearch === 'function') {
        openSearch();
      }
    }
  </script>

  @push('modals')
    <div id="moreFiltersDrawer"
         class="adv-drawer-backdrop hidden"
         role="dialog"
         aria-modal="true"
         aria-labelledby="advDrawerTitle"
         onclick="if (event.target === this) closeMoreFiltersDrawer()">
      <div id="moreFiltersDrawerPanel" class="adv-drawer-panel">
        <div class="adv-drawer-header">
          <div>
            <p class="adv-eyebrow">Advanced Search</p>
            <h3 id="advDrawerTitle" class="adv-title">More Filters</h3>
            <p class="adv-subtitle">Find specific orders and kitchen tickets across campus counters.</p>
          </div>

          <button type="button" class="adv-close-btn" onclick="closeMoreFiltersDrawer()" aria-label="Close filters drawer">
            <svg style="width: 1em; height: 1em;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
          </button>
        </div>

        <div class="adv-drawer-body cafe-scroll" oninput="previewDrawerMatches()" onchange="previewDrawerMatches()">
          <!-- Group 1: Order Details -->
          <div>
            <p class="adv-section-title">Order Details</p>
            <div class="adv-grid-2">
              <div>
                <label for="advStatusSelect" class="adv-field-label">Queue Status</label>
                <select id="advStatusSelect" class="adv-control">
                  <option value="all">All</option>
                  <option value="pending">Pending ({{ $pendingCount }})</option>
                  <option value="preparing">In Prep ({{ $preparingCount }})</option>
                  <option value="ready">Ready ({{ $readyCount }})</option>
                  @if($doneCount > 0)
                    <option value="completed">History ({{ $doneCount }})</option>
                  @endif
                </select>
              </div>

              <div>
                <label for="advCounterSelect" class="adv-field-label">Pickup Counter</label>
                <select id="advCounterSelect" class="adv-control">
                  <option value="all">All</option>
                  @foreach($counterFilterOptions as $cname)
                    <option value="{{ strtolower($cname) }}">{{ $cname }}</option>
                  @endforeach
                </select>
              </div>
            </div>
          </div>

          <!-- Group 2: Pickup & Payment -->
          <div>
            <p class="adv-section-title">Pickup &amp; Payment</p>
            <div class="adv-grid-2">
              <div>
                <label for="advSlotSelect" class="adv-field-label">Break Slot</label>
                <select id="advSlotSelect" class="adv-control">
                  <option value="all">All</option>
                  @foreach($pickupSlotFilterOptions as $slotKey => $slotTitle)
                    <option value="{{ $slotKey }}">{{ $slotTitle }}</option>
                  @endforeach
                </select>
              </div>

              <div>
                <label for="advPaymentSelect" class="adv-field-label">Payment Method</label>
                <select id="advPaymentSelect" class="adv-control">
                  <option value="all">All</option>
                  <option value="wallet">Campus Wallet</option>
                  <option value="cash">KHQR / Cash</option>
                </select>
              </div>
            </div>
          </div>

          <!-- Group 3: Amount Range -->
          <div>
            <p class="adv-section-title">Order Value Range</p>
            <div class="adv-grid-2">
              <div>
                <label for="advMinAmount" class="adv-field-label">Min Total ($)</label>
                <input id="advMinAmount" type="number" step="0.01" min="0" placeholder="0.00" class="adv-control">
              </div>

              <div>
                <label for="advMaxAmount" class="adv-field-label">Max Total ($)</label>
                <input id="advMaxAmount" type="number" step="0.01" min="0" placeholder="Any" class="adv-control">
              </div>
            </div>
          </div>

          <!-- Group 4: Context / Kitchen Notes -->
          <div>
            <p class="adv-section-title">Context</p>
            <div>
              <label for="advNotesSelect" class="adv-field-label">Kitchen Notes Filter</label>
              <select id="advNotesSelect" class="adv-control">
                <option value="all">All</option>
                <option value="yes">Orders with Kitchen Notes Only</option>
              </select>
            </div>
          </div>

          @if($batchPrepItems->isNotEmpty())
            <div>
              <p class="adv-section-title">Active Batch Cook Dishes</p>
              <div class="cmd-chips-row">
                @foreach($batchPrepItems as $batchItem)
                  <button type="button"
                          class="cmd-chip batch-item"
                          data-batch-dish="{{ strtolower($batchItem->name) }}"
                          onclick="filterBatchDish(@js($batchItem->name), this)">
                    {{ $batchItem->name }}: <span class="batch-count">{{ (int) $batchItem->total_qty }}x</span>
                  </button>
                @endforeach
              </div>
            </div>
          @endif
        </div>

        <div class="adv-drawer-footer">
          <button type="button" class="adv-btn-clear" onclick="resetAllQueueFilters(); closeMoreFiltersDrawer();">
            Clear
          </button>
          <button type="button" id="advApplyBtn" class="adv-btn-apply" onclick="applyAdvancedFilters()">
            Apply Filters
          </button>
        </div>
      </div>
    </div>
  @endpush
</x-admin.layouts.app>
