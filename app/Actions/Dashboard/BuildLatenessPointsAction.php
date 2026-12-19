<?php

namespace App\Actions\Dashboard;

use App\Enums\Delivered;
use App\Models\Pledge;
use App\Services\CurrencyConversionService;
use Illuminate\Support\Collection;

class BuildLatenessPointsAction
{
    /** One colour per category dataset (cycled), at 0.5 alpha so overlapping bubbles stay readable. */
    private const COLOURS = [
        'rgba(22,163,74,0.5)', 'rgba(37,99,235,0.5)', 'rgba(220,38,38,0.5)', 'rgba(245,158,11,0.5)',
        'rgba(124,58,237,0.5)', 'rgba(8,145,178,0.5)', 'rgba(219,39,119,0.5)', 'rgba(101,163,13,0.5)',
    ];

    public function __construct(private readonly CurrencyConversionService $converter) {}

    /**
     * @param  Collection<int, Pledge>  $pledges  with `campaign` eager loaded
     * @return array{
     *     points: list<array{name: string, category: string, value: float|null, allocated: float, lateness: float, status: string}>,
     *     datasets: list<array{label: string, data: list<array<string, mixed>>, backgroundColor: string}>,
     *     dropped: int,
     *     unconverted: int
     * }
     */
    public function execute(Collection $pledges, string $home, bool $reasonable): array
    {
        $points = [];
        $dropped = 0;
        $unconverted = 0;

        foreach ($pledges as $pledge) {
            $deadline = $pledge->deadline($reasonable);
            $end = $pledge->campaign->date_end;

            if ($pledge->delivered === Delivered::Failed || $deadline === null || $end === null) {
                continue;
            }

            // Old rule: a waiting pledge that is not yet late has nothing to plot.
            if ($pledge->delivered !== Delivered::Yes && $deadline->isFuture() && ! $pledge->isLate($reasonable)) {
                continue;
            }

            $allocated = $end->diffInWeeks($deadline, false);

            // A log axis cannot show zero or negative time.
            if ($allocated <= 0) {
                $dropped++;

                continue;
            }

            $value = $pledge->valueIn($home, $this->converter);

            if ($value === null) {
                $unconverted++;
            }

            $points[] = [
                'name' => $pledge->campaign->name,
                'category' => $pledge->campaign->category ?? 'Uncategorised',
                'value' => $value,
                'allocated' => $allocated,
                'lateness' => (float) $pledge->latenessInWeeks($reasonable),
                'status' => $pledge->status($reasonable)->label(),
            ];
        }

        usort($points, fn (array $a, array $b) => $b['lateness'] <=> $a['lateness']);

        return [
            'points' => $points,
            'datasets' => $this->datasets($points),
            'dropped' => $dropped,
            'unconverted' => $unconverted,
        ];
    }

    /**
     * @param  list<array{name: string, category: string, value: float|null, allocated: float, lateness: float, status: string}>  $points
     * @return list<array{label: string, data: list<array<string, mixed>>, backgroundColor: string}>
     */
    private function datasets(array $points): array
    {
        // Pledges without a convertible value are listed in the table but not plotted.
        $plotted = array_filter($points, fn (array $point) => $point['value'] !== null);
        $maxValue = max([0.0, ...array_column($plotted, 'value')]);
        $byCategory = [];

        foreach ($plotted as $point) {
            $byCategory[$point['category']][] = [
                'x' => $point['allocated'],
                'y' => $point['lateness'],
                'r' => $maxValue > 0 ? 4 + 20 * sqrt($point['value'] / $maxValue) : 4.0,
                'name' => $point['name'],
                'category' => $point['category'],
                'status' => $point['status'],
                'value' => $point['value'],
            ];
        }

        ksort($byCategory);

        $datasets = [];

        foreach (array_keys($byCategory) as $index => $category) {
            $datasets[] = [
                'label' => (string) $category,
                'data' => $byCategory[$category],
                'backgroundColor' => self::COLOURS[$index % count(self::COLOURS)],
            ];
        }

        return $datasets;
    }
}
