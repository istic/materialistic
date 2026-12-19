<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdatePledgeRequest;
use App\Models\Pledge;
use Illuminate\Http\RedirectResponse;

class UpdatePledgeController
{
    public function __invoke(UpdatePledgeRequest $request, Pledge $pledge): RedirectResponse
    {
        $pledge->update($request->validated());

        return redirect('/my/projects')->with('status', 'Pledge updated.');
    }
}
