<?php

namespace App\Console\Commands;

use App\Actions\FetchExchangeRatesAction;
use App\Models\ExchangeRate;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use RuntimeException;

class FetchExchangeRates extends Command
{
    protected $signature = 'rates:fetch {--date= : Fetch the historical rates for YYYY-MM-DD instead of the latest}';

    protected $description = 'Fetch exchange rates from Open Exchange Rates and store them for the date';

    public function handle(FetchExchangeRatesAction $fetch): int
    {
        $option = $this->option('date');

        if ($option !== null && ! preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $option)) {
            $this->error('--date must look like 2024-01-31.');

            return self::FAILURE;
        }

        $date = $option !== null ? Carbon::parse((string) $option) : null;
        $day = ($date ?? now())->toDateString();
        $alreadyStored = ExchangeRate::whereDate('date', $day)->exists();

        try {
            $fetch->execute($date);
        } catch (RuntimeException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $this->info($alreadyStored ? "Rates for {$day} are already stored." : "Stored rates for {$day}.");

        return self::SUCCESS;
    }
}
