<?php

use App\Actions\Dashboard\BuildMonthlyBreakdownAction;
use App\Enums\CampaignStatus;
use App\Models\Campaign;
use App\Models\Pledge;
use App\Models\User;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;
use function Pest\Laravel\post;

test('it shows the add campaign form to a verified user', function () {
    actingAs(User::factory()->create());

    get('/campaigns/create')->assertOk()->assertSee('Add a campaign');
});

test('it keeps unverified users and guests out', function () {
    get('/campaigns/create')->assertRedirect('/login');

    actingAs(User::factory()->unverified()->create());
    get('/campaigns/create')->assertRedirect('/email/verify');
});

test('it creates a manual campaign and sends the user to add a pledge', function () {
    actingAs(User::factory()->create());

    post('/campaigns', [
        'name' => 'Cool Game',
        'url' => 'https://example.test/cool-game',
        'target' => 5000,
        'status' => 'live',
        'creator' => 'Ada',
        'currency' => 'gbp',
        'category' => 'Games',
        'country' => 'gb',
        'date_start' => '2025-05-01',
        'date_end' => '2025-06-30',
    ])->assertRedirect();

    $campaign = Campaign::where('url', 'https://example.test/cool-game')->firstOrFail();

    expect($campaign->site)->toBe('manual')
        ->and($campaign->date_start->toDateString())->toBe('2025-05-01')
        ->and($campaign->date_end->toDateString())->toBe('2025-06-30')
        ->and($campaign->status)->toBe(CampaignStatus::Live)
        ->and($campaign->currency)->toBe('GBP')
        ->and($campaign->country)->toBe('GB');
});

test('it reuses an existing campaign with the same url instead of duplicating it', function () {
    actingAs(User::factory()->create());
    $existing = Campaign::factory()->create(['url' => 'https://example.test/dupe']);

    post('/campaigns', [
        'name' => 'Whatever',
        'url' => 'https://example.test/dupe',
        'target' => 100,
        'status' => 'live',
        'creator' => 'Bob',
        'currency' => 'USD',
        'category' => 'Games',
        'country' => 'US',
        'date_end' => '2025-06-30',
    ])->assertRedirect('/pledges/create?campaign='.$existing->id);

    expect(Campaign::where('url', 'https://example.test/dupe')->count())->toBe(1);
});

test('it validates the campaign fields', function () {
    actingAs(User::factory()->create());

    post('/campaigns', ['name' => '', 'url' => 'not a url', 'status' => 'bogus', 'currency' => 'EURO', 'country' => 'GBR'])
        ->assertSessionHasErrors(['name', 'url', 'target', 'status', 'creator', 'currency', 'category', 'country', 'date_end']);
});

test('it requires an end date, and a start date on or before it', function () {
    actingAs(User::factory()->create());
    $valid = [
        'name' => 'Dated', 'url' => 'https://example.test/dated', 'target' => 100, 'status' => 'live',
        'creator' => 'Bob', 'currency' => 'USD', 'category' => 'Games', 'country' => 'US',
    ];

    post('/campaigns', $valid)->assertSessionHasErrors('date_end');
    post('/campaigns', [...$valid, 'date_end' => 'not a date'])->assertSessionHasErrors('date_end');
    post('/campaigns', [...$valid, 'date_start' => '2025-07-01', 'date_end' => '2025-06-30'])->assertSessionHasErrors('date_start');

    expect(Campaign::count())->toBe(0);
});

test('it shows a new campaign on the monthly chart once it has an end date', function () {
    $user = User::factory()->create();
    actingAs($user);

    post('/campaigns', [
        'name' => 'Charted', 'url' => 'https://example.test/charted', 'target' => 100, 'status' => 'live',
        'creator' => 'Bob', 'currency' => 'USD', 'category' => 'Games', 'country' => 'US', 'date_end' => '2025-06-30',
    ]);

    $campaign = Campaign::where('url', 'https://example.test/charted')->firstOrFail();
    Pledge::factory()->for($user)->for($campaign)->create(['value' => 50]);

    $result = app(BuildMonthlyBreakdownAction::class)->execute($user->pledges()->with('campaign')->get(), 'USD', false);

    expect($result['undated'])->toBe(0)
        ->and($result['labels'])->toBe(['Jun 2025']);
});

test('it keeps a manual campaign url query string so different campaigns stay apart', function () {
    actingAs(User::factory()->create());
    $payload = [
        'name' => 'Q', 'target' => 100, 'status' => 'live', 'creator' => 'Bob',
        'currency' => 'USD', 'category' => 'Games', 'country' => 'US', 'date_end' => '2025-06-30',
    ];

    post('/campaigns', [...$payload, 'url' => 'https://example.org/campaign.php?id=1']);
    post('/campaigns', [...$payload, 'url' => 'https://example.org/campaign.php?id=2']);

    expect(Campaign::pluck('url')->all())->toBe([
        'https://example.org/campaign.php?id=1',
        'https://example.org/campaign.php?id=2',
    ]);
});
