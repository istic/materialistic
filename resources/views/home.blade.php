<x-layouts.public title="Welcome">
    @include('docs.about')
    <p class="flex gap-3 pt-4">
        <a href="{{ route('login') }}" class="rounded bg-gray-900 text-white px-4 py-2">Sign in</a>
        <a href="{{ route('register') }}" class="rounded border px-4 py-2">Register</a>
    </p>
</x-layouts.public>
