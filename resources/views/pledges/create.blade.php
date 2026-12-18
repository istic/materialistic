<x-layouts.app title="Create new pledge">
    @if ($hasExisting)
        <p class="rounded bg-blue-100 p-3 text-sm">Note: You already have a pledge registered for this campaign.</p>
    @endif
    <p class="text-sm"><strong>{{ $campaign->name }}</strong> by {{ $campaign->creator }} ({{ $campaign->currency }})</p>
    <form method="POST" action="{{ route('pledges.store') }}" class="space-y-3 max-w-lg bg-white p-4 rounded shadow">
        @csrf
        <input type="hidden" name="campaign_id" value="{{ $campaign->id }}">
        @include('pledges._form')
        <button class="rounded bg-gray-900 text-white px-4 py-2">Save pledge</button>
    </form>
</x-layouts.app>
