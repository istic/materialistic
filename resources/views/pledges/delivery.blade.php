<x-layouts.app title="When did it arrive?">
    <p class="text-sm"><strong>{{ $pledge->campaign->name }}</strong></p>
    <form method="POST" action="{{ route('pledges.delivery', $pledge) }}" class="space-y-3 max-w-lg bg-white p-4 rounded shadow">
        @csrf
        @method('PATCH')
        <fieldset class="text-sm">
            <legend>Has it been delivered?</legend>
            @foreach (['Yes', 'Partially', 'No'] as $option)
                <label class="mr-3">
                    <input type="radio" name="delivered" value="{{ $option }}" @checked(old('delivered', $selected) === $option)> {{ $option }}
                </label>
            @endforeach
        </fieldset>
        <label class="block text-sm">Delivery date
            <input type="date" name="date_delivered" value="{{ old('date_delivered', $pledge->date_delivered?->toDateString() ?? $suggestedDate) }}" max="{{ $suggestedDate }}" class="w-full border rounded p-2">
        </label>
        @error('date_delivered')
            <p class="text-sm text-red-700">{{ $message }}</p>
        @enderror
        <button class="rounded bg-gray-900 text-white px-4 py-2">Save</button>
    </form>
</x-layouts.app>
