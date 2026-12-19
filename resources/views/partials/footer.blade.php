<footer class="mt-8 bg-black px-4 py-6 text-center text-sm text-white">
    <a href="{{ route('docs.show', 'colophon') }}" class="text-brand-on-black hover:underline">Colophon</a>
    &mdash; <a href="{{ route('docs.show', 'terms') }}" class="text-brand-on-black hover:underline">Terms &amp; Privacy</a>
    &mdash; <a href="{{ route('docs.show', 'cookies') }}" class="text-brand-on-black hover:underline">Cookies</a>
    &mdash; <a href="{{ route('docs.show', 'about') }}" class="text-brand-on-black hover:underline">About</a>
    &mdash; <a href="https://istic.net/" class="font-logo text-istic hover:underline">© Istic 2013-{{ now()->year }}</a>
</footer>
