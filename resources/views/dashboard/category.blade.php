<x-layouts.app title="By category">
    @unless ($hasHomeCurrency)
        <p class="text-sm">Set your home currency in <a href="{{ route('account.settings') }}" class="underline">Settings</a>; values are shown in USD.</p>
    @endunless
    @if ($breakdown['unconverted'] > 0)
        <p class="text-sm">{{ $breakdown['unconverted'] }} pledge(s) could not be converted to {{ $home }} (no exchange rate) and are left out of the money columns.</p>
    @endif

    <table class="w-full text-sm bg-white rounded shadow">
        <thead>
            <tr class="text-left border-b">
                <th class="p-2">Category</th>
                <th class="p-2">Total ({{ $home }})</th>
                <th class="p-2">Median Value ({{ $home }})</th>
                <th class="p-2">Median Lateness (weeks)</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($breakdown['rows'] as $row)
                <tr class="border-b">
                    <td class="p-2">{{ $row['category'] }}</td>
                    <td class="p-2">{{ number_format($row['total'], 2) }}</td>
                    <td class="p-2">{{ number_format($row['median'], 2) }}</td>
                    <td class="p-2">{{ $row['median_lateness_weeks'] === null ? '-' : number_format($row['median_lateness_weeks'], 2) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</x-layouts.app>
