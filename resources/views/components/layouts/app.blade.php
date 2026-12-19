@props(['title'])
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }} - {{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-gray-100">
    <nav class="bg-gray-900 text-white">
        <div class="max-w-5xl mx-auto px-4 py-3 flex flex-wrap gap-4 items-center text-sm">
            <a href="{{ route('stats') }}" class="font-semibold">{{ config('app.name') }}</a>
            <a href="{{ route('stats') }}" class="underline">Stats</a>
            <a href="{{ route('pledges.index') }}" class="underline">Campaigns</a>
            <a href="{{ route('breakdown.category') }}" class="underline">By Category</a>
            <a href="{{ route('breakdown.month') }}" class="underline">Monthly Spend</a>
            <a href="{{ route('breakdown.lateness') }}" class="underline">Lateness</a>
            <form method="POST" action="{{ route('preferences.reasonable') }}" class="ml-auto">
                @csrf
                <button class="underline" title="Click to toggle">
                    Deadlines: {{ session('reasonable_mode', false) ? 'Reasonable' : 'Original' }}
                </button>
            </form>
            <a href="{{ route('profile') }}" class="underline">Profile</a>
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
