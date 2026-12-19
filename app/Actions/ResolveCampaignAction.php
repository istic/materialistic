<?php

namespace App\Actions;

use App\Models\Campaign;
use App\Sources\CampaignSourceException;
use App\Sources\CampaignSourceRegistry;
use App\Sources\UnsupportedCampaignUrlException;

class ResolveCampaignAction
{
    public function __construct(private readonly CampaignSourceRegistry $registry) {}

    /**
     * @throws UnsupportedCampaignUrlException
     * @throws CampaignSourceException
     */
    public function execute(string $url): Campaign
    {
        $source = $this->registry->for($url)
            ?? throw new UnsupportedCampaignUrlException(
                "Sorry, I can't grab data from that address automatically (supported: Kickstarter, Indiegogo, Fig). Add it by hand."
            );

        $canonical = $source->canonicalUrl($url)
            ?? throw new UnsupportedCampaignUrlException("That doesn't look like a project page.");

        return Campaign::where('url', $canonical)->first()
            ?? Campaign::create($source->fetch($canonical)->toAttributes());
    }
}
