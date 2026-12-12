<!DOCTYPE html>
<html lang="sk">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ config('ui.app.appName', 'Web Architect') }} - Dashboard</title>
    
    <style>
        body { margin: 0; font-family: Arial, sans-serif; background-color: #f4f5f8; }
    </style>
    <x-cookie-assets />
<script defer src="{{ asset('js/filter-navigation.js') }}?v={{ filemtime(public_path('js/filter-navigation.js')) }}"></script>
</head>
<body>

    <!-- Dynamické načítanie témy podľa app.json -->
    <x-dynamic-component :component="'layouts.themes.' . config('ui.app.layout', 'sidebar')">
        {{ $slot }}
    </x-dynamic-component>

    <x-cookie-footer />
    <x-cookie-notice />
</body>
</html>
