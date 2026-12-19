<x-layouts.auth title="Forgot your password?">
    <form method="POST" action="{{ route('password.email') }}" class="space-y-3">
        @csrf
        <input type="email" name="email" value="{{ old('email') }}" placeholder="Email" required class="w-full border rounded p-2">
        <button class="btn btn-primary w-full justify-center">Email reset link</button>
    </form>
</x-layouts.auth>
