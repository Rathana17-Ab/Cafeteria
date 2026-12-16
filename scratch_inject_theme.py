import re

with open("resources/views/admin/dashboard.blade.php", "r", encoding="utf-8") as f:
    html = f.read()

# 1. Restore the CSS that hides the global header
css_to_add = """    <style>
        /* Hide the global admin header so our custom suite-nav and header are the only ones visible */
        header[data-header] { display: none !important; }
        
        /* Remove the max-width and padding constraints from the global layout so our dashboard can go full width */
        main#main-content > div.max-w-7xl { max-width: 100% !important; padding-left: 0 !important; padding-right: 0 !important; }
        main#main-content { padding-top: 0 !important; }
        body { background: var(--bg-main); color: var(--text-main); }
    </style>"""

# Replace the previous fix
html = re.sub(r'    <style>\s*\.admin-content-column {.*?\s*}\s*</style>', css_to_add, html, flags=re.DOTALL)

# 2. Inject the Theme Toggle and Profile into our custom header
# Target:
old_header_actions = """        <div class="header-actions">
        <!-- Dual Currency Switch (USD / KHR for Cambodia Context) -->
        <div class="currency-switch">
          <button class="currency-btn active" id="currUSD" onclick="setCurrency('USD')">$ USD</button>
          <button class="currency-btn" id="currKHR" onclick="setCurrency('KHR')">៛ Riel</button>
        </div>
      </div>"""

new_header_actions = """        <div class="header-actions" style="display: flex; align-items: center; gap: 1rem;">
        <!-- Dual Currency Switch (USD / KHR for Cambodia Context) -->
        <div class="currency-switch">
          <button class="currency-btn active" id="currUSD" onclick="setCurrency('USD')">$ USD</button>
          <button class="currency-btn" id="currKHR" onclick="setCurrency('KHR')">៛ Riel</button>
        </div>
        
        <!-- Theme Toggle -->
        <div class="relative">
            <button id="admin-theme-btn-custom" onclick="toggleThemeMenuCustom()" class="btn btn-secondary btn-sm" style="display: flex; align-items: center; justify-content: center; width: 36px; height: 36px; padding: 0; border-radius: 99px;">
                <svg id="theme-icon-sun-custom" class="w-5 h-5 hidden" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z"/></svg>
                <svg id="theme-icon-moon-custom" class="w-5 h-5 hidden" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z"/></svg>
                <svg id="theme-icon-system-custom" class="w-5 h-5 hidden" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
            </button>
            <div id="admin-theme-menu-custom" class="hidden" style="position: absolute; right: 0; top: calc(100% + 0.5rem); background: var(--bg-surface-elevated); border: 1px solid var(--border-subtle); border-radius: 12px; width: 140px; overflow: hidden; z-index: 1000; box-shadow: 0 10px 25px rgba(0,0,0,0.5);">
                <button onclick="setAdminThemeCustom('light')" style="width: 100%; text-align: left; padding: 0.75rem 1rem; background: transparent; border: none; color: var(--text-main); font-size: 0.9rem; cursor: pointer; display: flex; align-items: center; gap: 0.5rem;" onmouseover="this.style.background='rgba(255,255,255,0.05)'" onmouseout="this.style.background='transparent'">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z"/></svg> Light
                </button>
                <button onclick="setAdminThemeCustom('dark')" style="width: 100%; text-align: left; padding: 0.75rem 1rem; background: transparent; border: none; color: var(--text-main); font-size: 0.9rem; cursor: pointer; display: flex; align-items: center; gap: 0.5rem;" onmouseover="this.style.background='rgba(255,255,255,0.05)'" onmouseout="this.style.background='transparent'">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z"/></svg> Dark
                </button>
                <button onclick="setAdminThemeCustom('system')" style="width: 100%; text-align: left; padding: 0.75rem 1rem; background: transparent; border: none; color: var(--text-main); font-size: 0.9rem; cursor: pointer; display: flex; align-items: center; gap: 0.5rem;" onmouseover="this.style.background='rgba(255,255,255,0.05)'" onmouseout="this.style.background='transparent'">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg> System
                </button>
            </div>
        </div>
      </div>"""

if old_header_actions in html:
    html = html.replace(old_header_actions, new_header_actions)
else:
    print("WARNING: Could not find header actions")

# 3. Inject the Theme JS logic
js_to_add = """
        // Custom Theme Logic for Dashboard
        function toggleThemeMenuCustom(){ const el=document.getElementById('admin-theme-menu-custom'); if(el) el.classList.toggle('hidden'); }
        function updateThemeUICustom(appearance){
            const v = appearance || localStorage.getItem('flux.appearance') || 'system';
            ['theme-icon-sun-custom','theme-icon-moon-custom','theme-icon-system-custom'].forEach(id=>{ const el=document.getElementById(id); if(el) el.classList.add('hidden'); });
            if(v==='light'){ const a=document.getElementById('theme-icon-sun-custom'); if(a) a.classList.remove('hidden'); }
            else if(v==='dark'){ const a=document.getElementById('theme-icon-moon-custom'); if(a) a.classList.remove('hidden'); }
            else { const a=document.getElementById('theme-icon-system-custom'); if(a) a.classList.remove('hidden'); }
        }
        function setAdminThemeCustom(appearance){
            if(window.Flux && window.Flux.applyAppearance){
                window.Flux.applyAppearance(appearance);
            } else {
                if(appearance==='dark'){
                    localStorage.setItem('flux.appearance','dark');
                    document.documentElement.classList.add('dark');
                } else if(appearance==='light'){
                    localStorage.setItem('flux.appearance','light');
                    document.documentElement.classList.remove('dark');
                } else {
                    localStorage.removeItem('flux.appearance');
                    if(window.matchMedia('(prefers-color-scheme: dark)').matches) document.documentElement.classList.add('dark');
                    else document.documentElement.classList.remove('dark');
                }
            }
            updateThemeUICustom(appearance);
            const menu=document.getElementById('admin-theme-menu-custom');
            if(menu) menu.classList.add('hidden');
        }
        // Initialize Theme UI
        document.addEventListener('DOMContentLoaded', () => {
            updateThemeUICustom(localStorage.getItem('flux.appearance'));
        });
"""

# Append JS before closing script tag or at end
html = html.replace("</script>", f"{js_to_add}\n</script>")

with open("resources/views/admin/dashboard.blade.php", "w", encoding="utf-8") as f:
    f.write(html)

print("Theme toggle injected into custom header!")
