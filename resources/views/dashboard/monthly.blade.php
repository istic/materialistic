<x-layouts.app title="Monthly Spend">
    @unless ($hasHomeCurrency)
        <p class="text-sm">Set your home currency in your <a href="{{ route('profile') }}" class="underline">Profile</a>; values are shown in USD.</p>
    @endunless
    @if ($breakdown['unconverted'] > 0)
        <p class="text-sm">{{ $breakdown['unconverted'] }} pledge(s) could not be converted to {{ $home }} (no exchange rate) and are left out of the chart.</p>
    @endif
    @if ($breakdown['undated'] > 0)
        <p class="text-sm">{{ $breakdown['undated'] }} pledge(s) are left out because their campaign has no end date.</p>
    @endif

    <div class="h-96 bg-white rounded shadow p-2"><canvas data-chart="stacked-bar" data-title="Value by campaign end month ({{ $home }})"
        data-labels="{{ json_encode($breakdown['labels']) }}"
        data-datasets="{{ json_encode($breakdown['datasets']) }}"></canvas></div>

    @foreach ($breakdown['months'] as $month)
        @if ($month['pledges'] !== [])
            <h2 class="font-semibold mt-4">{{ $month['label'] }}</h2>
            <table class="w-full text-sm bg-white rounded shadow">
                <thead>
                    <tr class="text-left border-b">
                        <th class="p-2">Campaign</th>
                        <th class="p-2">Tier</th>
                        <th class="p-2">Value ({{ $home }})</th>
                        <th class="p-2">Status</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($month['pledges'] as $pledge)
                        <tr class="border-b">
                            <td class="p-2">{{ $pledge['campaign'] }}</td>
                            <td class="p-2">{{ $pledge['tier'] }}</td>
                            <td class="p-2">{{ $pledge['value'] === null ? '-' : number_format($pledge['value'], 2) }}</td>
                            <td class="p-2">{{ $pledge['status'] }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    @endforeach

    @vite('resources/js/charts.js')
</x-layouts.app>
