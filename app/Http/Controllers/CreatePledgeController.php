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
        // ?campaign[]=1 arrives as an array, which findOrFail would treat as a list of ids.
        $id = $request->query('campaign');
        abort_unless(is_string($id) && ctype_digit($id), 404);

        $campaign = Campaign::findOrFail($id);

        return view('pledges.create', [
            'campaign' => $campaign,
            'pledge' => new Pledge,
            'hasExisting' => $request->user()->pledges()->whereBelongsTo($campaign)->exists(),
            'deliveredOptions' => Delivered::cases(),
        ]);
    }
}
