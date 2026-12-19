<x-layouts.auth title="Confirm your password">
    <form method="POST" action="{{ route('password.confirm') }}" class="space-y-3">
        @csrf
        <input type="password" name="password" placeholder="Password" required autocomplete="current-password" class="w-full border rounded p-2">
        <button class="w-full rounded bg-gray-900 text-white py-2">Confirm</button>
    </form>
</x-layouts.auth>
