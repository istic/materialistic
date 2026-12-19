<?php

use App\Actions\Fortify\ResetUserPassword;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\assertAuthenticated;
use function Pest\Laravel\assertGuest;
use function Pest\Laravel\get;
use function Pest\Laravel\put;
use function Pest\Laravel\withSession;

test('it signs out other sessions when the password is changed but keeps the current one', function () {
    $user = User::factory()->create(['password' => Hash::make('the old password 123')]); // pragma: allowlist secret
    actingAs($user);

    get('/profile')->assertOk();
    $oldSessionHash = session('password_hash_web');

    put('/profile/password', [
        'current_password' => 'the old password 123', // pragma: allowlist secret
        'password' => 'a brand new password 456', // pragma: allowlist secret
        'password_confirmation' => 'a brand new password 456', // pragma: allowlist secret
    ])->assertSessionHasNoErrors();

    // The session that made the change is still signed in.
    get('/profile')->assertOk();
    assertAuthenticated();

    // Another device still carrying the pre-change password hash is rejected.
    withSession(['password_hash_web' => $oldSessionHash]);
    get('/profile')->assertRedirect('/login');
    assertGuest();
});

test('it rejects a session whose stored password hash no longer matches', function () {
    $user = User::factory()->create();
    actingAs($user);
    withSession(['password_hash_web' => 'a-hash-from-before-the-password-changed']); // pragma: allowlist secret

    get('/my/stats')->assertRedirect('/login');
    assertGuest();
});

test('it signs out other sessions after a password reset', function () {
    $user = User::factory()->create();
    actingAs($user);

    get('/profile')->assertOk();
    $oldSessionHash = session('password_hash_web');

    app(ResetUserPassword::class)->reset($user, [
        'password' => 'a brand new password 456', // pragma: allowlist secret
        'password_confirmation' => 'a brand new password 456', // pragma: allowlist secret
    ]);

    actingAs($user->fresh());
    withSession(['password_hash_web' => $oldSessionHash]);
    get('/profile')->assertRedirect('/login');
    assertGuest();
});
