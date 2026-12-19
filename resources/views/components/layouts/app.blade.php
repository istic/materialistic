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
            <x-logo :href="route('stats')" />
            @foreach ($navSections as $item)
                <a href="{{ $item['url'] }}" @class(['rounded px-3 py-2 text-white hover:bg-brand-dark/40', 'bg-brand-dark/60' => $item['current']]) @if ($item['current']) aria-current="page" @endif><x-icon :name="$item['icon']" /> {{ $item['label'] }}</a>
            @endforeach
            <form method="POST" action="{{ route('preferences.reasonable') }}" class="ml-auto">
                @csrf
                <button class="cursor-pointer rounded px-3 py-2 text-white hover:bg-brand-dark/40" title="Click to toggle"><x-icon name="time" /> {{ $navToggleLabel }}</button>
            </form>
            <a href="{{ $navProfile['url'] }}" @class(['rounded px-3 py-2 text-white hover:bg-brand-dark/40', 'bg-brand-dark/60' => $navProfile['current']]) @if ($navProfile['current']) aria-current="page" @endif><x-icon :name="$navProfile['icon']" /> {{ $navProfile['label'] }}</a>
        </div>
    </nav>
    <main class="max-w-5xl mx-auto p-4 space-y-4">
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
