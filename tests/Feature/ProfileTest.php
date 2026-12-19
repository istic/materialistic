<?php

use App\Enums\Pronoun;
use App\Models\ExchangeRate;
use App\Models\Pledge;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\assertAuthenticatedAs;
use function Pest\Laravel\be;
use function Pest\Laravel\get;
use function Pest\Laravel\put;
use function Pest\Laravel\seed;

test('it shows every profile section with the current values', function () {
    seed(RoleSeeder::class);
    $user = User::factory()->create(['name' => 'Ada', 'email' => 'ada@example.test', 'pronoun' => Pronoun::Spivak, 'home_currency' => 'GBP'])->assignRole('admin');
    $user->passkeys()->create(['name' => 'Laptop', 'credential_id' => 'one', 'credential' => []]);
    $user->passkeys()->create(['name' => 'Phone', 'credential_id' => 'two', 'credential' => []]);

    be($user)->get('/profile')->assertOk()
        ->assertSeeInOrder(['Details', 'Password', 'Passkeys', 'Add campaigns', 'Admin', 'Log out'])
        ->assertSee('value="Ada"', false)
        ->assertSee('value="ada@example.test"', false)
        ->assertSee('Ey (Spivak)')
        ->assertSee('You have 2 passkeys.')
        ->assertSee('href="'.url('/account/passkeys').'"', false)
        ->assertSee('id="bookmarklet"', false)
        ->assertSee('href="'.url('/admin/users').'"', false)
        ->assertSee('action="'.url('/logout').'"', false);
});

test('it shows the admin link only to admins', function () {
    seed(RoleSeeder::class);
    $user = User::factory()->create()->assignRole('user');

    be($user)->get('/profile')->assertOk()->assertDontSee('href="'.url('/admin/users').'"', false);
});

test('it has exactly the original seven navigation items on app pages', function () {
    seed(RoleSeeder::class);
    $admin = User::factory()->create()->assignRole('admin');

    $html = be($admin)->get('/my/by-month')->assertOk()
        ->assertSee('href="'.url('/my/stats').'" class="font-semibold">'.e(config('app.name')).'</a>', false)
        ->assertSeeInOrder([
            'href="'.url('/my/stats').'" class="underline">Stats</a>',
            'href="'.url('/my/projects').'" class="underline">Campaigns</a>',
            'href="'.url('/my/by-category').'" class="underline">By Category</a>',
            'href="'.url('/my/by-month').'" class="underline">Monthly Spend</a>',
            'href="'.url('/my/by-lateness').'" class="underline">Lateness</a>',
            'Deadlines: Original',
            'href="'.url('/profile').'" class="underline">Profile</a>',
        ], false)
        ->assertDontSee('In flight')
        ->assertDontSee('Add a campaign')
        ->assertDontSee('>Settings<', false)
        ->assertDontSee('>Passkeys<', false)
        ->assertDontSee('>Admin<', false)
        ->assertDontSee('Log out')
        ->getContent();

    expect(substr_count((string) $html, '<nav'))->toBe(1)
        ->and(substr_count(explode('</nav>', (string) $html)[0], '<a '))->toBe(7)
        ->and(substr_count(explode('</nav>', (string) $html)[0], '<button'))->toBe(1);
});

test('it names the dashboard pages and the pledge list like the navigation', function () {
    $user = User::factory()->create();
    Pledge::factory()->for($user)->create();
    actingAs($user);

    get('/my/stats')->assertOk()->assertSee('<h1 class="text-xl font-semibold">Stats</h1>', false);
    get('/my/projects')->assertOk()->assertSee('<h1 class="text-xl font-semibold">Campaigns</h1>', false);
    get('/my/by-category')->assertOk()->assertSee('<h1 class="text-xl font-semibold">By Category</h1>', false);
    get('/my/by-month')->assertOk()->assertSee('<h1 class="text-xl font-semibold">Monthly Spend</h1>', false);
    get('/my/by-lateness')->assertOk()->assertSee('<h1 class="text-xl font-semibold">Lateness</h1>', false);
});

test('it updates name pronoun and home currency without a password', function () {
    $user = User::factory()->create(['email' => 'keep@example.test']);
    actingAs($user);

    put('/profile', ['name' => 'Grace', 'email' => 'keep@example.test', 'pronoun' => 'FEMALE', 'home_currency' => 'eur'])
        ->assertRedirect('/profile')
        ->assertSessionHas('status', 'Profile saved.');

    $user->refresh();

    expect($user->name)->toBe('Grace')
        ->and($user->pronoun)->toBe(Pronoun::Female)
        ->and($user->home_currency)->toBe('EUR')
        ->and($user->email)->toBe('keep@example.test')
        ->and($user->email_verified_at)->not->toBeNull();
});

test('it allows clearing pronoun and home currency', function () {
    $user = User::factory()->create(['pronoun' => Pronoun::Male, 'home_currency' => 'GBP']);
    actingAs($user);

    put('/profile', ['name' => 'Same', 'email' => $user->email, 'pronoun' => '', 'home_currency' => ''])->assertRedirect('/profile');

    expect($user->fresh()->pronoun)->toBeNull()
        ->and($user->fresh()->home_currency)->toBeNull();
});

test('it validates the profile details', function () {
    actingAs(User::factory()->create());

    put('/profile', ['name' => '', 'email' => 'not-an-email', 'pronoun' => 'ROBOT', 'home_currency' => 'POUNDS'])
        ->assertSessionHasErrors(['name', 'email', 'pronoun', 'home_currency']);
});

test('it does not unverify or ask for a password when the email is unchanged', function () {
    Notification::fake();
    $user = User::factory()->create(['email' => 'same@example.test']);
    actingAs($user);

    put('/profile', ['name' => 'Renamed', 'email' => 'same@example.test'])
        ->assertRedirect('/profile')
        ->assertSessionHasNoErrors();

    Notification::assertNothingSent();
    expect($user->fresh()->email_verified_at)->not->toBeNull();
});

test('it needs the current password to change the email', function () {
    Notification::fake();
    $user = User::factory()->create(['email' => 'old@example.test']);
    actingAs($user);

    put('/profile', ['name' => 'Ada', 'email' => 'new@example.test'])->assertSessionHasErrors('current_password');
    put('/profile', ['name' => 'Ada', 'email' => 'new@example.test', 'current_password' => 'wrong-password'])->assertSessionHasErrors('current_password'); // pragma: allowlist secret

    Notification::assertNothingSent();
    expect($user->fresh()->email)->toBe('old@example.test')
        ->and($user->fresh()->email_verified_at)->not->toBeNull();
});

test('it changes the email, unverifies it and sends a verification link', function () {
    Notification::fake();
    $user = User::factory()->create(['email' => 'old@example.test']);
    actingAs($user);

    put('/profile', ['name' => 'Ada', 'email' => 'new@example.test', 'current_password' => 'password']) // pragma: allowlist secret
        ->assertRedirect('/email/verify')
        ->assertSessionHas('status', 'We sent a verification link to new@example.test. Confirm it to keep using Materialistic.');

    $user->refresh();

    expect($user->email)->toBe('new@example.test')
        ->and($user->email_verified_at)->toBeNull();

    Notification::assertSentTo($user, VerifyEmail::class);

    get('/profile')->assertRedirect('/email/verify');
});

test('it rejects an email that another account already uses, ignoring case', function () {
    User::factory()->create(['email' => 'taken@example.test']);
    $user = User::factory()->create(['email' => 'mine@example.test']);
    actingAs($user);

    put('/profile', ['name' => 'Ada', 'email' => 'TAKEN@Example.test', 'current_password' => 'password']) // pragma: allowlist secret
        ->assertSessionHasErrors('email');

    expect($user->fresh()->email)->toBe('mine@example.test');
});

test('it cannot smuggle a password or role through the profile form', function () {
    $user = User::factory()->create(['email' => 'keep@example.test']);
    $originalPassword = $user->password;
    actingAs($user);

    put('/profile', [
        'name' => 'Ok', 'email' => 'keep@example.test', 'is_admin' => true,
        'password' => 'hacked-pass-1', // pragma: allowlist secret
        'email_verified_at' => null,
    ]);

    expect($user->fresh()->password)->toBe($originalPassword)
        ->and($user->fresh()->hasRole('admin'))->toBeFalse()
        ->and($user->fresh()->email_verified_at)->not->toBeNull();
});

test('it lists the currency codes of the newest rates row and keeps an unlisted current value', function () {
    ExchangeRate::factory()->create(['date' => '2024-01-01', 'base' => 'USD', 'rates' => ['AUD' => 1.5, 'JPY' => 150.0]]);
    ExchangeRate::factory()->create(['date' => '2025-01-01', 'base' => 'USD', 'rates' => ['GBP' => 0.8, 'EUR' => 0.9]]);
    $user = User::factory()->create(['home_currency' => 'ZZZ']);

    $html = be($user)->get('/profile')->assertOk()
        ->assertSeeInOrder(['Not set', '>EUR</option>', '>GBP</option>', '>USD</option>', '>ZZZ</option>'], false)
        ->assertDontSee('>AUD</option>', false)
        ->assertDontSee('>JPY</option>', false)
        ->getContent();

    expect($html)->toContain('<option value="ZZZ" selected>ZZZ</option>');
});

test('it still offers a not set option when no rates exist', function () {
    be(User::factory()->create(['home_currency' => null]))->get('/profile')->assertOk()
        ->assertSee('<option value="" selected>Not set</option>', false);
});

test('it changes the password, clears the legacy hash, rotates the remember token and keeps passkeys', function () {
    $user = User::factory()->create(['remember_token' => 'old-token', 'legacy_password' => 'legacy-hash']);
    $user->passkeys()->create(['name' => 'Laptop', 'credential_id' => 'abc', 'credential' => []]);
    actingAs($user);

    put('/profile/password', [
        'current_password' => 'password', // pragma: allowlist secret
        'password' => 'a brand new password', // pragma: allowlist secret
        'password_confirmation' => 'a brand new password', // pragma: allowlist secret
    ])->assertRedirect('/profile')->assertSessionHas('status', 'Password changed.');

    $user->refresh();

    expect(Hash::check('a brand new password', $user->password))->toBeTrue()
        ->and($user->legacy_password)->toBeNull()
        ->and($user->remember_token)->not->toBe('old-token')
        ->and($user->passkeys()->count())->toBe(1);

    assertAuthenticatedAs($user);
    get('/profile')->assertOk();
});

test('it refuses a password change with the wrong current password or weak new password', function () {
    $user = User::factory()->create();
    $original = $user->password;
    actingAs($user);

    put('/profile/password', [
        'current_password' => 'wrong-password', // pragma: allowlist secret
        'password' => 'a brand new password', // pragma: allowlist secret
        'password_confirmation' => 'a brand new password', // pragma: allowlist secret
    ])->assertSessionHasErrors('current_password');

    put('/profile/password', [
        'current_password' => 'password', // pragma: allowlist secret
        'password' => 'short', // pragma: allowlist secret
        'password_confirmation' => 'short', // pragma: allowlist secret
    ])->assertSessionHasErrors('password');

    put('/profile/password', [
        'current_password' => 'password', // pragma: allowlist secret
        'password' => 'a brand new password', // pragma: allowlist secret
        'password_confirmation' => 'something different', // pragma: allowlist secret
    ])->assertSessionHasErrors('password');

    expect($user->fresh()->password)->toBe($original);
});

test('it tells passkey only users how to set a password', function () {
    be(User::factory()->create())->get('/profile')->assertOk()
        ->assertSee('Signed up with a passkey and never set a password?')
        ->assertSee('href="'.url('/forgot-password').'"', false);
});

test('it keeps guests and unverified users out of the profile', function () {
    get('/profile')->assertRedirect('/login');
    put('/profile', ['name' => 'x'])->assertRedirect('/login');
    put('/profile/password', [])->assertRedirect('/login');

    actingAs(User::factory()->unverified()->create());
    get('/profile')->assertRedirect('/email/verify');
    put('/profile/password', [])->assertRedirect('/email/verify');
});

test('it redirects the old settings address to the profile permanently', function () {
    get('/account/settings')->assertRedirect('/profile')->assertStatus(301);
});
