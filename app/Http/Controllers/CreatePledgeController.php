<?php

namespace App\Http\Controllers;

use App\Enums\Delivered;
use App\Models\Campaign;
use App\Models\Pledge;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class CreatePledgeController
{
    public function __invoke(Request $request): View
    {
        $campaign = Campaign::findOrFail($request->query('campaign'));

        return view('pledges.create', [
            'campaign' => $campaign,
            'pledge' => new Pledge,
            'hasExisting' => $request->user()->pledges()->whereBelongsTo($campaign)->exists(),
            'deliveredOptions' => Delivered::cases(),
        ]);
    }
}
