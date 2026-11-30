<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#112240">
    <title>@yield('title', 'Sign in') &middot; {{ config('app.name', 'CargoTrace') }}</title>
    <link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 64 64'%3E%3Crect width='64' height='64' rx='14' fill='%23225BA0'/%3E%3Cpath d='M18 40h28l-4 8H22z' fill='%2328B2BE'/%3E%3Cpath d='M23 20h18l6 18H17z' fill='%23ffffff'/%3E%3C/svg%3E">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v=1">
    @stack('head')
</head>
<body>
    @yield('body')
    <script src="{{ asset('js/app.js') }}?v=1" defer></script>
    @stack('scripts')
</body>
</html>
