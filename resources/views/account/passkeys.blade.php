<x-layouts.auth title="Passkeys">
    <p id="passkey-error" class="text-red-600 text-sm"></p>
    <ul class="space-y-2">
        @forelse (auth()->user()->passkeys as $passkey)
            <li class="flex justify-between items-center">
                <span>{{ $passkey->name }}</span>
                <form method="POST" action="{{ route('passkey.destroy', $passkey) }}">
                    @csrf
                    @method('DELETE')
                    <button class="text-sm underline text-red-600">Delete</button>
                </form>
            </li>
        @empty
            <li class="text-sm text-gray-600">No passkeys yet.</li>
        @endforelse
    </ul>
    <form id="passkey-register" class="flex gap-2">
        <input name="name" placeholder="Passkey name (e.g. Laptop)" required class="flex-1 border rounded p-2">
        <button class="rounded bg-gray-900 text-white px-3">Add a passkey</button>
    </form>
    <p><a href="{{ route('profile') }}" class="underline text-sm">Back to your profile</a></p>
    @vite('resources/js/passkeys.js')
</x-layouts.auth>
