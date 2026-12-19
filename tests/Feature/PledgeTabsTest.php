<?php

use App\Enums\Delivered;
use App\Models\Campaign;
use App\Models\ExchangeRate;
use App\Models\Pledge;
use App\Models\User;
use App\Services\CurrencyConversionService;
use Illuminate\Support\Facades\DB;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;
use function Pest\Laravel\patch;

test('it opens on the waiting tab showing only no and partially delivered pledges', function () {
    $user = User::factory()->create();
    Pledge::factory()->for($user)->for(Campaign::factory()->create(['name' => 'Alpha Not Yet']))->create(['delivered' => Delivered::No]);
    Pledge::factory()->for($user)->for(Campaign::factory()->create(['name' => 'Bravo Part Way']))->create(['delivered' => Delivered::Partially]);
    Pledge::factory()->for($user)->for(Campaign::factory()->create(['name' => 'Charlie Arrived']))->create(['delivered' => Delivered::Yes]);
    Pledge::factory()->for($user)->for(Campaign::factory()->create(['name' => 'Delta Dead']))->create(['delivered' => Delivered::Failed]);
    actingAs($user);

    get('/my/projects')->assertOk()
        ->assertSee('Alpha Not Yet')
        ->assertSee('Bravo Part Way')
        ->assertDontSee('Charlie Arrived')
        ->assertDontSee('Delta Dead');
});

test('it shows the complete and failed tabs', function () {
    $user = User::factory()->create();
    Pledge::factory()->for($user)->for(Campaign::factory()->create(['name' => 'Alpha Not Yet']))->create(['delivered' => Delivered::No]);
    Pledge::factory()->for($user)->for(Campaign::factory()->create(['name' => 'Charlie Arrived']))->create(['delivered' => Delivered::Yes]);
    Pledge::factory()->for($user)->for(Campaign::factory()->create(['name' => 'Delta Dead']))->create(['delivered' => Delivered::Failed]);
    actingAs($user);

    get('/my/projects?status=complete')->assertOk()
        ->assertSee('Charlie Arrived')
        ->assertDontSee('Alpha Not Yet')
        ->assertDontSee('Delta Dead');
    get('/my/projects?status=failed')->assertOk()
        ->assertSee('Delta Dead')
        ->assertDontSee('Alpha Not Yet')
        ->assertDontSee('Charlie Arrived');
});

test('it treats the old delivered value as complete', function () {
    $user = User::factory()->create();
    Pledge::factory()->for($user)->for(Campaign::factory()->create(['name' => 'Alpha Not Yet']))->create(['delivered' => Delivered::No]);
    Pledge::factory()->for($user)->for(Campaign::factory()->create(['name' => 'Charlie Arrived']))->create(['delivered' => Delivered::Yes]);
    actingAs($user);

    get('/my/projects?status=delivered')->assertOk()
        ->assertSee('Charlie Arrived')
        ->assertDontSee('Alpha Not Yet');
});

test('it rejects an unknown status and no longer offers all', function () {
    actingAs(User::factory()->create());

    get('/my/projects?status=bogus')->assertSessionHasErrors('status');
    get('/my/projects?status=all')->assertSessionHasErrors('status');
});

test('it shows the count on each tab', function () {
    $user = User::factory()->create();
    Pledge::factory()->for($user)->count(2)->create(['delivered' => Delivered::No]);
    Pledge::factory()->for($user)->create(['delivered' => Delivered::Partially]);
    Pledge::factory()->for($user)->count(4)->create(['delivered' => Delivered::Yes]);
    Pledge::factory()->for($user)->create(['delivered' => Delivered::Failed]);
    Pledge::factory()->count(5)->create(['delivered' => Delivered::Failed]);
    actingAs($user);

    get('/my/projects')->assertOk()
        ->assertSee('Waiting (3)')
        ->assertSee('Complete (4)')
        ->assertSee('Failed (1)');
});

test('it sorts rows by campaign name ignoring case and excludes other users pledges', function () {
    $user = User::factory()->create();
    Pledge::factory()->for($user)->for(Campaign::factory()->create(['name' => 'zebra Game']))->create();
    Pledge::factory()->for($user)->for(Campaign::factory()->create(['name' => 'Alpha Game']))->create();
    Pledge::factory()->for($user)->for(Campaign::factory()->create(['name' => 'mango Game']))->create();
    Pledge::factory()->for(Campaign::factory()->create(['name' => 'Someone Elses']))->create();
    actingAs($user);

    get('/my/projects')->assertOk()
        ->assertSeeInOrder(['Alpha Game', 'mango Game', 'zebra Game'])
        ->assertDontSee('Someone Elses');
});

test('it shows the value in the home currency and the currency in the header', function () {
    $user = User::factory()->create(['home_currency' => 'GBP']);
    ExchangeRate::factory()->create(['date' => '2024-01-01', 'base' => 'USD', 'rates' => ['GBP' => 0.8]]);
    Pledge::factory()->for($user)->for(Campaign::factory()->create(['currency' => 'USD', 'date_end' => null]))->create(['value' => 50]);
    actingAs($user);

    get('/my/projects')->assertOk()
        ->assertSee('Value (GBP)')
        ->assertSee('40.00');
});

test('it shows a dash when the value cannot be converted', function () {
    $user = User::factory()->create(['home_currency' => 'GBP']);
    Pledge::factory()->for($user)->for(Campaign::factory()->create(['currency' => 'USD', 'date_end' => null]))->create(['value' => 50]);
    actingAs($user);

    get('/my/projects')->assertOk()
        ->assertSee('data-value>-<', false);
});

test('it shows the concluded date, or a dash without one', function () {
    $user = User::factory()->create();
    Pledge::factory()->for($user)->for(Campaign::factory()->create(['name' => 'Alpha Game', 'date_end' => '2012-03-05 10:00:00']))->create();
    Pledge::factory()->for($user)->for(Campaign::factory()->create(['name' => 'Bravo Game', 'date_end' => null]))->create();
    actingAs($user);

    get('/my/projects')->assertOk()
        ->assertSee('data-concluded>2012-03-05<', false)
        ->assertSee('data-concluded>-<', false);
});

test('it shows a site image for kickstarter and a badge for manual campaigns', function () {
    $user = User::factory()->create();
    Pledge::factory()->for($user)->for(Campaign::factory()->create(['name' => 'Alpha Game', 'site' => 'kickstarter']))->create();
    actingAs($user);

    get('/my/projects')->assertOk()
        ->assertSee('images/sites/kickstarter.png', false)
        ->assertDontSee('data-site-badge', false);

    Pledge::factory()->for($user)->for(Campaign::factory()->create(['name' => 'Bravo Game', 'site' => 'manual']))->create();

    get('/my/projects')->assertOk()
        ->assertSee('data-site-badge', false)
        ->assertSee('>manual</span>', false)
        ->assertDontSee('images/sites/manual', false);
});

test('it only links http campaign urls', function () {
    $user = User::factory()->create();
    Pledge::factory()->for($user)->for(Campaign::factory()->create(['name' => 'Alpha Game', 'url' => 'javascript:alert(1)']))->create();
    Pledge::factory()->for($user)->for(Campaign::factory()->create(['name' => 'Bravo Game', 'url' => 'https://example.com/bravo']))->create();
    actingAs($user);

    get('/my/projects')->assertOk()
        ->assertDontSee('javascript:', false)
        ->assertSee('href="https://example.com/bravo"', false)
        ->assertSee('rel="noopener"', false);
});

test('it shows the failed button except on the failed tab and reset only on complete and failed', function () {
    $user = User::factory()->create();
    $waiting = Pledge::factory()->for($user)->create(['delivered' => Delivered::No]);
    $complete = Pledge::factory()->for($user)->create(['delivered' => Delivered::Yes, 'date_delivered' => '2025-01-01']);
    $failed = Pledge::factory()->for($user)->create(['delivered' => Delivered::Failed]);
    actingAs($user);

    get('/my/projects')->assertOk()
        ->assertSee('value="Failed"', false)
        ->assertDontSee('value="No"', false)
        ->assertDontSee('Mark delivered')
        ->assertSee('/pledges/'.$waiting->id.'/delivery', false)
        ->assertSee('Arrived');
    get('/my/projects?status=complete')->assertOk()
        ->assertSee('value="Failed"', false)
        ->assertSee('value="No"', false)
        ->assertSee('/pledges/'.$complete->id.'/delivery', false);
    get('/my/projects?status=failed')->assertOk()
        ->assertDontSee('value="Failed"', false)
        ->assertSee('value="No"', false)
        ->assertSee('/pledges/'.$failed->id.'/delivery', false);
});

test('it keeps the query count the same for 3 and 30 pledges', function () {
    $user = User::factory()->create(['home_currency' => 'GBP']);
    ExchangeRate::factory()->create(['date' => '2012-01-01', 'rates' => ['GBP' => 0.8]]);
    Pledge::factory()->for($user)->count(3)->for(Campaign::factory()->create(['date_end' => '2012-05-05']))->create();
    actingAs($user);

    // Warm up anything the framework caches on a first request, so both measurements are comparable.
    get('/my/projects')->assertOk();

    // The converter singleton caches rate lookups, so reset it to measure each request from cold.
    app()->forgetInstance(CurrencyConversionService::class);
    DB::enableQueryLog();
    get('/my/projects')->assertOk();
    $few = count(DB::getQueryLog());

    foreach (range(1, 27) as $i) {
        Pledge::factory()->for($user)->for(Campaign::factory()->create(['date_end' => '2012-05-05']))->create();
    }
    app()->forgetInstance(CurrencyConversionService::class);
    DB::flushQueryLog();

    get('/my/projects')->assertOk();
    $many = count(DB::getQueryLog());
    DB::disableQueryLog();

    expect($few)->toBeGreaterThan(0)->and($many)->toBe($few);
});

test('it renders the delivery form for the owner with today suggested', function () {
    $user = User::factory()->create();
    $pledge = Pledge::factory()->for($user)->create(['delivered' => Delivered::No]);
    actingAs($user);

    get('/pledges/'.$pledge->id.'/delivery')->assertOk()
        ->assertSee('type="radio"', false)
        ->assertSee('value="Yes"', false)
        ->assertSee('value="Partially"', false)
        ->assertSee('value="No"', false)
        ->assertSee('type="date"', false)
        ->assertSee('value="'.now()->toDateString().'"', false);

    expect($pledge->fresh()->date_delivered)->toBeNull();
});

test('it forbids the delivery form for another user', function () {
    $pledge = Pledge::factory()->create();
    actingAs(User::factory()->create());

    get('/pledges/'.$pledge->id.'/delivery')->assertForbidden();
});

test('it requires a date when marking a pledge yes or partially delivered', function () {
    $user = User::factory()->create();
    $pledge = Pledge::factory()->for($user)->create(['delivered' => Delivered::No]);
    actingAs($user);

    patch('/pledges/'.$pledge->id.'/delivery', ['delivered' => 'Yes'])
        ->assertSessionHasErrors(['date_delivered' => 'Say when it arrived.']);
    patch('/pledges/'.$pledge->id.'/delivery', ['delivered' => 'Partially'])
        ->assertSessionHasErrors(['date_delivered' => 'Say when it arrived.']);

    expect($pledge->fresh()->delivered)->toBe(Delivered::No);
});

test('it rejects a future or invalid delivery date', function () {
    $user = User::factory()->create();
    $pledge = Pledge::factory()->for($user)->create(['delivered' => Delivered::No]);
    actingAs($user);

    patch('/pledges/'.$pledge->id.'/delivery', ['delivered' => 'Yes', 'date_delivered' => now()->addDay()->toDateString()])
        ->assertSessionHasErrors('date_delivered');
    patch('/pledges/'.$pledge->id.'/delivery', ['delivered' => 'Yes', 'date_delivered' => 'not-a-date'])
        ->assertSessionHasErrors('date_delivered');

    expect($pledge->fresh()->delivered)->toBe(Delivered::No)
        ->and($pledge->fresh()->date_delivered)->toBeNull();
});

test('it accepts today as the delivery date', function () {
    $user = User::factory()->create();
    $pledge = Pledge::factory()->for($user)->create(['delivered' => Delivered::No]);
    actingAs($user);

    patch('/pledges/'.$pledge->id.'/delivery', ['delivered' => 'Partially', 'date_delivered' => now()->toDateString()])
        ->assertSessionHasNoErrors();

    expect($pledge->fresh()->delivered)->toBe(Delivered::Partially)
        ->and($pledge->fresh()->date_delivered->toDateString())->toBe(now()->toDateString());
});

test('it needs no date for not delivered and clears a stored one', function () {
    $user = User::factory()->create();
    $pledge = Pledge::factory()->for($user)->create(['delivered' => Delivered::Yes, 'date_delivered' => '2025-03-04']);
    actingAs($user);

    patch('/pledges/'.$pledge->id.'/delivery', ['delivered' => 'No'])->assertSessionHasNoErrors();

    expect($pledge->fresh()->delivered)->toBe(Delivered::No)
        ->and($pledge->fresh()->date_delivered)->toBeNull();
});
