<meta charset="utf-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0" />
<meta name="csrf-token" content="{{ csrf_token() }}" />
<meta name="color-scheme" content="light dark" />

<title>
    {{ filled($title ?? null) ? $title.' - '.config('app.name', 'Laravel') : config('app.name', 'Laravel') }}
</title>

<link rel="icon" href="/favicon.ico" sizes="any">
<link rel="icon" href="/favicon.svg" type="image/svg+xml">
<link rel="apple-touch-icon" href="/apple-touch-icon.png">

@fonts

@vite(['resources/css/app.css', 'resources/js/app.js'])
<script>
    try {
        if (!localStorage.getItem('campus_dining_theme_v2') || !localStorage.getItem('flux.appearance')) {
            localStorage.setItem('flux.appearance', 'light');
            localStorage.setItem('campus_dining_theme_v2', '1');
        }
    } catch (e) {}
</script>
@fluxAppearance
