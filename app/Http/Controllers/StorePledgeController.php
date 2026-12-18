<?php

namespace App\Http\Controllers;

use App\Actions\StorePledgeAction;
use App\Http\Requests\StorePledgeRequest;
use Illuminate\Http\RedirectResponse;

class StorePledgeController
{
    public function __invoke(StorePledgeRequest $request, StorePledgeAction $action): RedirectResponse
    {
        $action->execute($request->user(), $request->validated());

        return redirect('/my/projects')->with('status', 'Pledge saved.');
    }
}
