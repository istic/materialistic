<x-layouts.app title="Add a campaign">
    <form method="GET" action="{{ route('campaigns.create') }}" class="space-y-3 max-w-lg bg-white p-4 rounded shadow mb-4">
        <label class="block text-sm">Paste a project URL
            <input type="url" name="url" placeholder="https://www.kickstarter.com/projects/..." class="w-full border rounded p-2">
        </label>
        <button class="rounded bg-gray-700 text-white px-4 py-2">Prefill the form</button>
        <p class="text-xs text-gray-600">Or use the <a href="{{ route('account.settings') }}" class="underline">bookmarklet on the Settings page</a> to prefill from the page you are looking at.</p>
    </form>

    <form method="POST" action="{{ route('campaigns.store') }}" class="space-y-3 max-w-lg bg-white p-4 rounded shadow">
        @csrf
        <input type="hidden" name="photo" value="{{ old('photo', $defaults['photo'] ?? '') }}">
        <label class="block text-sm">Name <input name="name" value="{{ old('name', $defaults['name'] ?? '') }}" required class="w-full border rounded p-2"></label>
        <label class="block text-sm">Campaign URL <input type="url" name="url" value="{{ old('url', $defaults['url'] ?? '') }}" required class="w-full border rounded p-2"></label>
        <label class="block text-sm">Funding target <input type="number" min="0" name="target" value="{{ old('target') }}" required class="w-full border rounded p-2"></label>
        <label class="block text-sm">Status
            <select name="status" required class="w-full border rounded p-2">
                @foreach ($statuses as $status)
                    <option value="{{ $status->value }}" @selected(old('status') === $status->value)>{{ ucfirst($status->value) }}</option>
                @endforeach
            </select>
        </label>
        <label class="block text-sm">Creator <input name="creator" value="{{ old('creator', $defaults['creator'] ?? '') }}" required class="w-full border rounded p-2"></label>
        <label class="block text-sm">Currency (3 letters) <input name="currency" value="{{ old('currency', $defaults['currency'] ?? '') }}" maxlength="3" required class="w-full border rounded p-2"></label>
        <label class="block text-sm">Category <input name="category" value="{{ old('category', $defaults['category'] ?? '') }}" required class="w-full border rounded p-2"></label>
        <label class="block text-sm">Country (2 letters) <input name="country" value="{{ old('country') }}" maxlength="2" required class="w-full border rounded p-2"></label>
        <button class="rounded bg-gray-900 text-white px-4 py-2">Add campaign</button>
    </form>
</x-layouts.app>
