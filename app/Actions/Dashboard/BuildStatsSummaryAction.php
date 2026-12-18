<?php

namespace App\Actions\Dashboard;

use App\Enums\Delivered;
use App\Models\Pledge;
use App\Services\CurrencyConversionService;
use Illuminate\Support\Collection;

class BuildStatsSummaryAction
{
    /** Day boundaries for the "how late" buckets, in order. */
    private const HOW_LATE = [
        'Days (0-14)' => 14,
        'Weeks (2-6)' => 42,
        'Months (2-6)' => 180,
        'More Months (6-14)' => 420,
        'Years' => PHP_INT_MAX,
    ];

    public function __construct(private readonly CurrencyConversionService $converter) {}

    /**
     * @param  Collection<int, Pledge>  $pledges  with `campaign` eager loaded
     * @return array<string, mixed>
     */
    public function execute(Collection $pledges, string $home, bool $reasonable): array
    {
        $groups = ['total' => [], 'waiting' => [], 'delivered' => [], 'failed' => []];
        $counts = ['total' => 0, 'waiting' => 0, 'delivered' => 0, 'failed' => 0];
        $byCount = ['Delivered' => 0, 'Waiting' => 0, 'Failed' => 0];
        $byValue = ['Delivered' => 0.0, 'Waiting' => 0.0, 'Failed' => 0.0];
        $byLateness = ['Delivered On Time' => 0, 'Delivered Late' => 0, 'In Progress - Late' => 0, 'In Progress' => 0];
        $howLate = array_fill_keys(array_keys(self::HOW_LATE), 0);
        $lateness = [];
        $cost = [];
        $unconverted = 0;

        foreach ($pledges as $pledge) {
            $value = $pledge->valueIn($home, $this->converter);
            $late = $pledge->isLate($reasonable);
            $label = $pledge->delivered === Delivered::Failed ? 'Failed' : ($pledge->delivered === Delivered::Yes ? 'Delivered' : 'Waiting');

            $byCount[$label]++;
            $counts['total']++;
            $counts[strtolower($label)]++;

            if ($value === null) {
                $unconverted++;
            } else {
                $groups['total'][] = $value;
                $groups[strtolower($label)][] = $value;
                $byValue[$label] += $value;
            }

            if ($label === 'Delivered') {
                $byLateness[$late ? 'Delivered Late' : 'Delivered On Time']++;
            } elseif ($label === 'Waiting') {
                $byLateness[$late ? 'In Progress - Late' : 'In Progress']++;
            }

            $days = $pledge->latenessInDays($reasonable);

            if ($late && $label !== 'Failed' && $days !== null) {
                foreach (self::HOW_LATE as $bucket => $limit) {
                    if ($days < $limit) {
                        $howLate[$bucket]++;

                        break;
                    }
                }
            }

            $category = $pledge->campaign->category ?? 'Uncategorised';

            if ($days !== null) {
                $lateness[$category][] = abs($days);
            }

            if ($value !== null) {
                $cost[$category][] = abs($value);
            }
        }

        return [
            'groups' => collect($groups)->map(fn (array $values, string $key) => $this->describe($values, $counts[$key]))->all(),
            'byCount' => $byCount,
            'byValue' => $byValue,
            'byLateness' => $byLateness,
            'howLate' => $howLate,
            'latenessByCategory' => array_map(fn (array $v) => (float) collect($v)->avg(), $lateness),
            'costByCategory' => array_map(fn (array $v) => (float) collect($v)->avg(), $cost),
            'unconverted' => $unconverted,
        ];
    }

    /**
     * @param  array<int, float>  $values
     * @return array{count: int, total: float, average: float, median: float}
     */
    private function describe(array $values, int $count): array
    {
        $values = collect($values);

        return [
            'count' => $count,
            'total' => (float) $values->sum(),
            'average' => (float) ($values->avg() ?? 0),
            'median' => (float) ($values->median() ?? 0),
        ];
    }
}
