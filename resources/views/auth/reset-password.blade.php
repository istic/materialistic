<x-layouts.auth title="Reset password">
    <form method="POST" action="{{ route('password.update') }}" class="space-y-3">
        @csrf
        <input type="hidden" name="token" value="{{ $request->route('token') }}">
        <input type="email" name="email" value="{{ old('email', $request->email) }}" required class="w-full border rounded p-2">
        <input type="password" name="password" placeholder="New password" required autocomplete="new-password" class="w-full border rounded p-2">
        <input type="password" name="password_confirmation" placeholder="Confirm password" required autocomplete="new-password" class="w-full border rounded p-2">
        <button class="w-full rounded bg-gray-900 text-white py-2">Reset password</button>
    </form>
</x-layouts.auth>
