<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;

class RedirectInFlightController
{
    public function __invoke(): RedirectResponse
    {
        return redirect('/my/projects?status=waiting');
    }
}
