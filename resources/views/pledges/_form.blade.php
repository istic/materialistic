<label class="block text-sm">Backing tier <input name="backing_tier" value="{{ old('backing_tier', $pledge->backing_tier) }}" required class="w-full border rounded p-2"></label>
<label class="block text-sm">Description (what you expect to receive)
    <textarea name="description" class="w-full border rounded p-2">{{ old('description', $pledge->description) }}</textarea>
</label>
<label class="block text-sm">Pledge ({{ $campaign->currency }}) <input name="value" value="{{ old('value', $pledge->value) }}" class="w-full border rounded p-2"></label>
<fieldset class="text-sm">
    <legend>Has it been delivered?</legend>
    @foreach ($deliveredOptions as $option)
        <label class="mr-3">
            <input type="radio" name="delivered" value="{{ $option->value }}" @checked(old('delivered', $pledge->delivered->value) === $option->value)> {{ $option->value }}
        </label>
    @endforeach
</fieldset>
<label class="block text-sm">Promised date <input type="date" name="date_promised" value="{{ old('date_promised', $pledge->date_promised?->toDateString()) }}" required class="w-full border rounded p-2"></label>
<label class="block text-sm">Reasonable date (optional) <input type="date" name="date_reasonable" value="{{ old('date_reasonable', $pledge->date_reasonable?->toDateString()) }}" class="w-full border rounded p-2"></label>
<label class="block text-sm">Delivered date (optional) <input type="date" name="date_delivered" value="{{ old('date_delivered', $pledge->date_delivered?->toDateString()) }}" class="w-full border rounded p-2"></label>
