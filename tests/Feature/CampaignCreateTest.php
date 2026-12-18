<?php

use App\Enums\CampaignStatus;
use App\Models\Campaign;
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
    ])->assertRedirect();

    $campaign = Campaign::where('url', 'https://example.test/cool-game')->firstOrFail();

    expect($campaign->site)->toBe('manual')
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
    ])->assertRedirect('/pledges/create?campaign='.$existing->id);

    expect(Campaign::where('url', 'https://example.test/dupe')->count())->toBe(1);
});

test('it validates the campaign fields', function () {
    actingAs(User::factory()->create());

    post('/campaigns', ['name' => '', 'url' => 'not a url', 'status' => 'bogus', 'currency' => 'EURO', 'country' => 'GBR'])
        ->assertSessionHasErrors(['name', 'url', 'target', 'status', 'creator', 'currency', 'category', 'country']);
});
