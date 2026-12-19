<?php

use App\Models\Pledge;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

test('it lets owners view update and delete their own pledges', function () {
    $user = User::factory()->create();
    $pledge = Pledge::factory()->for($user)->create();

    expect(Gate::forUser($user)->allows('view', $pledge))->toBeTrue()
        ->and(Gate::forUser($user)->allows('update', $pledge))->toBeTrue()
        ->and(Gate::forUser($user)->allows('delete', $pledge))->toBeTrue();
});

test('it stops other users touching a pledge', function () {
    $stranger = User::factory()->create();
    $pledge = Pledge::factory()->create();

    expect(Gate::forUser($stranger)->allows('view', $pledge))->toBeFalse()
        ->and(Gate::forUser($stranger)->allows('update', $pledge))->toBeFalse()
        ->and(Gate::forUser($stranger)->allows('delete', $pledge))->toBeFalse();
});

test('it lets any user create a pledge', function () {
    expect(Gate::forUser(User::factory()->create())->allows('create', Pledge::class))->toBeTrue();
});
