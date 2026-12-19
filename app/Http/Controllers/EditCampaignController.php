<?php

namespace App\Http\Controllers;

use App\Models\Campaign;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;

class EditCampaignController
{
    public function __invoke(Campaign $campaign): View
    {
        Gate::authorize('update', $campaign);

        return view('campaigns.edit', ['campaign' => $campaign]);
    }
}
