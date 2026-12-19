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
        'legacy_password' => 'hash:sha1:'.sha1('salt'.'hunter2'), // pragma: allowlist secret
    ]);

    post('/login', ['email' => 'a@example.test', 'password' => 'hunter2']) // pragma: allowlist secret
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
        'legacy_password' => 'hash:sha1:'.sha1('salt'.'right'), // pragma: allowlist secret
    ]);

    post('/login', ['email' => 'b@example.test', 'password' => 'wrong']); // pragma: allowlist secret

    assertGuest();
    expect($user->fresh()->legacy_password)->not->toBeNull();
});

test('it upgrades an unsalted legacy hash when the configured key is an empty string', function () {
    config(['services.legacy.encryption_key' => '']);
    $user = User::factory()->create([
        'email' => 'c@example.test',
        'password' => Hash::make('unrelated-random'),
        'legacy_password' => 'hash:sha1:'.sha1('hunter2'), // pragma: allowlist secret
    ]);

    post('/login', ['email' => 'c@example.test', 'password' => 'hunter2']) // pragma: allowlist secret
        ->assertRedirect(config('fortify.home'));

    $user->refresh();
    expect($user->legacy_password)->toBeNull()
        ->and(Hash::check('hunter2', $user->password))->toBeTrue();
    assertAuthenticatedAs($user);
});

test('it falls back to the unsalted form when a key is configured but the hash was made without it', function () {
    config(['services.legacy.encryption_key' => 'salt']);
    $user = User::factory()->create([
        'email' => 'e@example.test',
        'password' => Hash::make('unrelated-random'),
        'legacy_password' => 'hash:sha1:'.sha1('hunter2'), // pragma: allowlist secret
    ]);

    post('/login', ['email' => 'e@example.test', 'password' => 'hunter2']) // pragma: allowlist secret
        ->assertRedirect(config('fortify.home'));

    $user->refresh();
    expect($user->legacy_password)->toBeNull()
        ->and(Hash::check('hunter2', $user->password))->toBeTrue();
    assertAuthenticatedAs($user);
});

test('it does not check legacy hashes at all when no key is configured', function () {
    config(['services.legacy.encryption_key' => null]);
    $user = User::factory()->create([
        'email' => 'd@example.test',
        'legacy_password' => 'hash:sha1:'.sha1('hunter2'), // pragma: allowlist secret
    ]);

    post('/login', ['email' => 'd@example.test', 'password' => 'hunter2']); // pragma: allowlist secret

    assertGuest();
    expect($user->fresh()->legacy_password)->not->toBeNull();
});
