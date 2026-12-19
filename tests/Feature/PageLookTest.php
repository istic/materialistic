<?php

use App\Enums\Delivered;
use App\Models\Campaign;
use App\Models\Pledge;
use App\Models\User;
use Database\Seeders\RoleSeeder;

use function Pest\Laravel\be;
use function Pest\Laravel\get;
use function Pest\Laravel\seed;
use function Pest\Laravel\withSession;

test('it shows the campaigns tabs with icons, counts and the current tab marked', function () {
    $user = User::factory()->create(['home_currency' => 'USD']);
    Pledge::factory()->for($user)->count(2)->create(['delivered' => Delivered::No]);
    Pledge::factory()->for($user)->count(3)->create(['delivered' => Delivered::Yes, 'date_delivered' => '2025-01-01']);
    Pledge::factory()->for($user)->create(['delivered' => Delivered::Failed]);

    be($user)->get('/my/projects')->assertOk()
        ->assertSee('class="nav-tabs ', false)
        ->assertSeeInOrder([
            'nav-tabs-item', 'aria-current="true"', 'glyphicon-time', 'Waiting (2)',
            'nav-tabs-item', 'glyphicon-ok', 'Complete (3)',
            'nav-tabs-item', 'glyphicon-remove', 'Failed (1)',
        ], false);

    $html = (string) be($user)->get('/my/projects?status=complete')->assertOk()->getContent();

    expect(substr_count($html, 'aria-current="true"'))->toBe(1)
        ->and($html)->toMatch('#aria-current="true"[^>]*>\s*<span[^>]*glyphicon-ok#');
});

test('it gives each campaign row Arrived, Failed and Edit buttons with the original colours and icons', function () {
    $user = User::factory()->create(['home_currency' => 'USD']);
    Pledge::factory()->for($user)->for(Campaign::factory()->create(['name' => 'Alpha Game']))->create(['delivered' => Delivered::No]);

    be($user)->get('/my/projects')->assertOk()
        ->assertSee('class="table-clean', false)
        ->assertSee('class="btn-group"', false)
        ->assertSeeInOrder([
            'btn btn-xs btn-success', 'glyphicon-gift', 'Arrived',
            'btn btn-xs btn-danger', 'glyphicon-remove', 'Failed',
            'btn btn-xs btn-default', 'glyphicon-edit', 'Edit',
        ], false);
});

test('it hides the Failed button on the failed tab and shows Reset as a small default button', function () {
    $user = User::factory()->create(['home_currency' => 'USD']);
    Pledge::factory()->for($user)->for(Campaign::factory()->create(['name' => 'Delta Dead']))->create(['delivered' => Delivered::Failed]);

    be($user)->get('/my/projects?status=failed')->assertOk()
        ->assertDontSee('btn-danger', false)
        ->assertSeeInOrder(['btn btn-xs btn-default', 'glyphicon-time', 'Reset'], false);
});

test('it gives the profile page btn classes on Save, Change password and Log out', function () {
    $user = User::factory()->create(['home_currency' => 'USD']);

    be($user)->get('/profile')->assertOk()
        ->assertSeeInOrder(['btn btn-primary', 'Save', 'btn btn-primary', 'Change password'], false)
        ->assertSeeInOrder(['btn btn-default', 'glyphicon-log-out', 'Log out'], false);
});

test('it shows the admin link on the profile page as a list-icon default button only to admins', function () {
    seed(RoleSeeder::class);
    $admin = User::factory()->create()->assignRole('admin');

    be($admin)->get('/profile')->assertOk()
        ->assertSeeInOrder(['btn btn-default', 'glyphicon-list', 'Manage users'], false);
});

test('it no longer uses the old black button palette on any main page', function () {
    seed(RoleSeeder::class);
    $admin = User::factory()->create(['home_currency' => 'USD'])->assignRole('admin');
    $pledge = Pledge::factory()->for($admin)->create(['delivered' => Delivered::No]);
    be($admin);

    foreach ([
        '/my/stats', '/my/projects', '/my/projects?status=complete', '/my/projects?status=failed', '/my/by-category', '/my/by-month', '/my/by-lateness',
        '/profile', '/campaigns/create', '/pledges/'.$pledge->id.'/edit', '/pledges/'.$pledge->id.'/delivery', '/admin/users',
        '/pledges/create?campaign='.$pledge->campaign_id,
    ] as $path) {
        get($path)->assertOk()
            ->assertDontSee('bg-gray-900', false)
            ->assertDontSee('bg-gray-700', false)
            ->assertDontSee('bg-red-700', false);
    }

    withSession(['auth.password_confirmed_at' => time()])->get('/account/passkeys')->assertOk()
        ->assertDontSee('bg-gray-900', false);
});

test('it no longer uses the old black button palette on public and auth pages', function () {
    foreach (['/', '/login', '/register', '/forgot-password'] as $path) {
        get($path)->assertOk()
            ->assertDontSee('bg-gray-900', false);
    }
});
