<!DOCTYPE html>
<html lang="sk">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'Laravel') }}</title>
        <x-ui.favicon />

        <link rel="stylesheet" href="{{ asset('assets/libs/fontawesome/css/all.min.css') }}">

        <script src="{{ asset('assets/libs/htmx/htmx-1.9.2.min.js') }}"></script>
        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
        <x-ui.theme />
        <x-cookies.assets />
<script defer src="{{ asset('js/filter-navigation.js') }}?v={{ filemtime(public_path('js/filter-navigation.js')) }}"></script>
</head>
    <body class="font-sans antialiased">
        <div class="min-h-screen bg-gray-100 dark:bg-gray-900">
            @include('layouts.navigation')

            <!-- Page Heading -->
            @isset($header)
                <header class="bg-white dark:bg-gray-800 shadow">
                    <div class="max-w-7xl mx-auto py-6 px-4 sm:px-6 lg:px-8">
                        {{ $header }}
                    </div>
                </header>
            @endisset

            <!-- Page Content -->
            <main>
                {{ $slot }}
            </main>
        </div>
        <x-cookies.footer />
        <x-cookies.notice />
    </body>
</html>
