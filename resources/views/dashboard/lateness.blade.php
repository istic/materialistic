<x-layouts.app title="By lateness">
    @unless ($hasHomeCurrency)
        <p class="text-sm">Set your home currency in <a href="{{ route('account.settings') }}" class="underline">Settings</a>; values are shown in USD.</p>
    @endunless
    @if ($lateness['unconverted'] > 0)
        <p class="text-sm">{{ $lateness['unconverted'] }} pledge(s) could not be converted to {{ $home }} (no exchange rate) and are plotted with a value of zero.</p>
    @endif
    @if ($lateness['dropped'] > 0)
        <p class="text-sm">{{ $lateness['dropped'] }} pledge(s) are left out because their deadline is not after their campaign ended.</p>
    @endif

    <p class="text-sm">
        <a href="{{ route('breakdown.lateness') }}" class="{{ $status === null ? 'font-semibold' : 'underline' }}">All</a> |
        <a href="{{ route('breakdown.lateness', ['status' => 'delivered']) }}" class="{{ $status === 'delivered' ? 'font-semibold' : 'underline' }}">Delivered</a> |
        <a href="{{ route('breakdown.lateness', ['status' => 'waiting']) }}" class="{{ $status === 'waiting' ? 'font-semibold' : 'underline' }}">In Flight</a>
    </p>

    <div class="h-96 bg-white rounded shadow p-2"><canvas data-chart="bubble" data-title="Lateness against time allowed ({{ $home }})"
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
                    <td class="p-2">{{ number_format($point['value'], 2) }}</td>
                    <td class="p-2">{{ $point['category'] }}</td>
                    <td class="p-2">{{ number_format($point['lateness'], 1) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    @vite('resources/js/charts.js')
</x-layouts.app>
