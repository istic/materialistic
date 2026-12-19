<?php

use App\Models\Campaign;
use App\Models\ExchangeRate;
use App\Models\Pledge;
use App\Services\CurrencyConversionService;
use Illuminate\Support\Carbon;

test('it converts a pledge into the home currency using the campaign currency', function () {
    ExchangeRate::factory()->create(['date' => '2020-01-01', 'rates' => ['GBP' => 0.8, 'EUR' => 0.9]]);
    $campaign = Campaign::factory()->create(['currency' => 'EUR', 'date_end' => null]);
    $pledge = Pledge::factory()->for($campaign)->create(['value' => 90]);

    expect($pledge->valueIn('GBP', app(CurrencyConversionService::class)))->toBe(80.0);
});

test('it uses the rates from the campaign end date once the campaign has ended', function () {
    ExchangeRate::factory()->create(['date' => '2020-01-01', 'rates' => ['GBP' => 0.5]]);
    ExchangeRate::factory()->create(['date' => '2024-06-01', 'rates' => ['GBP' => 0.8]]);
    $ended = Campaign::factory()->create(['currency' => 'USD', 'date_end' => '2020-03-01']);
    $live = Campaign::factory()->create(['currency' => 'USD', 'date_end' => now()->addMonth()]);

    $converter = app(CurrencyConversionService::class);

    expect(Pledge::factory()->for($ended)->create(['value' => 100])->valueIn('GBP', $converter))->toBe(50.0)
        ->and(Pledge::factory()->for($live)->create(['value' => 100])->valueIn('GBP', $converter))->toBe(80.0);
});

test('it treats a missing value as zero and a missing campaign currency as the home currency', function () {
    $campaign = Campaign::factory()->create(['currency' => null]);

    expect(Pledge::factory()->for($campaign)->create(['value' => null])->valueIn('GBP', app(CurrencyConversionService::class)))->toBe(0.0);
});

test('it returns null when no rate is available', function () {
    $campaign = Campaign::factory()->create(['currency' => 'EUR']);

    expect(Pledge::factory()->for($campaign)->create(['value' => 10])->valueIn('GBP', app(CurrencyConversionService::class)))->toBeNull();
});

test('it measures lateness in days', function () {
    Carbon::setTestNow('2025-01-01');
    $pledge = Pledge::factory()->create(['delivered' => 'Yes', 'date_promised' => '2024-01-01', 'date_delivered' => '2024-01-11']);

    expect($pledge->latenessInDays())->toBe(10.0);
});
