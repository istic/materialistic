<?php

namespace App\Console\Commands;

use App\Models\ExchangeRate;
use Illuminate\Console\Command;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;

class FetchExchangeRates extends Command
{
    protected $signature = 'rates:fetch {--date= : Fetch the historical rates for YYYY-MM-DD instead of the latest}';

    protected $description = 'Fetch exchange rates from Open Exchange Rates and store them for the date';

    public function handle(): int
    {
        $appId = config('services.openexchangerates.app_id');

        if (! is_string($appId) || $appId === '') {
            $this->error('OPENEXCHANGERATES_APP_ID is not set.');

            return self::FAILURE;
        }

        $option = $this->option('date');

        if ($option !== null && ! preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $option)) {
            $this->error('--date must look like 2024-01-31.');

            return self::FAILURE;
        }

        $date = $option !== null ? Carbon::parse((string) $option) : now();

        if (ExchangeRate::whereDate('date', $date->toDateString())->exists()) {
            $this->info("Rates for {$date->toDateString()} are already stored.");

            return self::SUCCESS;
        }

        $path = $option !== null ? "historical/{$date->toDateString()}.json" : 'latest.json';

        try {
            $json = Http::timeout(10)->connectTimeout(5)->retry(3, 500)
                ->get("https://openexchangerates.org/api/{$path}", ['app_id' => $appId])
                ->throw()
                ->json();
        } catch (RequestException|ConnectionException $e) {
            $this->error('Open Exchange Rates request failed: '.$e->getMessage());

            return self::FAILURE;
        }

        if (! is_array($json) || ! isset($json['rates']) || ! is_array($json['rates'])) {
            $this->error('Open Exchange Rates returned an unexpected response.');

            return self::FAILURE;
        }

        ExchangeRate::create([
            'date' => $date->toDateString(),
            'base' => is_string($json['base'] ?? null) ? $json['base'] : 'USD',
            'rates' => $json['rates'],
        ]);

        $this->info("Stored rates for {$date->toDateString()}.");

        return self::SUCCESS;
    }
}
