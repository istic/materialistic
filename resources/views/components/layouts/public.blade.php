@props(['title'])
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }} - {{ config('app.name') }}</title>
    <link rel="icon" href="{{ \Illuminate\Support\Facades\Vite::asset('resources/icons/favicon.ico') }}" sizes="any">
    <link rel="icon" href="{{ \Illuminate\Support\Facades\Vite::asset('resources/icons/favicon.svg') }}" type="image/svg+xml">
    @include('partials.matomo')
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen pt-[70px]">
    <nav class="fixed inset-x-0 top-0 z-10 border-b border-brand-dark bg-brand font-display text-white">
        <div class="mx-auto flex max-w-5xl flex-wrap items-center gap-x-1 px-4 py-1 text-base">
            <x-logo :href="route('home')" />
            <a href="{{ route('home') }}" class="rounded px-3 py-2 text-white hover:bg-brand-dark/40">{{ config('app.name') }}</a>
            <a href="{{ route('docs.show', 'about') }}" class="rounded px-3 py-2 text-white hover:bg-brand-dark/40">About</a>
            <a href="{{ route('docs.show', 'terms') }}" class="rounded px-3 py-2 text-white hover:bg-brand-dark/40">Terms &amp; Privacy</a>
            <a href="{{ route('docs.show', 'cookies') }}" class="rounded px-3 py-2 text-white hover:bg-brand-dark/40">Cookies</a>
            <a href="{{ route('docs.show', 'colophon') }}" class="rounded px-3 py-2 text-white hover:bg-brand-dark/40">Colophon</a>
            @auth
                <a href="{{ route('dashboard') }}" class="ml-auto rounded px-3 py-2 text-white hover:bg-brand-dark/40">Dashboard</a>
            @else
                <a href="{{ route('login') }}" class="ml-auto rounded px-3 py-2 text-white hover:bg-brand-dark/40">Sign in</a>
                <a href="{{ route('register') }}" class="rounded px-3 py-2 text-white hover:bg-brand-dark/40">Register</a>
            @endauth
        </div>
    </nav>
    <main class="max-w-3xl mx-auto p-4 space-y-4 bg-white shadow rounded my-4">
        {{ $slot }}
    </main>
    @include('partials.footer')
</body>
</html>
