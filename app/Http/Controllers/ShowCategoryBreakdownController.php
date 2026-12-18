<?php

namespace App\Http\Controllers;

use App\Actions\Dashboard\BuildCategoryBreakdownAction;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class ShowCategoryBreakdownController
{
    public function __invoke(Request $request, BuildCategoryBreakdownAction $action): View
    {
        $user = $request->user();
        $home = $user->home_currency ?? 'USD';
        $pledges = $user->pledges()->with('campaign')->get();

        return view('dashboard.category', [
            'breakdown' => $action->execute($pledges, $home, (bool) $request->session()->get('reasonable_mode', false)),
            'home' => $home,
            'hasHomeCurrency' => $user->home_currency !== null,
        ]);
    }
}
