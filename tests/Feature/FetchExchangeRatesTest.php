<?php

use App\Models\ExchangeRate;
use Illuminate\Support\Facades\Http;

use function Pest\Laravel\artisan;

test('it stores the latest rates under today', function () {
    config(['services.openexchangerates.app_id' => 'key123']);
    Http::preventStrayRequests();
    Http::fake([
        'openexchangerates.org/api/latest.json*' => Http::response(['base' => 'USD', 'rates' => ['GBP' => 0.8, 'EUR' => 0.9]]),
    ]);

    artisan('rates:fetch')->assertSuccessful();

    $row = ExchangeRate::firstOrFail();

    expect($row->date->toDateString())->toBe(now()->toDateString())
        ->and($row->base)->toBe('USD')
        ->and($row->rates)->toBe(['GBP' => 0.8, 'EUR' => 0.9]);

    Http::assertSent(fn ($request) => $request['app_id'] === 'key123');
});

test('it fetches historical rates for a given date', function () {
    config(['services.openexchangerates.app_id' => 'key123']);
    Http::preventStrayRequests();
    Http::fake([
        'openexchangerates.org/api/historical/2024-01-10.json*' => Http::response(['base' => 'USD', 'rates' => ['GBP' => 0.79]]),
    ]);

    artisan('rates:fetch', ['--date' => '2024-01-10'])->assertSuccessful();

    expect(ExchangeRate::firstOrFail()->date->toDateString())->toBe('2024-01-10');
});

test('it skips a date that is already stored without calling the api', function () {
    config(['services.openexchangerates.app_id' => 'key123']);
    Http::preventStrayRequests();
    ExchangeRate::factory()->create(['date' => '2024-01-10']);

    artisan('rates:fetch', ['--date' => '2024-01-10'])->assertSuccessful();

    expect(ExchangeRate::count())->toBe(1);
    Http::assertNothingSent();
});

test('it fails without an app id', function () {
    config(['services.openexchangerates.app_id' => null]);
    Http::preventStrayRequests();

    artisan('rates:fetch')->assertFailed();

    expect(ExchangeRate::count())->toBe(0);
});

test('it fails and stores nothing when the api errors', function () {
    config(['services.openexchangerates.app_id' => 'key123']);
    Http::preventStrayRequests();
    Http::fake(['openexchangerates.org/*' => Http::response('nope', 500)]);

    artisan('rates:fetch')->assertFailed();

    expect(ExchangeRate::count())->toBe(0);
});

test('it fails and stores nothing when the api returns junk', function () {
    config(['services.openexchangerates.app_id' => 'key123']);
    Http::preventStrayRequests();
    Http::fake(['openexchangerates.org/*' => Http::response(['unexpected' => true])]);

    artisan('rates:fetch')->assertFailed();

    expect(ExchangeRate::count())->toBe(0);
});

test('it rejects a malformed date option', function () {
    config(['services.openexchangerates.app_id' => 'key123']);

    artisan('rates:fetch', ['--date' => 'yesterday-ish'])->assertFailed();
});

test('it is scheduled daily', function () {
    artisan('schedule:list')->expectsOutputToContain('rates:fetch')->assertSuccessful();
});
