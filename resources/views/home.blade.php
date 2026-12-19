<x-layouts.public title="Welcome">
    @include('docs.about')
    <p class="flex gap-3 pt-4">
        <a href="{{ route('login') }}" class="btn btn-primary">Sign in</a>
        <a href="{{ route('register') }}" class="btn btn-default">Register</a>
    </p>
</x-layouts.public>
