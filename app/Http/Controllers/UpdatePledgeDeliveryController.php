<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdatePledgeDeliveryRequest;
use App\Models\Pledge;
use Illuminate\Http\RedirectResponse;

class UpdatePledgeDeliveryController
{
    public function __invoke(UpdatePledgeDeliveryRequest $request, Pledge $pledge): RedirectResponse
    {
        $pledge->update($request->validated());

        return redirect('/my/projects')->with('status', 'Delivery updated.');
    }
}
