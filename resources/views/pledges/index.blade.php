<x-layouts.app title="Campaigns">
    <div class="flex flex-wrap items-end gap-4 text-sm">
        <div class="nav-tabs flex-1">
            @foreach ($tabs as $key => $tab)
                <a href="/my/projects?status={{ $key }}" class="nav-tabs-item" @if ($status === $key) aria-current="true" @endif><x-icon :name="$tab['icon']" /> {{ $tab['label'] }}</a>
            @endforeach
        </div>
        <a href="{{ route('campaigns.create') }}" class="btn btn-primary">Add a campaign</a>
    </div>

    @if ($rows->isEmpty())
        <p class="text-sm">No pledges here. <a href="{{ route('campaigns.create') }}">Add a campaign</a>.</p>
    @else
        <table class="table-clean text-sm">
            <thead>
                <tr>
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
                    <tr>
                        <td class="p-2">
                            @if ($row['icon'])
                                <img src="{{ asset($row['icon']) }}" alt="{{ $row['site'] }}" title="{{ $row['site'] }}" class="h-5 w-5">
                            @else
                                <span data-site-badge class="rounded bg-gray-200 px-1 text-xs">{{ $row['site'] }}</span>
                            @endif
                        </td>
                        <td class="p-2">
                            @if ($row['url'])
                                <a href="{{ $row['url'] }}" target="_blank" rel="noopener">{{ $row['name'] }}</a>
                            @else
                                {{ $row['name'] }}
                            @endif
                        </td>
                        <td class="p-2">{{ $row['status'] }}</td>
                        <td class="p-2" data-concluded>{{ $row['concluded'] }}</td>
                        <td class="p-2">{{ $row['deadline'] }}</td>
                        <td class="p-2" data-value>{{ $row['value'] }}</td>
                        <td class="p-2">
                            <div class="flex flex-wrap items-center gap-2">
                                <div class="btn-group">
                                    <a href="{{ route('pledges.delivery.edit', $row['pledge']) }}" class="btn btn-xs btn-success"><x-icon name="gift" /> Arrived</a>
                                    @if ($status !== 'failed')
                                        <button form="failed-{{ $row['pledge']->id }}" class="btn btn-xs btn-danger"><x-icon name="remove" /> Failed</button>
                                    @endif
                                    <a href="{{ route('pledges.edit', $row['pledge']) }}" class="btn btn-xs btn-default"><x-icon name="edit" /> Edit</a>
                                </div>
                                @if ($status !== 'failed')
                                    <form id="failed-{{ $row['pledge']->id }}" method="POST" action="{{ route('pledges.delivery', $row['pledge']) }}">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="delivered" value="Failed">
                                    </form>
                                @endif
                                @if ($status !== 'waiting')
                                    <form method="POST" action="{{ route('pledges.delivery', $row['pledge']) }}">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="delivered" value="No">
                                        <button class="btn btn-xs btn-default"><x-icon name="time" /> Reset</button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif
</x-layouts.app>
