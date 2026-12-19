<?php

use App\Actions\Fortify\ResetUserPassword;
use App\Models\User;
use Illuminate\Support\Facades\DB;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\assertAuthenticated;
use function Pest\Laravel\assertAuthenticatedAs;
use function Pest\Laravel\assertGuest;
use function Pest\Laravel\get;
use function Pest\Laravel\getJson;
use function Pest\Laravel\post;
use function Pest\Laravel\postJson;
use function Pest\Laravel\withSession;

test('it shows the login page with a passkey button', function () {
    get('/login')->assertOk()->assertSee('Sign in with a passkey');
});

test('it registers a user and sends them to verify email', function () {
    post('/register', [
        'name' => 'Ada',
        'email' => 'ada@example.test',
        'password' => 'correct horse battery',
        'password_confirmation' => 'correct horse battery',
    ])->assertRedirect(config('fortify.home'));

    assertAuthenticated();
    expect(User::where('email', 'ada@example.test')->exists())->toBeTrue();
});

test('it logs in with a password and out again', function () {
    $user = User::factory()->create();

    post('/login', ['email' => $user->email, 'password' => 'password'])
        ->assertRedirect(config('fortify.home'));
    assertAuthenticatedAs($user);

    post('/logout');
    assertGuest();
});

test('it keeps guests out of the dashboard and the passkey page', function () {
    get('/dashboard')->assertRedirect('/login');
    get('/account/passkeys')->assertRedirect('/login');
});

test('it lists passkey controls for a signed-in user after password confirmation', function () {
    $user = User::factory()->create();

    actingAs($user);
    withSession(['auth.password_confirmed_at' => time()]);

    get('/account/passkeys')
        ->assertOk()
        ->assertSee('Add a passkey');
});

test('it keeps unverified users off the passkey page', function () {
    $user = User::factory()->unverified()->create();

    actingAs($user);
    withSession(['auth.password_confirmed_at' => time()]);

    get('/account/passkeys')
        ->assertRedirect('/email/verify');
});

test('it revokes passkeys when a password is reset', function () {
    $user = User::factory()->create();
    $user->passkeys()->create([
        'name' => 'Laptop',
        'credential_id' => 'abc',
        'credential' => [],
    ]);

    app(ResetUserPassword::class)->reset($user, [
        'password' => 'a brand new password',
        'password_confirmation' => 'a brand new password',
    ]);

    expect($user->passkeys()->count())->toBe(0);
});

test('it blocks unverified users from the passkey API endpoints', function () {
    $user = User::factory()->unverified()->create();

    actingAs($user);

    getJson('/user/passkeys/options')->assertForbidden();
    postJson('/user/passkeys', [])->assertForbidden();
});

test('it rotates the remember token and drops database sessions on password reset', function () {
    config(['session.driver' => 'database']);
    $user = User::factory()->create(['remember_token' => 'old-token']);
    DB::table('sessions')->insert([
        'id' => 'stolen-session',
        'user_id' => $user->id,
        'ip_address' => '127.0.0.1',
        'user_agent' => 'x',
        'payload' => '',
        'last_activity' => time(),
    ]);

    app(ResetUserPassword::class)->reset($user, [
        'password' => 'a brand new password',
        'password_confirmation' => 'a brand new password',
    ]);

    expect($user->fresh()->remember_token)->not->toBe('old-token')
        ->and(DB::table('sessions')->where('user_id', $user->id)->count())->toBe(0);
});

test('it clears the legacy hash on password reset so the old password stops working', function () {
    config(['services.legacy.encryption_key' => 'salt']);
    $user = User::factory()->create([
        'email' => 'old@example.test',
        'legacy_password' => 'hash:sha1:'.sha1('salt'.'old password'),
    ]);

    app(ResetUserPassword::class)->reset($user, [
        'password' => 'a brand new password',
        'password_confirmation' => 'a brand new password',
    ]);

    expect($user->fresh()->legacy_password)->toBeNull();

    post('/login', ['email' => 'old@example.test', 'password' => 'old password']);
    assertGuest();
});

test('it exposes the passkey login options endpoint to guests', function () {
    getJson('/passkeys/login/options')->assertOk();
});
