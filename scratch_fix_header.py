import re

with open("resources/views/admin/dashboard.blade.php", "r", encoding="utf-8") as f:
    html = f.read()

# Remove the overly aggressive CSS I added earlier
html = re.sub(r'        /\* Hide the global admin header.*?}\n\n', '', html, flags=re.DOTALL)
html = re.sub(r'        /\* Remove the max-width and padding constraints.*?}\n\n', '', html, flags=re.DOTALL)
html = re.sub(r'        /\* Remove top padding from main-content.*?}\n\n', '', html, flags=re.DOTALL)
html = re.sub(r'        /\* Force body background if needed.*?}\n', '', html, flags=re.DOTALL)

# Let's add specific rules to make the content full bleed within the admin-content-column
css_to_add = """        .admin-content-column {
            padding: 0 !important;
            max-width: 100% !important;
        }
        /* Make sure the suite nav and header stretch fully */
        .suite-nav-container, .main-dashboard-header {
            width: 100%;
        }"""

html = html.replace("<style>", f"<style>\n{css_to_add}", 1)

with open("resources/views/admin/dashboard.blade.php", "w", encoding="utf-8") as f:
    f.write(html)

print("Header unhidden and padding fixed!")
