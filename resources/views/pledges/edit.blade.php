<x-layouts.app title="Edit pledge">
    <p class="text-sm"><strong>{{ $campaign->name }}</strong> by {{ $campaign->creator }} ({{ $campaign->currency }})
        @can('update', $campaign)
            &middot; <a href="{{ route('campaigns.edit', $campaign) }}" class="underline">Edit campaign dates</a>
        @endcan
    </p>
    <form method="POST" action="{{ route('pledges.update', $pledge) }}" class="space-y-3 max-w-lg border border-rule p-4 rounded">
        @csrf
        @method('PUT')
        @include('pledges._form')
        <button class="btn btn-primary">Save pledge</button>
    </form>
    <form method="POST" action="{{ route('pledges.destroy', $pledge) }}" onsubmit="return confirm('Delete this pledge?')">
        @csrf
        @method('DELETE')
        <button class="btn btn-danger">Delete pledge</button>
    </form>
</x-layouts.app>
