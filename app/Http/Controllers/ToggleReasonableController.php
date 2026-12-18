<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ToggleReasonableController
{
    public function __invoke(Request $request): RedirectResponse
    {
        $request->session()->put('reasonable_mode', ! $request->session()->get('reasonable_mode', false));

        return back();
    }
}
