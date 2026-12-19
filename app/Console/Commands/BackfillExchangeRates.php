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
    protected $signature = 'rates:backfill
        {--limit=50 : Maximum number of dates to fetch}
        {--all : Also fetch exact rates for dates already covered by an earlier stored rate}';

    protected $description = 'Fetch historical exchange rates for past campaign end dates older than the first stored rate (each date costs one Open Exchange Rates request; --all adds every other date without an exact rate)';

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

        // Only campaigns somebody has pledged to are ever converted, so only their dates matter.
        $withoutExactRate = Campaign::query()
            ->has('pledges')
            ->whereNotNull('date_end')
            ->where('date_end', '<', now())
            ->pluck('date_end')
            ->map(fn (Carbon $date) => $date->toDateString())
            ->unique()
            ->diff($stored)
            ->sort()
            ->values();

        // A date with an earlier stored rate already converts (using that rate); only dates older
        // than every stored rate have nothing to fall back on, so those are the default.
        $earliest = $stored === [] ? null : min($stored);
        $missing = $this->option('all') || $earliest === null
            ? $withoutExactRate
            : $withoutExactRate->filter(fn (string $day) => $day < $earliest)->values();
        $covered = $withoutExactRate->count() - $missing->count();

        if ($missing->isEmpty()) {
            $this->info('Nothing to backfill.');
            $this->noteCovered($covered);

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
        $this->noteCovered($covered);

        return self::SUCCESS;
    }

    private function noteCovered(int $covered): void
    {
        if ($covered > 0) {
            $this->line("{$covered} more dates already use the nearest earlier stored rate; run with --all for exact rates (one request each).");
        }
    }
}
