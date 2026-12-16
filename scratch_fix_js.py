import re

with open("resources/views/admin/dashboard.blade.php", "r", encoding="utf-8") as f:
    html = f.read()

# Add CSRF token
html = html.replace('<meta name="viewport" content="width=device-width, initial-scale=1.0">', '<meta name="viewport" content="width=device-width, initial-scale=1.0">\n  <meta name="csrf-token" content="{{ csrf_token() }}">')

# Fix advanceOrderStatus to actually hit the server
old_js = """function advanceOrderStatus(orderId, newStatus) {
      const card = document.querySelector(`.order-card[data-id="${orderId}"]`);
      if (!card) return;

      const actionsDiv = card.querySelector('.order-actions');
      const badge = card.querySelector('.badge');
      const slot = card.querySelector('.pickup-slot');

      card.setAttribute('data-status', newStatus);
      card.className = `order-card status-${newStatus}`;"""

new_js = """function advanceOrderStatus(orderId, newStatus) {
      const card = document.querySelector(`.order-card[data-id="${orderId}"]`);
      if (!card) return;
      
      const btn = card.querySelector('.order-actions button');
      if (btn) btn.disabled = true;

      fetch(`/admin/orders/${orderId}/status`, {
          method: 'PATCH',
          headers: {
              'Content-Type': 'application/json',
              'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
              'Accept': 'application/json'
          },
          body: JSON.stringify({ status: newStatus })
      }).then(r => r.json()).then(data => {
          if(!data.success) {
              alert('Failed to update status');
              if (btn) btn.disabled = false;
              return;
          }
          const actionsDiv = card.querySelector('.order-actions');
          const badge = card.querySelector('.badge');
          const slot = card.querySelector('.pickup-slot');

          card.setAttribute('data-status', newStatus);
          card.className = `order-card status-${newStatus}`;"""

html = html.replace(old_js, new_js)

# Also close the fetch brace at the end of advanceOrderStatus
end_js = """      updateCounts();
      updateKioskCards();
    }"""
new_end_js = """      updateCounts();
      updateKioskCards();
      }).catch(err => {
          console.error(err);
          alert('Error updating order');
          if (btn) btn.disabled = false;
      });
    }"""
html = html.replace(end_js, new_end_js)

with open("resources/views/admin/dashboard.blade.php", "w", encoding="utf-8") as f:
    f.write(html)
print("Fixed JS")
