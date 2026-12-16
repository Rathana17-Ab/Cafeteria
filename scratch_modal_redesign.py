import re

with open("resources/views/admin/dashboard.blade.php", "r", encoding="utf-8") as f:
    html = f.read()

# 1. Update the HTML
old_html_modal = """    <!-- Command Palette (⌘K) -->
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
    </div>"""

new_html_modal = """    <!-- Command Palette (⌘K) -->
    <div id="admin-search-modal" style="display: none; position: fixed; inset: 0; z-index: 9999; align-items: flex-start; justify-content: center; padding-top: 15vh; font-family: 'Inter', sans-serif;">
        <div id="admin-search-backdrop" style="position: absolute; inset: 0; background: rgba(5, 7, 12, 0.6); backdrop-filter: blur(8px); transition: all 0.3s ease;"></div>
        <div style="position: relative; width: 100%; max-width: 640px; background: rgba(17, 23, 38, 0.75); backdrop-filter: blur(24px) saturate(180%); border: 1px solid rgba(255,255,255,0.08); border-radius: 20px; box-shadow: 0 0 0 1px rgba(255,255,255,0.05), 0 30px 60px -10px rgba(0,0,0,0.6), 0 0 80px -20px rgba(99,102,241,0.25); overflow: hidden; transform-origin: top; animation: modalPop 0.2s cubic-bezier(0.16, 1, 0.3, 1);">
            <style>
              @keyframes modalPop { from { opacity: 0; transform: scale(0.96) translateY(-10px); } to { opacity: 1; transform: scale(1) translateY(0); } }
              #admin-command-results::-webkit-scrollbar { width: 6px; }
              #admin-command-results::-webkit-scrollbar-thumb { background: rgba(255,255,255,0.1); border-radius: 4px; }
            </style>
            
            <div style="display: flex; align-items: center; padding: 1.25rem 1.5rem; border-bottom: 1px solid rgba(255,255,255,0.06); background: rgba(0,0,0,0.2);">
                <svg style="width: 1.4em; height: 1.4em; color: var(--primary); margin-right: 1rem; filter: drop-shadow(0 0 8px rgba(99,102,241,0.5));" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                <input id="admin-command-input" type="text" placeholder="Search pages, orders, or categories..." style="flex: 1; background: transparent; border: none; outline: none; color: #fff; font-size: 1.15rem; font-weight: 500; placeholder-color: #64748b;">
                <kbd style="font-family: monospace; font-size: 0.75rem; background: rgba(255,255,255,0.05); padding: 0.3rem 0.6rem; border-radius: 6px; border: 1px solid rgba(255,255,255,0.1); color: var(--text-muted); font-weight: 600; box-shadow: inset 0 -1px 0 rgba(0,0,0,0.5);">ESC</kbd>
            </div>
            
            <div id="admin-command-results" style="max-height: 420px; overflow-y: auto; padding: 0.75rem; display: flex; flex-direction: column; gap: 0.25rem;">
                <!-- Results populated by JS -->
            </div>
        </div>
    </div>"""

if old_html_modal in html:
    html = html.replace(old_html_modal, new_html_modal)
else:
    print("WARNING: Modal HTML not found")

# 2. Update the JS
old_js = """        const adminPages = [
            {title:'Dashboard', desc:'Overview and stats', url:"{{ route('admin.dashboard') }}", keywords:'home main stats'},
            {title:'Categories', desc:'Manage food categories', url:"{{ route('admin.categories.index') }}", keywords:'menu food groups'},
            {title:'Menu Items', desc:'Manage dishes and prices', url:"{{ route('admin.menu-items.index') }}", keywords:'food dish product'},
            {title:'Orders', desc:'View all transactions', url:"{{ route('admin.orders.index') }}", keywords:'sales history receipt'},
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
        }"""

new_js = """        const adminPages = [
            {icon: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>', title:'Dashboard', desc:'Overview and stats', url:"{{ route('admin.dashboard') }}", keywords:'home main stats'},
            {icon: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"/></svg>', title:'Categories', desc:'Manage food categories', url:"{{ route('admin.categories.index') }}", keywords:'menu food groups'},
            {icon: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"/></svg>', title:'Menu Items', desc:'Manage dishes and prices', url:"{{ route('admin.menu-items.index') }}", keywords:'food dish product'},
            {icon: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"/></svg>', title:'Orders', desc:'View all transactions', url:"{{ route('admin.orders.index') }}", keywords:'sales history receipt'},
            {icon: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/></svg>', title:'Users', desc:'Manage students and staff', url:"{{ route('admin.users.index') }}", keywords:'accounts people wallet'},
            {icon: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 01-9 9m9-9a9 9 0 00-9-9m9 9H3m9 9a9 9 0 01-9-9m9 9c1.657 0 3-4.03 3-9s-1.343-9-3-9m0 18c-1.657 0-3-4.03-3-9s1.343-9 3-9m-9 9a9 9 0 019-9"/></svg>', title:'View Site', desc:'Go to customer menu', url:"{{ route('menu.index') }}", keywords:'site menu customer view'},
            {icon: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>', title:'Profile', desc:'Edit profile', url:"{{ route('profile.edit') }}", keywords:'profile settings edit'},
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
                c.innerHTML = filtered.map((p,i) => {
                    const isSelected = i === selectedIdx;
                    return `
                    <a href="${p.url}" class="search-result-item" style="display: flex; align-items: center; gap: 1rem; padding: 0.85rem 1.25rem; border-radius: 12px; text-decoration: none; color: inherit; transition: all 0.2s ease; ${isSelected ? 'background: linear-gradient(90deg, rgba(99,102,241,0.12) 0%, rgba(99,102,241,0.02) 100%); border-left: 3px solid var(--primary); transform: translateX(2px);' : 'border-left: 3px solid transparent;'}">
                        <div style="display: flex; align-items: center; justify-content: center; width: 36px; height: 36px; border-radius: 10px; background: ${isSelected ? 'var(--primary)' : 'rgba(255,255,255,0.05)'}; color: ${isSelected ? '#fff' : 'var(--text-muted)'}; transition: all 0.2s ease;">
                            <div style="width: 1.2em; height: 1.2em;">${p.icon}</div>
                        </div>
                        <div style="flex: 1;">
                            <div style="color: ${isSelected ? '#fff' : 'var(--text-main)'}; font-weight: ${isSelected ? '600' : '500'}; font-size: 1.05rem; transition: color 0.2s ease;">${p.title}</div>
                            <div style="color: ${isSelected ? 'rgba(255,255,255,0.6)' : 'var(--text-dim)'}; font-size: 0.85rem; margin-top: 0.2rem;">${p.desc}</div>
                        </div>
                        ${isSelected ? '<span style="font-size: 0.75rem; color: var(--primary); font-weight: 600; text-transform: uppercase; letter-spacing: 0.05em; background: rgba(99,102,241,0.15); padding: 0.2rem 0.5rem; border-radius: 4px;">Jump</span>' : ''}
                    </a>
                `}).join('');
            } else {
                c.innerHTML = `<div style="padding: 3rem; text-align: center; color: var(--text-dim);">
                    <svg style="width: 3em; height: 3em; margin: 0 auto 1rem; opacity: 0.5;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9.172 16.172a4 4 0 015.656 0M9 10h.01M15 10h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    <div style="font-size: 1.1rem; color: var(--text-muted); font-weight: 500;">No matching results</div>
                    <div style="font-size: 0.85rem; margin-top: 0.4rem;">Try searching for a different keyword or module.</div>
                </div>`;
            }
        }"""

if old_js in html:
    html = html.replace(old_js, new_js)
    with open("resources/views/admin/dashboard.blade.php", "w", encoding="utf-8") as f:
        f.write(html)
    print("JS injected!")
else:
    print("WARNING: JS HTML not found")
