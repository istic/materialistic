<?php

namespace App\Http\Controllers;

use App\Enums\CampaignStatus;
use Illuminate\Contracts\View\View;

class CreateCampaignController
{
    public function __invoke(): View
    {
        return view('campaigns.create', ['statuses' => CampaignStatus::cases()]);
    }
}
