<?php

namespace App\Sources;

interface CampaignSource
{
    /**
     * Exact hostnames this driver serves, lowercase, e.g. ['www.kickstarter.com'].
     *
     * @return list<string>
     */
    public function hosts(): array;

    /** The canonical project URL for $url (scheme+host+path only), or null if it is not a project URL for this site. */
    public function canonicalUrl(string $url): ?string;

    /** @throws CampaignSourceException */
    public function fetch(string $canonicalUrl): CampaignData;

    /**
     * @return list<Reward>
     *
     * @throws CampaignSourceException
     */
    public function rewards(string $canonicalUrl): array;
}
