<?php

use App\Actions\Dashboard\BuildCategoryBreakdownAction;
use App\Enums\Delivered;
use App\Models\Campaign;
use App\Models\Pledge;
use App\Models\User;
use Illuminate\Support\Carbon;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;

test('it totals values and medians per category sorted by name', function () {
    Carbon::setTestNow('2025-01-01');
    $user = User::factory()->create();
    $games = Campaign::factory()->create(['currency' => 'USD', 'category' => 'Games', 'date_end' => null]);
    $tabletop = Campaign::factory()->create(['currency' => 'USD', 'category' => 'Tabletop', 'date_end' => null]);

    // Games: waiting, deadline 2024-12-18 -> 14 days = 2 weeks late.
    Pledge::factory()->for($user)->for($games)->create(['value' => 100, 'date_promised' => '2024-12-18']);
    // Games: delivered 2024-12-29 against 2024-12-01 -> 28 days = 4 weeks late.
    Pledge::factory()->for($user)->for($games)->create([
        'value' => 300, 'delivered' => Delivered::Yes, 'date_promised' => '2024-12-01', 'date_delivered' => '2024-12-29',
    ]);
    // Tabletop: waiting, deadline 2024-12-25 -> 7 days = 1 week late.
    Pledge::factory()->for($user)->for($tabletop)->create(['value' => 50, 'date_promised' => '2024-12-25']);
    // Tabletop: no deadline, so it counts towards value but not lateness.
    Pledge::factory()->for($user)->for($tabletop)->create(['value' => 70, 'date_promised' => null]);

    $result = app(BuildCategoryBreakdownAction::class)->execute($user->pledges()->with('campaign')->get(), 'USD', false);

    expect($result['rows'])->toEqual([
        ['category' => 'Games', 'total' => 400.0, 'median' => 200.0, 'median_lateness_weeks' => 3.0],
        ['category' => 'Tabletop', 'total' => 120.0, 'median' => 60.0, 'median_lateness_weeks' => 1.0],
    ])->and($result['unconverted'])->toBe(0);
});

test('it files a null category under Uncategorised', function () {
    Carbon::setTestNow('2025-01-01');
    $user = User::factory()->create();
    $campaign = Campaign::factory()->create(['currency' => 'USD', 'category' => null, 'date_end' => null]);
    Pledge::factory()->for($user)->for($campaign)->create(['value' => 10, 'date_promised' => '2024-12-25']);

    $result = app(BuildCategoryBreakdownAction::class)->execute($user->pledges()->with('campaign')->get(), 'USD', false);

    expect($result['rows'])->toEqual([
        ['category' => 'Uncategorised', 'total' => 10.0, 'median' => 10.0, 'median_lateness_weeks' => 1.0],
    ]);
});

test('it leaves unconvertible pledges out of the money columns and counts them', function () {
    Carbon::setTestNow('2025-01-01');
    $user = User::factory()->create();
    $campaign = Campaign::factory()->create(['currency' => 'EUR', 'category' => 'Games', 'date_end' => null]);
    Pledge::factory()->for($user)->for($campaign)->create(['value' => 10, 'date_promised' => '2024-12-25']);

    $result = app(BuildCategoryBreakdownAction::class)->execute($user->pledges()->with('campaign')->get(), 'GBP', false);

    expect($result['rows'])->toEqual([
        ['category' => 'Games', 'total' => 0.0, 'median' => 0.0, 'median_lateness_weeks' => 1.0],
    ])->and($result['unconverted'])->toBe(1);
});

test('it shows the category table for the signed in user only', function () {
    $user = User::factory()->create(['home_currency' => 'USD']);
    $mine = Campaign::factory()->create(['currency' => 'USD', 'category' => 'MineCategory']);
    $theirs = Campaign::factory()->create(['currency' => 'USD', 'category' => 'TheirCategory']);
    Pledge::factory()->for($user)->for($mine)->create(['value' => 10, 'date_promised' => '2024-01-01']);
    Pledge::factory()->for($theirs)->create(['value' => 987654, 'date_promised' => '2024-01-01']);
    actingAs($user);

    get('/my/by-category')->assertOk()
        ->assertSee('MineCategory')
        ->assertSee('Total')
        ->assertSee('Median Value')
        ->assertSee('Median Lateness')
        ->assertDontSee('TheirCategory')
        ->assertDontSee('987,654');
});

test('it needs a signed in verified user for the category page', function () {
    get('/my/by-category')->assertRedirect('/login');
});
