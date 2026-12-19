<?php

namespace App\Policies;

use App\Models\Campaign;
use App\Models\User;

class CampaignPolicy
{
    /**
     * Campaign rows are shared by every backer and anyone can pledge to any campaign, so owning
     * a pledge proves nothing: only admins may change the dates everyone's charts depend on.
     */
    public function update(User $user, Campaign $campaign): bool
    {
        return $user->can('admin.access');
    }
}
