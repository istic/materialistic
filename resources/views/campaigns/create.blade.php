<x-layouts.app title="Add a campaign">
    <form method="POST" action="{{ route('campaigns.store') }}" class="space-y-3 max-w-lg bg-white p-4 rounded shadow">
        @csrf
        <label class="block text-sm">Name <input name="name" value="{{ old('name') }}" required class="w-full border rounded p-2"></label>
        <label class="block text-sm">Campaign URL <input type="url" name="url" value="{{ old('url') }}" required class="w-full border rounded p-2"></label>
        <label class="block text-sm">Funding target <input type="number" min="0" name="target" value="{{ old('target') }}" required class="w-full border rounded p-2"></label>
        <label class="block text-sm">Status
            <select name="status" required class="w-full border rounded p-2">
                @foreach ($statuses as $status)
                    <option value="{{ $status->value }}" @selected(old('status') === $status->value)>{{ ucfirst($status->value) }}</option>
                @endforeach
            </select>
        </label>
        <label class="block text-sm">Creator <input name="creator" value="{{ old('creator') }}" required class="w-full border rounded p-2"></label>
        <label class="block text-sm">Currency (3 letters) <input name="currency" value="{{ old('currency') }}" maxlength="3" required class="w-full border rounded p-2"></label>
        <label class="block text-sm">Category <input name="category" value="{{ old('category') }}" required class="w-full border rounded p-2"></label>
        <label class="block text-sm">Country (2 letters) <input name="country" value="{{ old('country') }}" maxlength="2" required class="w-full border rounded p-2"></label>
        <button class="rounded bg-gray-900 text-white px-4 py-2">Add campaign</button>
    </form>
</x-layouts.app>
