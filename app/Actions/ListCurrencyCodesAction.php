<?php

namespace App\Actions;

use App\Models\ExchangeRate;

class ListCurrencyCodesAction
{
    /**
     * Currency codes offered by the newest stored rates row (its base plus its keys), sorted.
     * `$keep` is added when missing so a saved value is never silently dropped.
     *
     * @return list<string>
     */
    public function execute(?string $keep = null): array
    {
        $latest = ExchangeRate::query()->orderByDesc('date')->first();

        $codes = $latest === null ? [] : [$latest->base, ...array_keys($latest->rates)];

        if ($keep !== null) {
            $codes[] = $keep;
        }

        $codes = array_values(array_unique(array_map('strval', $codes)));
        sort($codes);

        return $codes;
    }
}
