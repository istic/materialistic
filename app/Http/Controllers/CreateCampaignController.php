<?php

namespace App\Http\Controllers;

use App\Actions\AnalyseCampaignUrlAction;
use App\Enums\CampaignStatus;
use App\Support\BookmarkletScript;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class CreateCampaignController
{
    public function __invoke(Request $request, AnalyseCampaignUrlAction $analyse): View
    {
        // Prefill values are only form defaults: invalid ones are dropped, never an error page.
        /** @var array<string, string> $defaults */
        $defaults = Validator::make($request->query(), [
            'url' => ['url:http,https', 'max:2048'],
            'photo' => ['url:http,https', 'max:2048'],
            'name' => ['string', 'max:255'],
            'creator' => ['string', 'max:255'],
            'category' => ['string', 'max:255'],
        ])->valid();

        if (isset($defaults['url'])) {
            $analysis = $analyse->execute($defaults['url']);

            if ($analysis !== null) {
                $defaults['url'] = $analysis['url'];
                $defaults['name'] ??= $analysis['name'];
            }
        }

        if ($request->user()?->home_currency !== null) {
            $defaults['currency'] = $request->user()->home_currency;
        }

        return view('campaigns.create', [
            'statuses' => CampaignStatus::cases(),
            'defaults' => $defaults,
            'bookmarklet' => BookmarkletScript::for(route('campaigns.create')),
        ]);
    }
}
