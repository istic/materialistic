<?php

namespace App\Http\Controllers;

use App\Models\Pledge;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

class DestroyPledgeController
{
    public function __invoke(Pledge $pledge): RedirectResponse
    {
        Gate::authorize('delete', $pledge);

        $pledge->delete();

        return redirect('/my/projects')->with('status', 'Pledge deleted.');
    }
}
