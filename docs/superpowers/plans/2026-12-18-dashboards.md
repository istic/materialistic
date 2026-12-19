# Materialistic Laravel Rebuild: Plan 4 (Dashboards) Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Port the old Google-Charts dashboards to Laravel with Chart.js: `/dashboard` and `/my/stats` (summary + pie charts), `/my/by-category`, `/my/by-month`, `/my/by-lateness[/{status}]`, and `/my/in-flight`, all valued in the user's home currency.

**Architecture:** Calculation lives in four small Action classes (`BuildStatsSummaryAction`, `BuildCategoryBreakdownAction`, `BuildMonthlyBreakdownAction`, `BuildLatenessPointsAction`) that take a user's pledges and return plain arrays; one `Pledge::valueIn()` method does the currency conversion via `CurrencyConversionService`. Single-action controllers pass the arrays to Blade, which puts chart data on `<canvas data-*>` attributes; one small `resources/js/charts.js` module turns those into Chart.js charts (no inline JS).

**Tech Stack:** Laravel 13, Blade, Chart.js (npm), Pest 4 (`test('it ...')`, `Pest\Laravel` functions, no helpers, factories only), Biome for JS.

**Decisions:**
- A user with no `home_currency` is valued in USD (the rates base), with a notice linking to Settings.
- A pledge whose conversion is impossible (no rate) is left out of money totals and counted in `unconverted`, which the page shows as a note. Counts and lateness still include it.
- Conversion date: the campaign's end date when it has already ended, otherwise the latest rates (the old code's intent).
- The old `inflight` page was an empty view; `/my/in-flight` now redirects to `/my/projects?status=waiting`.
- The old "Graphs" tab on the category page was an "under construction" image; only its table is ported.

**Spec:** `docs/superpowers/specs/2026-12-18-laravel-rebuild-design.md`. **Conventions:** `.ai/guidelines/*.md`, `.claude/skills/laravel-best-practices` (db-performance: eager load `campaign`; no queries in Blade).

Working directory: `/home/aquarion/code/istic/materialistic`. Before every commit: `git branch --show-current` must print `laravel-rebuild`; run the full CI set `composer lint:check && composer stan && npx biome ci resources/ && composer test` (plus `npm run build` when views or JS change). Commit messages end with `Co-Authored-By: Claude Sonnet 5.5 <noreply@anthropic.com>`. Never stage `.claude/settings.json`. Mark fake-secret test fixtures with `// pragma: allowlist secret`.

---

## File structure

- `app/Models/Pledge.php` (add `latenessInDays`, `valueIn`)
- `app/Actions/Dashboard/{BuildStatsSummaryAction,BuildCategoryBreakdownAction,BuildMonthlyBreakdownAction,BuildLatenessPointsAction}.php`
- `app/Http/Controllers/{ShowStatsController,ShowCategoryBreakdownController,ShowMonthlyBreakdownController,ShowLatenessController,RedirectInFlightController}.php`; `app/Http/Requests/ShowLatenessRequest.php`
- `resources/js/charts.js`; `vite.config.js`; `package.json`
- `resources/views/dashboard/{stats,category,monthly,lateness}.blade.php`, `resources/views/components/charts/*` only if reuse emerges (do not pre-build); nav links in `resources/views/components/layouts/app.blade.php`; delete `resources/views/dashboard.blade.php`
- `routes/web.php`; `.documentation/dashboards.md`
- Tests: `tests/Feature/{PledgeValueTest,BuildStatsSummaryActionTest,StatsPageTest,CategoryBreakdownTest,MonthlyBreakdownTest,LatenessPageTest}.php`

---

### Task 1: Pledge value in the home currency, and lateness in days

**Files:**
- Modify: `app/Models/Pledge.php`
- Create: `tests/Feature/PledgeValueTest.php`

- [ ] **Step 1: Failing test** `tests/Feature/PledgeValueTest.php`

```php
<?php

use App\Models\Campaign;
use App\Models\ExchangeRate;
use App\Models\Pledge;
use App\Services\CurrencyConversionService;
use Illuminate\Support\Carbon;

test('it converts a pledge into the home currency using the campaign currency', function () {
    ExchangeRate::factory()->create(['date' => '2020-01-01', 'rates' => ['GBP' => 0.8, 'EUR' => 0.9]]);
    $campaign = Campaign::factory()->create(['currency' => 'EUR', 'date_end' => null]);
    $pledge = Pledge::factory()->for($campaign)->create(['value' => 90]);

    expect($pledge->valueIn('GBP', app(CurrencyConversionService::class)))->toBe(80.0);
});

test('it uses the rates from the campaign end date once the campaign has ended', function () {
    ExchangeRate::factory()->create(['date' => '2020-01-01', 'rates' => ['GBP' => 0.5]]);
    ExchangeRate::factory()->create(['date' => '2024-06-01', 'rates' => ['GBP' => 0.8]]);
    $ended = Campaign::factory()->create(['currency' => 'USD', 'date_end' => '2020-03-01']);
    $live = Campaign::factory()->create(['currency' => 'USD', 'date_end' => now()->addMonth()]);

    $converter = app(CurrencyConversionService::class);

    expect(Pledge::factory()->for($ended)->create(['value' => 100])->valueIn('GBP', $converter))->toBe(50.0)
        ->and(Pledge::factory()->for($live)->create(['value' => 100])->valueIn('GBP', $converter))->toBe(80.0);
});

test('it treats a missing value as zero and a missing campaign currency as the home currency', function () {
    $campaign = Campaign::factory()->create(['currency' => null]);

    expect(Pledge::factory()->for($campaign)->create(['value' => null])->valueIn('GBP', app(CurrencyConversionService::class)))->toBe(0.0);
});

test('it returns null when no rate is available', function () {
    $campaign = Campaign::factory()->create(['currency' => 'EUR']);

    expect(Pledge::factory()->for($campaign)->create(['value' => 10])->valueIn('GBP', app(CurrencyConversionService::class)))->toBeNull();
});

test('it measures lateness in days', function () {
    Carbon::setTestNow('2025-01-01');
    $pledge = Pledge::factory()->create(['delivered' => 'Yes', 'date_promised' => '2024-01-01', 'date_delivered' => '2024-01-11']);

    expect($pledge->latenessInDays())->toBe(10.0);
});
```

- [ ] **Step 2: Run, expect FAIL.**

- [ ] **Step 3: Implement** in `app/Models/Pledge.php` (add `use App\Services\CurrencyConversionService;`):

```php
    /** Days between the deadline and delivery (or today if undelivered); negative when early. */
    public function latenessInDays(bool $reasonable = false): ?float
    {
        $deadline = $this->deadline($reasonable);

        return $deadline === null ? null : $deadline->diffInDays($this->date_delivered ?? now(), false);
    }

    /** The pledge value in $currency, at the campaign's end-date rates once it has ended; null when no rate exists. */
    public function valueIn(string $currency, CurrencyConversionService $converter): ?float
    {
        $campaign = $this->campaign;
        $ended = $campaign->date_end !== null && $campaign->date_end->isPast();

        return $converter->convert(
            (float) ($this->value ?? 0),
            $campaign->currency ?? $currency,
            $currency,
            $ended ? $campaign->date_end : null,
        );
    }
```
(Add `@property Carbon|null $date_end` to the `Campaign` docblock if Larastan asks; `date_end` is already cast to `datetime`.)

- [ ] **Step 4: Run, expect PASS**; full CI set. **Step 5: Commit** (`🎇 Add pledge value conversion and lateness in days`).

---

### Task 2: Stats summary action, Chart.js, and the stats page

**Files:**
- Create: `app/Actions/Dashboard/BuildStatsSummaryAction.php`, `app/Http/Controllers/ShowStatsController.php`, `resources/js/charts.js`, `resources/views/dashboard/stats.blade.php`, `tests/Feature/BuildStatsSummaryActionTest.php`, `tests/Feature/StatsPageTest.php`
- Modify: `package.json` (+`chart.js`), `vite.config.js` (add `resources/js/charts.js` input), `routes/web.php`, `resources/views/components/layouts/app.blade.php` (nav links), delete `resources/views/dashboard.blade.php`

- [ ] **Step 1: Failing tests.** `tests/Feature/BuildStatsSummaryActionTest.php`

```php
<?php

use App\Actions\Dashboard\BuildStatsSummaryAction;
use App\Enums\Delivered;
use App\Models\Campaign;
use App\Models\ExchangeRate;
use App\Models\Pledge;
use App\Models\User;
use Illuminate\Support\Carbon;

test('it summarises counts values and lateness in the home currency', function () {
    Carbon::setTestNow('2025-01-01');
    ExchangeRate::factory()->create(['date' => '2020-01-01', 'rates' => ['GBP' => 0.5]]);
    $user = User::factory()->create();
    $usd = Campaign::factory()->create(['currency' => 'USD', 'category' => 'Games', 'date_end' => null]);

    Pledge::factory()->for($user)->for($usd)->create([
        'value' => 100, 'delivered' => Delivered::Yes, 'date_promised' => '2024-01-01', 'date_delivered' => '2023-12-25',
    ]); // delivered on time
    Pledge::factory()->for($user)->for($usd)->create([
        'value' => 200, 'delivered' => Delivered::Yes, 'date_promised' => '2024-01-01', 'date_delivered' => '2024-01-11',
    ]); // delivered late (10 days)
    Pledge::factory()->for($user)->for($usd)->create([
        'value' => 50, 'delivered' => Delivered::No, 'date_promised' => '2024-06-01',
    ]); // waiting, very late
    Pledge::factory()->for($user)->for($usd)->create([
        'value' => 10, 'delivered' => Delivered::Failed, 'date_promised' => '2024-06-01',
    ]);

    $summary = app(BuildStatsSummaryAction::class)->execute($user->pledges()->with('campaign')->get(), 'GBP', false);

    expect($summary['byCount'])->toBe(['Delivered' => 2, 'Waiting' => 1, 'Failed' => 1])
        ->and($summary['byValue'])->toBe(['Delivered' => 150.0, 'Waiting' => 25.0, 'Failed' => 5.0])
        ->and($summary['byLateness'])->toBe([
            'Delivered On Time' => 1, 'Delivered Late' => 1, 'In Progress - Late' => 1, 'In Progress' => 0,
        ])
        ->and($summary['groups']['total'])->toBe(['count' => 4, 'total' => 180.0, 'average' => 45.0, 'median' => 37.5])
        ->and($summary['groups']['delivered']['count'])->toBe(2)
        ->and($summary['groups']['waiting']['median'])->toBe(25.0)
        ->and($summary['groups']['failed']['total'])->toBe(5.0)
        ->and($summary['unconverted'])->toBe(0);
});

test('it buckets how late late pledges are and skips failed ones', function () {
    Carbon::setTestNow('2025-01-01');
    $user = User::factory()->create();
    $campaign = Campaign::factory()->create(['currency' => 'USD', 'date_end' => null]);

    foreach ([['2024-12-25', 'Days (0-14)'], ['2024-11-01', 'Weeks (2-6)'], ['2024-03-01', 'Months (2-6)'], ['2023-06-01', 'More Months (6-14)'], ['2015-01-01', 'Years']] as [$promised]) {
        Pledge::factory()->for($user)->for($campaign)->create(['delivered' => Delivered::No, 'date_promised' => $promised]);
    }
    Pledge::factory()->for($user)->for($campaign)->create(['delivered' => Delivered::Failed, 'date_promised' => '2015-01-01']);

    $howLate = app(BuildStatsSummaryAction::class)->execute($user->pledges()->with('campaign')->get(), 'USD', false)['howLate'];

    expect($howLate)->toBe([
        'Days (0-14)' => 1, 'Weeks (2-6)' => 1, 'Months (2-6)' => 1, 'More Months (6-14)' => 1, 'Years' => 1,
    ]);
});

test('it averages lateness and cost per category and counts unconverted pledges', function () {
    Carbon::setTestNow('2025-01-01');
    $user = User::factory()->create();
    $games = Campaign::factory()->create(['currency' => 'USD', 'category' => 'Games']);
    $eur = Campaign::factory()->create(['currency' => 'EUR', 'category' => 'Comics']);

    Pledge::factory()->for($user)->for($games)->create(['value' => 10, 'delivered' => Delivered::Yes, 'date_promised' => '2024-01-01', 'date_delivered' => '2024-01-11']);
    Pledge::factory()->for($user)->for($games)->create(['value' => 30, 'delivered' => Delivered::Yes, 'date_promised' => '2024-01-01', 'date_delivered' => '2024-01-31']);
    Pledge::factory()->for($user)->for($eur)->create(['value' => 99, 'delivered' => Delivered::No, 'date_promised' => '2024-12-01']);

    $summary = app(BuildStatsSummaryAction::class)->execute($user->pledges()->with('campaign')->get(), 'USD', false);

    expect($summary['latenessByCategory']['Games'])->toBe(20.0)
        ->and($summary['costByCategory']['Games'])->toBe(20.0)
        ->and($summary['unconverted'])->toBe(1)
        ->and($summary['groups']['total']['count'])->toBe(3)
        ->and($summary['groups']['total']['total'])->toBe(40.0);
});

test('it returns empty zeroed groups for no pledges', function () {
    $summary = app(BuildStatsSummaryAction::class)->execute(collect(), 'USD', false);

    expect($summary['groups']['total'])->toBe(['count' => 0, 'total' => 0.0, 'average' => 0.0, 'median' => 0.0])
        ->and($summary['byCount'])->toBe(['Delivered' => 0, 'Waiting' => 0, 'Failed' => 0]);
});
```
(In the first test the pledges of 100, 200, 50 and 10 USD convert at 0.5 to 50.0, 100.0, 25.0 and 5.0, so the total group is count 4, total 180.0, average 45.0, median 37.5. Keep the expectations hand-computed; never copy them from the output.)

**`groups[*].count` means the number of pledges in that group, converted or not** (`byCount` and the group counts agree); the money figures (`total`, `average`, `median`) cover converted pledges only.

`tests/Feature/StatsPageTest.php`

```php
<?php

use App\Enums\Delivered;
use App\Models\Campaign;
use App\Models\Pledge;
use App\Models\User;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;

test('it shows the stats summary table and chart canvases for the signed in user', function () {
    $user = User::factory()->create(['home_currency' => 'USD']);
    $campaign = Campaign::factory()->create(['currency' => 'USD', 'category' => 'Games']);
    Pledge::factory()->for($user)->for($campaign)->create(['value' => 100, 'delivered' => Delivered::Yes, 'date_promised' => '2024-01-01', 'date_delivered' => '2024-01-02']);
    actingAs($user);

    get('/my/stats')->assertOk()
        ->assertSee('100.00')
        ->assertSee('data-chart="pie"', false);
    get('/dashboard')->assertOk()->assertSee('data-chart="pie"', false);
});

test('it never includes other users pledges', function () {
    $user = User::factory()->create(['home_currency' => 'USD']);
    $mine = Campaign::factory()->create(['currency' => 'USD', 'category' => 'MineCategory']);
    $theirs = Campaign::factory()->create(['currency' => 'USD', 'category' => 'TheirCategory']);
    Pledge::factory()->for($user)->for($mine)->create(['value' => 10, 'date_promised' => '2024-01-01']);
    Pledge::factory()->for($theirs)->create(['value' => 987654, 'date_promised' => '2024-01-01']);
    actingAs($user);

    get('/my/stats')->assertSee('MineCategory')->assertDontSee('TheirCategory')->assertDontSee('987,654');
});

test('it redirects to the pledge list when the user has no pledges', function () {
    actingAs(User::factory()->create());

    get('/my/stats')->assertRedirect('/my/projects');
});

test('it values pledges in USD with a settings notice when no home currency is set', function () {
    $user = User::factory()->create(['home_currency' => null]);
    Pledge::factory()->for($user)->for(Campaign::factory()->create(['currency' => 'USD']))->create(['value' => 5, 'date_promised' => '2024-01-01']);
    actingAs($user);

    get('/my/stats')->assertOk()->assertSee('Set your home currency');
});

test('it notes pledges that could not be converted', function () {
    $user = User::factory()->create(['home_currency' => 'GBP']);
    Pledge::factory()->for($user)->for(Campaign::factory()->create(['currency' => 'EUR']))->create(['value' => 5, 'date_promised' => '2024-01-01']);
    actingAs($user);

    get('/my/stats')->assertOk()->assertSee('could not be converted');
});

test('it needs a signed in verified user', function () {
    get('/my/stats')->assertRedirect('/login');
});
```

- [ ] **Step 2: Run, expect FAIL.**

- [ ] **Step 3: Implement.** `npm install chart.js` (commit `package.json`/lock). `app/Actions/Dashboard/BuildStatsSummaryAction.php`:

```php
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
```
The third test's `groups.total.count` is 3 (all pledges) while `groups.total.total` is 40.0 (converted only).

`app/Http/Controllers/ShowStatsController.php`:

```php
<?php

namespace App\Http\Controllers;

use App\Actions\Dashboard\BuildStatsSummaryAction;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ShowStatsController
{
    public function __invoke(Request $request, BuildStatsSummaryAction $action): View|RedirectResponse
    {
        $user = $request->user();
        $pledges = $user->pledges()->with('campaign')->get();

        if ($pledges->isEmpty()) {
            return redirect('/my/projects');
        }

        $home = $user->home_currency ?? 'USD';

        return view('dashboard.stats', [
            'summary' => $action->execute($pledges, $home, (bool) $request->session()->get('reasonable_mode', false)),
            'home' => $home,
            'hasHomeCurrency' => $user->home_currency !== null,
        ]);
    }
}
```

Routes: inside the auth+verified group, replace the `/dashboard` `Route::view` with `Route::get('/dashboard', ShowStatsController::class)->name('dashboard');` and add `Route::get('/my/stats', ShowStatsController::class)->name('stats');`. Delete `resources/views/dashboard.blade.php`.

`resources/js/charts.js` (Biome-format it with `npx biome format --write resources/`):

```js
import { Chart, registerables } from 'chart.js';

Chart.register(...registerables);

const read = (el, key) => JSON.parse(el.dataset[key] ?? 'null');

const PALETTE = ['#16a34a', '#2563eb', '#dc2626', '#f59e0b', '#7c3aed', '#0891b2', '#db2777', '#65a30d'];

for (const el of document.querySelectorAll('canvas[data-chart="pie"]')) {
    new Chart(el, {
        type: 'pie',
        data: {
            labels: read(el, 'labels'),
            datasets: [{ data: read(el, 'values'), backgroundColor: read(el, 'colors') ?? PALETTE }],
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { title: { display: true, text: el.dataset.title } },
        },
    });
}

for (const el of document.querySelectorAll('canvas[data-chart="stacked-bar"]')) {
    new Chart(el, {
        type: 'bar',
        data: { labels: read(el, 'labels'), datasets: read(el, 'datasets') },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: { x: { stacked: true }, y: { stacked: true } },
            plugins: { title: { display: true, text: el.dataset.title } },
        },
    });
}

for (const el of document.querySelectorAll('canvas[data-chart="bubble"]')) {
    new Chart(el, {
        type: 'bubble',
        data: { datasets: read(el, 'datasets') },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                x: { type: 'logarithmic', title: { display: true, text: 'Time allocated to deliver (weeks)' } },
                y: { title: { display: true, text: 'Lateness (weeks)' } },
            },
            plugins: {
                title: { display: true, text: el.dataset.title },
                tooltip: { callbacks: { label: (ctx) => `${ctx.raw.name}: ${ctx.raw.status}` } },
            },
        },
    });
}
```
Add `'resources/js/charts.js'` to the `input` array in `vite.config.js`.

`resources/views/dashboard/stats.blade.php` (money formatting: `number_format($x, 2)` with `$home` as the label prefix; counts from `byCount`; notices; four pie canvases each wrapped in a fixed-height div; the totals table with rows Total/Waiting/Delivered/Failed: Count (from `byCount` for the three groups, sum for total), Total, Average, Median; a two-column table of average lateness (days) and average cost per category). Include `@vite('resources/js/charts.js')` at the end of the section. Required markup the tests rely on: each pie as
```blade
<div class="h-72"><canvas data-chart="pie" data-title="By count"
    data-labels="{{ json_encode(array_keys($summary['byCount'])) }}"
    data-values="{{ json_encode(array_values($summary['byCount'])) }}"
    data-colors='["#16a34a","#2563eb","#dc2626"]'></canvas></div>
```
(use the same pattern for By value, "Lateness by count" with five-colour array, and "Lateness" for `howLate`). Notice blocks: `@unless ($hasHomeCurrency) <p>Set your home currency in <a href="{{ route('account.settings') }}">Settings</a>; values are shown in USD.</p> @endunless` and `@if ($summary['unconverted'] > 0) <p>{{ $summary['unconverted'] }} pledge(s) could not be converted to {{ $home }} (no exchange rate) and are left out of the money totals.</p> @endif`.

Nav (`layouts/app.blade.php`): add links Stats (`route('stats')`), By category (`/my/by-category`), By month (`/my/by-month`), By lateness (`/my/by-lateness`), In flight (`/my/in-flight`) as plain paths until their routes exist; the brand link keeps `route('dashboard')`.

- [ ] **Step 4: Run, expect PASS**; full CI set including `npm run build` and `npx biome ci resources/`. **Step 5: Commit** (`🎇 Add stats dashboard with Chart.js`).

---

### Task 3: By category and by month

**Files:**
- Create: `app/Actions/Dashboard/{BuildCategoryBreakdownAction,BuildMonthlyBreakdownAction}.php`, `app/Http/Controllers/{ShowCategoryBreakdownController,ShowMonthlyBreakdownController}.php`, `resources/views/dashboard/{category,monthly}.blade.php`, `tests/Feature/{CategoryBreakdownTest,MonthlyBreakdownTest}.php`
- Modify: `routes/web.php`

Behaviour. **Category:** group by `campaign.category` (null becomes `Uncategorised`), sorted by name; per category `total` (converted sum), `median` value, and `median_lateness_weeks`. **Monthly:** group by the campaign's `date_end` month (pledges whose campaign has no `date_end` are skipped and counted as `undated`), buckets `arrived` (Yes), `some` (Partially), `waiting` (No), `failed`; months are continuous from the first to the last month, gaps zero-filled; each month has a `label` (`M Y`).

- [ ] **Step 1: Failing tests.** `CategoryBreakdownTest`: (a) two categories with known values/lateness give the expected `total`, `median`, `median_lateness_weeks` via `app(BuildCategoryBreakdownAction::class)->execute($pledges, 'USD', false)`; (b) a null category lands under `Uncategorised`; (c) the page `GET /my/by-category` shows category names and `Total`/`Median Value`/`Median Lateness` headings for the signed-in user only and not another user's category; (d) guests redirect to `/login`. `MonthlyBreakdownTest`: (a) pledges ending in Jan and Mar 2024 produce three months Jan/Feb/Mar with Feb all zeros and values in the right buckets (`arrived` for Yes, `some` for Partially, `waiting` for No, `failed` for Failed); (b) a pledge whose campaign has no `date_end` is skipped and counted in `undated`; (c) the page `GET /my/by-month` contains `data-chart="stacked-bar"`, the month labels and excludes other users' data; (d) guests redirect. Write these in full in the project's test style (inline data, factories, `Carbon::setTestNow` for determinism).

- [ ] **Step 2: Run, expect FAIL.**

- [ ] **Step 3: Implement.** Both actions take `(Collection $pledges, string $home, bool $reasonable)` and use `CurrencyConversionService` via constructor injection and `$pledge->valueIn()`; pledges with a `null` conversion are skipped from money columns (and counted in an `unconverted` key). Controllers follow `ShowStatsController` (eager load `campaign`, `$home = $user->home_currency ?? 'USD'`, same `reasonable` session flag, same settings notice) and return the views. Monthly view feeds the stacked bar:
```blade
<div class="h-96"><canvas data-chart="stacked-bar" data-title="Value by campaign end month ({{ $home }})"
    data-labels="{{ json_encode(array_column($months, 'label')) }}"
    data-datasets="{{ json_encode([
        ['label' => 'Delivered', 'data' => array_column($months, 'arrived'), 'backgroundColor' => '#16a34a'],
        ['label' => 'Some', 'data' => array_column($months, 'some'), 'backgroundColor' => '#f59e0b'],
        ['label' => 'Waiting', 'data' => array_column($months, 'waiting'), 'backgroundColor' => '#2563eb'],
        ['label' => 'Failed', 'data' => array_column($months, 'failed'), 'backgroundColor' => '#dc2626'],
    ]) }}"></canvas></div>
```
(Move the `json_encode([...])` array construction into the controller/action output rather than Blade if Larastan/Pint or readability complain: Blade should only echo prepared data.) Below the chart, list each month's pledges (campaign name, tier, value, status) in a table. Category view: a table with Category, Total, Median Value, Median Lateness (weeks, two decimals).
Routes in the auth+verified group: `Route::get('/my/by-category', ShowCategoryBreakdownController::class)->name('breakdown.category');` and `Route::get('/my/by-month', ShowMonthlyBreakdownController::class)->name('breakdown.month');`. Point the nav links at these routes.

- [ ] **Step 4: Run, expect PASS**; full CI set. **Step 5: Commit** (`🎇 Add category and monthly breakdowns`).

---

### Task 4: Lateness bubble chart and in-flight redirect

**Files:**
- Create: `app/Actions/Dashboard/BuildLatenessPointsAction.php`, `app/Http/Requests/ShowLatenessRequest.php`, `app/Http/Controllers/{ShowLatenessController,RedirectInFlightController}.php`, `resources/views/dashboard/lateness.blade.php`, `tests/Feature/LatenessPageTest.php`
- Modify: `routes/web.php`

Behaviour (port of the old view). Each point is one pledge: `name` (campaign name), `category`, `value` (home currency), `allocated` = weeks between the campaign's `date_end` and the pledge deadline, `lateness` = `latenessInWeeks()`, `status` label. Excluded: Failed pledges, pledges with no deadline or no campaign `date_end`, `allocated <= 0` (a log axis cannot show it; count them in `dropped`), and not-yet-late waiting pledges whose deadline is still in the future (old rule: skip when `promised > now` and not late). Bubble radius scales with value (`r = 4 + 20 * sqrt(value / maxValue)`), one dataset per category. The page has the `All | Delivered | In Flight` links (`/my/by-lateness`, `/my/by-lateness/delivered`, `/my/by-lateness/waiting`) and a data table (Name, Value, Category, Lateness weeks) sorted by lateness descending.

- [ ] **Step 1: Failing tests** (`tests/Feature/LatenessPageTest.php`), written in full in the project style: (a) the action returns the expected point for a delivered-late pledge (compute `allocated` and `lateness` by hand) and excludes a Failed pledge, a future-deadline waiting pledge, a pledge with no campaign end date, and one with non-positive allocated time (counted in `dropped`); (b) `GET /my/by-lateness` shows `data-chart="bubble"` and the table for the signed-in user only; (c) `/my/by-lateness/delivered` shows only delivered pledges' campaign names and `/my/by-lateness/waiting` only waiting ones; (d) `/my/by-lateness/bogus` is a 404 (route constraint); (e) `GET /my/in-flight` redirects to `/my/projects?status=waiting`; (f) guests redirect to `/login`.

- [ ] **Step 2: Run, expect FAIL.**

- [ ] **Step 3: Implement.** Routes (auth+verified group):
```php
Route::get('/my/by-lateness/{status?}', ShowLatenessController::class)->where('status', 'delivered|waiting')->name('breakdown.lateness');
Route::get('/my/in-flight', RedirectInFlightController::class)->name('in-flight');
```
`ShowLatenessRequest` can validate the optional route `status` (`Rule::in(['delivered','waiting'])` merged from the route parameter in `prepareForValidation`) or the controller can read `$request->route('status')` directly: the route constraint already guarantees the value, so prefer the constraint and **skip the Form Request** (delete it from the file list) unless a rule is needed. The controller applies `->waiting()` / `->delivered()` scopes before building points. `RedirectInFlightController` returns `redirect('/my/projects?status=waiting')`. Build the bubble datasets in the action (one dataset per category: `['label' => $category, 'data' => [['x' => allocated, 'y' => lateness, 'r' => radius, 'name' => ..., 'status' => ...], ...], 'backgroundColor' => <palette colour with 0.5 alpha>]`) and echo with `data-datasets="{{ json_encode($datasets) }}"`.

- [ ] **Step 4: Run, expect PASS**; full CI set. **Step 5: Commit** (`🎇 Add lateness bubble chart`).

---

### Task 5: Docs, changelog, push

- [ ] **Step 1:** `.documentation/dashboards.md` (per `.ai/guidelines/documentation.md`): the five routes, how values are converted (home currency or USD, campaign end-date rates, unconverted note), the definitions (waiting = No/Partially, lateness buckets, what the lateness chart excludes), the Chart.js data-attribute contract in `resources/js/charts.js`, and the in-flight redirect.
- [ ] **Step 2:** CHANGELOG entry under Unreleased/Added: "Dashboards: stats summary, by category, by month, by lateness (Chart.js), valued in the user's home currency; `/dashboard` is now the stats page."
- [ ] **Step 3:** Full CI set + `npm run build` + `composer audit` + `npm audit`. Expected: all green.
- [ ] **Step 4:** Commit (`📖 Document dashboards`), `git push origin laravel-rebuild`, then poll `gh pr checks 9` until `test` and `build-and-push` finish and report their conclusions. `deploy-staging` is known to fail with "missing server host": do not change workflows or repo variables.
