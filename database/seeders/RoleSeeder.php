<?php

namespace Database\Seeders;

use App\Enums\Role as RoleName;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $access = Permission::findOrCreate('admin.access');
        Role::findOrCreate(RoleName::Admin->value)->givePermissionTo($access);
        Role::findOrCreate(RoleName::User->value);
    }
}
