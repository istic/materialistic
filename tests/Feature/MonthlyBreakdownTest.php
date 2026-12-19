<?php

use App\Actions\Dashboard\BuildMonthlyBreakdownAction;
use App\Enums\Delivered;
use App\Models\Campaign;
use App\Models\Pledge;
use App\Models\User;
use Illuminate\Support\Carbon;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;

test('it buckets values by campaign end month and zero-fills gaps', function () {
    Carbon::setTestNow('2025-01-01');
    $user = User::factory()->create();
    $jan = Campaign::factory()->create(['currency' => 'USD', 'name' => 'January Camp', 'date_end' => '2024-01-15']);
    $mar = Campaign::factory()->create(['currency' => 'USD', 'name' => 'March Camp', 'date_end' => '2024-03-20']);
    $undated = Campaign::factory()->create(['currency' => 'USD', 'date_end' => null]);

    Pledge::factory()->for($user)->for($jan)->create(['value' => 100, 'delivered' => Delivered::Yes]);
    Pledge::factory()->for($user)->for($jan)->create(['value' => 20, 'delivered' => Delivered::Yes]);
    Pledge::factory()->for($user)->for($jan)->create(['value' => 40, 'delivered' => Delivered::Partially]);
    Pledge::factory()->for($user)->for($mar)->create(['value' => 25, 'delivered' => Delivered::No]);
    Pledge::factory()->for($user)->for($mar)->create(['value' => 10, 'delivered' => Delivered::Failed]);
    Pledge::factory()->for($user)->for($undated)->create(['value' => 999]);

    $result = app(BuildMonthlyBreakdownAction::class)->execute($user->pledges()->with('campaign')->get(), 'USD', false);

    expect(array_column($result['months'], 'label'))->toBe(['Jan 2024', 'Feb 2024', 'Mar 2024'])
        ->and(array_column($result['months'], 'arrived'))->toEqual([120.0, 0.0, 0.0])
        ->and(array_column($result['months'], 'some'))->toEqual([40.0, 0.0, 0.0])
        ->and(array_column($result['months'], 'waiting'))->toEqual([0.0, 0.0, 25.0])
        ->and(array_column($result['months'], 'failed'))->toEqual([0.0, 0.0, 10.0])
        ->and($result['months'][1]['pledges'])->toBe([])
        ->and($result['months'][2]['pledges'])->toHaveCount(2)
        ->and($result['undated'])->toBe(1)
        ->and($result['unconverted'])->toBe(0)
        ->and($result['labels'])->toBe(['Jan 2024', 'Feb 2024', 'Mar 2024'])
        ->and($result['datasets'][0])->toEqual(['label' => 'Delivered', 'data' => [120.0, 0.0, 0.0], 'backgroundColor' => '#16a34a'])
        ->and($result['datasets'][3])->toEqual(['label' => 'Failed', 'data' => [0.0, 0.0, 10.0], 'backgroundColor' => '#dc2626']);
});

test('it returns no months when no pledge has a campaign end date', function () {
    $user = User::factory()->create();
    Pledge::factory()->for($user)->for(Campaign::factory()->create(['date_end' => null]))->create();

    $result = app(BuildMonthlyBreakdownAction::class)->execute($user->pledges()->with('campaign')->get(), 'USD', false);

    expect($result['months'])->toBe([])->and($result['undated'])->toBe(1);
});

test('it counts unconvertible pledges and leaves them out of the buckets', function () {
    Carbon::setTestNow('2025-01-01');
    $user = User::factory()->create();
    $campaign = Campaign::factory()->create(['currency' => 'EUR', 'date_end' => '2024-01-15']);
    Pledge::factory()->for($user)->for($campaign)->create(['value' => 10, 'delivered' => Delivered::Yes]);

    $result = app(BuildMonthlyBreakdownAction::class)->execute($user->pledges()->with('campaign')->get(), 'GBP', false);

    expect($result['months'][0]['arrived'])->toBe(0.0)
        ->and($result['months'][0]['pledges'][0]['value'])->toBeNull()
        ->and($result['unconverted'])->toBe(1);
});

test('it shows the stacked bar and month tables for the signed in user only', function () {
    Carbon::setTestNow('2025-01-01');
    $user = User::factory()->create(['home_currency' => 'USD']);
    $mine = Campaign::factory()->create(['currency' => 'USD', 'name' => 'Mine Camp', 'date_end' => '2024-01-15']);
    $later = Campaign::factory()->create(['currency' => 'USD', 'name' => 'Later Camp', 'date_end' => '2024-03-20']);
    $theirs = Campaign::factory()->create(['currency' => 'USD', 'name' => 'Theirs Secret', 'date_end' => '2024-02-10']);
    Pledge::factory()->for($user)->for($mine)->create(['value' => 10, 'delivered' => Delivered::Yes]);
    Pledge::factory()->for($user)->for($later)->create(['value' => 20]);
    Pledge::factory()->for($theirs)->create(['value' => 987654]);
    actingAs($user);

    get('/my/by-month')->assertOk()
        ->assertSee('data-chart="stacked-bar"', false)
        ->assertSee('Jan 2024')
        ->assertSee('Mar 2024')
        ->assertSee('Mine Camp')
        ->assertSee('Later Camp')
        ->assertDontSee('Theirs Secret')
        ->assertDontSee('987,654');
});

test('it needs a signed in verified user for the monthly page', function () {
    get('/my/by-month')->assertRedirect('/login');
});
