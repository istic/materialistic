<?php

namespace App\Actions;

use App\Models\ExchangeRate;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class FetchExchangeRatesAction
{
    /**
     * Fetch and store the rates for $date (latest when null); returns the existing row if already stored.
     *
     * @throws RuntimeException when the app id is missing or the API call fails or returns junk
     */
    public function execute(?Carbon $date = null): ExchangeRate
    {
        $appId = config('services.openexchangerates.app_id');

        if (! is_string($appId) || $appId === '') {
            throw new RuntimeException('OPENEXCHANGERATES_APP_ID is not set.');
        }

        $day = ($date ?? now())->toDateString();

        $existing = ExchangeRate::whereDate('date', $day)->first();

        if ($existing !== null) {
            return $existing;
        }

        $path = $date !== null ? "historical/{$day}.json" : 'latest.json';

        try {
            $json = Http::timeout(10)->connectTimeout(5)->retry(3, 500)
                ->get("https://openexchangerates.org/api/{$path}", ['app_id' => $appId])
                ->throw()
                ->json();
        } catch (RequestException|ConnectionException $e) {
            throw new RuntimeException('Open Exchange Rates request failed: '.$e->getMessage(), previous: $e);
        }

        if (! is_array($json) || ! isset($json['rates']) || ! is_array($json['rates'])) {
            throw new RuntimeException('Open Exchange Rates returned an unexpected response.');
        }

        return ExchangeRate::create([
            'date' => $day,
            'base' => is_string($json['base'] ?? null) ? $json['base'] : 'USD',
            'rates' => $json['rates'],
        ]);
    }
}
