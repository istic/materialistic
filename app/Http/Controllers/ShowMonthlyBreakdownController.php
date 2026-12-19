<?php

namespace App\Http\Controllers;

use App\Actions\Dashboard\BuildMonthlyBreakdownAction;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class ShowMonthlyBreakdownController
{
    public function __invoke(Request $request, BuildMonthlyBreakdownAction $action): View
    {
        $user = $request->user();
        $home = $user->home_currency ?? 'USD';
        $pledges = $user->pledges()->with('campaign')->get();

        return view('dashboard.monthly', [
            'breakdown' => $action->execute($pledges, $home, (bool) $request->session()->get('reasonable_mode', false)),
            'home' => $home,
            'hasHomeCurrency' => $user->home_currency !== null,
        ]);
    }
}
