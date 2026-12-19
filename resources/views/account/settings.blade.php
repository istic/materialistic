<x-layouts.app title="Settings">
    <form method="POST" action="{{ route('account.settings.update') }}" class="space-y-3 max-w-lg bg-white p-4 rounded shadow">
        @csrf
        @method('PUT')
        <label class="block text-sm">Name <input name="name" value="{{ old('name', $user->name) }}" required class="w-full border rounded p-2"></label>
        <label class="block text-sm">Pronouns
            <select name="pronoun" class="w-full border rounded p-2">
                <option value="">Prefer not to say</option>
                @foreach ($pronouns as $pronoun)
                    <option value="{{ $pronoun->value }}" @selected(old('pronoun', $user->pronoun?->value) === $pronoun->value)>{{ $pronoun->label() }}</option>
                @endforeach
            </select>
        </label>
        <label class="block text-sm">Home currency (3 letters, e.g. GBP)
            <input name="home_currency" value="{{ old('home_currency', $user->home_currency) }}" maxlength="3" class="w-full border rounded p-2">
        </label>
        <button class="rounded bg-gray-900 text-white px-4 py-2">Save</button>
    </form>

    <div class="space-y-2 max-w-lg bg-white p-4 rounded shadow mt-4">
        <h2 class="font-semibold">Add campaigns from the page you are looking at</h2>
        <p class="text-sm">On a project page, click the bookmark to prefill the add-campaign form. Nothing is fetched by this site: it only reads the page's title, image and canonical link in your browser.</p>
        <p><a href="{{ $bookmarklet }}" class="inline-block rounded bg-gray-900 text-white px-4 py-2" id="bookmarklet">Add to Materialistic</a></p>
        <p class="text-xs text-gray-600">To install it, drag this to your bookmarks bar.</p>
    </div>
</x-layouts.app>
