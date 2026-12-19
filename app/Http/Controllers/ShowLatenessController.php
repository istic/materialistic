<?php

namespace App\Http\Controllers;

use App\Actions\Dashboard\BuildLatenessPointsAction;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class ShowLatenessController
{
    /** The route constraint limits `$status` to delivered|waiting. */
    public function __invoke(Request $request, BuildLatenessPointsAction $action, ?string $status = null): View
    {
        $user = $request->user();
        $home = $user->home_currency ?? 'USD';
        $pledges = $user->pledges()
            ->with('campaign')
            ->when($status === 'waiting', fn ($query) => $query->waiting())
            ->when($status === 'delivered', fn ($query) => $query->delivered())
            ->get();

        return view('dashboard.lateness', [
            'lateness' => $action->execute($pledges, $home, (bool) $request->session()->get('reasonable_mode', false)),
            'home' => $home,
            'status' => $status,
            'hasHomeCurrency' => $user->home_currency !== null,
        ]);
    }
}
