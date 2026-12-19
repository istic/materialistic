<x-layouts.auth title="Confirm your password">
    <form method="POST" action="{{ route('password.confirm') }}" class="space-y-3">
        @csrf
        <input type="password" name="password" placeholder="Password" required autocomplete="current-password" class="w-full border rounded p-2">
        <button class="btn btn-primary w-full justify-center">Confirm</button>
    </form>
</x-layouts.auth>
