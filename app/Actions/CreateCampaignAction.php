<?php

namespace App\Actions;

use App\Models\Campaign;

class CreateCampaignAction
{
    public function __construct(private readonly AnalyseCampaignUrlAction $analyse) {}

    /** @param array<string, mixed> $data validated campaign fields */
    public function execute(array $data): Campaign
    {
        // The canonical URL and the site come from the URL itself, never from a request field.
        $analysis = $this->analyse->execute((string) $data['url']);

        $data['url'] = $analysis['url'] ?? $data['url'];
        $data['site'] = $analysis['site'] ?? 'manual';

        return Campaign::firstOrCreate(['url' => $data['url']], $data);
    }
}
