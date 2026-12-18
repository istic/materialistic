<?php

namespace App\Actions;

use App\Models\Pledge;
use App\Models\User;

class StorePledgeAction
{
    /** @param array<string, mixed> $data validated pledge fields including campaign_id */
    public function execute(User $user, array $data): Pledge
    {
        return $user->pledges()->create($data);
    }
}
