<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('favicon-32x32.png') }}">
    
    <title>@yield('title', 'Vendor Portal - XTRA4U')</title>
    <meta name="description" content="@yield('description', 'Vendor management portal for XTRA4U')">
    
    <!-- Styles & Scripts -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    {{-- Phase 4 duplicate-charge prevention: shared idempotency-key cache
         (window.XtraCheckoutIntent) used by USSD/wallet purchase forms. --}}
    @include('components.checkout_intent')

    {{-- Vendor shell visual layer (plain CSS, no build step; cache-busted by mtime). --}}
    <link rel="stylesheet" href="{{ asset('css/vendor-ui.css') }}?v={{ @filemtime(public_path('css/vendor-ui.css')) ?: '1' }}">

    @stack('styles')
</head>
<body class="font-sans antialiased bg-gray-50" x-data="{ sidebarOpen: false }">
{{-- Platform-wide Christmas layer: renders nothing outside the season. --}}
<x-seasonal.christmas />
    @yield('content')
    
    @stack('scripts')
</body>
</html>