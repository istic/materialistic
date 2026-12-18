<?php

use App\Enums\Delivered;
use App\Models\Pledge;
use App\Models\User;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\patch;

test('it marks a pledge delivered with a date', function () {
    $user = User::factory()->create();
    $pledge = Pledge::factory()->for($user)->create(['delivered' => Delivered::No]);
    actingAs($user);

    patch('/pledges/'.$pledge->id.'/delivery', ['delivered' => 'Yes', 'date_delivered' => '2025-03-04'])
        ->assertRedirect('/my/projects');

    expect($pledge->fresh()->delivered)->toBe(Delivered::Yes)
        ->and($pledge->fresh()->date_delivered->toDateString())->toBe('2025-03-04');
});

test('it marks a pledge failed and clears the date when reset to not delivered', function () {
    $user = User::factory()->create();
    $pledge = Pledge::factory()->for($user)->create(['delivered' => Delivered::Yes, 'date_delivered' => '2025-03-04']);
    actingAs($user);

    patch('/pledges/'.$pledge->id.'/delivery', ['delivered' => 'Failed']);
    expect($pledge->fresh()->delivered)->toBe(Delivered::Failed);

    patch('/pledges/'.$pledge->id.'/delivery', ['delivered' => 'No', 'date_delivered' => '2025-03-04']);
    expect($pledge->fresh()->delivered)->toBe(Delivered::No)
        ->and($pledge->fresh()->date_delivered)->toBeNull();
});

test('it only changes delivery fields and rejects invalid states', function () {
    $user = User::factory()->create();
    $pledge = Pledge::factory()->for($user)->create(['backing_tier' => 'Basic']);
    actingAs($user);

    patch('/pledges/'.$pledge->id.'/delivery', ['delivered' => 'Maybe'])->assertSessionHasErrors('delivered');
    patch('/pledges/'.$pledge->id.'/delivery', ['delivered' => 'Yes', 'backing_tier' => 'Hacked']);

    expect($pledge->fresh()->backing_tier)->toBe('Basic');
});

test('it forbids changing another users delivery state', function () {
    $pledge = Pledge::factory()->create(['delivered' => Delivered::No]);
    actingAs(User::factory()->create());

    patch('/pledges/'.$pledge->id.'/delivery', ['delivered' => 'Yes'])->assertForbidden();

    expect($pledge->fresh()->delivered)->toBe(Delivered::No);
});
