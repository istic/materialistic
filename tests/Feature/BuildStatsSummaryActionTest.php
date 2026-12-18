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

    // Days late at 2025-01-01: 7, 31, 122, 366 and several thousand.
    foreach (['2024-12-25', '2024-12-01', '2024-09-01', '2024-01-01', '2015-01-01'] as $promised) {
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
