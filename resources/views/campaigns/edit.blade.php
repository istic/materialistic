<x-layouts.app title="Edit campaign dates">
    <p class="text-sm"><strong>{{ $campaign->name }}</strong> by {{ $campaign->creator }}</p>
    <p class="text-sm text-gray-700">Campaigns are shared, so a correction here changes the dates for everyone who backed it.</p>
    <form method="POST" action="{{ route('campaigns.update', $campaign) }}" class="space-y-3 max-w-lg border border-rule p-4 rounded">
        @csrf
        @method('PUT')
        <label class="block text-sm">Campaign start date (optional)
            <input type="date" name="date_start" value="{{ old('date_start', $campaign->date_start?->toDateString()) }}" class="w-full border rounded p-2">
        </label>
        <label class="block text-sm">Campaign end date
            <input type="date" name="date_end" value="{{ old('date_end', $campaign->date_end?->toDateString()) }}" required class="w-full border rounded p-2">
        </label>
        <button class="btn btn-primary">Save dates</button>
    </form>
</x-layouts.app>
