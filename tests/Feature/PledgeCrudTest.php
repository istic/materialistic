<?php

use App\Enums\Delivered;
use App\Models\Campaign;
use App\Models\Pledge;
use App\Models\User;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\delete;
use function Pest\Laravel\get;
use function Pest\Laravel\post;
use function Pest\Laravel\put;

test('it shows the pledge form for a campaign and warns about an existing pledge', function () {
    $user = User::factory()->create();
    $campaign = Campaign::factory()->create(['name' => 'Cool Game']);
    Pledge::factory()->for($user)->for($campaign)->create();
    actingAs($user);

    get('/pledges/create?campaign='.$campaign->id)
        ->assertOk()
        ->assertSee('Cool Game')
        ->assertSee('You already have a pledge registered for this campaign');
});

test('it 404s the pledge form for an unknown campaign', function () {
    actingAs(User::factory()->create());

    get('/pledges/create?campaign=999999')->assertNotFound();
    get('/pledges/create')->assertNotFound();
});

test('it 404s the pledge form when the campaign parameter is not a single id', function () {
    $campaigns = Campaign::factory()->count(2)->create();
    actingAs(User::factory()->create());

    get('/pledges/create?campaign[]='.$campaigns[0]->id.'&campaign[]='.$campaigns[1]->id)->assertNotFound();
    get('/pledges/create?campaign=abc')->assertNotFound();
});

test('it stores a pledge for the signed in user', function () {
    $user = User::factory()->create();
    $campaign = Campaign::factory()->create();
    actingAs($user);

    post('/pledges', [
        'campaign_id' => $campaign->id,
        'backing_tier' => 'Gold',
        'description' => 'A box',
        'value' => '49.50',
        'delivered' => 'No',
        'date_promised' => '2025-06-01',
    ])->assertRedirect('/my/projects');

    $pledge = Pledge::firstOrFail();

    expect($pledge->user_id)->toBe($user->id)
        ->and($pledge->campaign_id)->toBe($campaign->id)
        ->and($pledge->delivered)->toBe(Delivered::No)
        ->and($pledge->date_promised->toDateString())->toBe('2025-06-01');
});

test('it ignores a user_id smuggled into the request', function () {
    $user = User::factory()->create();
    $other = User::factory()->create();
    $campaign = Campaign::factory()->create();
    actingAs($user);

    post('/pledges', [
        'user_id' => $other->id,
        'campaign_id' => $campaign->id,
        'backing_tier' => 'Gold',
        'delivered' => 'No',
        'date_promised' => '2025-06-01',
    ]);

    expect(Pledge::firstOrFail()->user_id)->toBe($user->id);
});

test('it validates pledge fields', function () {
    actingAs(User::factory()->create());

    post('/pledges', ['campaign_id' => 999999, 'delivered' => 'Maybe', 'value' => 'lots', 'date_promised' => 'soon'])
        ->assertSessionHasErrors(['campaign_id', 'backing_tier', 'delivered', 'value', 'date_promised']);
});

test('it lets an owner edit and update their pledge', function () {
    $user = User::factory()->create();
    $pledge = Pledge::factory()->for($user)->create(['backing_tier' => 'Basic']);
    actingAs($user);

    get('/pledges/'.$pledge->id.'/edit')->assertOk()->assertSee('Basic');

    put('/pledges/'.$pledge->id, [
        'backing_tier' => 'Platinum',
        'delivered' => 'Yes',
        'date_promised' => '2025-01-01',
        'date_delivered' => '2025-02-01',
    ])->assertRedirect('/my/projects');

    expect($pledge->fresh()->backing_tier)->toBe('Platinum')
        ->and($pledge->fresh()->delivered)->toBe(Delivered::Yes);
});

test('it forbids touching another users pledge', function () {
    $stranger = User::factory()->create();
    $pledge = Pledge::factory()->create();
    actingAs($stranger);

    get('/pledges/'.$pledge->id.'/edit')->assertForbidden();
    put('/pledges/'.$pledge->id, ['backing_tier' => 'Hacked', 'delivered' => 'No', 'date_promised' => '2025-01-01'])->assertForbidden();
    delete('/pledges/'.$pledge->id)->assertForbidden();

    expect($pledge->fresh()->backing_tier)->not->toBe('Hacked');
});

test('it lets an owner delete their pledge', function () {
    $user = User::factory()->create();
    $pledge = Pledge::factory()->for($user)->create();
    actingAs($user);

    delete('/pledges/'.$pledge->id)->assertRedirect('/my/projects');

    expect(Pledge::count())->toBe(0);
});

test('it keeps guests and unverified users away from pledge routes', function () {
    $pledge = Pledge::factory()->create();

    post('/pledges', [])->assertRedirect('/login');
    get('/pledges/'.$pledge->id.'/edit')->assertRedirect('/login');

    actingAs(User::factory()->unverified()->create());
    post('/pledges', [])->assertRedirect('/email/verify');
});

test('it renders the pledge form with the default delivered option on create', function () {
    $campaign = Campaign::factory()->create();
    actingAs(User::factory()->create());

    get('/pledges/create?campaign='.$campaign->id)
        ->assertOk()
        ->assertSee('Has it been delivered?')
        ->assertSee('Save pledge');
});
