<footer class="max-w-5xl mx-auto px-4 py-6 text-sm text-gray-600 flex flex-wrap gap-4">
    <a href="{{ route('docs.show', 'about') }}" class="underline">About</a>
    <a href="{{ route('docs.show', 'terms') }}" class="underline">Terms &amp; Privacy</a>
    <a href="{{ route('docs.show', 'cookies') }}" class="underline">Cookies</a>
    <a href="{{ route('docs.show', 'colophon') }}" class="underline">Colophon</a>
    <span class="ml-auto">© Istic 2013-{{ now()->year }}</span>
</footer>
