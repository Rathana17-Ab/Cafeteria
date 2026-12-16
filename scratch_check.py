import re

with open("resources/views/admin/dashboard.blade.php", "r", encoding="utf-8") as f:
    html = f.read()

print("Suite nav exists:", '<div class="suite-nav">' in html)
