<?php

namespace App\Actions\Dashboard;

use App\Enums\Delivered;
use App\Models\Pledge;
use App\Services\CurrencyConversionService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class BuildMonthlyBreakdownAction
{
    /** Stacked-bar series: month bucket key => [label, colour]. */
    private const SERIES = [
        'arrived' => ['Delivered', '#16a34a'],
        'some' => ['Some', '#f59e0b'],
        'waiting' => ['Waiting', '#2563eb'],
        'failed' => ['Failed', '#dc2626'],
    ];

    public function __construct(private readonly CurrencyConversionService $converter) {}

    /**
     * @param  Collection<int, Pledge>  $pledges  with `campaign` eager loaded
     * @return array{
     *     months: list<array{label: string, arrived: float, some: float, waiting: float, failed: float, pledges: list<array{campaign: string, tier: string|null, value: float|null, status: string}>}>,
     *     labels: list<string>,
     *     datasets: list<array{label: string, data: list<float>, backgroundColor: string}>,
     *     undated: int,
     *     unconverted: int
     * }
     */
    public function execute(Collection $pledges, string $home, bool $reasonable): array
    {
        $byMonth = [];
        $undated = 0;
        $unconverted = 0;

        foreach ($pledges as $pledge) {
            $end = $pledge->campaign->date_end;

            if ($end === null) {
                $undated++;

                continue;
            }

            $key = $end->format('Y-m');
            $byMonth[$key] ??= ['arrived' => 0.0, 'some' => 0.0, 'waiting' => 0.0, 'failed' => 0.0, 'pledges' => []];

            $value = $pledge->valueIn($home, $this->converter);

            if ($value === null) {
                $unconverted++;
            } else {
                $bucket = match ($pledge->delivered) {
                    Delivered::Yes => 'arrived',
                    Delivered::Partially => 'some',
                    Delivered::No => 'waiting',
                    Delivered::Failed => 'failed',
                };
                $byMonth[$key][$bucket] += $value;
            }

            $byMonth[$key]['pledges'][] = [
                'campaign' => $pledge->campaign->name,
                'tier' => $pledge->backing_tier,
                'value' => $value,
                'status' => $pledge->status($reasonable)->label(),
            ];
        }

        $months = [];

        if ($byMonth !== []) {
            ksort($byMonth);
            $cursor = Carbon::createFromFormat('Y-m-d', array_key_first($byMonth).'-01')->startOfDay();
            $last = array_key_last($byMonth);

            while ($cursor->format('Y-m') <= $last) {
                $months[] = ['label' => $cursor->format('M Y')] + ($byMonth[$cursor->format('Y-m')]
                    ?? ['arrived' => 0.0, 'some' => 0.0, 'waiting' => 0.0, 'failed' => 0.0, 'pledges' => []]);
                $cursor->addMonthNoOverflow();
            }
        }

        $datasets = [];

        foreach (self::SERIES as $key => [$label, $colour]) {
            $datasets[] = ['label' => $label, 'data' => array_column($months, $key), 'backgroundColor' => $colour];
        }

        return [
            'months' => $months,
            'labels' => array_column($months, 'label'),
            'datasets' => $datasets,
            'undated' => $undated,
            'unconverted' => $unconverted,
        ];
    }
}
