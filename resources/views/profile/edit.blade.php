<!-- Použijeme čisté HTML namiesto x-guest-layout -->
<!DOCTYPE html>
<html lang="sk">
<head>
    <x-ui.favicon />
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Nastavenia profilu – Web Architect</title>
    <!-- Načítanie rovnakého CSS (napr. Tailwind/Bootstrap), aké používa celá aplikácia -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <script src="{{ asset('assets/libs/htmx/htmx-1.9.2.min.js') }}"></script>
    <style>
        /* Skrytie scrollbaru, ak nie je potrebný */
        body { margin: 0; padding: 0; background: transparent !important; }
    </style>
    <x-ui.theme />
    <x-account-form-assets />
    <x-cookies.assets />
</head>
<body>
    <div style="display: flex; align-items: center; justify-content: center; min-height: 100vh; font-family: 'Figtree', sans-serif; box-sizing: border-box; padding: 20px;">
        <div style="background: var(--wa-surface-base); padding: 40px; border-radius: 10px; border: 1px solid var(--wa-border); box-shadow: 0 12px 32px rgba(0,0,0,0.5); max-width: 450px; width: 100%; box-sizing: border-box;">
            
            <x-form-header title="Nastavenia profilu" subtitle="Aktualizuj svoje osobné údaje v CMS" />

            <x-profile-form :user="auth()->user()" />
            <x-ui.sidebar-reset />
            <x-form-link :href="route('dashboard')" center muted>Späť na pracovnú plochu</x-form-link>
        </div>
    </div>
    <x-cookies.footer />
    <x-cookies.notice />
</body>
</html>
