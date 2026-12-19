<?php

use App\Models\Campaign;
use App\Models\ExchangeRate;
use App\Models\Pledge;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

use function Pest\Laravel\artisan;

test('it fetches each distinct missing end date once, oldest first', function () {
    config(['services.openexchangerates.app_id' => 'key123']);
    Http::preventStrayRequests();
    Http::fake([
        'openexchangerates.org/api/historical/*' => Http::response(['base' => 'USD', 'rates' => ['GBP' => 0.7]]),
    ]);
    Pledge::factory()->for(Campaign::factory()->create(['date_end' => '2012-03-05 10:00:00']))->create();
    Pledge::factory()->for(Campaign::factory()->create(['date_end' => '2012-03-05 18:30:00']))->create();
    Pledge::factory()->for(Campaign::factory()->create(['date_end' => '2011-08-01 00:00:00']))->create();
    Pledge::factory()->for(Campaign::factory()->create(['date_end' => '2012-09-09 00:00:00']))->create();
    ExchangeRate::factory()->create(['date' => '2012-09-09']);
    Pledge::factory()->for(Campaign::factory()->create(['date_end' => null]))->create();
    Pledge::factory()->for(Campaign::factory()->create(['date_end' => now()->addDays(10)]))->create();

    artisan('rates:backfill')
        ->expectsOutputToContain('Backfilled 2 of 2 missing dates.')
        ->assertSuccessful();

    $urls = [];
    Http::assertSentCount(2);
    Http::assertSent(function (Request $request) use (&$urls) {
        $urls[] = $request->url();

        return true;
    });

    expect($urls[0])->toContain('historical/2011-08-01.json')
        ->and($urls[1])->toContain('historical/2012-03-05.json')
        ->and(ExchangeRate::count())->toBe(3)
        ->and(ExchangeRate::whereDate('date', '2011-08-01')->exists())->toBeTrue()
        ->and(ExchangeRate::whereDate('date', '2012-03-05')->exists())->toBeTrue();
});

test('it ignores campaigns that nobody has pledged to', function () {
    config(['services.openexchangerates.app_id' => 'key123']);
    Http::preventStrayRequests();
    Http::fake([
        'openexchangerates.org/api/historical/*' => Http::response(['base' => 'USD', 'rates' => ['GBP' => 0.7]]),
    ]);
    Campaign::factory()->create(['date_end' => '2011-08-01']);
    Pledge::factory()->for(Campaign::factory()->create(['date_end' => '2012-03-05']))->create();

    artisan('rates:backfill')
        ->expectsOutputToContain('Backfilled 1 of 1 missing dates.')
        ->assertSuccessful();

    Http::assertSentCount(1);
    Http::assertSent(fn (Request $request) => str_contains($request->url(), 'historical/2012-03-05.json'));
    expect(ExchangeRate::whereDate('date', '2011-08-01')->exists())->toBeFalse();
});

test('it respects the limit and takes the oldest dates first', function () {
    config(['services.openexchangerates.app_id' => 'key123']);
    Http::preventStrayRequests();
    Http::fake([
        'openexchangerates.org/api/historical/*' => Http::response(['base' => 'USD', 'rates' => ['GBP' => 0.7]]),
    ]);
    Pledge::factory()->for(Campaign::factory()->create(['date_end' => '2012-03-05']))->create();
    Pledge::factory()->for(Campaign::factory()->create(['date_end' => '2011-08-01']))->create();
    Pledge::factory()->for(Campaign::factory()->create(['date_end' => '2013-01-01']))->create();

    artisan('rates:backfill', ['--limit' => 2])
        ->expectsOutputToContain('Backfilled 2 of 3 missing dates.')
        ->assertSuccessful();

    Http::assertSentCount(2);
    expect(ExchangeRate::whereDate('date', '2011-08-01')->exists())->toBeTrue()
        ->and(ExchangeRate::whereDate('date', '2012-03-05')->exists())->toBeTrue()
        ->and(ExchangeRate::whereDate('date', '2013-01-01')->exists())->toBeFalse();
});

test('it stops at the first failure and stores nothing for it or later dates', function () {
    config(['services.openexchangerates.app_id' => 'key123']);
    Http::preventStrayRequests();
    Http::fake([
        'openexchangerates.org/api/historical/2011-08-01.json*' => Http::response(['base' => 'USD', 'rates' => ['GBP' => 0.7]]),
        'openexchangerates.org/api/historical/2012-03-05.json*' => Http::response('quota', 429),
    ]);
    Pledge::factory()->for(Campaign::factory()->create(['date_end' => '2011-08-01']))->create();
    Pledge::factory()->for(Campaign::factory()->create(['date_end' => '2012-03-05']))->create();
    Pledge::factory()->for(Campaign::factory()->create(['date_end' => '2013-01-01']))->create();

    artisan('rates:backfill')
        ->expectsOutputToContain('2012-03-05')
        ->assertFailed();

    expect(ExchangeRate::count())->toBe(1)
        ->and(ExchangeRate::whereDate('date', '2011-08-01')->exists())->toBeTrue();
});

test('it says when there is nothing to backfill', function () {
    config(['services.openexchangerates.app_id' => 'key123']);
    Http::preventStrayRequests();
    Pledge::factory()->for(Campaign::factory()->create(['date_end' => '2012-03-05']))->create();
    ExchangeRate::factory()->create(['date' => '2012-03-05']);

    artisan('rates:backfill')
        ->expectsOutputToContain('Nothing to backfill.')
        ->assertSuccessful();

    Http::assertNothingSent();
});

test('it only fetches dates with no earlier stored rate by default', function () {
    config(['services.openexchangerates.app_id' => 'key123']);
    Http::preventStrayRequests();
    Http::fake([
        'openexchangerates.org/api/historical/*' => Http::response(['base' => 'USD', 'rates' => ['GBP' => 0.7]]),
    ]);
    ExchangeRate::factory()->create(['date' => '2013-11-17']);
    Pledge::factory()->for(Campaign::factory()->create(['date_end' => '2012-03-05']))->create();
    Pledge::factory()->for(Campaign::factory()->create(['date_end' => '2014-05-05']))->create();
    Pledge::factory()->for(Campaign::factory()->create(['date_end' => '2016-07-07']))->create();

    artisan('rates:backfill')
        ->expectsOutputToContain('Backfilled 1 of 1 missing dates.')
        ->expectsOutputToContain('2 more dates already use the nearest earlier stored rate')
        ->assertSuccessful();

    Http::assertSentCount(1);
    Http::assertSent(fn (Request $request) => str_contains($request->url(), 'historical/2012-03-05.json'));
    expect(ExchangeRate::count())->toBe(2);
});

test('it fetches exact rates for covered dates too with --all', function () {
    config(['services.openexchangerates.app_id' => 'key123']);
    Http::preventStrayRequests();
    Http::fake([
        'openexchangerates.org/api/historical/*' => Http::response(['base' => 'USD', 'rates' => ['GBP' => 0.7]]),
    ]);
    ExchangeRate::factory()->create(['date' => '2013-11-17']);
    Pledge::factory()->for(Campaign::factory()->create(['date_end' => '2012-03-05']))->create();
    Pledge::factory()->for(Campaign::factory()->create(['date_end' => '2014-05-05']))->create();
    Pledge::factory()->for(Campaign::factory()->create(['date_end' => '2016-07-07']))->create();

    artisan('rates:backfill', ['--all' => true])
        ->expectsOutputToContain('Backfilled 3 of 3 missing dates.')
        ->assertSuccessful();

    Http::assertSentCount(3);
    expect(ExchangeRate::count())->toBe(4);
});

test('it says nothing to backfill when only covered dates remain', function () {
    config(['services.openexchangerates.app_id' => 'key123']);
    Http::preventStrayRequests();
    ExchangeRate::factory()->create(['date' => '2013-11-17']);
    Pledge::factory()->for(Campaign::factory()->create(['date_end' => '2014-05-05']))->create();

    artisan('rates:backfill')
        ->expectsOutputToContain('Nothing to backfill.')
        ->assertSuccessful();

    Http::assertNothingSent();
});

test('it refuses an invalid limit', function (string $limit) {
    config(['services.openexchangerates.app_id' => 'key123']);
    Http::preventStrayRequests();
    Pledge::factory()->for(Campaign::factory()->create(['date_end' => '2012-03-05']))->create();

    artisan('rates:backfill', ['--limit' => $limit])->assertFailed();

    Http::assertNothingSent();
    expect(ExchangeRate::count())->toBe(0);
})->with(['0', '-3', 'abc', '1.5']);

test('it fails without an app id and sends no request', function () {
    config(['services.openexchangerates.app_id' => null]);
    Http::preventStrayRequests();
    Pledge::factory()->for(Campaign::factory()->create(['date_end' => '2012-03-05']))->create();

    artisan('rates:backfill')->assertFailed();

    Http::assertNothingSent();
    expect(ExchangeRate::count())->toBe(0);
});
