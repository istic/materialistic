<x-layouts.auth title="Dashboard">
    <p>Signed in as {{ auth()->user()->name }}.</p>
    <p><a href="{{ route('account.passkeys') }}" class="underline">Manage passkeys</a></p>
    <form method="POST" action="{{ route('logout') }}">
        @csrf
        <button class="text-sm underline">Log out</button>
    </form>
</x-layouts.auth>
