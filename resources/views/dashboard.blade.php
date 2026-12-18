<x-layouts.app title="Dashboard">
    <p>Signed in as {{ auth()->user()->name }}.</p>
    <p><a href="{{ route('account.passkeys') }}" class="underline">Manage passkeys</a></p>
</x-layouts.app>
