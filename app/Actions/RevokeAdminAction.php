<?php

namespace App\Actions;

use App\Enums\Role;
use App\Exceptions\CannotRevokeOwnAdminException;
use App\Models\User;

class RevokeAdminAction
{
    /** @throws CannotRevokeOwnAdminException */
    public function execute(User $actor, User $user): void
    {
        if ($actor->is($user)) {
            throw new CannotRevokeOwnAdminException;
        }

        $user->removeRole(Role::Admin->value);

        if (! $user->hasRole(Role::User->value)) {
            $user->assignRole(Role::User->value);
        }
    }
}
