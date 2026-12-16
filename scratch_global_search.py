import re

with open("resources/views/admin/dashboard.blade.php", "r", encoding="utf-8") as f:
    html = f.read()

# 1. Inject trigger button into header-actions
trigger_html = """      <div class="header-actions">
        <!-- Modern Global Search -->
        <button id="admin-search-trigger" type="button" class="btn btn-secondary btn-sm" style="display: flex; align-items: center; gap: 0.5rem; background: var(--bg-surface-elevated); border: 1px solid var(--border-subtle); color: var(--text-muted); padding: 0.4rem 0.85rem; border-radius: 99px;">
           <svg style="width: 1.1em; height: 1.1em;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
           <span>Search anything...</span>
           <kbd style="margin-left: 1rem; font-family: monospace; font-size: 0.75rem; background: var(--bg-main); padding: 0.1rem 0.4rem; border-radius: 4px; border: 1px solid var(--border-subtle);">⌘ K</kbd>
        </button>
"""
html = html.replace('<div class="header-actions">', trigger_html)

# 2. Inject Modal HTML before closing body tag
modal_html = """
    <!-- Command Palette (⌘K) -->
    <div id="admin-search-modal" style="display: none; position: fixed; inset: 0; z-index: 9999; align-items: flex-start; justify-content: center; padding-top: 15vh; font-family: 'Inter', sans-serif;">
        <div id="admin-search-backdrop" style="position: absolute; inset: 0; background: rgba(0,0,0,0.5); backdrop-filter: blur(4px);"></div>
        <div style="position: relative; width: 100%; max-width: 600px; background: var(--bg-surface); border: 1px solid var(--border-subtle); border-radius: 12px; box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.5), 0 8px 10px -6px rgba(0, 0, 0, 0.3); overflow: hidden;">
            <div style="display: flex; align-items: center; padding: 1rem 1.5rem; border-bottom: 1px solid var(--border-subtle);">
                <svg style="width: 1.25em; height: 1.25em; color: var(--text-muted); margin-right: 1rem;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                <input id="admin-command-input" type="text" placeholder="Search pages or filter current list..." style="flex: 1; background: transparent; border: none; outline: none; color: var(--text-main); font-size: 1rem;">
                <kbd style="font-family: monospace; font-size: 0.75rem; background: var(--bg-main); padding: 0.2rem 0.5rem; border-radius: 4px; border: 1px solid var(--border-subtle); color: var(--text-muted);">ESC</kbd>
            </div>
            <div id="admin-command-results" style="max-height: 400px; overflow-y: auto; padding: 0.5rem;">
                <!-- Results populated by JS -->
            </div>
        </div>
    </div>
</body>"""
html = html.replace("</body>", modal_html)

# 3. Inject JS logic before closing script tag
js_html = """
        const adminPages = [
            {title:'Dashboard', desc:'Overview and stats', url:"{{ route('admin.dashboard') }}", keywords:'home main stats'},
            {title:'Categories', desc:'Manage food categories', url:"{{ route('admin.categories.index') }}", keywords:'menu food groups'},
            {title:'Menu Items', desc:'Manage dishes and prices', url:"{{ route('admin.menu-items.index') }}", keywords:'food dish product'},
            {title:'Orders', desc:'View all transactions', url:"{{ route('admin.orders.index') }}", keywords:'sales history receipt'},
            {title:'Live Queue', desc:'Active kitchen queue', url:"{{ route('admin.orders.queue') }}", keywords:'cooking prep active'},
            {title:'Users', desc:'Manage students and staff', url:"{{ route('admin.users.index') }}", keywords:'accounts people wallet'},
            {title:'View Site', desc:'Go to customer menu', url:"{{ route('menu.index') }}", keywords:'site menu customer view'},
            {title:'Profile', desc:'Edit profile', url:"{{ route('profile.edit') }}", keywords:'profile settings edit'},
        ];
        let selectedIdx = 0;
        
        function openGlobalSearch(){ 
            const m = document.getElementById('admin-search-modal');
            const inp = document.getElementById('admin-command-input');
            if(!m||!inp) return; 
            m.style.display = 'flex'; 
            inp.value = ''; 
            inp.focus(); 
            renderGlobalResults(''); 
        }
        function closeGlobalSearch(){ 
            const m = document.getElementById('admin-search-modal'); 
            if(m) m.style.display = 'none'; 
        }
        function renderGlobalResults(q){
            const c = document.getElementById('admin-command-results'); 
            if(!c) return;
            const query = (q||'').toLowerCase().trim();
            let filtered = adminPages.filter(p => !query || p.title.toLowerCase().includes(query) || p.desc.toLowerCase().includes(query) || p.keywords.includes(query));
            
            if(filtered.length){
                c.innerHTML = filtered.map((p,i) => `
                    <a href="${p.url}" class="search-result-item" style="display: flex; align-items: center; gap: 1rem; padding: 0.75rem 1rem; border-radius: 8px; text-decoration: none; color: inherit; ${i===selectedIdx ? 'background: var(--bg-surface-elevated);' : ''}">
                        <div style="flex: 1;">
                            <div style="color: var(--text-main); font-weight: 500;">${p.title}</div>
                            <div style="color: var(--text-muted); font-size: 0.85rem;">${p.desc}</div>
                        </div>
                    </a>
                `).join('');
            } else {
                c.innerHTML = `<div style="padding: 2rem; text-align: center; color: var(--text-muted);">No matching pages found for "${query}"</div>`;
            }
        }
        
        document.addEventListener('DOMContentLoaded', () => {
            const trigger = document.getElementById('admin-search-trigger');
            const backdrop = document.getElementById('admin-search-backdrop');
            const input = document.getElementById('admin-command-input');
            
            if(trigger) trigger.addEventListener('click', openGlobalSearch);
            if(backdrop) backdrop.addEventListener('click', closeGlobalSearch);
            
            if(input) {
                input.addEventListener('input', (e) => {
                    selectedIdx = 0;
                    renderGlobalResults(e.target.value);
                });
                
                input.addEventListener('keydown', (e) => {
                    const c = document.getElementById('admin-command-results');
                    const items = c ? c.querySelectorAll('a') : [];
                    if(e.key === 'ArrowDown') {
                        e.preventDefault();
                        if(selectedIdx < items.length - 1) selectedIdx++;
                        renderGlobalResults(e.target.value);
                    } else if(e.key === 'ArrowUp') {
                        e.preventDefault();
                        if(selectedIdx > 0) selectedIdx--;
                        renderGlobalResults(e.target.value);
                    } else if(e.key === 'Enter') {
                        e.preventDefault();
                        if(items[selectedIdx]) items[selectedIdx].click();
                        else if(e.target.value.trim()) window.location.href = '/admin/search?q=' + encodeURIComponent(e.target.value.trim());
                    } else if(e.key === 'Escape') {
                        closeGlobalSearch();
                    }
                });
            }
            
            document.addEventListener('keydown', (e) => {
                if ((e.metaKey || e.ctrlKey) && e.key === 'k') {
                    e.preventDefault();
                    const m = document.getElementById('admin-search-modal');
                    if (m && m.style.display === 'flex') closeGlobalSearch();
                    else openGlobalSearch();
                }
                if (e.key === 'Escape') {
                    closeGlobalSearch();
                }
            });
        });
</script>
"""
html = html.replace("</script>", js_html)

with open("resources/views/admin/dashboard.blade.php", "w", encoding="utf-8") as f:
    f.write(html)
print("Injected global search")
