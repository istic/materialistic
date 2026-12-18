<x-layouts.app title="My pledges">
    <div class="flex flex-wrap gap-4 text-sm">
        <a href="/my/projects" class="{{ $status === null ? 'font-semibold' : 'underline' }}">All</a>
        <a href="/my/projects?status=waiting" class="{{ $status === 'waiting' ? 'font-semibold' : 'underline' }}">Waiting</a>
        <a href="/my/projects?status=delivered" class="{{ $status === 'delivered' ? 'font-semibold' : 'underline' }}">Delivered</a>
        <a href="{{ route('campaigns.create') }}" class="underline ml-auto">Add a campaign</a>
    </div>

    @if ($pledges->isEmpty())
        <p class="text-sm">No pledges yet. <a href="{{ route('campaigns.create') }}" class="underline">Add a campaign</a>.</p>
    @else
        <table class="w-full text-sm bg-white rounded shadow">
            <thead>
                <tr class="text-left border-b">
                    <th class="p-2">Campaign</th>
                    <th class="p-2">Tier</th>
                    <th class="p-2">Value</th>
                    <th class="p-2">Deadline ({{ $reasonable ? 'Reasonable' : 'Original' }})</th>
                    <th class="p-2">Status</th>
                    <th class="p-2">Actions</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($pledges as $pledge)
                    <tr class="border-b align-top">
                        <td class="p-2">
                            @if (preg_match('#^https?://#i', (string) $pledge->campaign->url))
                                <a href="{{ $pledge->campaign->url }}" target="_blank" rel="noopener" class="underline">{{ $pledge->campaign->name }}</a>
                            @else
                                {{ $pledge->campaign->name }}
                            @endif
                        </td>
                        <td class="p-2">{{ $pledge->backing_tier }}</td>
                        <td class="p-2">{{ $pledge->campaign->currency }} {{ $pledge->value }}</td>
                        <td class="p-2">{{ $pledge->deadline($reasonable)?->toDateString() }}</td>
                        <td class="p-2">{{ $pledge->status($reasonable)->label() }}</td>
                        <td class="p-2 flex flex-wrap gap-2">
                            <a href="{{ route('pledges.edit', $pledge) }}" class="underline">Edit</a>
                            <form method="POST" action="{{ route('pledges.delivery', $pledge) }}">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="delivered" value="Yes">
                                <input type="hidden" name="date_delivered" value="{{ now()->toDateString() }}">
                                <button class="underline">Mark delivered</button>
                            </form>
                            <form method="POST" action="{{ route('pledges.delivery', $pledge) }}">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="delivered" value="Failed">
                                <button class="underline">Mark failed</button>
                            </form>
                            @if ($pledge->delivered !== \App\Enums\Delivered::No)
                                <form method="POST" action="{{ route('pledges.delivery', $pledge) }}">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="delivered" value="No">
                                    <button class="underline">Reset</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif
</x-layouts.app>
