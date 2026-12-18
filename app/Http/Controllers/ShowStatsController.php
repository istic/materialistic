<?php

namespace App\Http\Controllers;

use App\Actions\Dashboard\BuildStatsSummaryAction;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ShowStatsController
{
    public function __invoke(Request $request, BuildStatsSummaryAction $action): View|RedirectResponse
    {
        $user = $request->user();
        $pledges = $user->pledges()->with('campaign')->get();

        if ($pledges->isEmpty()) {
            return redirect('/my/projects');
        }

        $home = $user->home_currency ?? 'USD';

        return view('dashboard.stats', [
            'summary' => $action->execute($pledges, $home, (bool) $request->session()->get('reasonable_mode', false)),
            'home' => $home,
            'hasHomeCurrency' => $user->home_currency !== null,
        ]);
    }
}
