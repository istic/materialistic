<?php

namespace App\Policies;

use App\Models\Campaign;
use App\Models\User;

class CampaignPolicy
{
    /** Campaigns are shared, so only people who pledged to one (or admins) may correct its dates. */
    public function update(User $user, Campaign $campaign): bool
    {
        return $user->can('admin.access') || $campaign->pledges()->where('user_id', $user->id)->exists();
    }
}
