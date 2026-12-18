<x-layouts.auth title="Verify your email">
    <p class="text-sm">Click the link we emailed you. Didn't get it?</p>
    <form method="POST" action="{{ route('verification.send') }}">
        @csrf
        <button class="rounded border px-3 py-2">Resend verification email</button>
    </form>
    <form method="POST" action="{{ route('logout') }}">
        @csrf
        <button class="text-sm underline">Log out</button>
    </form>
</x-layouts.auth>
