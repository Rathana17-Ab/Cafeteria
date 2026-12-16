import re

with open("resources/views/admin/dashboard.blade.php", "r", encoding="utf-8") as f:
    html = f.read()

# Remove the DOCTYPE and html/head tags
# The content we want to KEEP starts with the <style> block and ends with the <body> closing tag.

# Find the start of the style tag
style_start = html.find("<style>")
if style_start == -1:
    print("Could not find <style> block")
    exit(1)

# Find the end of the body
body_end = html.rfind("</body>")

# Extract the body content (which is what we want inside the layout)
content_to_keep = html[style_start:body_end]

# We need to remove the inline <body> tag that is somewhere inside content_to_keep
content_to_keep = re.sub(r'<body[^>]*>', '', content_to_keep)

# Construct the new Blade file
new_blade = f"""<x-admin.layouts.app title="Dashboard">
    <style>
        /* Hide the global admin header so our custom suite-nav and header are the only ones visible */
        header[data-header] {{
            display: none !important;
        }}
        
        /* Remove the max-width and padding constraints from the global layout so our dashboard can go full width */
        main#main-content > div.max-w-7xl {{
            max-width: 100% !important;
            padding-left: 0 !important;
            padding-right: 0 !important;
        }}
        
        /* Remove top padding from main-content to align our suite-nav perfectly */
        main#main-content {{
            padding-top: 0 !important;
        }}
        
        /* Force body background if needed, though app.blade.php handles this */
        body {{
            background: #0b0f19;
            color: #e2e8f0;
        }}
    </style>
{content_to_keep}
</x-admin.layouts.app>
"""

with open("resources/views/admin/dashboard.blade.php", "w", encoding="utf-8") as f:
    f.write(new_blade)

print("Wrapped in x-admin.layouts.app!")
