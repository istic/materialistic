<?php

use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Support\Facades\Gate;
use Spatie\Permission\Models\Role;

use function Pest\Laravel\seed;

test('it seeds admin and user roles', function () {
    seed(RoleSeeder::class);

    expect(Role::pluck('name')->sort()->values()->all())
        ->toBe(['admin', 'user']);
});

test('it lets admins pass the admin.access gate and users fail it', function () {
    seed(RoleSeeder::class);
    $admin = User::factory()->create()->assignRole('admin');
    $user = User::factory()->create()->assignRole('user');

    expect(Gate::forUser($admin)->allows('admin.access'))->toBeTrue()
        ->and(Gate::forUser($user)->allows('admin.access'))->toBeFalse();
});
