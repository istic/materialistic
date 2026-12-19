<?php

namespace App\Services;

use App\Models\ExchangeRate;
use Illuminate\Support\Carbon;

class CurrencyConversionService
{
    /** @var array<string, ExchangeRate|null> */
    private array $cache = [];

    /** Convert $value between currencies using stored rates; null when a rate is unavailable. */
    public function convert(float $value, string $from, string $to, ?Carbon $date = null): ?float
    {
        if ($from === $to) {
            return $value;
        }

        $row = $this->ratesFor($date);

        if ($row === null) {
            return null;
        }

        $fromRate = $this->rate($row, $from);
        $toRate = $this->rate($row, $to);

        if ($fromRate === null || $toRate === null || $fromRate === 0.0) {
            return null;
        }

        return $value / $fromRate * $toRate;
    }

    private function ratesFor(?Carbon $date): ?ExchangeRate
    {
        $key = $date?->toDateString() ?? 'latest';

        if (! array_key_exists($key, $this->cache)) {
            $this->cache[$key] = ExchangeRate::query()
                ->when($date !== null, fn ($query) => $query->whereDate('date', '<=', $date->toDateString()))
                ->orderByDesc('date')
                ->first()
                // Before the first stored row, fall back to the earliest one after the date.
                ?? ExchangeRate::query()->orderBy('date')->first();
        }

        return $this->cache[$key];
    }

    private function rate(ExchangeRate $row, string $currency): ?float
    {
        if ($currency === $row->base) {
            return 1.0;
        }

        $rate = $row->rates[$currency] ?? null;

        return is_numeric($rate) ? (float) $rate : null;
    }
}
