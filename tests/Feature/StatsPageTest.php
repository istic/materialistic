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
