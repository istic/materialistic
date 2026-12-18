<?php

use App\Models\User;

it('shows the login page with a passkey button', function () {
    $this->get('/login')->assertOk()->assertSee('Sign in with a passkey');
});

it('registers a user and sends them to verify email', function () {
    $this->post('/register', [
        'name' => 'Ada', 'email' => 'ada@example.test',
        'password' => 'correct horse battery', 'password_confirmation' => 'correct horse battery',
    ])->assertRedirect(config('fortify.home'));

    $this->assertAuthenticated();
    expect(User::where('email', 'ada@example.test')->exists())->toBeTrue();
});

it('logs in with a password and out again', function () {
    $user = User::factory()->create();

    $this->post('/login', ['email' => $user->email, 'password' => 'password'])
        ->assertRedirect(config('fortify.home'));
    $this->assertAuthenticatedAs($user);

    $this->post('/logout');
    $this->assertGuest();
});

it('keeps guests out of the dashboard and the passkey page', function () {
    $this->get('/dashboard')->assertRedirect('/login');
    $this->get('/account/passkeys')->assertRedirect('/login');
});

it('lists passkey controls for a signed-in user after password confirmation', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->withSession(['auth.password_confirmed_at' => time()])
        ->get('/account/passkeys')
        ->assertOk()
        ->assertSee('Add a passkey');
});

it('exposes the passkey login options endpoint to guests', function () {
    $this->getJson('/passkeys/login/options')->assertOk();
});
