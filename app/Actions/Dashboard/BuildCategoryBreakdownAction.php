<?php

namespace App\Actions\Dashboard;

use App\Models\Pledge;
use App\Services\CurrencyConversionService;
use Illuminate\Support\Collection;

class BuildCategoryBreakdownAction
{
    public function __construct(private readonly CurrencyConversionService $converter) {}

    /**
     * @param  Collection<int, Pledge>  $pledges  with `campaign` eager loaded
     * @return array{rows: list<array{category: string, total: float, median: float, median_lateness_weeks: float|null}>, unconverted: int}
     */
    public function execute(Collection $pledges, string $home, bool $reasonable): array
    {
        $values = [];
        $lateness = [];
        $unconverted = 0;

        foreach ($pledges as $pledge) {
            $category = $pledge->campaign->category ?? 'Uncategorised';
            $values[$category] ??= [];
            $lateness[$category] ??= [];

            $value = $pledge->valueIn($home, $this->converter);

            if ($value === null) {
                $unconverted++;
            } else {
                $values[$category][] = $value;
            }

            $weeks = $pledge->latenessInWeeks($reasonable);

            if ($weeks !== null) {
                $lateness[$category][] = $weeks;
            }
        }

        ksort($values);

        $rows = [];

        foreach ($values as $category => $categoryValues) {
            $categoryValues = collect($categoryValues);
            $median = collect($lateness[$category])->median();

            $rows[] = [
                'category' => (string) $category,
                'total' => (float) $categoryValues->sum(),
                'median' => (float) ($categoryValues->median() ?? 0),
                'median_lateness_weeks' => $median === null ? null : (float) $median,
            ];
        }

        return ['rows' => $rows, 'unconverted' => $unconverted];
    }
}
