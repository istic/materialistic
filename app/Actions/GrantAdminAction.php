<?php

namespace App\Actions;

use App\Enums\Role;
use App\Models\User;

class GrantAdminAction
{
    public function execute(User $user): void
    {
        if (! $user->hasRole(Role::Admin->value)) {
            $user->assignRole(Role::Admin->value);
        }
    }
}
