<x-layouts.app title="Profile">
    <form method="POST" action="{{ route('profile.update') }}" class="space-y-3 max-w-lg bg-white p-4 rounded shadow">
        @csrf
        @method('PUT')
        <h2 class="font-semibold">Details</h2>
        <label class="block text-sm">Name <input name="name" value="{{ old('name', $user->name) }}" required class="w-full border rounded p-2"></label>
        <label class="block text-sm">Email <input type="email" name="email" value="{{ old('email', $user->email) }}" required class="w-full border rounded p-2"></label>
        <label class="block text-sm">Pronouns
            <select name="pronoun" class="w-full border rounded p-2">
                <option value="">Prefer not to say</option>
                @foreach ($pronouns as $pronoun)
                    <option value="{{ $pronoun->value }}" @selected(old('pronoun', $user->pronoun?->value) === $pronoun->value)>{{ $pronoun->label() }}</option>
                @endforeach
            </select>
        </label>
        <label class="block text-sm">Home currency
            <select name="home_currency" class="w-full border rounded p-2">
                <option value="" @selected(old('home_currency', $user->home_currency) === null)>Not set</option>
                @foreach ($currencies as $code)
                    <option value="{{ $code }}" @selected(old('home_currency', $user->home_currency) === $code)>{{ $code }}</option>
                @endforeach
            </select>
        </label>
        <label class="block text-sm">Current password (only needed to change your email)
            <input type="password" name="current_password" autocomplete="current-password" class="w-full border rounded p-2">
        </label>
        <button class="rounded bg-gray-900 text-white px-4 py-2">Save</button>
    </form>

    <form method="POST" action="{{ route('profile.password') }}" class="space-y-3 max-w-lg bg-white p-4 rounded shadow">
        @csrf
        @method('PUT')
        <h2 class="font-semibold">Password</h2>
        <label class="block text-sm">Current password <input type="password" name="current_password" required autocomplete="current-password" class="w-full border rounded p-2"></label>
        <label class="block text-sm">New password <input type="password" name="password" required autocomplete="new-password" class="w-full border rounded p-2"></label>
        <label class="block text-sm">Confirm new password <input type="password" name="password_confirmation" required autocomplete="new-password" class="w-full border rounded p-2"></label>
        <p class="text-xs text-gray-600">Signed up with a passkey and never set a password? <a href="{{ route('password.request') }}" class="underline">Use "Forgot your password"</a> to set one first.</p>
        <button class="rounded bg-gray-900 text-white px-4 py-2">Change password</button>
    </form>

    <div class="space-y-2 max-w-lg bg-white p-4 rounded shadow">
        <h2 class="font-semibold">Passkeys</h2>
        <p class="text-sm">You have {{ $passkeyCount }} {{ str('passkey')->plural($passkeyCount) }}.</p>
        <p><a href="{{ route('account.passkeys') }}" class="underline text-sm">Manage passkeys</a></p>
    </div>

    <div class="space-y-2 max-w-lg bg-white p-4 rounded shadow">
        <h2 class="font-semibold">Add campaigns from the page you are looking at</h2>
        <p class="text-sm">On a project page, click the bookmark to prefill the add-campaign form. Nothing is fetched by this site: it only reads the page's title, image and canonical link in your browser.</p>
        <p><a href="{{ $bookmarklet }}" class="inline-block rounded bg-gray-900 text-white px-4 py-2" id="bookmarklet">Add to Materialistic</a></p>
        <p class="text-xs text-gray-600">To install it, drag this to your bookmarks bar.</p>
    </div>

    @can('admin.access')
        <div class="space-y-2 max-w-lg bg-white p-4 rounded shadow">
            <h2 class="font-semibold">Admin</h2>
            <p><a href="{{ route('admin.users.index') }}" class="underline text-sm">Manage users</a></p>
        </div>
    @endcan

    <form method="POST" action="{{ route('logout') }}" class="max-w-lg">
        @csrf
        <button class="rounded border px-4 py-2 bg-white">Log out</button>
    </form>
</x-layouts.app>
