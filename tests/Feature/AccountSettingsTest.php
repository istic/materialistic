<?php

use App\Enums\Pronoun;
use App\Models\User;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;
use function Pest\Laravel\put;

test('it shows the settings form with current values', function () {
    actingAs(User::factory()->create(['name' => 'Ada', 'pronoun' => Pronoun::Spivak, 'home_currency' => 'GBP']));

    get('/account/settings')->assertOk()->assertSee('Ada')->assertSee('GBP')->assertSee('Ey (Spivak)');
});

test('it updates name pronoun and home currency', function () {
    $user = User::factory()->create();
    actingAs($user);

    put('/account/settings', ['name' => 'Grace', 'pronoun' => 'FEMALE', 'home_currency' => 'eur'])
        ->assertRedirect('/account/settings');

    $user->refresh();

    expect($user->name)->toBe('Grace')
        ->and($user->pronoun)->toBe(Pronoun::Female)
        ->and($user->home_currency)->toBe('EUR');
});

test('it allows clearing pronoun and home currency', function () {
    $user = User::factory()->create(['pronoun' => Pronoun::Male, 'home_currency' => 'GBP']);
    actingAs($user);

    put('/account/settings', ['name' => 'Same', 'pronoun' => '', 'home_currency' => ''])->assertRedirect('/account/settings');

    expect($user->fresh()->pronoun)->toBeNull()
        ->and($user->fresh()->home_currency)->toBeNull();
});

test('it validates the settings', function () {
    actingAs(User::factory()->create());

    put('/account/settings', ['name' => '', 'pronoun' => 'ROBOT', 'home_currency' => 'POUNDS'])
        ->assertSessionHasErrors(['name', 'pronoun', 'home_currency']);
});

test('it cannot change email, password or roles through the settings form', function () {
    $user = User::factory()->create(['email' => 'keep@example.test']);
    $originalPassword = $user->password;
    actingAs($user);

    put('/account/settings', [
        'name' => 'Ok', 'email' => 'evil@example.test', 'is_admin' => true,
        'password' => 'hacked-pass-1', // pragma: allowlist secret
    ]);

    expect($user->fresh()->email)->toBe('keep@example.test')
        ->and($user->fresh()->password)->toBe($originalPassword)
        ->and($user->fresh()->hasRole('admin'))->toBeFalse();
});

test('it keeps guests and unverified users out', function () {
    get('/account/settings')->assertRedirect('/login');

    actingAs(User::factory()->unverified()->create());
    get('/account/settings')->assertRedirect('/email/verify');
});
