<?php

use App\Models\User;
use Illuminate\Support\Facades\Hash;

beforeEach(fn () => config(['services.legacy.encryption_key' => 'salt']));

it('upgrades a legacy sha1 hash on successful login', function () {
    $user = User::factory()->create([
        'email' => 'a@example.test',
        'password' => Hash::make('unrelated-random'),
        'legacy_password' => 'hash:sha1:'.sha1('salt'.'hunter2'),
    ]);

    $this->post('/login', ['email' => 'a@example.test', 'password' => 'hunter2'])
        ->assertRedirect(config('fortify.home'));

    $user->refresh();
    expect($user->legacy_password)->toBeNull()
        ->and(Hash::check('hunter2', $user->password))->toBeTrue();
    $this->assertAuthenticatedAs($user);
});

it('rejects a wrong password and keeps the legacy hash', function () {
    $user = User::factory()->create([
        'email' => 'b@example.test',
        'legacy_password' => 'hash:sha1:'.sha1('salt'.'right'),
    ]);

    $this->post('/login', ['email' => 'b@example.test', 'password' => 'wrong']);

    $this->assertGuest();
    expect($user->fresh()->legacy_password)->not->toBeNull();
});
