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
<body class="min-h-screen bg-gray-100">
    <nav class="bg-gray-900 text-white">
        <div class="max-w-5xl mx-auto px-4 py-3 flex flex-wrap gap-4 items-center text-sm">
            <a href="{{ route('home') }}" class="font-semibold">{{ config('app.name') }}</a>
            <a href="{{ route('docs.show', 'about') }}" class="underline">About</a>
            <a href="{{ route('docs.show', 'terms') }}" class="underline">Terms &amp; Privacy</a>
            <a href="{{ route('docs.show', 'cookies') }}" class="underline">Cookies</a>
            <a href="{{ route('docs.show', 'colophon') }}" class="underline">Colophon</a>
            @auth
                <a href="{{ route('dashboard') }}" class="ml-auto underline">Dashboard</a>
            @else
                <a href="{{ route('login') }}" class="ml-auto underline">Sign in</a>
                <a href="{{ route('register') }}" class="underline">Register</a>
            @endauth
        </div>
    </nav>
    <main class="max-w-3xl mx-auto p-4 space-y-4 bg-white shadow rounded my-4">
        {{ $slot }}
    </main>
    @include('partials.footer')
</body>
</html>
