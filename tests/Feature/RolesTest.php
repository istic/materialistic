<?php

use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Support\Facades\Gate;
use Spatie\Permission\Models\Role;

beforeEach(fn () => $this->seed(RoleSeeder::class));

it('seeds admin and user roles', function () {
    expect(Role::pluck('name')->sort()->values()->all())
        ->toBe(['admin', 'user']);
});

it('lets admins pass the admin.access gate and users fail it', function () {
    $admin = User::factory()->create()->assignRole('admin');
    $user = User::factory()->create()->assignRole('user');

    expect(Gate::forUser($admin)->allows('admin.access'))->toBeTrue()
        ->and(Gate::forUser($user)->allows('admin.access'))->toBeFalse();
});
