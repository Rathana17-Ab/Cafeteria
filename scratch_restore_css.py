import re

# Read the prototype to get the CSS
with open("Prototype/admin_operations_dashboard.html", "r", encoding="utf-8") as f:
    proto = f.read()

# Extract CSS from prototype
style_start = proto.find("<style>")
style_end = proto.find("</style>") + 8
css_block = proto[style_start:style_end]

# Apply the media query fixes
css_block = css_block.replace("@media (max-width: 1080px)", "@media (max-width: 800px)")
css_block = css_block.replace("@media (max-width: 900px)", "@media (max-width: 800px)")

# Read the broken dashboard
with open("resources/views/admin/dashboard.blade.php", "r", encoding="utf-8") as f:
    dash = f.read()

# We know the top of the broken dashboard currently has:
# <x-admin.layouts.app title="Dashboard">
#    <style>
#        /* Hide the global admin header ... */
# ...
#    </style>
# </head>

# We need to inject the CSS block right after the existing <style> block, before </head>
# Wait, </head> is invalid HTML inside a blade component. We should remove it.
dash = dash.replace("</head>", "")

insert_pos = dash.find("</style>") + 8

new_dash = dash[:insert_pos] + "\n" + css_block + "\n" + dash[insert_pos:]

with open("resources/views/admin/dashboard.blade.php", "w", encoding="utf-8") as f:
    f.write(new_dash)

print("CSS restored successfully!")
