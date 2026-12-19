<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateCampaignRequest;
use App\Models\Campaign;
use Illuminate\Http\RedirectResponse;

class UpdateCampaignController
{
    public function __invoke(UpdateCampaignRequest $request, Campaign $campaign): RedirectResponse
    {
        $campaign->update($request->validated());

        return redirect('/my/projects')->with('status', 'Campaign dates updated.');
    }
}
