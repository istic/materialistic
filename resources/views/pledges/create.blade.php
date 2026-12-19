<x-layouts.app title="Create new pledge">
    @if ($hasExisting)
        <p class="rounded bg-blue-100 p-3 text-sm">Note: You already have a pledge registered for this campaign.</p>
    @endif
    <p class="text-sm"><strong>{{ $campaign->name }}</strong> by {{ $campaign->creator }} ({{ $campaign->currency }})</p>
    <form method="POST" action="{{ route('pledges.store') }}" class="space-y-3 max-w-lg border border-rule p-4 rounded">
        @csrf
        <input type="hidden" name="campaign_id" value="{{ $campaign->id }}">
        @include('pledges._form')
        <button class="btn btn-primary">Save pledge</button>
    </form>
</x-layouts.app>
