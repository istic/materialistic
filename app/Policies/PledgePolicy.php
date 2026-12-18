<?php

namespace App\Policies;

use App\Models\Pledge;
use App\Models\User;

class PledgePolicy
{
    public function create(User $user): bool
    {
        return true;
    }

    public function view(User $user, Pledge $pledge): bool
    {
        return $pledge->user_id === $user->id;
    }

    public function update(User $user, Pledge $pledge): bool
    {
        return $pledge->user_id === $user->id;
    }

    public function delete(User $user, Pledge $pledge): bool
    {
        return $pledge->user_id === $user->id;
    }
}
