<?php

namespace App\Console\Commands;

use App\Actions\FetchExchangeRatesAction;
use App\Models\Campaign;
use App\Models\ExchangeRate;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use RuntimeException;

class BackfillExchangeRates extends Command
{
    protected $signature = 'rates:backfill {--limit=50 : Maximum number of dates to fetch}';

    protected $description = 'Fetch historical exchange rates for past campaign end dates with no stored rates (each date costs one Open Exchange Rates request)';

    public function handle(FetchExchangeRatesAction $fetch): int
    {
        $limit = (string) $this->option('limit');

        if (! ctype_digit($limit) || (int) $limit < 1) {
            $this->error('--limit must be a positive integer.');

            return self::FAILURE;
        }

        $stored = ExchangeRate::query()->pluck('date')
            ->map(fn (Carbon $date) => $date->toDateString())
            ->all();

        $missing = Campaign::query()
            ->whereNotNull('date_end')
            ->where('date_end', '<', now())
            ->pluck('date_end')
            ->map(fn (Carbon $date) => $date->toDateString())
            ->unique()
            ->diff($stored)
            ->sort()
            ->values();

        if ($missing->isEmpty()) {
            $this->info('Nothing to backfill.');

            return self::SUCCESS;
        }

        $done = 0;

        foreach ($missing->take((int) $limit) as $day) {
            if ($done > 0) {
                usleep(200000);
            }

            try {
                $fetch->execute(Carbon::parse($day));
            } catch (RuntimeException $e) {
                $this->error("Stopped on {$day}: {$e->getMessage()}");

                return self::FAILURE;
            }

            $done++;
        }

        $this->info("Backfilled {$done} of {$missing->count()} missing dates.");

        return self::SUCCESS;
    }
}
