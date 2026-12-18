<?php

namespace App\Http\Controllers;

use App\Actions\CreateCampaignAction;
use App\Http\Requests\StoreCampaignRequest;
use Illuminate\Http\RedirectResponse;

class StoreCampaignController
{
    public function __invoke(StoreCampaignRequest $request, CreateCampaignAction $action): RedirectResponse
    {
        $campaign = $action->execute($request->validated());

        return redirect()->route('pledges.create', ['campaign' => $campaign->id]);
    }
}
