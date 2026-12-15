<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <meta name="app-base" content="{{ url('/') }}">
        <title inertia>{{ config('app.name', 'TicketClub') }}</title>
        {{-- Site-wide fallback. A page's own <Head name="description"> is emitted
             by @inertiaHead below and takes precedence, since Inertia de-dupes
             by tag name. --}}
        <meta name="description" content="TicketClub by Synergy Interface — book festival passes, pick your module and hall, and track your tickets for BCS ICT Fest 2026 at BCFCC.">
        <meta name="theme-color" content="#E30613" media="(prefers-color-scheme: light)">
        <meta name="theme-color" content="#050508" media="(prefers-color-scheme: dark)">
        <link rel="icon" href="{{ asset('ticketclub-favicon.ico') }}" type="image/x-icon">
        <link rel="shortcut icon" href="{{ asset('ticketclub-favicon.ico') }}" type="image/x-icon">
        <script>
            // Dark is the default. `theme_v2` resets the old light default
            // once; after that, an explicit light choice is remembered.
            (function () {
                var stored = null;
                try {
                    stored = localStorage.getItem('theme_v2');
                } catch (e) {}

                document.documentElement.classList.toggle('dark', stored !== 'light');
            })();
        </script>
        @vite(['resources/js/app.jsx'])
        @routes
        @inertiaHead
    </head>
    <body class="font-sans antialiased">
        @inertia
    </body>
</html>