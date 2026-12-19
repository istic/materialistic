@props(['title'])
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }} - {{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-gray-100 flex flex-col items-center justify-center">
    <main class="w-full max-w-md bg-white shadow rounded p-6 space-y-4">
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
