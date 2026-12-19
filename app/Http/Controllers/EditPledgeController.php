<?php

namespace App\Http\Controllers;

use App\Enums\Delivered;
use App\Models\Pledge;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;

class EditPledgeController
{
    public function __invoke(Pledge $pledge): View
    {
        Gate::authorize('update', $pledge);

        return view('pledges.edit', [
            'campaign' => $pledge->campaign,
            'pledge' => $pledge,
            'hasExisting' => false,
            'deliveredOptions' => Delivered::cases(),
        ]);
    }
}
