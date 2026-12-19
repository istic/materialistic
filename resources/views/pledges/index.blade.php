<x-layouts.app title="My pledges">
    <div class="flex flex-wrap gap-4 text-sm">
        @foreach ($tabs as $key => $label)
            <a href="/my/projects?status={{ $key }}" class="{{ $status === $key ? 'font-semibold' : 'underline' }}">{{ $label }}</a>
        @endforeach
        <a href="{{ route('campaigns.create') }}" class="underline ml-auto">Add a campaign</a>
    </div>

    @if ($rows->isEmpty())
        <p class="text-sm">No pledges here. <a href="{{ route('campaigns.create') }}" class="underline">Add a campaign</a>.</p>
    @else
        <table class="w-full text-sm bg-white rounded shadow">
            <thead>
                <tr class="text-left border-b">
                    <th class="p-2">Site</th>
                    <th class="p-2">Name</th>
                    <th class="p-2">Status</th>
                    <th class="p-2">Concluded</th>
                    <th class="p-2">Deadline ({{ $reasonable ? 'Reasonable' : 'Original' }})</th>
                    <th class="p-2">Value ({{ $home }})</th>
                    <th class="p-2">Actions</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($rows as $row)
                    <tr class="border-b align-top">
                        <td class="p-2">
                            @if ($row['icon'])
                                <img src="{{ asset($row['icon']) }}" alt="{{ $row['site'] }}" title="{{ $row['site'] }}" class="h-5 w-5">
                            @else
                                <span data-site-badge class="rounded bg-gray-200 px-1 text-xs">{{ $row['site'] }}</span>
                            @endif
                        </td>
                        <td class="p-2">
                            @if ($row['url'])
                                <a href="{{ $row['url'] }}" target="_blank" rel="noopener" class="underline">{{ $row['name'] }}</a>
                            @else
                                {{ $row['name'] }}
                            @endif
                        </td>
                        <td class="p-2">{{ $row['status'] }}</td>
                        <td class="p-2" data-concluded>{{ $row['concluded'] }}</td>
                        <td class="p-2">{{ $row['deadline'] }}</td>
                        <td class="p-2" data-value>{{ $row['value'] }}</td>
                        <td class="p-2 flex flex-wrap gap-2">
                            <a href="{{ route('pledges.delivery.edit', $row['pledge']) }}" class="underline">Arrived</a>
                            @if ($status !== 'failed')
                                <form method="POST" action="{{ route('pledges.delivery', $row['pledge']) }}">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="delivered" value="Failed">
                                    <button class="underline">Failed</button>
                                </form>
                            @endif
                            <a href="{{ route('pledges.edit', $row['pledge']) }}" class="underline">Edit</a>
                            @if ($status !== 'waiting')
                                <form method="POST" action="{{ route('pledges.delivery', $row['pledge']) }}">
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
