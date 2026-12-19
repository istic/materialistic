<x-layouts.auth title="Register">
    <form method="POST" action="{{ route('register') }}" class="space-y-3">
        @csrf
        <input name="name" value="{{ old('name') }}" placeholder="Name" required autocomplete="name" class="w-full border rounded p-2">
        <input type="email" name="email" value="{{ old('email') }}" placeholder="Email" required autocomplete="username" class="w-full border rounded p-2">
        <input type="password" name="password" placeholder="Password" required autocomplete="new-password" class="w-full border rounded p-2">
        <input type="password" name="password_confirmation" placeholder="Confirm password" required autocomplete="new-password" class="w-full border rounded p-2">
        <button class="btn btn-primary w-full justify-center">Register</button>
    </form>
    <p class="text-sm"><a href="{{ route('login') }}">Already registered?</a></p>
</x-layouts.auth>
