<?php

use App\Actions\Dashboard\BuildLatenessPointsAction;
use App\Enums\Delivered;
use App\Models\Campaign;
use App\Models\Pledge;
use App\Models\User;
use Illuminate\Support\Carbon;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;

test('it builds a point per eligible pledge and drops the rest', function () {
    Carbon::setTestNow('2025-01-01');
    $user = User::factory()->create();
    $early = Campaign::factory()->create(['currency' => 'USD', 'name' => 'Early Camp', 'category' => 'Games', 'date_end' => '2024-01-01']);
    $late = Campaign::factory()->create(['currency' => 'USD', 'name' => 'Late Camp', 'category' => 'Tabletop', 'date_end' => '2024-10-02']);
    $undated = Campaign::factory()->create(['currency' => 'USD', 'date_end' => null]);

    // Delivered late: 2024-01-01 to 2024-03-11 is 70 days = 10 weeks allocated; delivered 28 days = 4 weeks late.
    Pledge::factory()->for($user)->for($early)->create([
        'value' => 100, 'delivered' => Delivered::Yes, 'date_promised' => '2024-03-11', 'date_delivered' => '2024-04-08',
    ]);
    // Waiting: 2024-10-02 to 2024-12-18 is 77 days = 11 weeks allocated; 14 days = 2 weeks late at 2025-01-01.
    Pledge::factory()->for($user)->for($late)->create(['value' => 25, 'date_promised' => '2024-12-18']);

    // Excluded: failed.
    Pledge::factory()->for($user)->for($late)->create(['delivered' => Delivered::Failed, 'date_promised' => '2024-12-18']);
    // Excluded: waiting with a deadline still in the future.
    Pledge::factory()->for($user)->for($late)->create(['date_promised' => '2025-03-01']);
    // Excluded: campaign has no end date.
    Pledge::factory()->for($user)->for($undated)->create(['date_promised' => '2024-12-01']);
    // Excluded: no deadline.
    Pledge::factory()->for($user)->for($late)->create(['date_promised' => null]);
    // Dropped: deadline one week before the campaign ended (-1 week allocated).
    Pledge::factory()->for($user)->for($late)->create(['date_promised' => '2024-09-25']);
    // Dropped: deadline on the campaign end date (0 weeks allocated).
    Pledge::factory()->for($user)->for($late)->create(['date_promised' => '2024-10-02']);

    $result = app(BuildLatenessPointsAction::class)->execute($user->pledges()->with('campaign')->get(), 'USD', false);

    expect($result['points'])->toEqual([
        ['name' => 'Early Camp', 'category' => 'Games', 'value' => 100.0, 'allocated' => 10.0, 'lateness' => 4.0, 'status' => 'Arrived Late'],
        ['name' => 'Late Camp', 'category' => 'Tabletop', 'value' => 25.0, 'allocated' => 11.0, 'lateness' => 2.0, 'status' => 'In Progress, but Late'],
    ])->and($result['dropped'])->toBe(2)
        ->and($result['unconverted'])->toBe(0);

    // Radius is 4 + 20 * sqrt(value / 100): 24 for the largest, 4 + 20 * 0.5 = 14 for a quarter of it.
    expect($result['datasets'])->toEqual([
        [
            'label' => 'Games',
            'data' => [['x' => 10.0, 'y' => 4.0, 'r' => 24.0, 'name' => 'Early Camp', 'category' => 'Games', 'status' => 'Arrived Late', 'value' => 100.0]],
            'backgroundColor' => 'rgba(22,163,74,0.5)',
        ],
        [
            'label' => 'Tabletop',
            'data' => [['x' => 11.0, 'y' => 2.0, 'r' => 14.0, 'name' => 'Late Camp', 'category' => 'Tabletop', 'status' => 'In Progress, but Late', 'value' => 25.0]],
            'backgroundColor' => 'rgba(37,99,235,0.5)',
        ],
    ]);
});

test('it sorts points by lateness descending', function () {
    Carbon::setTestNow('2025-01-01');
    $user = User::factory()->create();
    $campaign = Campaign::factory()->create(['currency' => 'USD', 'date_end' => '2024-10-02']);
    // 7 days late, then 14 days late.
    Pledge::factory()->for($user)->for($campaign)->create(['value' => 1, 'date_promised' => '2024-12-25']);
    Pledge::factory()->for($user)->for($campaign)->create(['value' => 1, 'date_promised' => '2024-12-18']);

    $result = app(BuildLatenessPointsAction::class)->execute($user->pledges()->with('campaign')->get(), 'USD', false);

    expect(array_column($result['points'], 'lateness'))->toEqual([2.0, 1.0]);
});

test('it shows the bubble chart and table for the signed in user only', function () {
    Carbon::setTestNow('2025-01-01');
    $user = User::factory()->create(['home_currency' => 'USD']);
    $mine = Campaign::factory()->create(['currency' => 'USD', 'name' => 'Mine Camp', 'category' => 'MineCategory', 'date_end' => '2024-10-02']);
    $theirs = Campaign::factory()->create(['currency' => 'USD', 'name' => 'Theirs Secret', 'category' => 'TheirCategory', 'date_end' => '2024-10-02']);
    Pledge::factory()->for($user)->for($mine)->create(['value' => 10, 'date_promised' => '2024-12-18']);
    Pledge::factory()->for($theirs)->create(['value' => 987654, 'date_promised' => '2024-12-18']);
    actingAs($user);

    get('/my/by-lateness')->assertOk()
        ->assertSee('data-chart="bubble"', false)
        ->assertSee('<table', false)
        ->assertSee('Lateness')
        ->assertSee('Mine Camp')
        ->assertSee('MineCategory')
        ->assertDontSee('Theirs Secret')
        ->assertDontSee('TheirCategory');
});

test('it filters by delivered or waiting', function () {
    Carbon::setTestNow('2025-01-01');
    $user = User::factory()->create(['home_currency' => 'USD']);
    $delivered = Campaign::factory()->create(['currency' => 'USD', 'name' => 'Delivered Camp', 'date_end' => '2024-10-02']);
    $waiting = Campaign::factory()->create(['currency' => 'USD', 'name' => 'Waiting Camp', 'date_end' => '2024-10-02']);
    Pledge::factory()->for($user)->for($delivered)->create([
        'value' => 10, 'delivered' => Delivered::Yes, 'date_promised' => '2024-12-01', 'date_delivered' => '2024-12-29',
    ]);
    Pledge::factory()->for($user)->for($waiting)->create(['value' => 10, 'date_promised' => '2024-12-18']);
    actingAs($user);

    get('/my/by-lateness/delivered')->assertOk()->assertSee('Delivered Camp')->assertDontSee('Waiting Camp');
    get('/my/by-lateness/waiting')->assertOk()->assertSee('Waiting Camp')->assertDontSee('Delivered Camp');
    get('/my/by-lateness')->assertOk()->assertSee('Delivered Camp')->assertSee('Waiting Camp');
});

test('it returns 404 for an unknown lateness status', function () {
    actingAs(User::factory()->create());

    get('/my/by-lateness/bogus')->assertNotFound();
});

test('it redirects in flight to the waiting project list', function () {
    actingAs(User::factory()->create());

    get('/my/in-flight')->assertRedirect('/my/projects?status=waiting');
});

test('it needs a signed in verified user for the lateness pages', function () {
    get('/my/by-lateness')->assertRedirect('/login');
    get('/my/by-lateness/waiting')->assertRedirect('/login');
    get('/my/in-flight')->assertRedirect('/login');
});

test('it renders a category filter, a tall chart container and no legend', function () {
    Carbon::setTestNow('2025-01-01');
    $user = User::factory()->create(['home_currency' => 'USD']);
    $zeta = Campaign::factory()->create(['currency' => 'USD', 'name' => 'Zeta Camp', 'category' => 'Zeta', 'date_end' => '2024-10-02']);
    $alpha = Campaign::factory()->create(['currency' => 'USD', 'name' => 'Alpha Camp', 'category' => 'Alpha', 'date_end' => '2024-10-02']);
    Pledge::factory()->for($user)->for($zeta)->create(['value' => 10, 'date_promised' => '2024-12-18']);
    Pledge::factory()->for($user)->for($alpha)->create(['value' => 10, 'date_promised' => '2024-12-18']);
    actingAs($user);

    get('/my/by-lateness')->assertOk()
        ->assertSee('data-chart="bubble"', false)
        ->assertSee('data-legend="off"', false)
        ->assertSee('data-currency="USD"', false)
        ->assertSee('lg:h-[600px]', false)
        ->assertSee('min-h-[420px]', false)
        ->assertSee('data-category-filter', false)
        ->assertSeeInOrder(['All categories', '>Alpha</option>', '>Zeta</option>'], false);
});

test('it leaves unconverted pledges out of the chart but keeps them in the table', function () {
    Carbon::setTestNow('2025-01-01');
    $user = User::factory()->create(['home_currency' => 'GBP']);
    $campaign = Campaign::factory()->create(['currency' => 'EUR', 'name' => 'Unrated Camp', 'category' => 'Games', 'date_end' => '2024-10-02']);
    Pledge::factory()->for($user)->for($campaign)->create(['value' => 10, 'date_promised' => '2024-12-18']);
    actingAs($user);

    $result = app(BuildLatenessPointsAction::class)->execute($user->pledges()->with('campaign')->get(), 'GBP', false);

    expect($result['unconverted'])->toBe(1)
        ->and($result['datasets'])->toBe([])
        ->and($result['points'])->toHaveCount(1)
        ->and($result['points'][0]['value'])->toBeNull();

    get('/my/by-lateness')->assertOk()
        ->assertSee('Unrated Camp')
        ->assertSee('1 pledge(s) could not be converted to GBP (no exchange rate); they are listed below but not plotted.')
        ->assertSee('<td class="p-2">-</td>', false)
        ->assertDontSee('Unrated Camp</option>', false);
});
