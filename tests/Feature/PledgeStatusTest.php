<?php

use App\Enums\Delivered;
use App\Enums\PledgeStatus;
use App\Models\Pledge;
use Illuminate\Support\Carbon;

test('it uses the promised date as the deadline unless reasonable mode has a reasonable date', function () {
    $pledge = Pledge::factory()->create([
        'date_promised' => '2024-01-01',
        'date_reasonable' => '2024-03-01',
    ]);

    expect($pledge->deadline(reasonable: false)->toDateString())->toBe('2024-01-01')
        ->and($pledge->deadline(reasonable: true)->toDateString())->toBe('2024-03-01');

    $without = Pledge::factory()->create(['date_promised' => '2024-01-01', 'date_reasonable' => null]);

    expect($without->deadline(reasonable: true)->toDateString())->toBe('2024-01-01');
});

test('it has no deadline and is never late without dates', function () {
    $pledge = Pledge::factory()->create(['date_promised' => null, 'date_reasonable' => null]);

    expect($pledge->deadline())->toBeNull()
        ->and($pledge->isLate())->toBeFalse()
        ->and($pledge->latenessInWeeks())->toBeNull();
});

test('it is in progress before the deadline and in progress but late after it', function () {
    Carbon::setTestNow('2024-02-01');

    $early = Pledge::factory()->create(['delivered' => Delivered::No, 'date_promised' => '2024-03-01']);
    $late = Pledge::factory()->create(['delivered' => Delivered::Partially, 'date_promised' => '2024-01-01']);

    expect($early->status())->toBe(PledgeStatus::InProgress)
        ->and($late->status())->toBe(PledgeStatus::InProgressLate);
});

test('it compares the delivery date with the deadline once delivered', function () {
    Carbon::setTestNow('2025-01-01');

    $onTime = Pledge::factory()->create([
        'delivered' => Delivered::Yes, 'date_promised' => '2024-01-10', 'date_delivered' => '2024-01-05',
    ]);
    $late = Pledge::factory()->create([
        'delivered' => Delivered::Yes, 'date_promised' => '2024-01-01', 'date_delivered' => '2024-01-15',
    ]);

    expect($onTime->status())->toBe(PledgeStatus::Arrived)
        ->and($late->status())->toBe(PledgeStatus::ArrivedLate)
        ->and($late->latenessInWeeks())->toBe(2.0);
});

test('it reports failed pledges as failed', function () {
    $pledge = Pledge::factory()->create(['delivered' => Delivered::Failed]);

    expect($pledge->status())->toBe(PledgeStatus::Failed)
        ->and($pledge->status()->label())->toBe('Failed');
});

test('it clears the delivery date whenever a pledge is saved as not delivered', function () {
    $pledge = Pledge::factory()->create(['delivered' => Delivered::Yes, 'date_delivered' => '2024-01-05']);

    $pledge->update(['delivered' => Delivered::No]);

    expect($pledge->fresh()->date_delivered)->toBeNull();
});

test('it scopes pledges to waiting and delivered', function () {
    Pledge::factory()->create(['delivered' => Delivered::No]);
    Pledge::factory()->create(['delivered' => Delivered::Partially]);
    Pledge::factory()->create(['delivered' => Delivered::Failed]);
    Pledge::factory()->create(['delivered' => Delivered::Yes]);

    expect(Pledge::waiting()->count())->toBe(3)
        ->and(Pledge::delivered()->count())->toBe(1);
});
