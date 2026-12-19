<x-layouts.app title="By lateness">
    @unless ($hasHomeCurrency)
        <p class="text-sm">Set your home currency in <a href="{{ route('account.settings') }}" class="underline">Settings</a>; values are shown in USD.</p>
    @endunless
    @if ($lateness['unconverted'] > 0)
        <p class="text-sm">{{ $lateness['unconverted'] }} pledge(s) could not be converted to {{ $home }} (no exchange rate); they are listed below but not plotted.</p>
    @endif
    @if ($lateness['dropped'] > 0)
        <p class="text-sm">{{ $lateness['dropped'] }} pledge(s) are left out because their deadline is not after their campaign ended.</p>
    @endif

    <p class="text-sm">
        <a href="{{ route('breakdown.lateness') }}" class="{{ $status === null ? 'font-semibold' : 'underline' }}">All</a> |
        <a href="{{ route('breakdown.lateness', ['status' => 'delivered']) }}" class="{{ $status === 'delivered' ? 'font-semibold' : 'underline' }}">Delivered</a> |
        <a href="{{ route('breakdown.lateness', ['status' => 'waiting']) }}" class="{{ $status === 'waiting' ? 'font-semibold' : 'underline' }}">In Flight</a>
    </p>

    <p class="text-sm">
        <label>Category
            <select data-category-filter="lateness-chart" class="border rounded p-1">
                <option value="">All categories</option>
                @foreach ($lateness['datasets'] as $dataset)
                    <option value="{{ $dataset['label'] }}">{{ $dataset['label'] }}</option>
                @endforeach
            </select>
        </label>
    </p>

    <div class="min-h-[420px] lg:h-[600px] bg-white rounded shadow p-2"><canvas id="lateness-chart" data-chart="bubble" data-legend="off" data-currency="{{ $home }}"
        data-title="Lateness against time allowed ({{ $home }})"
        data-datasets="{{ json_encode($lateness['datasets']) }}"></canvas></div>

    <table class="w-full text-sm bg-white rounded shadow">
        <thead>
            <tr class="text-left border-b">
                <th class="p-2">Name</th>
                <th class="p-2">Value ({{ $home }})</th>
                <th class="p-2">Category</th>
                <th class="p-2">Lateness (weeks)</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($lateness['points'] as $point)
                <tr class="border-b">
                    <td class="p-2">{{ $point['name'] }}</td>
                    <td class="p-2">{{ $point['value'] === null ? '-' : number_format($point['value'], 2) }}</td>
                    <td class="p-2">{{ $point['category'] }}</td>
                    <td class="p-2">{{ number_format($point['lateness'], 1) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    @vite('resources/js/charts.js')
</x-layouts.app>
