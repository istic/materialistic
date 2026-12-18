<x-layouts.app title="Stats">
    @unless ($hasHomeCurrency)
        <p class="text-sm">Set your home currency in <a href="{{ route('account.settings') }}" class="underline">Settings</a>; values are shown in USD.</p>
    @endunless
    @if ($summary['unconverted'] > 0)
        <p class="text-sm">{{ $summary['unconverted'] }} pledge(s) could not be converted to {{ $home }} (no exchange rate) and are left out of the money totals.</p>
    @endif

    <div class="grid gap-4 md:grid-cols-2">
        <div class="h-72 bg-white rounded shadow p-2"><canvas data-chart="pie" data-title="By count"
            data-labels="{{ json_encode(array_keys($summary['byCount'])) }}"
            data-values="{{ json_encode(array_values($summary['byCount'])) }}"
            data-colors='["#16a34a","#2563eb","#dc2626"]'></canvas></div>
        <div class="h-72 bg-white rounded shadow p-2"><canvas data-chart="pie" data-title="By value ({{ $home }})"
            data-labels="{{ json_encode(array_keys($summary['byValue'])) }}"
            data-values="{{ json_encode(array_values($summary['byValue'])) }}"
            data-colors='["#16a34a","#2563eb","#dc2626"]'></canvas></div>
        <div class="h-72 bg-white rounded shadow p-2"><canvas data-chart="pie" data-title="Lateness by count"
            data-labels="{{ json_encode(array_keys($summary['byLateness'])) }}"
            data-values="{{ json_encode(array_values($summary['byLateness'])) }}"
            data-colors='["#16a34a","#f59e0b","#dc2626","#2563eb"]'></canvas></div>
        <div class="h-72 bg-white rounded shadow p-2"><canvas data-chart="pie" data-title="Lateness"
            data-labels="{{ json_encode(array_keys($summary['howLate'])) }}"
            data-values="{{ json_encode(array_values($summary['howLate'])) }}"
            data-colors='["#16a34a","#65a30d","#f59e0b","#ea580c","#dc2626"]'></canvas></div>
    </div>

    <table class="w-full text-sm bg-white rounded shadow">
        <thead>
            <tr class="text-left border-b">
                <th class="p-2"></th>
                <th class="p-2">Count</th>
                <th class="p-2">Total ({{ $home }})</th>
                <th class="p-2">Average ({{ $home }})</th>
                <th class="p-2">Median ({{ $home }})</th>
            </tr>
        </thead>
        <tbody>
            @foreach (['total' => 'Total', 'waiting' => 'Waiting', 'delivered' => 'Delivered', 'failed' => 'Failed'] as $key => $label)
                <tr class="border-b">
                    <td class="p-2 font-semibold">{{ $label }}</td>
                    <td class="p-2">{{ $summary['groups'][$key]['count'] }}</td>
                    <td class="p-2">{{ $home }} {{ number_format($summary['groups'][$key]['total'], 2) }}</td>
                    <td class="p-2">{{ $home }} {{ number_format($summary['groups'][$key]['average'], 2) }}</td>
                    <td class="p-2">{{ $home }} {{ number_format($summary['groups'][$key]['median'], 2) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <table class="w-full text-sm bg-white rounded shadow">
        <thead>
            <tr class="text-left border-b">
                <th class="p-2">Category</th>
                <th class="p-2">Average lateness (days)</th>
                <th class="p-2">Average cost ({{ $home }})</th>
            </tr>
        </thead>
        <tbody>
            @foreach (array_unique([...array_keys($summary['latenessByCategory']), ...array_keys($summary['costByCategory'])]) as $category)
                <tr class="border-b">
                    <td class="p-2">{{ $category }}</td>
                    <td class="p-2">{{ isset($summary['latenessByCategory'][$category]) ? number_format($summary['latenessByCategory'][$category], 1) : '-' }}</td>
                    <td class="p-2">{{ isset($summary['costByCategory'][$category]) ? number_format($summary['costByCategory'][$category], 2) : '-' }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    @vite('resources/js/charts.js')
</x-layouts.app>
