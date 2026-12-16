import re

with open("resources/views/admin/dashboard.blade.php", "r", encoding="utf-8") as f:
    html = f.read()

# The current HTML block we injected:
old_html = """            <div class="header-actions">
        <!-- Modern Global Search -->
        <button id="admin-search-trigger" type="button" class="btn btn-secondary btn-sm" style="display: flex; align-items: center; gap: 0.5rem; background: var(--bg-surface-elevated); border: 1px solid var(--border-subtle); color: var(--text-muted); padding: 0.4rem 0.85rem; border-radius: 99px;">
           <svg style="width: 1.1em; height: 1.1em;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
           <span>Search anything...</span>
           <kbd style="margin-left: 1rem; font-family: monospace; font-size: 0.75rem; background: var(--bg-main); padding: 0.1rem 0.4rem; border-radius: 4px; border: 1px solid var(--border-subtle);">⌘ K</kbd>
        </button>"""

new_html = """        <!-- Modern Global Search -->
        <div style="flex: 1; max-width: 320px; margin: 0 1rem;">
          <button id="admin-search-trigger" type="button" class="btn btn-secondary btn-sm" style="width: 100%; display: flex; align-items: center; justify-content: space-between; background: var(--bg-surface-elevated); border: 1px solid var(--border-subtle); color: var(--text-muted); padding: 0.5rem 1rem; border-radius: 99px;">
             <div style="display: flex; align-items: center; gap: 0.6rem;">
               <svg style="width: 1.1em; height: 1.1em;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
               <span>Search anything...</span>
             </div>
             <kbd style="font-family: monospace; font-size: 0.75rem; background: var(--bg-main); padding: 0.15rem 0.4rem; border-radius: 4px; border: 1px solid var(--border-subtle);">⌘ K</kbd>
          </button>
        </div>

        <div class="header-actions">"""

if old_html in html:
    html = html.replace(old_html, new_html)
    with open("resources/views/admin/dashboard.blade.php", "w", encoding="utf-8") as f:
        f.write(html)
    print("Reordered search bar to sit perfectly.")
else:
    print("Could not find the target string to replace.")

