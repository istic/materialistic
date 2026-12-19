<?php

use App\Models\ExchangeRate;
use App\Services\CurrencyConversionService;
use Illuminate\Support\Carbon;

test('it returns the value unchanged when currencies match, even with no rates', function () {
    expect(app(CurrencyConversionService::class)->convert(12.5, 'GBP', 'GBP'))->toBe(12.5);
});

test('it converts through the base currency without rounding', function () {
    ExchangeRate::factory()->create([
        'date' => '2024-01-10',
        'base' => 'USD',
        'rates' => ['GBP' => 0.8, 'EUR' => 0.9],
    ]);
    $service = app(CurrencyConversionService::class);

    expect($service->convert(100.0, 'USD', 'GBP'))->toBe(80.0)
        ->and($service->convert(80.0, 'GBP', 'USD'))->toBe(100.0)
        ->and($service->convert(80.0, 'GBP', 'EUR'))->toBe(90.0)
        ->and($service->convert(10.0, 'USD', 'EUR'))->toBe(9.0)
        ->and($service->convert(1.0, 'USD', 'GBP'))->toBe(0.8);
});

test('it uses the newest rates on or before the date, and the newest overall when no date is given', function () {
    ExchangeRate::factory()->create(['date' => '2024-01-01', 'rates' => ['GBP' => 0.5]]);
    ExchangeRate::factory()->create(['date' => '2024-02-01', 'rates' => ['GBP' => 0.8]]);
    $service = app(CurrencyConversionService::class);

    expect($service->convert(100.0, 'USD', 'GBP', Carbon::parse('2024-01-15')))->toBe(50.0)
        ->and($service->convert(100.0, 'USD', 'GBP', Carbon::parse('2024-02-01')))->toBe(80.0)
        ->and($service->convert(100.0, 'USD', 'GBP', Carbon::parse('2030-01-01')))->toBe(80.0)
        ->and($service->convert(100.0, 'USD', 'GBP'))->toBe(80.0);
});

test('it returns null when the currency is unknown', function () {
    ExchangeRate::factory()->create(['date' => '2024-02-01', 'rates' => ['GBP' => 0.8]]);
    $service = app(CurrencyConversionService::class);

    expect($service->convert(100.0, 'USD', 'XYZ'))->toBeNull()
        ->and($service->convert(100.0, 'XYZ', 'GBP'))->toBeNull();
});

test('it falls back to the earliest later rates for a date before the first stored row', function () {
    ExchangeRate::factory()->create(['date' => '2024-02-01', 'rates' => ['GBP' => 0.8]]);
    ExchangeRate::factory()->create(['date' => '2024-03-01', 'rates' => ['GBP' => 0.6]]);
    $service = app(CurrencyConversionService::class);

    expect($service->convert(100.0, 'USD', 'GBP', Carbon::parse('2023-01-01')))->toBe(80.0);
});

test('it prefers an exact row over the fallback', function () {
    ExchangeRate::factory()->create(['date' => '2012-05-01', 'rates' => ['GBP' => 0.5]]);
    ExchangeRate::factory()->create(['date' => '2024-02-01', 'rates' => ['GBP' => 0.8]]);
    $service = app(CurrencyConversionService::class);

    expect($service->convert(100.0, 'USD', 'GBP', Carbon::parse('2012-05-01')))->toBe(50.0);
});

test('it returns null when there are no rates at all', function () {
    expect(app(CurrencyConversionService::class)->convert(100.0, 'USD', 'GBP'))->toBeNull();
});

test('it handles a non-USD base', function () {
    ExchangeRate::factory()->create(['date' => '2024-01-10', 'base' => 'EUR', 'rates' => ['USD' => 1.1, 'GBP' => 0.85]]);
    $service = app(CurrencyConversionService::class);

    expect($service->convert(100.0, 'EUR', 'GBP'))->toBe(85.0)
        ->and(round($service->convert(110.0, 'USD', 'EUR'), 6))->toBe(100.0);
});
