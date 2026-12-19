<?php

namespace App\Http\Controllers;

use App\Enums\Delivered;
use App\Models\Pledge;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;

class EditPledgeDeliveryController
{
    public function __invoke(Pledge $pledge): View
    {
        Gate::authorize('update', $pledge);

        return view('pledges.delivery', [
            'pledge' => $pledge->load('campaign'),
            'suggestedDate' => now()->toDateString(),
            // Arriving is the usual reason to open this form, so suggest Yes for a pledge that is still waiting.
            'selected' => $pledge->delivered === Delivered::Partially ? 'Partially' : 'Yes',
        ]);
    }
}
