<x-layouts.app title="Edit pledge">
    <p class="text-sm"><strong>{{ $campaign->name }}</strong> by {{ $campaign->creator }} ({{ $campaign->currency }})</p>
    <form method="POST" action="{{ route('pledges.update', $pledge) }}" class="space-y-3 max-w-lg bg-white p-4 rounded shadow">
        @csrf
        @method('PUT')
        @include('pledges._form')
        <button class="rounded bg-gray-900 text-white px-4 py-2">Save pledge</button>
    </form>
    <form method="POST" action="{{ route('pledges.destroy', $pledge) }}" onsubmit="return confirm('Delete this pledge?')">
        @csrf
        @method('DELETE')
        <button class="rounded bg-red-700 text-white px-4 py-2 text-sm">Delete pledge</button>
    </form>
</x-layouts.app>
