<?php

namespace App\Http\Controllers;

use App\Http\Requests\ListPledgesRequest;
use Illuminate\Contracts\View\View;

class ListPledgesController
{
    public function __invoke(ListPledgesRequest $request): View
    {
        $status = $request->validated('status');

        $pledges = $request->user()->pledges()
            ->with('campaign')
            ->when($status === 'waiting', fn ($query) => $query->waiting())
            ->when($status === 'delivered', fn ($query) => $query->delivered())
            ->get()
            ->sortBy(fn ($pledge) => $pledge->campaign->name, SORT_NATURAL | SORT_FLAG_CASE)
            ->values();

        return view('pledges.index', [
            'pledges' => $pledges,
            'status' => $status,
            'reasonable' => (bool) $request->session()->get('reasonable_mode', false),
        ]);
    }
}
