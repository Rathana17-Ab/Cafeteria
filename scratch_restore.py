import re

with open("resources/views/admin/dashboard.blade.php", "r", encoding="utf-8") as f:
    html = f.read()

# Restore suite-nav
suite_nav = """<body>

    <div style="background:#0f1422; border-bottom:1px solid rgba(255,255,255,0.08); padding:0.4rem 1.5rem; font-size:0.75rem; display:flex; align-items:center; justify-content:space-between; color:#94a3b8; flex-wrap:wrap; gap:0.5rem; font-family:-apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;">
      <div style="display:flex; align-items:center; gap:0.5rem;">
        <span style="font-weight:700; color:#fff;">USEA Campus Cafeteria Suite:</span>
        <span style="color:#64748b;">Navigate active system views ➔</span>
      </div>
      <div style="display:flex; align-items:center; gap:0.5rem;">
        <a href="/" style="padding:0.25rem 0.65rem; border-radius:6px; text-decoration:none; color:#94a3b8; background:transparent; font-weight:600; border:1px solid transparent;"><svg style="width: 1.25em; height: 1.25em; display: inline-block; vertical-align: text-bottom; flex-shrink: 0;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg> 1. Student Ordering App</a>
        <a href="#" style="padding:0.25rem 0.65rem; border-radius:6px; text-decoration:none; color:#94a3b8; background:transparent; font-weight:600; border:1px solid transparent;"><svg style="width: 1.25em; height: 1.25em; display: inline-block; vertical-align: text-bottom; flex-shrink: 0;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/></svg> 2. Kitchen / Counter Station</a>
        <a href="{{ route('orders.pickup-board') }}" target="_blank" style="padding:0.25rem 0.65rem; border-radius:6px; text-decoration:none; color:#94a3b8; background:transparent; font-weight:600; border:1px solid transparent;"><svg style="width: 1.25em; height: 1.25em; display: inline-block; vertical-align: text-bottom; flex-shrink: 0;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg> 3. Student TV Pickup Board</a>
        <a href="{{ route('admin.dashboard') }}" style="padding:0.25rem 0.65rem; border-radius:6px; text-decoration:none; color:#a5b4fc; background:rgba(99, 102, 241, 0.2); font-weight:600; border:1px solid rgba(99, 102, 241, 0.4);"><svg style="width: 1.25em; height: 1.25em; display: inline-block; vertical-align: text-bottom; flex-shrink: 0;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg> 4. Admin Operations Hub</a>
      </div>
    </div>
"""

html = html.replace("<body>", suite_nav)

# Remove the extra buttons from header-actions
old_actions = """        <div class="header-actions">

        <!-- Dual Currency Switch (USD / KHR for Cambodia Context) -->
        <div class="currency-switch">
          <button class="currency-btn active" id="currUSD" onclick="setCurrency('USD')">$ USD</button>
          <button class="currency-btn" id="currKHR" onclick="setCurrency('KHR')">៛ Riel</button>
        </div>

        <button class="btn btn-kiosk btn-sm" onclick="toggleKioskMode()"><svg style="width: 1.25em; height: 1.25em; display: inline-block; vertical-align: text-bottom; flex-shrink: 0;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg> Student TV Board</button>
        <button class="btn btn-secondary btn-sm" onclick="simulateNewOrder()">+ Simulate Order</button>
        <button class="btn btn-primary btn-sm" onclick="showToast('+ Add Menu Item opened')">+ Add Dish</button>
      </div>"""

new_actions = """        <div class="header-actions">
        <!-- Dual Currency Switch (USD / KHR for Cambodia Context) -->
        <div class="currency-switch">
          <button class="currency-btn active" id="currUSD" onclick="setCurrency('USD')">$ USD</button>
          <button class="currency-btn" id="currKHR" onclick="setCurrency('KHR')">៛ Riel</button>
        </div>
      </div>"""

if old_actions in html:
    html = html.replace(old_actions, new_actions)
    with open("resources/views/admin/dashboard.blade.php", "w", encoding="utf-8") as f:
        f.write(html)
    print("Changes applied!")
else:
    print("Could not find header actions!")
