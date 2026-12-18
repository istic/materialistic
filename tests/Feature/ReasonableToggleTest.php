<?php

use App\Models\User;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\from;
use function Pest\Laravel\post;

test('it toggles reasonable mode in the session and returns to the previous page', function () {
    $user = User::factory()->create();
    actingAs($user);

    from('/dashboard')->post('/preferences/reasonable')->assertRedirect('/dashboard');
    expect(session('reasonable_mode'))->toBeTrue();

    from('/dashboard')->post('/preferences/reasonable')->assertRedirect('/dashboard');
    expect(session('reasonable_mode'))->toBeFalse();
});

test('it keeps guests out of the toggle', function () {
    post('/preferences/reasonable')->assertRedirect('/login');
});
