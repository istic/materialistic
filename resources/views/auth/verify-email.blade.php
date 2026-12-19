<x-layouts.auth title="Verify your email">
    <p class="text-sm">Click the link we emailed you. Didn't get it?</p>
    <form method="POST" action="{{ route('verification.send') }}">
        @csrf
        <button class="btn btn-primary">Resend verification email</button>
    </form>
    <form method="POST" action="{{ route('logout') }}">
        @csrf
        <button class="btn btn-default"><x-icon name="log-out" /> Log out</button>
    </form>
</x-layouts.auth>
