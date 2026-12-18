<x-layouts.auth title="Sign in">
    <button type="button" id="passkey-login" class="w-full rounded bg-gray-900 text-white py-2">Sign in with a passkey</button>
    <p id="passkey-error" class="text-red-600 text-sm"></p>
    <hr>
    <form method="POST" action="{{ route('login') }}" class="space-y-3">
        @csrf
        <input type="email" name="email" value="{{ old('email') }}" placeholder="Email" required autocomplete="username webauthn" class="w-full border rounded p-2">
        <input type="password" name="password" placeholder="Password" required autocomplete="current-password" class="w-full border rounded p-2">
        <label class="text-sm"><input type="checkbox" name="remember"> Remember me</label>
        <button class="w-full rounded border py-2">Sign in with password</button>
    </form>
    <p class="text-sm"><a href="{{ route('password.request') }}" class="underline">Forgot your password?</a> · <a href="{{ route('register') }}" class="underline">Register</a></p>
    @vite('resources/js/passkeys.js')
</x-layouts.auth>
