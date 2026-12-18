<?php

namespace App\Actions;

use App\Models\Campaign;

class CreateCampaignAction
{
    /** @param array<string, mixed> $data validated campaign fields */
    public function execute(array $data): Campaign
    {
        return Campaign::firstOrCreate(['url' => $data['url']], [...$data, 'site' => 'manual']);
    }
}
