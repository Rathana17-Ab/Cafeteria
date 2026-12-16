import re

with open("resources/views/admin/dashboard.blade.php", "r", encoding="utf-8") as f:
    html = f.read()

# Replace the search input
old_input = '<input type="text" id="orderSearchInput" class="search-input" placeholder="Search order #, student..." onkeyup="searchOrders()">'
new_input = """<div class="modern-search-box" style="position: relative; display: flex; align-items: center; max-width: 280px; width: 100%;">
              <svg style="position: absolute; left: 12px; width: 1.1em; height: 1.1em; color: var(--text-muted);" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
              <input type="text" id="orderSearchInput" class="search-input" placeholder="Search order #, student..." onkeyup="applyFilters()" style="padding-left: 36px; border-radius: 99px; outline: none; flex: 1;">
            </div>"""

html = html.replace(old_input, new_input)

# Add pagination bar after orderListContainer
# Find closing div of orderListContainer (it's right before Sidebar Widgets)
pagination_html = """</div>
        <!-- Pagination -->
        <div class="pagination-controls" style="display: flex; justify-content: space-between; align-items: center; padding: 1rem 1.4rem; border-top: 1px solid var(--border-subtle); background: var(--bg-surface);">
          <div style="font-size: 0.8rem; color: var(--text-muted);">
            Showing <span id="pageStart" style="font-weight: 600; color: var(--text-main);">0</span>-<span id="pageEnd" style="font-weight: 600; color: var(--text-main);">0</span> of <span id="totalVisible" style="font-weight: 600; color: var(--text-main);">0</span>
          </div>
          <div style="display: flex; gap: 0.5rem; align-items: center;">
            <button class="btn btn-secondary btn-sm" id="prevBtn" onclick="prevPage()" disabled style="border-radius: 99px; padding: 0.35rem 0.85rem;">← Prev</button>
            <div id="pageNumbers" style="display: flex; gap: 0.25rem;"></div>
            <button class="btn btn-secondary btn-sm" id="nextBtn" onclick="nextPage()" disabled style="border-radius: 99px; padding: 0.35rem 0.85rem;">Next →</button>
          </div>
        </div>
      </div>
      <!-- Sidebar Widgets -->"""

html = re.sub(r'</div>\s*</div>\s*<!-- Sidebar Widgets -->', pagination_html, html)


# Replace Javascript
old_js_regex = r'function filterStatus\(status, btnElement\).*?(?=function advanceOrderStatus)'

new_js = """let currentPage = 1;
    let currentStatus = 'all';
    const ITEMS_PER_PAGE = 7;

    function applyFilters() {
      const query = document.getElementById('orderSearchInput').value.toLowerCase();
      const cards = Array.from(document.querySelectorAll('.order-card'));
      let visibleCards = [];

      cards.forEach(card => {
        const status = card.getAttribute('data-status');
        const id = card.getAttribute('data-id') || '';
        const name = (card.getAttribute('data-name') || '').toLowerCase();
        
        const matchesStatus = currentStatus === 'all' || status === currentStatus;
        const matchesSearch = id.includes(query) || name.includes(query);

        if (matchesStatus && matchesSearch) {
          visibleCards.push(card);
        } else {
          card.style.display = 'none';
        }
      });

      paginateOrders(visibleCards);
    }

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
      
      document.getElementById('prevBtn').disabled = currentPage === 1;
      document.getElementById('nextBtn').disabled = currentPage === totalPages;

      renderPageNumbers(totalPages);
    }

    function renderPageNumbers(totalPages) {
      const container = document.getElementById('pageNumbers');
      container.innerHTML = '';
      
      for(let i = 1; i <= totalPages; i++) {
        if (totalPages > 5 && i !== 1 && i !== totalPages && Math.abs(i - currentPage) > 1) {
          if (i === 2 || i === totalPages - 1) {
             container.innerHTML += `<span style="color: var(--text-muted); padding: 0.2rem;">...</span>`;
          }
          continue;
        }
        
        const btn = document.createElement('button');
        btn.textContent = i;
        btn.className = `filter-chip ${i === currentPage ? 'active' : ''}`;
        btn.style.width = '28px';
        btn.style.height = '28px';
        btn.style.padding = '0';
        btn.style.display = 'flex';
        btn.style.alignItems = 'center';
        btn.style.justifyContent = 'center';
        btn.style.borderRadius = '50%';
        btn.onclick = () => { currentPage = i; applyFilters(); };
        container.appendChild(btn);
      }
    }

    function prevPage() {
      if (currentPage > 1) { currentPage--; applyFilters(); }
    }
    
    function nextPage() {
      currentPage++; applyFilters();
    }

    function filterStatus(status, btnElement) {
      document.querySelectorAll('.status-filters .filter-chip').forEach(el => el.classList.remove('active'));
      btnElement.classList.add('active');
      currentStatus = status;
      currentPage = 1;
      applyFilters();
    }

    // Call on load to setup pagination initially
    document.addEventListener('DOMContentLoaded', () => {
        applyFilters();
    });

    """

html = re.sub(old_js_regex, new_js, html, flags=re.DOTALL)

with open("resources/views/admin/dashboard.blade.php", "w", encoding="utf-8") as f:
    f.write(html)
print("Updated Search and Pagination")
