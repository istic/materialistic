@props(['title'])
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }} - {{ config('app.name') }}</title>
    @include('partials.head-icons')
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen pt-[70px]">
    <nav class="fixed inset-x-0 top-0 z-10 border-b border-brand-dark bg-brand font-display text-white">
        <div class="mx-auto flex max-w-5xl flex-wrap items-center gap-x-1 px-4 py-1 text-base">
            <x-logo :href="route('home')" />
            <a href="{{ route('home') }}" class="rounded px-3 py-2 text-white hover:bg-brand-dark/40">{{ config('app.name') }}</a>
        </div>
    </nav>
    <main class="mx-auto mt-4 w-full max-w-md space-y-4 rounded bg-white p-6 shadow">
        <h1 class="text-xl font-semibold">{{ $title }}</h1>
        @if (session('status'))
            <p class="text-green-700 text-sm">{{ session('status') }}</p>
        @endif
        @if ($errors->any())
            <ul class="text-red-600 text-sm list-disc pl-5">
                @foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach
            </ul>
        @endif
        {{ $slot }}
    </main>
    @include('partials.footer')
</body>
</html>
