<?php

use App\Models\Pledge;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

use function Pest\Laravel\be;
use function Pest\Laravel\delete;
use function Pest\Laravel\get;
use function Pest\Laravel\post;
use function Pest\Laravel\seed;

test('it lists every user with name, email and pledge count for an admin', function () {
    seed(RoleSeeder::class);
    $admin = User::factory()->create(['name' => 'Ada Admin', 'email' => 'ada@example.test'])->assignRole('admin');
    $other = User::factory()->create(['name' => 'Ben Backer', 'email' => 'ben@example.test'])->assignRole('user');
    Pledge::factory()->count(3)->create(['user_id' => $other->id]);

    be($admin)->get('/admin/users')
        ->assertOk()
        ->assertSee('Ada Admin')
        ->assertSee('ada@example.test')
        ->assertSee('Ben Backer')
        ->assertSee('ben@example.test')
        ->assertSeeInOrder(['ben@example.test', 'Yes', 'user', '3']);
});

test('it lists unverified users too', function () {
    seed(RoleSeeder::class);
    $admin = User::factory()->create()->assignRole('admin');
    User::factory()->unverified()->create(['name' => 'Una Unverified']);

    be($admin)->get('/admin/users')->assertOk()->assertSee('Una Unverified');
});

test('it paginates the list at 25 users per page, newest first', function () {
    seed(RoleSeeder::class);
    $admin = User::factory()->create(['name' => 'Oldest Admin', 'created_at' => now()->subYear()])->assignRole('admin');
    User::factory()->count(25)->create(['created_at' => now()->subDay()]);

    be($admin)->get('/admin/users')->assertOk()->assertDontSee('Oldest Admin');
    be($admin)->get('/admin/users?page=2')->assertOk()->assertSee('Oldest Admin');
});

test('it forbids plain users on every admin route', function () {
    seed(RoleSeeder::class);
    $user = User::factory()->create()->assignRole('user');
    $target = User::factory()->create()->assignRole('user');

    be($user)->get('/admin/users')->assertForbidden();
    be($user)->post('/admin/users/'.$target->id.'/admin')->assertForbidden();
    be($user)->delete('/admin/users/'.$target->id.'/admin')->assertForbidden();
});

test('it sends guests to login and unverified admins to verification', function () {
    seed(RoleSeeder::class);
    $target = User::factory()->create();

    get('/admin/users')->assertRedirect('/login');
    post('/admin/users/'.$target->id.'/admin')->assertRedirect('/login');
    delete('/admin/users/'.$target->id.'/admin')->assertRedirect('/login');

    $admin = User::factory()->unverified()->create()->assignRole('admin');

    be($admin)->get('/admin/users')->assertRedirect('/email/verify');
});

test('it lets an admin grant the admin role, idempotently', function () {
    seed(RoleSeeder::class);
    $admin = User::factory()->create()->assignRole('admin');
    $target = User::factory()->create()->assignRole('user');

    be($admin)->post('/admin/users/'.$target->id.'/admin')
        ->assertRedirect('/admin/users')
        ->assertSessionHas('status');
    be($admin)->post('/admin/users/'.$target->id.'/admin')
        ->assertRedirect('/admin/users')
        ->assertSessionHasNoErrors();

    $target = $target->fresh();
    expect($target->hasRole('admin'))->toBeTrue()
        ->and($target->roles()->where('name', 'admin')->count())->toBe(1);
});

test('it lets an admin revoke another admin and the target keeps the user role', function () {
    seed(RoleSeeder::class);
    $admin = User::factory()->create()->assignRole('admin');
    $target = User::factory()->create()->assignRole('admin');

    be($admin)->delete('/admin/users/'.$target->id.'/admin')
        ->assertRedirect('/admin/users')
        ->assertSessionHas('status');

    $target = $target->fresh();
    expect($target->hasRole('admin'))->toBeFalse()
        ->and($target->hasRole('user'))->toBeTrue();
});

test('it refuses to let an admin revoke their own admin role even as the only admin', function () {
    seed(RoleSeeder::class);
    $admin = User::factory()->create()->assignRole('admin');

    be($admin)->delete('/admin/users/'.$admin->id.'/admin')
        ->assertRedirect()
        ->assertSessionHasErrors('user');

    expect($admin->fresh()->hasRole('admin'))->toBeTrue();
});

test('it refuses self revoke when other admins exist too', function () {
    seed(RoleSeeder::class);
    $admin = User::factory()->create()->assignRole('admin');
    User::factory()->create()->assignRole('admin');

    be($admin)->delete('/admin/users/'.$admin->id.'/admin')->assertSessionHasErrors('user');

    expect($admin->fresh()->hasRole('admin'))->toBeTrue();
});

test('it 404s grant and revoke for a nonexistent user', function () {
    seed(RoleSeeder::class);
    $admin = User::factory()->create()->assignRole('admin');

    be($admin)->post('/admin/users/999999/admin')->assertNotFound();
    be($admin)->delete('/admin/users/999999/admin')->assertNotFound();
});

test('it stops a plain user crafting a request to grant themselves admin', function () {
    seed(RoleSeeder::class);
    $user = User::factory()->create()->assignRole('user');

    be($user)->post('/admin/users/'.$user->id.'/admin', ['user' => $user->id, 'role' => 'admin'])
        ->assertForbidden();

    $user = $user->fresh();
    expect($user->hasRole('admin'))->toBeFalse()
        ->and($user->hasRole('user'))->toBeTrue();
});

test('it stops a plain user crafting a request to revoke an admin', function () {
    seed(RoleSeeder::class);
    $admin = User::factory()->create()->assignRole('admin');
    $user = User::factory()->create()->assignRole('user');

    be($user)->delete('/admin/users/'.$admin->id.'/admin')->assertForbidden();

    expect($admin->fresh()->hasRole('admin'))->toBeTrue();
});

test('it runs the list in a constant number of queries however many users there are', function () {
    seed(RoleSeeder::class);
    $admin = User::factory()->create()->assignRole('admin');
    User::factory()->count(2)->create()->each(fn (User $user) => $user->assignRole('user'));

    // Warm the permission cache so it does not count against the first request.
    be($admin)->get('/admin/users')->assertOk();

    DB::flushQueryLog();
    DB::enableQueryLog();
    be($admin)->get('/admin/users')->assertOk();
    $small = count(DB::getQueryLog());

    $more = User::factory()->count(22)->create();
    foreach ($more as $user) {
        $user->assignRole('user');
        Pledge::factory()->create(['user_id' => $user->id]);
    }

    DB::flushQueryLog();
    be($admin)->get('/admin/users')->assertOk();
    $large = count(DB::getQueryLog());
    DB::disableQueryLog();

    expect($small)->toBeGreaterThan(0)
        ->and($large)->toBe($small);
});

test('it shows the Admin link on the profile page only to admins', function () {
    seed(RoleSeeder::class);
    $admin = User::factory()->create()->assignRole('admin');
    $user = User::factory()->create()->assignRole('user');

    be($admin)->get('/profile')->assertOk()->assertSee('href="'.url('/admin/users').'"', false);
    be($user)->get('/profile')->assertOk()->assertDontSee('href="'.url('/admin/users').'"', false);
    be($admin)->get('/campaigns/create')->assertOk()->assertDontSee('href="'.url('/admin/users').'"', false);
});

test('it logs role changes with ids only', function () {
    seed(RoleSeeder::class);
    Log::spy();
    $admin = User::factory()->create(['email' => 'actor@example.test'])->assignRole('admin');
    $target = User::factory()->create(['email' => 'target@example.test'])->assignRole('user');

    be($admin)->post('/admin/users/'.$target->id.'/admin');
    be($admin)->delete('/admin/users/'.$target->id.'/admin');

    Log::shouldHaveReceived('info')
        ->with('admin role changed', ['actor' => $admin->id, 'target' => $target->id, 'granted' => true])
        ->once();
    Log::shouldHaveReceived('info')
        ->with('admin role changed', ['actor' => $admin->id, 'target' => $target->id, 'granted' => false])
        ->once();
});

test('it does not log a refused self revoke', function () {
    seed(RoleSeeder::class);
    Log::spy();
    $admin = User::factory()->create()->assignRole('admin');

    be($admin)->delete('/admin/users/'.$admin->id.'/admin');

    Log::shouldNotHaveReceived('info');
});
