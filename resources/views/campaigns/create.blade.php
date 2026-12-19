<x-layouts.app title="Add a campaign">
    <form method="GET" action="{{ route('campaigns.create') }}" class="space-y-3 max-w-lg border border-rule p-4 rounded mb-4">
        <label class="block text-sm">Paste a project URL
            <input type="url" name="url" placeholder="https://www.kickstarter.com/projects/..." class="w-full border rounded p-2">
        </label>
        <button class="btn btn-default">Prefill the form</button>
    </form>

    @include('partials.bookmarklet')

    <form method="POST" action="{{ route('campaigns.store') }}" class="space-y-3 max-w-lg border border-rule p-4 rounded">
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
        <label class="block text-sm">Campaign start date (optional) <input type="date" name="date_start" value="{{ old('date_start') }}" class="w-full border rounded p-2"></label>
        <label class="block text-sm">Campaign end date <input type="date" name="date_end" value="{{ old('date_end') }}" required class="w-full border rounded p-2"></label>
        <button class="btn btn-primary">Add campaign</button>
    </form>

    @vite('resources/js/bookmarklet.js')
</x-layouts.app>
