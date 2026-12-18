<?php

use App\Models\User;
use Illuminate\Support\Facades\Hash;

use function Pest\Laravel\assertAuthenticatedAs;
use function Pest\Laravel\assertGuest;
use function Pest\Laravel\post;

test('it upgrades a legacy sha1 hash on successful login', function () {
    config(['services.legacy.encryption_key' => 'salt']);
    $user = User::factory()->create([
        'email' => 'a@example.test',
        'password' => Hash::make('unrelated-random'),
        'legacy_password' => 'hash:sha1:'.sha1('salt'.'hunter2'),
    ]);

    post('/login', ['email' => 'a@example.test', 'password' => 'hunter2'])
        ->assertRedirect(config('fortify.home'));

    $user->refresh();
    expect($user->legacy_password)->toBeNull()
        ->and(Hash::check('hunter2', $user->password))->toBeTrue();
    assertAuthenticatedAs($user);
});

test('it rejects a wrong password and keeps the legacy hash', function () {
    config(['services.legacy.encryption_key' => 'salt']);
    $user = User::factory()->create([
        'email' => 'b@example.test',
        'legacy_password' => 'hash:sha1:'.sha1('salt'.'right'),
    ]);

    post('/login', ['email' => 'b@example.test', 'password' => 'wrong']);

    assertGuest();
    expect($user->fresh()->legacy_password)->not->toBeNull();
});
