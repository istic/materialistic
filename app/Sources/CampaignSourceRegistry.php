<?php

namespace App\Sources;

/**
 * Maps a user-supplied URL to the driver that serves its host.
 *
 * Matching is deliberately strict because the server goes on to fetch the URL: http/https only,
 * no port, no userinfo, and the host must equal a driver host exactly (case-insensitive, since
 * hostnames are). A trailing-dot FQDN ("www.example.com.") is NOT treated as equal and is rejected,
 * as are subdomains, suffix tricks and IP literals.
 */
class CampaignSourceRegistry
{
    /** @param iterable<CampaignSource> $sources */
    public function __construct(private readonly iterable $sources) {}

    public function for(string $url): ?CampaignSource
    {
        $parts = parse_url($url);

        if ($parts === false) {
            return null;
        }

        $scheme = strtolower($parts['scheme'] ?? '');

        if (! in_array($scheme, ['http', 'https'], true)
            || isset($parts['port'])
            || isset($parts['user'])
            || isset($parts['pass'])
            || ! isset($parts['host'])) {
            return null;
        }

        $host = strtolower($parts['host']);

        foreach ($this->sources as $source) {
            if (in_array($host, $source->hosts(), true)) {
                return $source;
            }
        }

        return null;
    }
}
